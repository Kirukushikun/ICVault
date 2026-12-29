<?php

namespace App\Tools\Lab\Services;

use App\Platform\Settings\Settings;
use App\Tools\Lab\Models\StemSong;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Keeps songs split in the browser, so they open on any device.
 *
 * The audio arrives in small pieces, each written straight to disk: a song is
 * around 40 MB, and neither a web server's upload limit nor a small server's
 * memory should have to fit it whole.
 */
final readonly class StemSongStore
{
    /** The longest song the page splits stays well under this. */
    public const MAX_SONG_BYTES = 150 * 1024 * 1024;

    /** Always left free, so saved songs can never fill the disk under the rest of ICVault. */
    public const DISK_RESERVE_BYTES = 2 * 1024 ** 3;

    /** A rhythm part is one clip of at most ten minutes: about 12 MB as the page saves it. */
    public const MAX_RHYTHM_BYTES = 30 * 1024 * 1024;

    /** The clips behind a rhythm part, all in one file: a few of them, each up to ten minutes. */
    public const MAX_CLIPS_BYTES = 100 * 1024 * 1024;

    /** An upload nobody finished is thrown away after this long. */
    private const ABANDONED_HOURS = 24;

    public function __construct(private Settings $settings) {}

    /** What every saved song takes together, counting the full size of those still arriving. */
    public function used(): int
    {
        return (int) StemSong::sum('bytes');
    }

    public function cap(): int
    {
        return $this->settings->get('lab.stem-splitter', 'cap_gb') * 1024 ** 3;
    }

    /**
     * Makes room for a song and records its details. Saving one again picks up
     * where its upload stopped.
     */
    public function begin(int $userId, string $uuid, string $meta, int $bytes): StemSong
    {
        $this->clearAbandoned();

        $song = StemSong::firstOrNew(['user_id' => $userId, 'uuid' => $uuid]);

        if ($song->ready_at !== null) {
            return $song;
        }

        if ($bytes < 1 || $bytes > self::MAX_SONG_BYTES) {
            $this->refuse('This song is too large to save on the server.');
        }

        if ($this->used() - ($song->bytes ?? 0) + $bytes > $this->cap()) {
            $this->refuse('The server is full: saved songs have reached the storage cap. Remove some, or raise the cap in Settings.');
        }

        if ($this->diskFree() - $bytes < self::DISK_RESERVE_BYTES) {
            $this->refuse("The server's disk is nearly full, so the song was not saved.");
        }

        $details = $this->details($meta);

        // A different size means different audio, so what arrived before is no use.
        if ($song->exists && $song->bytes !== $bytes) {
            Storage::disk('local')->delete($song->path());
        }

        $song->fill([...$details, 'bytes' => $bytes])->save();
        $song->touch();

        return $song;
    }

    /**
     * Writes a piece of the audio at its place and returns how much has arrived.
     * A piece sent twice lands in the same spot, so a failed one can be retried.
     *
     * @param  resource  $piece
     */
    public function append(StemSong $song, int $offset, $piece): int
    {
        Storage::disk('local')->makeDirectory(dirname($song->path()));

        $path = Storage::disk('local')->path($song->path());
        $file = fopen($path, 'c+b') ?: throw new RuntimeException("Couldn't open {$path}.");

        try {
            flock($file, LOCK_EX);
            $received = fstat($file)['size'];

            // Already finished, or a piece is missing before this one: just say how far it got.
            if ($received < $song->bytes && $offset <= $received) {
                ftruncate($file, $offset);
                fseek($file, $offset);
                $written = stream_copy_to_stream($piece, $file, $song->bytes - $offset + 1);

                if ($written === false || $offset + $written > $song->bytes) {
                    ftruncate($file, $offset);
                    $this->refuse('More audio arrived than the song said it had.');
                }

                $received = $offset + $written;

                // A full disk shows up here, as fewer bytes on it than were sent.
                if (! fflush($file) || fstat($file)['size'] !== $received) {
                    ftruncate($file, $offset);
                    $this->refuse("The server couldn't write the song to its disk.");
                }
            }
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        if ($received === $song->bytes && $song->ready_at === null) {
            $song->update(['ready_at' => now()]);
        }

        return $received;
    }

    /** How much of a song's audio is here. */
    public function received(StemSong $song): int
    {
        $disk = Storage::disk('local');

        return $disk->exists($song->path()) ? $disk->size($song->path()) : 0;
    }

    /** Saves edited details, unless the song was changed elsewhere since that version. */
    public function update(StemSong $song, string $meta, int $version): bool
    {
        return StemSong::whereKey($song->id)->where('version', $version)
            ->update([...$this->details($meta), 'version' => $version + 1]) === 1;
    }

    public function delete(StemSong $song): void
    {
        Storage::disk('local')->delete([$song->path(), $song->rhythmPath(), $song->clipsPath()]);
        $song->delete();
    }

    /**
     * Writes a piece of a song's rhythm part at its place and returns how much has
     * arrived. A piece at 0 starts the part over, so replacing it is sending it again.
     *
     * @param  resource  $piece
     */
    public function appendRhythm(StemSong $song, int $offset, int $total, $piece): int
    {
        return $this->appendFile($song->rhythmPath(), 'rhythm part', self::MAX_RHYTHM_BYTES, $offset, $total, $piece);
    }

    /**
     * The same for the clips a rhythm part is mixed from.
     *
     * @param  resource  $piece
     */
    public function appendClips(StemSong $song, int $offset, int $total, $piece): int
    {
        return $this->appendFile($song->clipsPath(), 'rhythm clips', self::MAX_CLIPS_BYTES, $offset, $total, $piece);
    }

    /** @param  resource  $piece */
    private function appendFile(string $where, string $what, int $max, int $offset, int $total, $piece): int
    {
        if ($total < 1 || $total > $max) {
            $this->refuse("These {$what} are too large to save on the server.");
        }

        if ($offset === 0 && $this->diskFree() - $total < self::DISK_RESERVE_BYTES) {
            $this->refuse("The server's disk is nearly full, so the {$what} were not saved.");
        }

        Storage::disk('local')->makeDirectory(dirname($where));

        $path = Storage::disk('local')->path($where);
        $file = fopen($path, 'c+b') ?: throw new RuntimeException("Couldn't open {$path}.");

        try {
            flock($file, LOCK_EX);
            $received = fstat($file)['size'];

            // A piece that would leave a hole is not written: the answer says where to carry on.
            if ($offset <= $received) {
                ftruncate($file, $offset);
                fseek($file, $offset);
                $written = stream_copy_to_stream($piece, $file, $total - $offset + 1);

                if ($written === false || $offset + $written > $total) {
                    ftruncate($file, $offset);
                    $this->refuse("More audio arrived than the {$what} said it had.");
                }

                $received = $offset + $written;

                if (! fflush($file) || fstat($file)['size'] !== $received) {
                    ftruncate($file, $offset);
                    $this->refuse("The server couldn't write the {$what} to its disk.");
                }
            }
        } finally {
            flock($file, LOCK_UN);
            fclose($file);
        }

        return $received;
    }

    public function diskFree(): int
    {
        return (int) disk_free_space(storage_path());
    }

    /** @return array{title: string, artist: string, source: ?string, seconds: float, meta: string} */
    private function details(string $meta): array
    {
        $song = json_decode($meta, true);

        if (! is_array($song) || ! is_string($song['title'] ?? null) || ! is_numeric($song['seconds'] ?? null)) {
            $this->refuse("The song's details arrived damaged.");
        }

        return [
            'title' => Str::limit($song['title'], 255, ''),
            'artist' => Str::limit(is_string($song['artist'] ?? null) ? $song['artist'] : '', 255, ''),
            'source' => is_string($song['from'] ?? null) ? Str::limit($song['from'], 255, '') : null,
            'seconds' => (float) $song['seconds'],
            'meta' => $meta,
        ];
    }

    private function clearAbandoned(): void
    {
        StemSong::whereNull('ready_at')->where('updated_at', '<', now()->subHours(self::ABANDONED_HOURS))
            ->get()->each(fn (StemSong $song) => $this->delete($song));
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['song' => $message]);
    }
}

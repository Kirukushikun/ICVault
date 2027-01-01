<?php

namespace App\Tools\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Platform\Settings\Settings;
use App\Tools\Lab\Models\StemSong;
use App\Tools\Lab\Services\StemSongStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The Stem Splitter page's saved songs, each visible only to who saved it.
 *
 * A song's details come and go as raw JSON in the body, never as request input:
 * Laravel trims input and turns empty text into null, which would change lyrics.
 * For the same reason numbers are read from the query alone: the details have a
 * `bytes` of their own, which input() would return instead.
 */
class StemSongController extends Controller
{
    public function __construct(private readonly StemSongStore $songs) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'songs' => StemSong::where('user_id', $request->user()->id)->whereNotNull('ready_at')->latest('id')
                ->get(['id', 'uuid', 'title', 'artist', 'source', 'seconds', 'bytes', 'version', 'created_at'])
                ->map(fn (StemSong $song) => [
                    'id' => $song->uuid, 'title' => $song->title, 'artist' => $song->artist, 'from' => $song->source,
                    'seconds' => $song->seconds, 'bytes' => $song->bytes, 'version' => $song->version,
                    'added' => $song->created_at->getTimestampMs(),
                ]),
            'used' => $this->songs->used(),
            'cap' => $this->songs->cap(),
            'autoSave' => (bool) app(Settings::class)->get('lab.stem-splitter', 'auto_save'),
        ])->header('Cache-Control', 'no-store');
    }

    /** Starts saving a song: its details in the body, the size of its audio in `bytes`. */
    public function store(Request $request, string $uuid): JsonResponse
    {
        $song = $this->songs->begin($request->user()->id, $uuid, $request->getContent(), (int) $request->query('bytes'));

        return $this->progress($song, $this->songs->received($song));
    }

    /** One piece of the audio, starting at `offset`. The answer says how much is here now. */
    public function append(Request $request, string $uuid): JsonResponse
    {
        $song = $this->find($request, $uuid);
        $received = $this->songs->append($song, max(0, (int) $request->query('offset')), $request->getContent(true));

        return $this->progress($song, $received);
    }

    public function show(Request $request, string $uuid): Response
    {
        $song = $this->find($request, $uuid, ready: true);

        return response($song->meta, 200, [
            'Content-Type' => 'application/json', 'X-Version' => (string) $song->version, 'Cache-Control' => 'no-store',
        ]);
    }

    public function audio(Request $request, string $uuid): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($this->find($request, $uuid, ready: true)->path());
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store']);
    }

    /** The rhythm part added to a saved song. */
    public function rhythm(Request $request, string $uuid): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($this->find($request, $uuid, ready: true)->rhythmPath());
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store']);
    }

    /** One piece of a rhythm part, starting at `offset`, of `bytes` in all. The answer says how much is here now. */
    public function appendRhythm(Request $request, string $uuid): JsonResponse
    {
        $song = $this->find($request, $uuid, ready: true);
        $received = $this->songs->appendRhythm($song, max(0, (int) $request->query('offset')), (int) $request->query('bytes'), $request->getContent(true));

        return response()->json(['received' => $received]);
    }

    public function dropRhythm(Request $request, string $uuid): Response
    {
        Storage::disk('local')->delete($this->find($request, $uuid, ready: true)->rhythmPath());

        return response()->noContent();
    }

    /** The clips the rhythm part was mixed from, for editing it again. */
    public function clips(Request $request, string $uuid): BinaryFileResponse
    {
        $path = Storage::disk('local')->path($this->find($request, $uuid, ready: true)->clipsPath());
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Content-Type' => 'application/octet-stream', 'Cache-Control' => 'no-store']);
    }

    /** One piece of the clips, like a rhythm part's. */
    public function appendClips(Request $request, string $uuid): JsonResponse
    {
        $song = $this->find($request, $uuid, ready: true);
        $received = $this->songs->appendClips($song, max(0, (int) $request->query('offset')), (int) $request->query('bytes'), $request->getContent(true));

        return response()->json(['received' => $received]);
    }

    public function dropClips(Request $request, string $uuid): Response
    {
        Storage::disk('local')->delete($this->find($request, $uuid, ready: true)->clipsPath());

        return response()->noContent();
    }

    /** Edited details. 409 when the song was changed on another device since `version`. */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $song = $this->find($request, $uuid, ready: true);
        $saved = $this->songs->update($song, $request->getContent(), (int) $request->query('version'));

        return response()->json(['version' => $song->fresh()->version], $saved ? 200 : 409);
    }

    public function destroy(Request $request, string $uuid): Response
    {
        $this->songs->delete($this->find($request, $uuid));

        return response()->noContent();
    }

    private function find(Request $request, string $uuid, bool $ready = false): StemSong
    {
        return StemSong::where('user_id', $request->user()->id)->where('uuid', $uuid)
            ->when($ready, fn ($query) => $query->whereNotNull('ready_at'))->firstOrFail();
    }

    private function progress(StemSong $song, int $received): JsonResponse
    {
        return response()->json(['received' => $received, 'ready' => $song->ready_at !== null, 'version' => $song->version]);
    }
}

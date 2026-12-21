<?php

namespace App\Tools\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Fetches a YouTube video's audio for the Stem Splitter page, which can't do it
 * itself: browsers aren't allowed to read YouTube's files. yt-dlp downloads the
 * audio-only stream as M4A (AAC), which every browser decodes, so the page never
 * meets an odd file format. Only the audio passes through here, and it is
 * deleted as soon as it has been sent; the splitting still happens in the browser.
 */
class StemSplitterController extends Controller
{
    /** Long enough for a full song with a long intro, short enough to keep downloads small. */
    public const MAX_MINUTES = 10;

    public function audio(Request $request): StreamedResponse
    {
        $request->validate(['url' => ['required', 'string', 'max:500']]);

        // Only a video id goes to yt-dlp, never the text as typed.
        $id = self::videoId($request->string('url'));

        if ($id === null) {
            throw ValidationException::withMessages(['url' => 'Paste a YouTube link, like https://youtu.be/… or https://www.youtube.com/watch?v=…']);
        }

        $dir = storage_path('app/private/stem-splitter/'.Str::random(20));
        File::ensureDirectoryExists($dir);

        // Under a web server the child process gets only a trimmed environment, so
        // hand on what yt-dlp needs: a temp folder to unpack itself into, PATH to
        // find node, and on Windows SYSTEMROOT, without which networking won't start.
        $temp = storage_path('app/private/stem-splitter');
        $env = array_filter([
            'TEMP' => $temp, 'TMP' => $temp, 'TMPDIR' => $temp,
            'PATH' => getenv('PATH') ?: null,
            'SYSTEMROOT' => getenv('SYSTEMROOT') ?: null,
        ]);

        try {
            $result = Process::timeout(240)->env($env)->run([
                config('services.ytdlp.binary'),
                '--no-playlist',
                '--no-cache-dir',
                '--js-runtimes', config('services.ytdlp.js_runtime'),
                // Stereo first: the page uses two channels, and surround keeps the voice in a third.
                '-f', 'bestaudio[ext=m4a][audio_channels<=2]/bestaudio[audio_channels<=2]/bestaudio[ext=m4a]/bestaudio',
                '--max-filesize', '80M',
                '--match-filter', 'duration <= '.(self::MAX_MINUTES * 60),
                '-o', $dir.DIRECTORY_SEPARATOR.'audio.%(ext)s',
                '--print', 'after_move:filepath',
                '--print', 'after_move:title',
                '--print', 'after_move:uploader',
                'https://www.youtube.com/watch?v='.$id,
            ]);
        } catch (ProcessTimedOutException) {
            File::deleteDirectory($dir);
            throw ValidationException::withMessages(['url' => 'Fetching took too long. Try again, or try another link.']);
        } catch (\Throwable $e) {
            File::deleteDirectory($dir);
            report($e);
            throw ValidationException::withMessages(['url' => 'yt-dlp isn\'t installed on the server, or couldn\'t start.']);
        }

        [$path, $title, $uploader] = array_pad(explode("\n", trim($result->output()), 3), 3, '');
        $path = realpath(trim($path)) ?: '';

        // Anything other than a file yt-dlp just made in this folder is not sent.
        if (! $result->successful() || $path === '' || ! str_starts_with($path, realpath($dir).DIRECTORY_SEPARATOR) || ! is_file($path)) {
            File::deleteDirectory($dir);
            // 127, or Windows' "is not recognized", is the shell saying there's no such program.
            $missing = $result->exitCode() === 127 || str_contains($result->errorOutput(), 'is not recognized as an internal');

            throw ValidationException::withMessages(['url' => $missing
                ? 'yt-dlp isn\'t installed on the server, or couldn\'t start.'
                : self::explain($result->errorOutput().$result->output())]);
        }

        $type = str_ends_with($path, '.webm') ? 'audio/webm' : 'audio/mp4';

        return response()->stream(function () use ($path, $dir) {
            // Stopping the split drops the connection; carry on so the file is still deleted.
            ignore_user_abort(true);

            try {
                readfile($path);
            } finally {
                File::deleteDirectory($dir);
            }
        }, 200, [
            'Content-Type' => $type,
            'Content-Length' => (string) filesize($path),
            'X-Title' => rawurlencode(trim($title) ?: $id),
            'X-Artist' => rawurlencode(trim($uploader) === 'NA' ? '' : trim($uploader)),
            'Cache-Control' => 'no-store',
        ]);
    }

    /** The 11-character id from any usual form of YouTube link, or null. */
    public static function videoId(string $url): ?string
    {
        $url = trim($url);

        if (! preg_match('~^(?:https?://)?(?:(?:www|m|music)\.)?(youtube\.com|youtu\.be)(/[^\s]*)?$~i', $url, $m)) {
            return null;
        }

        $path = $m[2] ?? '';
        $pattern = strtolower($m[1]) === 'youtu.be'
            ? '~^/([A-Za-z0-9_-]{11})(?:[/?#&]|$)~'
            : '~^(?:/watch\?(?:[^#]*&)?v=|/(?:shorts|embed|live|v)/)([A-Za-z0-9_-]{11})(?:[/?#&]|$)~';

        return preg_match($pattern, $path, $id) ? $id[1] : null;
    }

    /** yt-dlp's error, in words. */
    private static function explain(string $log): string
    {
        return match (true) {
            str_contains($log, 'confirm you') || str_contains($log, 'bot') => 'YouTube is refusing downloads from this server right now. Try again later.',
            str_contains($log, 'does not pass filter') => 'Videos longer than '.self::MAX_MINUTES.' minutes aren\'t supported.',
            str_contains($log, 'max-filesize') || str_contains($log, 'larger than max') => 'This video\'s audio is too large.',
            str_contains($log, 'Private video') || str_contains($log, 'unavailable') || str_contains($log, 'removed') => 'This video isn\'t available.',
            str_contains($log, 'age') && str_contains($log, 'restricted') => 'Age-restricted videos can\'t be fetched.',
            default => 'Couldn\'t get the audio: '.Str::limit(trim(Str::afterLast(trim($log), 'ERROR:')) ?: 'unknown error', 200),
        };
    }
}

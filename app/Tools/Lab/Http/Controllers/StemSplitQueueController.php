<?php

namespace App\Tools\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Tools\Lab\Models\StemSong;
use App\Tools\Lab\Models\StemSplitRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Splitting on your computer from a phone or tablet. The small screen sends a YouTube link
 * here; the computer, with the Stem Splitter open as a splitting station, asks for the next
 * link every few seconds, splits it as it would any other, saves the song to the server and
 * says it's done. Nothing is split here: this only passes the links and the progress along.
 *
 * There is one station at a time. Each station tab has its own id; the first to ask holds the
 * job until it lets go or stops checking in, and any other is refused meanwhile. A station busy
 * with a song of its own still checks in, so it doesn't look switched off while it splits.
 */
class StemSplitQueueController extends Controller
{
    /** Links that can wait at once. */
    public const MAX_WAITING = 10;

    /**
     * A station that hasn't checked in for this long is taken to be off. It checks in every few
     * seconds, but a browser slows a tab that's in the background to once a minute.
     */
    public const STATION_SECONDS = 90;

    /** A split that hasn't moved for this long was dropped (the computer slept, the tab closed): it waits again. */
    public const STALE_MINUTES = 6;

    public function index(Request $request): JsonResponse
    {
        $user = $request->user()->id;
        // Finished ones stay listed for a day.
        StemSplitRequest::where('user_id', $user)->whereIn('status', [StemSplitRequest::DONE, StemSplitRequest::FAILED])
            ->where('updated_at', '<', now()->subDay())->delete();

        return response()->json([
            'requests' => StemSplitRequest::where('user_id', $user)->latest('id')->limit(20)->get()->map->toPage(),
            'station' => $this->stationOn($user),
        ])->header('Cache-Control', 'no-store');
    }

    /** Adds a link to the queue; the same video already waiting or splitting isn't added twice. */
    public function store(Request $request): JsonResponse
    {
        $request->validate(['url' => ['required', 'string', 'max:500']]);
        $id = StemSplitterController::videoId($request->string('url'));
        if ($id === null) {
            throw ValidationException::withMessages(['url' => 'Paste a YouTube link, like https://youtu.be/… or https://www.youtube.com/watch?v=…']);
        }

        $user = $request->user()->id;
        $open = StemSplitRequest::where('user_id', $user)->whereIn('status', [StemSplitRequest::WAITING, StemSplitRequest::SPLITTING]);
        $same = (clone $open)->get()->first(fn (StemSplitRequest $r) => StemSplitterController::videoId($r->url) === $id);
        if ($same) {
            return response()->json(['request' => $same->toPage()]);
        }
        if ((clone $open)->count() >= self::MAX_WAITING) {
            throw ValidationException::withMessages(['url' => 'There are already '.self::MAX_WAITING.' songs waiting for your computer.']);
        }

        $split = StemSplitRequest::create([
            'user_id' => $user, 'uuid' => (string) Str::uuid(), 'url' => 'https://www.youtube.com/watch?v='.$id,
        ]);

        return response()->json(['request' => $split->fresh()->toPage()], 201);
    }

    /**
     * A tab becoming the station, or the station checking in while it's busy. 409 while another
     * tab is the station.
     */
    public function station(Request $request): JsonResponse
    {
        $this->holdStation($request);

        return response()->json(['station' => true]);
    }

    /** The station switched off, or its tab closing: another can take over straight away. */
    public function leave(Request $request): Response
    {
        $id = $request->validate(['station' => ['required', 'string', 'max:64']])['station'];
        $key = $this->stationKey($request->user()->id);
        Cache::lock("$key.lock", 5)->block(3, function () use ($key, $id) {
            if ((Cache::get($key)['id'] ?? null) === $id) {
                Cache::forget($key);
            }
        });

        return response()->noContent();
    }

    /** The station asking for work: the oldest link waiting, now splitting, or none. 409 when it isn't the station. */
    public function claim(Request $request): JsonResponse
    {
        $user = $request->user()->id;
        $this->holdStation($request);

        StemSplitRequest::where('user_id', $user)->where('status', StemSplitRequest::SPLITTING)
            ->where('updated_at', '<', now()->subMinutes(self::STALE_MINUTES))
            ->update(['status' => StemSplitRequest::WAITING, 'progress' => 0]);

        $next = DB::transaction(function () use ($user) {
            $next = StemSplitRequest::where('user_id', $user)->where('status', StemSplitRequest::WAITING)
                ->oldest('id')->lockForUpdate()->first();
            $next?->update(['status' => StemSplitRequest::SPLITTING, 'progress' => 0, 'error' => null]);

            return $next;
        });

        return response()->json(['request' => $next?->toPage()])->header('Cache-Control', 'no-store');
    }

    /**
     * The station's progress, and how it ended. 409 when it isn't splitting this one any
     * more (it was cancelled and sent again, say), so the station stops; 404 once removed.
     */
    public function update(Request $request, string $uuid): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:splitting,done,failed'],
            'progress' => ['nullable', 'integer', 'min:0', 'max:100'],
            'title' => ['nullable', 'string', 'max:255'],
            'error' => ['nullable', 'string', 'max:300'],
        ]);
        $user = $request->user()->id;
        // A station that lost its place (it was out of touch, and another took over) still
        // finishes what it has; it only keeps the place if it still holds it.
        $this->stationSeen($user, $request->input('station'));
        $split = $this->find($request, $uuid);

        if ($split->status !== StemSplitRequest::SPLITTING) {
            return response()->json(['request' => $split->toPage()], 409);
        }
        // Done means the song is on the server, under this request's id.
        if ($data['status'] === StemSplitRequest::DONE
            && ! StemSong::where('user_id', $user)->where('uuid', $uuid)->whereNotNull('ready_at')->exists()) {
            throw ValidationException::withMessages(['status' => "The song isn't saved on the server yet."]);
        }

        $split->fill(array_filter([
            'status' => $data['status'],
            'progress' => $data['status'] === StemSplitRequest::DONE ? 100 : ($data['progress'] ?? null),
            'title' => $data['title'] ?? null,
            'error' => $data['status'] === StemSplitRequest::FAILED ? ($data['error'] ?? 'Splitting failed.') : null,
        ], fn ($v) => $v !== null));
        // Saved with a fresh time even when nothing changed, so a long step doesn't look dropped.
        $split->touch();

        return response()->json(['request' => $split->toPage()]);
    }

    /** Cancels a link not split yet, or clears a finished one from the list. */
    public function destroy(Request $request, string $uuid): Response
    {
        $this->find($request, $uuid)->delete();

        return response()->noContent();
    }

    private function find(Request $request, string $uuid): StemSplitRequest
    {
        return StemSplitRequest::where('user_id', $request->user()->id)->where('uuid', $uuid)->firstOrFail();
    }

    private function stationKey(int $user): string
    {
        return "stem-splitter.station.$user";
    }

    /** The tab that is the station now, if one has checked in lately: ['id' => …, 'at' => …]. */
    private function currentStation(int $user): ?array
    {
        $now = Cache::get($this->stationKey($user));

        return is_array($now) && now()->getTimestamp() - (int) ($now['at'] ?? 0) <= self::STATION_SECONDS ? $now : null;
    }

    /** Makes the asking tab the station, or keeps it so; refused while another tab is. */
    private function holdStation(Request $request): void
    {
        $id = $request->validate(['station' => ['required', 'string', 'max:64']])['station'];
        $user = $request->user()->id;
        $key = $this->stationKey($user);
        Cache::lock("$key.lock", 5)->block(3, function () use ($user, $key, $id) {
            $now = $this->currentStation($user);
            if ($now && $now['id'] !== $id) {
                throw new HttpException(409, 'Another computer is already the splitting station. Turn it off there first. If it was just closed, this frees up within '.self::STATION_SECONDS.' seconds.');
            }
            Cache::put($key, ['id' => $id, 'at' => now()->getTimestamp()], self::STATION_SECONDS * 3);
        });
    }

    /** The station's progress counts as checking in, while it still holds the place. */
    private function stationSeen(int $user, mixed $id): void
    {
        $now = $this->currentStation($user);
        if ($now && $now['id'] === $id) {
            Cache::put($this->stationKey($user), ['id' => $id, 'at' => now()->getTimestamp()], self::STATION_SECONDS * 3);
        }
    }

    private function stationOn(int $user): bool
    {
        return $this->currentStation($user) !== null;
    }
}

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

/**
 * Splitting on your computer from a phone or tablet. The small screen sends a YouTube link
 * here; the computer, with the Stem Splitter open as a splitting station, asks for the next
 * link every few seconds, splits it as it would any other, saves the song to the server and
 * says it's done. Nothing is split here: this only passes the links and the progress along.
 */
class StemSplitQueueController extends Controller
{
    /** Links that can wait at once. */
    public const MAX_WAITING = 10;

    /** A station that hasn't asked for this long is taken to be off. */
    public const STATION_SECONDS = 20;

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

    /** The station asking for work: the oldest link waiting, now splitting, or none. */
    public function claim(Request $request): JsonResponse
    {
        $user = $request->user()->id;
        $this->stationSeen($user);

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
        $this->stationSeen($user);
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

    private function stationSeen(int $user): void
    {
        Cache::put("stem-splitter.station.$user", now()->getTimestamp(), self::STATION_SECONDS * 3);
    }

    private function stationOn(int $user): bool
    {
        return now()->getTimestamp() - (int) Cache::get("stem-splitter.station.$user", 0) <= self::STATION_SECONDS;
    }
}

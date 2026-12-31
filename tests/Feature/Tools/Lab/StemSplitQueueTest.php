<?php

namespace Tests\Feature\Tools\Lab;

use App\Models\User;
use App\Tools\Lab\Http\Controllers\StemSplitQueueController;
use App\Tools\Lab\Models\StemSong;
use App\Tools\Lab\Models\StemSplitRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class StemSplitQueueTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs($this->user = User::factory()->create());
    }

    public function test_a_link_waits_then_the_station_splits_it_and_says_it_is_done(): void
    {
        $id = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/dQw4w9WgXcQ?si=abc'])
            ->assertCreated()->assertJsonPath('request.status', 'waiting')
            ->assertJsonPath('request.url', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ')->json('request.id');
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', false)->assertJsonPath('requests.0.id', $id);

        $this->claim()->assertJsonPath('request.id', $id)->assertJsonPath('request.status', 'splitting');
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', true);
        // Nothing else is waiting.
        $this->claim()->assertJsonPath('request', null);

        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'splitting', 'progress' => 40, 'title' => 'Never Gonna'])
            ->assertOk()->assertJsonPath('request.progress', 40)->assertJsonPath('request.title', 'Never Gonna');

        // Done only once the song is saved under the same id.
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'done'])->assertUnprocessable();
        $this->song($id);
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'done'])->assertOk()
            ->assertJsonPath('request.status', 'done')->assertJsonPath('request.progress', 100);
        // A finished one isn't the station's to change any more.
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'failed'])->assertConflict();
    }

    public function test_only_youtube_links_are_taken_and_the_same_video_is_not_queued_twice(): void
    {
        $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://example.com/song.mp3'])->assertJsonValidationErrors('url');

        $first = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'])->json('request.id');
        $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertOk()->assertJsonPath('request.id', $first);
        $this->assertSame(1, StemSplitRequest::count());
    }

    public function test_the_queue_has_a_limit(): void
    {
        foreach (range(1, StemSplitQueueController::MAX_WAITING) as $k) {
            $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/'.str_pad((string) $k, 11, 'a')])->assertCreated();
        }
        $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/bbbbbbbbbbb'])->assertJsonValidationErrors('url');
    }

    public function test_a_failure_is_kept_with_its_reason_and_a_cancelled_link_stops_the_station(): void
    {
        $a = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->json('request.id');
        $b = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/bbbbbbbbbbb'])->json('request.id');

        // Oldest first.
        $this->claim()->assertJsonPath('request.id', $a);
        $this->patchJson(route('lab.stems.queue.update', $a), ['status' => 'failed', 'error' => 'This video isn\'t available.'])
            ->assertOk()->assertJsonPath('request.error', 'This video isn\'t available.');

        $this->claim()->assertJsonPath('request.id', $b);
        $this->deleteJson(route('lab.stems.queue.destroy', $b))->assertNoContent();
        $this->patchJson(route('lab.stems.queue.update', $b), ['status' => 'splitting', 'progress' => 10])->assertNotFound();
    }

    public function test_a_split_dropped_by_a_sleeping_computer_waits_again(): void
    {
        $id = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->json('request.id');
        $this->claim()->assertJsonPath('request.id', $id);
        $this->claim()->assertJsonPath('request', null);

        $this->travel(StemSplitQueueController::STALE_MINUTES + 1)->minutes();
        $this->claim()->assertJsonPath('request.id', $id);
    }

    public function test_the_station_counts_as_off_once_it_stops_asking(): void
    {
        $this->claim();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', true);

        $this->travel(StemSplitQueueController::STATION_SECONDS + 5)->seconds();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', false);
    }

    public function test_finished_links_are_cleared_after_a_day(): void
    {
        $id = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->json('request.id');
        $this->claim();
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'failed']);

        $this->getJson(route('lab.stems.queue.index'))->assertJsonCount(1, 'requests');
        $this->travel(25)->hours();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonCount(0, 'requests');
    }

    public function test_each_queue_is_its_owners_own(): void
    {
        $id = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->json('request.id');

        $this->actingAs(User::factory()->create());
        Cache::flush();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonCount(0, 'requests');
        $this->claim()->assertJsonPath('request', null);
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'failed'])->assertNotFound();
        $this->deleteJson(route('lab.stems.queue.destroy', $id))->assertNotFound();
    }

    public function test_there_is_one_station_at_a_time(): void
    {
        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-a'])->assertOk();
        // Checking in again is fine; another tab is refused, to be the station or to take work.
        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-a'])->assertOk();
        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-b'])->assertConflict()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'already the splitting station'));
        $this->claim('tab-b')->assertConflict();

        // Only the station itself can let go.
        $this->deleteJson(route('lab.stems.queue.leave'), ['station' => 'tab-b'])->assertNoContent();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', true);
        $this->deleteJson(route('lab.stems.queue.leave'), ['station' => 'tab-a'])->assertNoContent();
        $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', false);

        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-b'])->assertOk();
        $this->postJson(route('lab.stems.queue.station'))->assertJsonValidationErrors('station');
    }

    public function test_a_station_busy_with_its_own_song_stays_on_by_checking_in(): void
    {
        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-a'])->assertOk();
        foreach (range(1, 3) as $k) {
            $this->travel(StemSplitQueueController::STATION_SECONDS - 10)->seconds();
            $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-a'])->assertOk();
            $this->getJson(route('lab.stems.queue.index'))->assertJsonPath('station', true);
        }
    }

    public function test_a_station_out_of_touch_is_replaced_and_still_finishes_its_split(): void
    {
        $id = $this->postJson(route('lab.stems.queue.store'), ['url' => 'https://youtu.be/aaaaaaaaaaa'])->json('request.id');
        $this->claim('tab-a')->assertJsonPath('request.id', $id);

        $this->travel(StemSplitQueueController::STATION_SECONDS + 1)->seconds();
        $this->claim('tab-b')->assertOk()->assertJsonPath('request', null);

        // The old station reports on what it has, but doesn't get the place back.
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'splitting', 'progress' => 70, 'station' => 'tab-a'])->assertOk();
        $this->postJson(route('lab.stems.queue.station'), ['station' => 'tab-a'])->assertConflict();
        $this->song($id);
        $this->patchJson(route('lab.stems.queue.update', $id), ['status' => 'done', 'station' => 'tab-a'])->assertOk();
    }

    private function claim(string $station = 'tab-a'): TestResponse
    {
        return $this->postJson(route('lab.stems.queue.claim'), ['station' => $station]);
    }

    private function song(string $uuid): void
    {
        StemSong::create([
            'user_id' => $this->user->id, 'uuid' => $uuid, 'title' => 'Never Gonna', 'meta' => '{}', 'bytes' => 1, 'ready_at' => now(),
        ]);
    }
}

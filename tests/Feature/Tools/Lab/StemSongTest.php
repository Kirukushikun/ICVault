<?php

namespace Tests\Feature\Tools\Lab;

use App\Models\User;
use App\Platform\Livewire\Settings\SettingsPage;
use App\Platform\Settings\Settings;
use App\Tools\Lab\Livewire\StemStorage;
use App\Tools\Lab\Models\StemSong;
use App\Tools\Lab\Services\StemSongStore;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;
use Tests\TestCase;

class StemSongTest extends TestCase
{
    use RefreshDatabase;

    private const ID = '7b1f0c1e-2f6b-4a51-9d0c-0f4f8f1f2a3b';

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->actingAs($this->user = User::factory()->create());
    }

    public function test_a_song_sent_in_pieces_comes_back_exactly(): void
    {
        // Spaces, empty text and empty objects are what request input would have changed.
        $meta = '{"title":"Always","artist":"","seconds":14.5,"from":"https:\/\/youtu.be\/x","sheet":{"key":{},"lines":[{"s":0,"guess":true,"text":"  hello \n","chords":[]}],"sections":[]}}';
        $audio = random_bytes(2500);

        $this->begin($meta, 2500)->assertOk()->assertJson(['received' => 0, 'ready' => false]);
        $this->piece(0, substr($audio, 0, 1000))->assertJson(['received' => 1000, 'ready' => false]);
        $this->getJson(route('lab.stems.songs.index'))->assertJsonCount(0, 'songs');
        $this->piece(1000, substr($audio, 1000, 1000))->assertJson(['received' => 2000, 'ready' => false]);
        $this->piece(2000, substr($audio, 2000))->assertJson(['received' => 2500, 'ready' => true, 'version' => 1]);

        $this->getJson(route('lab.stems.songs.index'))
            ->assertJsonPath('songs.0.id', self::ID)->assertJsonPath('songs.0.title', 'Always')
            ->assertJsonPath('songs.0.artist', '')->assertJsonPath('used', 2500)->assertJsonPath('cap', 8 * 1024 ** 3);
        $this->assertSame($meta, $this->get(route('lab.stems.songs.show', self::ID))->assertHeader('X-Version', '1')->getContent());
        $this->assertSame($audio, $this->get(route('lab.stems.songs.audio', self::ID))->assertOk()->streamedContent());
    }

    public function test_numbers_inside_the_details_are_not_taken_for_the_requests_own(): void
    {
        $meta = '{"title":"Song","seconds":1,"bytes":3,"version":9,"offset":7}';

        $this->begin($meta, 10)->assertOk();
        $this->assertSame(10, StemSong::first()->bytes);
        $this->piece(0, str_repeat('a', 10))->assertJson(['ready' => true]);

        $this->send('PUT', route('lab.stems.songs.update', [self::ID, 'version' => 1]), $meta)->assertOk()->assertJson(['version' => 2]);
    }

    public function test_a_piece_can_be_sent_again_and_an_upload_picked_up_where_it_stopped(): void
    {
        $this->begin(bytes: 30);
        $this->piece(0, str_repeat('a', 10));
        $this->piece(10, str_repeat('x', 5));
        $this->piece(10, str_repeat('b', 10))->assertJson(['received' => 20]);
        // One that would leave a hole is not written.
        $this->piece(25, 'zzzzz')->assertJson(['received' => 20, 'ready' => false]);

        $this->begin(bytes: 30)->assertJson(['received' => 20]);
        $this->piece(20, str_repeat('c', 10))->assertJson(['ready' => true]);

        $this->assertSame(str_repeat('a', 10).str_repeat('b', 10).str_repeat('c', 10), Storage::disk('local')->get(StemSong::first()->path()));

        // Finished songs can't be written over.
        $this->piece(0, 'overwrite')->assertJson(['received' => 30]);
        $this->assertStringStartsWith('aaaa', Storage::disk('local')->get(StemSong::first()->path()));
    }

    public function test_more_audio_than_announced_is_refused(): void
    {
        $this->begin(bytes: 10);
        $this->piece(0, str_repeat('a', 11))->assertUnprocessable();

        $this->assertNull(StemSong::first()->ready_at);
        $this->assertSame(0, Storage::disk('local')->size(StemSong::first()->path()));
    }

    public function test_the_cap_counts_every_song_and_stops_new_ones(): void
    {
        app(Settings::class)->set('lab.stem-splitter', 'cap_gb', 1);
        $this->saved(User::factory()->create(), '00000000-0000-4000-8000-000000000001', 1024 ** 3 - 100);

        $this->begin(bytes: 101)->assertUnprocessable()->assertJsonPath('message', fn ($message) => str_contains($message, 'storage cap'));
        $this->begin(bytes: 100)->assertOk();
        // Its own share isn't counted twice when it starts again.
        $this->begin(bytes: 100)->assertOk();
    }

    public function test_a_song_too_large_or_damaged_is_refused(): void
    {
        $this->begin(bytes: StemSongStore::MAX_SONG_BYTES + 1)->assertUnprocessable();
        $this->begin(bytes: 0)->assertUnprocessable();
        $this->begin('not json', 10)->assertUnprocessable();
        $this->begin('{"title":"No length"}', 10)->assertUnprocessable();

        $this->assertDatabaseCount('stem_songs', 0);
    }

    public function test_an_edit_from_an_older_version_is_not_saved_over_a_newer_one(): void
    {
        $this->saved($this->user);

        $this->edit(1, 'From home')->assertOk()->assertJson(['version' => 2]);
        $this->edit(1, 'From the office')->assertConflict()->assertJson(['version' => 2]);
        $this->assertSame('From home', StemSong::first()->title);

        $this->edit(2, 'From the office')->assertOk()->assertJson(['version' => 3]);
        $this->assertSame('From the office', json_decode(StemSong::first()->meta)->title);
    }

    public function test_nobody_else_can_reach_a_song(): void
    {
        $this->saved(User::factory()->create());

        $this->getJson(route('lab.stems.songs.index'))->assertJsonCount(0, 'songs');
        $this->getJson(route('lab.stems.songs.show', self::ID))->assertNotFound();
        $this->getJson(route('lab.stems.songs.audio', self::ID))->assertNotFound();
        $this->edit(1, 'Mine now')->assertNotFound();
        $this->piece(0, 'x')->assertNotFound();
        $this->deleteJson(route('lab.stems.songs.destroy', self::ID))->assertNotFound();

        auth()->logout();
        $this->getJson(route('lab.stems.songs.index'))->assertUnauthorized();
        $this->begin()->assertUnauthorized();
    }

    public function test_removing_a_song_removes_its_audio(): void
    {
        $song = $this->saved($this->user);

        $this->deleteJson(route('lab.stems.songs.destroy', self::ID))->assertNoContent();

        $this->assertModelMissing($song);
        Storage::disk('local')->assertMissing($song->path());
    }

    public function test_a_rhythm_part_sent_in_pieces_comes_back_exactly_and_can_be_replaced(): void
    {
        $song = $this->saved($this->user);
        $clip = random_bytes(2500);

        $this->getJson(route('lab.stems.songs.rhythm', self::ID))->assertNotFound();
        $this->rhythm(0, 2500, substr($clip, 0, 1000))->assertOk()->assertJson(['received' => 1000]);
        // One that would leave a hole is not written.
        $this->rhythm(2000, 2500, 'zz')->assertJson(['received' => 1000]);
        $this->rhythm(1000, 2500, substr($clip, 1000))->assertJson(['received' => 2500]);
        $this->assertSame($clip, $this->get(route('lab.stems.songs.rhythm', self::ID))->assertOk()->streamedContent());

        // Sending from 0 starts it over: a replacement, even a shorter one.
        $this->rhythm(0, 4, 'abcd')->assertJson(['received' => 4]);
        $this->assertSame('abcd', Storage::disk('local')->get($song->rhythmPath()));
        // The song's own audio is untouched.
        $this->assertSame('audio', Storage::disk('local')->get($song->path()));

        $this->deleteJson(route('lab.stems.songs.rhythm.destroy', self::ID))->assertNoContent();
        Storage::disk('local')->assertMissing($song->rhythmPath());
        Storage::disk('local')->assertExists($song->path());
    }

    public function test_the_clips_behind_a_rhythm_part_are_kept_apart_and_go_with_the_song(): void
    {
        $song = $this->saved($this->user);
        $clips = random_bytes(3000);

        $this->getJson(route('lab.stems.songs.clips', self::ID))->assertNotFound();
        $this->clips(0, 3000, substr($clips, 0, 1200))->assertOk()->assertJson(['received' => 1200]);
        $this->clips(1200, 3000, substr($clips, 1200))->assertJson(['received' => 3000]);
        $this->assertSame($clips, $this->get(route('lab.stems.songs.clips', self::ID))->assertOk()->streamedContent());

        // Neither the mixed rhythm part nor the song's own audio is touched, and sending from 0 replaces them.
        $this->rhythm(0, 3, 'mix')->assertJson(['received' => 3]);
        $this->clips(0, 4, 'abcd')->assertJson(['received' => 4]);
        $this->assertSame('abcd', Storage::disk('local')->get($song->clipsPath()));
        $this->assertSame('mix', Storage::disk('local')->get($song->rhythmPath()));
        $this->assertSame('audio', Storage::disk('local')->get($song->path()));

        $this->deleteJson(route('lab.stems.songs.clips.destroy', self::ID))->assertNoContent();
        Storage::disk('local')->assertMissing($song->clipsPath());
        Storage::disk('local')->assertExists($song->rhythmPath());

        $this->clips(0, 3, 'abc')->assertOk();
        $this->deleteJson(route('lab.stems.songs.destroy', self::ID))->assertNoContent();
        Storage::disk('local')->assertMissing($song->clipsPath());
    }

    public function test_clips_too_large_or_for_a_song_that_is_not_yours_are_refused(): void
    {
        $this->saved($this->user);

        $this->clips(0, StemSongStore::MAX_CLIPS_BYTES + 1, 'x')->assertUnprocessable();
        $this->clips(0, 0, 'x')->assertUnprocessable();
        $this->clips(0, 3, 'abcdef')->assertUnprocessable();

        StemSong::query()->delete();
        $this->saved(User::factory()->create());
        $this->clips(0, 3, 'abc')->assertNotFound();
        $this->getJson(route('lab.stems.songs.clips', self::ID))->assertNotFound();
        $this->deleteJson(route('lab.stems.songs.clips.destroy', self::ID))->assertNotFound();
    }

    public function test_a_rhythm_part_too_large_or_longer_than_announced_is_refused(): void
    {
        $this->saved($this->user);

        $this->rhythm(0, StemSongStore::MAX_RHYTHM_BYTES + 1, 'x')->assertUnprocessable();
        $this->rhythm(0, 0, 'x')->assertUnprocessable();
        $this->rhythm(0, 3, 'abcdef')->assertUnprocessable();
        $this->assertSame('', Storage::disk('local')->get(StemSong::first()->rhythmPath()));
    }

    public function test_a_rhythm_part_needs_a_finished_song_of_your_own_and_goes_with_it(): void
    {
        $this->begin(bytes: 30);
        $this->rhythm(0, 3, 'abc')->assertNotFound();

        StemSong::query()->delete();
        $this->saved(User::factory()->create());
        $this->rhythm(0, 3, 'abc')->assertNotFound();
        $this->getJson(route('lab.stems.songs.rhythm', self::ID))->assertNotFound();
        $this->deleteJson(route('lab.stems.songs.rhythm.destroy', self::ID))->assertNotFound();

        StemSong::query()->delete();
        $song = $this->saved($this->user);
        $this->rhythm(0, 3, 'abc')->assertOk();
        $this->deleteJson(route('lab.stems.songs.destroy', self::ID))->assertNoContent();
        Storage::disk('local')->assertMissing($song->rhythmPath());
    }

    public function test_an_upload_nobody_finished_is_cleared_a_day_later(): void
    {
        $this->begin(bytes: 30);
        $this->piece(0, 'half');
        $left = StemSong::first();

        $this->travel(25)->hours();
        $this->begin(id: '00000000-0000-4000-8000-000000000002');

        $this->assertModelMissing($left);
        Storage::disk('local')->assertMissing($left->path());
        $this->assertDatabaseCount('stem_songs', 1);
    }

    public function test_settings_shows_what_is_used_and_removes_a_song(): void
    {
        $song = $this->saved($this->user, bytes: 40 * 1024 ** 2);
        $other = $this->saved(User::factory()->create(), '00000000-0000-4000-8000-000000000003');

        $this->get(route('settings', 'lab.stem-splitter'))->assertOk()->assertSee('Storage cap')->assertSee('Saved song')->assertSee('40 MB');

        Livewire::test(SettingsPage::class, ['section' => 'lab.stem-splitter'])->set('values.cap_gb', 5)->assertDispatched('setting-saved');
        Livewire::test(StemStorage::class)->assertSee('of 5.0 GB')->call('remove', $song->id)->assertSee('Nothing saved yet');

        $this->assertModelMissing($song);
        $this->assertThrows(fn () => Livewire::test(StemStorage::class)->call('remove', $other->id), ModelNotFoundException::class);
        $this->assertModelExists($other);
    }

    public function test_the_page_hears_whether_new_splits_save_to_the_server(): void
    {
        $this->getJson(route('lab.stems.songs.index'))->assertJsonPath('autoSave', false);
        $this->get(route('settings', 'lab.stem-splitter'))->assertSee('Save new splits to the server');

        Livewire::test(SettingsPage::class, ['section' => 'lab.stem-splitter'])->set('values.auto_save', true)->assertDispatched('setting-saved');

        $this->getJson(route('lab.stems.songs.index'))->assertJsonPath('autoSave', true);
    }

    private function begin(string $meta = '{"title":"Song","seconds":1}', int $bytes = 10, string $id = self::ID): TestResponse
    {
        return $this->send('POST', route('lab.stems.songs.store', [$id, 'bytes' => $bytes]), $meta);
    }

    private function piece(int $offset, string $data): TestResponse
    {
        return $this->send('PUT', route('lab.stems.songs.append', [self::ID, 'offset' => $offset]), $data, 'application/octet-stream');
    }

    private function rhythm(int $offset, int $bytes, string $data): TestResponse
    {
        return $this->send('PUT', route('lab.stems.songs.rhythm.append', [self::ID, 'offset' => $offset, 'bytes' => $bytes]), $data, 'application/octet-stream');
    }

    private function clips(int $offset, int $bytes, string $data): TestResponse
    {
        return $this->send('PUT', route('lab.stems.songs.clips.append', [self::ID, 'offset' => $offset, 'bytes' => $bytes]), $data, 'application/octet-stream');
    }

    private function edit(int $version, string $title): TestResponse
    {
        return $this->send('PUT', route('lab.stems.songs.update', [self::ID, 'version' => $version]), json_encode(['title' => $title, 'seconds' => 1, 'sheet' => ['key' => []]]));
    }

    private function send(string $method, string $url, string $body, string $type = 'application/json'): TestResponse
    {
        return $this->call($method, $url, server: ['CONTENT_TYPE' => $type, 'HTTP_ACCEPT' => 'application/json'], content: $body);
    }

    private function saved(User $user, string $id = self::ID, int $bytes = 5): StemSong
    {
        $song = StemSong::create([
            'user_id' => $user->id, 'uuid' => $id, 'title' => 'Saved song', 'seconds' => 1,
            'meta' => '{"title":"Saved song","seconds":1}', 'bytes' => $bytes, 'ready_at' => now(),
        ])->refresh();
        Storage::disk('local')->put($song->path(), 'audio');

        return $song;
    }
}

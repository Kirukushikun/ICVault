<?php

namespace Tests\Feature\Tools\Lab;

use App\Models\User;
use App\Tools\Lab\Http\Controllers\StemSplitterController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\TestCase;

class StemSplitterTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->create());
        Str::createRandomStringsUsing(fn () => 'stem-test');
        $this->dir = storage_path('app/private/stem-splitter/stem-test');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        Str::createRandomStringsNormally();

        parent::tearDown();
    }

    public function test_any_usual_youtube_link_gives_its_video_id(): void
    {
        $id = 'dQw4w9WgXcQ';

        foreach ([
            "https://www.youtube.com/watch?v=$id", "https://youtube.com/watch?feature=share&v=$id&t=42s",
            "https://m.youtube.com/watch?v=$id", "https://music.youtube.com/watch?v=$id&list=RD",
            "https://youtu.be/$id", "youtu.be/$id?si=abc", "https://www.youtube.com/shorts/$id",
            "https://www.youtube.com/embed/$id", "https://www.youtube.com/live/$id?feature=share",
        ] as $url) {
            $this->assertSame($id, StemSplitterController::videoId($url), $url);
        }

        foreach ([
            'https://vimeo.com/123', 'https://evil.com/?u=youtube.com/watch?v='.$id, 'https://youtube.com.evil.com/watch?v='.$id,
            'https://www.youtube.com/watch?v=short', 'https://www.youtube.com/@channel', "--exec=calc youtu.be/$id", '',
        ] as $url) {
            $this->assertNull(StemSplitterController::videoId($url), $url);
        }
    }

    public function test_a_link_sends_back_its_audio_and_leaves_nothing_behind(): void
    {
        Process::fake(function (PendingProcess $process) {
            File::put($this->dir.'/audio.m4a', 'AUDIO');

            return Process::result($this->dir.DIRECTORY_SEPARATOR."audio.m4a\nMy Song – Live\nThe Band");
        });

        $response = $this->post(route('lab.stems.audio'), ['url' => 'https://youtu.be/dQw4w9WgXcQ?si=x'])
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mp4')
            ->assertHeader('X-Title', rawurlencode('My Song – Live'))
            ->assertHeader('X-Artist', rawurlencode('The Band'));

        $this->assertSame('AUDIO', $response->streamedContent());
        $this->assertDirectoryDoesNotExist($this->dir);

        // Only the cleaned-up link reaches yt-dlp, as one argument.
        Process::assertRan(fn (PendingProcess $process) => is_array($process->command)
            && end($process->command) === 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
            && in_array('--no-playlist', $process->command, true));
    }

    public function test_a_link_that_isnt_youtube_never_reaches_yt_dlp(): void
    {
        Process::fake();

        $this->postJson(route('lab.stems.audio'), ['url' => 'https://example.com/song.mp3'])
            ->assertUnprocessable()->assertJsonValidationErrors('url');

        Process::assertNothingRan();
    }

    public function test_youtube_refusing_is_explained(): void
    {
        Process::fake(fn () => Process::result('', "ERROR: [youtube] abc: Sign in to confirm you're not a bot", 1));

        $this->postJson(route('lab.stems.audio'), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.url.0', 'YouTube is refusing downloads from this server right now. Try again later.');

        $this->assertDirectoryDoesNotExist($this->dir);
    }

    public function test_a_file_outside_its_own_folder_is_never_sent(): void
    {
        Process::fake(fn () => Process::result(base_path('.env')."\nSneaky"));

        $this->postJson(route('lab.stems.audio'), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertUnprocessable();
    }

    public function test_lab_vault_opens_the_stem_splitter_as_its_own_page(): void
    {
        $page = route('lab.frame', 'stem-splitter');

        $this->get(route('lab.index'))->assertSee('href="'.$page.'"', false);
        $this->get(route('lab.project', 'stem-splitter'))->assertRedirect($page);
        $this->assertStringContainsString('href="/lab"', $this->get($page)->assertOk()->streamedContent());
    }

    public function test_it_needs_a_login(): void
    {
        auth()->logout();

        $this->postJson(route('lab.stems.audio'), ['url' => 'https://youtu.be/dQw4w9WgXcQ'])->assertUnauthorized();
    }
}

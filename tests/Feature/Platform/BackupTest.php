<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use App\Platform\Backup\BackupException;
use App\Platform\Backup\BackupService;
use App\Platform\Settings\Settings;
use App\Tools\Lab\Models\IdpAttachment;
use App\Tools\Quiz\Models\Category;
use App\Tools\Quiz\Models\Question;
use App\Tools\Stack\Models\StackLayer;
use App\Tools\Stack\Models\StackPlaybook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->user = User::factory()->create(['password' => 'the-current-password']);
        $this->actingAs($this->user);
    }

    public function test_the_backup_routes_need_a_login(): void
    {
        auth()->logout();

        $this->get(route('backup.export'))->assertRedirect(route('login'));
        $this->post(route('backup.import'))->assertRedirect(route('login'));
    }

    public function test_settings_offers_a_download_and_a_restore(): void
    {
        $this->get(route('settings', 'backup'))
            ->assertOk()
            ->assertSee('Download a backup')
            ->assertSee('Restore from a backup')
            ->assertSee('Quiz Vault')
            ->assertSee('Stack Vault')
            ->assertSee('Lab Vault')
            ->assertSee(route('backup.export'), false);
    }

    public function test_the_download_is_one_zip_with_every_tools_data_and_no_account(): void
    {
        $question = Question::factory()->fillBlank('answer')->create(['prompt' => 'What is a closure?']);
        $this->attach('idp/1/notes.txt', 'my notes');

        $response = $this->get(route('backup.export'))->assertOk();

        $this->assertStringStartsWith('attachment; filename=icvault-backup-', $response->headers->get('content-disposition'));

        $zip = $this->openZip($response->baseResponse->getFile()->getPathname());
        $data = json_decode($zip->getFromName('data.json'), true);

        $this->assertSame('ICVault', $data['app']);
        $this->assertSame($question->prompt, $data['tables']['questions'][0]['prompt']);
        $this->assertCount(StackLayer::count(), $data['tables']['stack_layers']);
        $this->assertCount(1, $data['tables']['idp_attachments']);
        $this->assertSame('my notes', $zip->getFromName('files/idp_attachments/1'));

        $this->assertArrayNotHasKey('users', $data['tables']);
        $this->assertArrayNotHasKey('sessions', $data['tables']);
        $this->assertStringNotContainsString($this->user->password, $zip->getFromName('data.json'));
    }

    public function test_a_restore_brings_everything_back_and_leaves_the_login_alone(): void
    {
        $category = Category::factory()->create(['name' => 'Laravel']);
        $question = Question::factory()->fillBlank('answer')->create([
            'category_id' => $category->id,
            'prompt' => 'What is a closure?',
            'options_json' => ['a', 'b'],
        ]);
        StackLayer::first()->playbooks()->create(['filename' => 'deploy.md', 'content' => '# Deploy']);
        $this->attach('idp/1/notes.txt', 'my notes');

        $file = $this->backupFile();

        // The data changes after the backup, and the account does too.
        Question::query()->delete();
        Category::query()->delete();
        StackLayer::query()->delete();
        Storage::disk('local')->delete('idp/1/notes.txt');
        IdpAttachment::query()->delete();
        $this->user->update(['password' => 'a-newer-password']);

        $this->post(route('backup.import'), ['backup' => $file])
            ->assertRedirect(route('settings', 'backup'))
            ->assertSessionHas('backup.restored.rows');

        $restored = Question::findOrFail($question->id);
        $this->assertSame('What is a closure?', $restored->prompt);
        $this->assertSame(['a', 'b'], $restored->options_json);
        $this->assertSame('Laravel', $restored->category->name);
        $this->assertSame(9, StackLayer::count());
        $this->assertSame('# Deploy', StackPlaybook::firstOrFail()->content);

        $this->assertSame('my notes', Storage::disk('local')->get('idp/1/notes.txt'));
        $this->assertSame(1, IdpAttachment::count());

        $this->assertTrue(Hash::check('a-newer-password', $this->user->fresh()->password));
        $this->assertSame(1, User::count());
    }

    public function test_a_restore_replaces_what_is_there_and_keeps_a_copy_of_it(): void
    {
        $file = $this->backupFile();

        Question::factory()->fillBlank('x')->create(['prompt' => 'Added after the backup']);
        $this->attach('idp/1/later.txt', 'added later');

        $this->post(route('backup.import'), ['backup' => $file])->assertSessionHas('backup.restored');

        $this->assertSame(0, Question::count());
        $this->assertSame(0, IdpAttachment::count());
        Storage::disk('local')->assertMissing('idp/1/later.txt');

        $copies = Storage::disk('local')->files('backups');
        $this->assertCount(1, $copies);

        // The safety copy is itself a backup, with what was lost in it.
        $zip = $this->openZip(Storage::disk('local')->path($copies[0]));
        $data = json_decode($zip->getFromName('data.json'), true);
        $this->assertSame('Added after the backup', $data['tables']['questions'][0]['prompt']);
        $this->assertSame('added later', $zip->getFromName('files/idp_attachments/1'));
    }

    public function test_a_table_missing_from_an_older_backup_is_left_as_it_is(): void
    {
        $file = $this->backupFile(fn (array $data) => array_diff_key($data, ['tables' => 1]) + [
            'tables' => array_diff_key($data['tables'], ['stack_layers' => 1, 'stack_playbooks' => 1]),
        ]);

        Question::factory()->fillBlank('x')->create();

        $this->post(route('backup.import'), ['backup' => $file])->assertSessionHas('backup.restored');

        $this->assertSame(0, Question::count());
        $this->assertSame(9, StackLayer::count());
    }

    public function test_settings_come_back_with_a_restore(): void
    {
        app(Settings::class)->set('quiz', 'daily_quota', 12);
        $file = $this->backupFile();
        app(Settings::class)->set('quiz', 'daily_quota', 3);

        $this->post(route('backup.import'), ['backup' => $file])->assertSessionHas('backup.restored');

        $this->assertSame(12, app(Settings::class)->get('quiz', 'daily_quota'));
    }

    /** Backups made before the shared settings table. */
    public function test_an_older_backup_still_restores_its_quiz_preferences(): void
    {
        app(Settings::class)->set('quiz', 'daily_quota', 3);
        app(Settings::class)->set('lab.example', 'cap', 5);

        $file = $this->backupFile(function (array $data) {
            unset($data['tables']['settings']);
            $data['tables']['quiz_preferences'] = [[
                'id' => 1, 'default_mode' => 'code', 'daily_quota' => 12, 'auto_reveal' => 0, 'shuffle_order' => 1,
                'show_difficulty' => 1, 'timed_mode' => 0, 'streak_reminder' => 1, 'weekly_summary' => 1,
                'new_questions_notif' => 0, 'streak_broken_at' => '2026-12-01 08:00:00',
                'created_at' => '2026-09-14 00:42:26', 'updated_at' => '2026-09-14 00:42:26',
            ]];

            return $data;
        });

        $this->post(route('backup.import'), ['backup' => $file])->assertSessionHas('backup.restored');

        $quiz = app(Settings::class)->all('quiz');
        $this->assertSame('code', $quiz['default_mode']);
        $this->assertSame(12, $quiz['daily_quota']);
        $this->assertFalse($quiz['auto_reveal']);
        $this->assertSame('2026-12-01 08:00:00', $quiz['streak_broken_at']);
        $this->assertSame(5, app(Settings::class)->get('lab.example', 'cap'));
    }

    public function test_the_result_and_errors_show_on_the_backup_section(): void
    {
        $this->followingRedirects()->post(route('backup.import'), ['backup' => $this->backupFile()])->assertSee('What was here before is kept');
        $this->from(route('settings', 'backup'))->followingRedirects()->post(route('backup.import'))->assertSee('Choose a backup file first.');
    }

    public function test_a_failed_restore_changes_nothing(): void
    {
        $question = Question::factory()->fillBlank('x')->create(['prompt' => 'Still here']);

        // Two rows with the same id pass the checks but break on insert.
        $file = $this->backupFile(function (array $data) use ($question) {
            $row = DB::table('questions')->find($question->id);
            $data['tables']['categories'] = [(array) DB::table('categories')->first()];
            $data['tables']['questions'] = [(array) $row, (array) $row];

            return $data;
        });

        $this->post(route('backup.import'), ['backup' => $file])
            ->assertSessionHas('backup.error');

        $this->assertSame('Still here', Question::findOrFail($question->id)->prompt);
    }

    public function test_files_that_are_not_backups_are_refused_without_changing_anything(): void
    {
        Question::factory()->fillBlank('x')->create();

        $notZip = UploadedFile::fake()->createWithContent('backup.zip', 'plain text');
        $this->post(route('backup.import'), ['backup' => $notZip])->assertSessionHas('backup.error');

        $otherZip = $this->zipOf(['hello.txt' => 'hi']);
        $this->post(route('backup.import'), ['backup' => $otherZip])->assertSessionHas('backup.error');

        $newer = $this->backupFile(fn (array $data) => ['format' => 99] + $data);
        $this->post(route('backup.import'), ['backup' => $newer])
            ->assertSessionHas('backup.error', fn ($error) => str_contains($error, 'different version'));

        $this->post(route('backup.import'), ['backup' => UploadedFile::fake()->create('notes.txt', 1)])
            ->assertSessionHasErrors('backup');
        $this->post(route('backup.import'))->assertSessionHasErrors('backup');

        $this->assertSame(1, Question::count());
        $this->assertSame([], Storage::disk('local')->files('backups'));
    }

    public function test_columns_this_version_does_not_have_are_refused(): void
    {
        $file = $this->backupFile(function (array $data) {
            $data['tables']['categories'] = [['id' => 1, 'name' => 'A', 'mystery' => 'x']];

            return $data;
        });

        $this->post(route('backup.import'), ['backup' => $file])
            ->assertSessionHas('backup.error', fn ($error) => str_contains($error, 'categories'));
    }

    public function test_a_backup_cannot_point_a_file_outside_its_disk(): void
    {
        $this->attach('idp/1/notes.txt', 'my notes');

        foreach (['../../.env', '/etc/passwd', 'idp/../../secret'] as $path) {
            $file = $this->backupFile(function (array $data) use ($path) {
                $data['tables']['idp_attachments'][0]['path'] = $path;

                return $data;
            });

            $this->post(route('backup.import'), ['backup' => $file])
                ->assertSessionHas('backup.error', fn ($error) => str_contains($error, 'not allowed'));
        }

        $this->assertSame(1, IdpAttachment::count());
    }

    public function test_the_service_reports_a_clear_error_for_a_missing_file(): void
    {
        $this->expectException(BackupException::class);

        app(BackupService::class)->restore(storage_path('app/does-not-exist.zip'));
    }

    private function attach(string $path, string $contents): void
    {
        Storage::disk('local')->put($path, $contents);

        DB::table('idp_activities')->insertOrIgnore([
            'id' => 1, 'area' => 'Area', 'objective' => 'o', 'description' => 'd', 'type' => '70',
            'status' => 'not_started', 'created_at' => now(), 'updated_at' => now(),
        ]);

        DB::table('idp_attachments')->insert([
            'activity_id' => 1, 'disk' => 'local', 'path' => $path, 'original_name' => basename($path),
            'size' => strlen($contents), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    /** A backup of the current data, optionally with its data.json altered on the way. */
    private function backupFile(?callable $alter = null): UploadedFile
    {
        $path = app(BackupService::class)->export();

        if ($alter) {
            $zip = $this->openZip($path);
            $data = $alter(json_decode($zip->getFromName('data.json'), true));
            $zip->addFromString('data.json', json_encode($data));
            $zip->close();
        }

        return new UploadedFile($path, 'backup.zip', 'application/zip', null, true);
    }

    /** @param array<string, string> $entries */
    private function zipOf(array $entries): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'bk-');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($entries as $name => $contents) {
            $zip->addFromString($name, $contents);
        }

        $zip->close();

        return new UploadedFile($path, 'other.zip', 'application/zip', null, true);
    }

    private function openZip(string $path): ZipArchive
    {
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($path));

        return $zip;
    }
}

<?php

namespace Tests\Feature\Platform;

use App\Models\User;
use App\Platform\Livewire\Settings\AccountPanel;
use App\Platform\Livewire\Settings\SettingsPage;
use App\Platform\Settings\Settings;
use App\Platform\Support\ToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class SettingsPageTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Iverson Craig',
            'email' => 'ic@example.test',
        ]);

        $this->actingAs($this->user);
    }

    /** Brand assets are referenced by every layout; a missing file is silent. */
    public function test_the_brand_logo_and_favicon_exist_in_public(): void
    {
        $this->assertFileExists(public_path('images/ic-logo.png'));
        $this->assertFileExists(public_path('images/ic-icon.ico'));
    }

    public function test_the_shell_renders_the_brand_logo_and_favicon(): void
    {
        $this->get(route('settings'))
            ->assertOk()
            ->assertSee('images/ic-logo.png', false)
            ->assertSee('images/ic-icon.ico', false);
    }

    public function test_it_shows_the_signed_in_users_details(): void
    {
        Livewire::test(AccountPanel::class)
            ->assertSet('name', 'Iverson Craig')
            ->assertSet('email', 'ic@example.test')
            ->assertSet('password', '');
    }

    public function test_the_menu_lists_the_platform_and_every_tool_with_settings(): void
    {
        $this->get(route('settings'))
            ->assertOk()
            ->assertSeeLivewire(AccountPanel::class)
            ->assertSee(route('settings', 'backup'), false)
            ->assertSee(route('settings', 'quiz'), false)
            // Nothing to set there yet, so no entry.
            ->assertDontSee(route('settings', 'visualizer'), false);
    }

    public function test_only_the_open_section_is_shown(): void
    {
        $this->get(route('settings'))->assertDontSee('Danger Zone')->assertDontSee('Daily Quota');
        $this->get(route('settings', 'quiz'))
            ->assertOk()
            ->assertSee('Daily Quota')
            ->assertSee('Delete All Questions')
            ->assertDontSeeLivewire(AccountPanel::class);
    }

    public function test_an_unknown_section_is_not_found(): void
    {
        $this->get('/settings/nope')->assertNotFound();
        $this->get(route('settings', 'visualizer'))->assertNotFound();
    }

    public function test_the_old_quiz_settings_address_still_works(): void
    {
        $this->get('/quiz/settings')->assertRedirect('/settings/quiz');
    }

    public function test_a_tool_links_to_its_own_section(): void
    {
        $this->get(route('quiz.dashboard'))->assertSee(route('settings', 'quiz'), false);
    }

    public function test_changing_a_setting_saves_it_immediately(): void
    {
        Livewire::test(SettingsPage::class, ['section' => 'quiz'])
            ->assertSet('values.daily_quota', 8)
            ->set('values.shuffle_order', false)
            ->set('values.daily_quota', 12)
            ->set('values.default_mode', 'mc');

        $saved = app(Settings::class)->all('quiz');
        $this->assertFalse($saved['shuffle_order']);
        $this->assertSame(12, $saved['daily_quota']);
        $this->assertSame('mc', $saved['default_mode']);
    }

    public function test_a_value_the_field_refuses_is_not_saved(): void
    {
        Livewire::test(SettingsPage::class, ['section' => 'quiz'])
            ->set('values.daily_quota', 31)
            ->assertSet('values.daily_quota', 8)
            ->set('values.default_mode', 'nonsense')
            ->assertSet('values.default_mode', 'shuffle')
            ->set('values.made_up', 'x')
            ->assertSet('values.made_up', null);

        $this->assertDatabaseCount('settings', 0);
    }

    /** What a future system gets by declaring settings, with no code of its own. */
    public function test_an_app_inside_a_tool_gets_its_own_section_from_config_alone(): void
    {
        config(['tools.lab.settings' => ['apps' => ['stem-splitter' => [
            'name' => 'Stem Splitter',
            'fields' => ['cap' => ['type' => 'number', 'label' => 'Storage cap', 'default' => 8, 'min' => 1, 'max' => 20]],
        ]]]]);
        $this->app->forgetInstance(ToolRegistry::class);

        $this->get(route('settings', 'lab.stem-splitter'))->assertOk()->assertSee('Storage cap')->assertSee('Lab Vault');
        $this->get(route('lab.index'))->assertSee(route('settings', 'lab.stem-splitter'), false);

        Livewire::test(SettingsPage::class, ['section' => 'lab.stem-splitter'])->set('values.cap', 5);

        $this->assertSame(5, app(Settings::class)->get('lab.stem-splitter', 'cap'));
    }

    public function test_it_updates_the_account_name_and_email(): void
    {
        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('name', 'IC')
            ->set('email', 'new@example.test')
            ->call('save')
            ->assertSet('editing', false)
            ->assertHasNoErrors();

        $this->assertDatabaseHas('users', [
            'id' => $this->user->id,
            'name' => 'IC',
            'email' => 'new@example.test',
        ]);
    }

    public function test_a_blank_password_leaves_the_existing_one_untouched(): void
    {
        $original = $this->user->password;

        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('name', 'IC')
            ->set('password', '')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame($original, $this->user->fresh()->password);
    }

    public function test_a_supplied_password_is_hashed_before_saving(): void
    {
        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('password', 'a-brand-new-secret')
            ->call('save')
            ->assertSet('password', '')
            ->assertHasNoErrors();

        $stored = $this->user->fresh()->password;

        $this->assertNotSame('a-brand-new-secret', $stored);
        $this->assertTrue(Hash::check('a-brand-new-secret', $stored));
    }

    public function test_it_rejects_a_password_that_is_too_short(): void
    {
        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('password', 'short')
            ->call('save')
            ->assertHasErrors(['password']);
    }

    public function test_it_rejects_an_email_already_taken_by_another_account(): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('email', 'taken@example.test')
            ->call('save')
            ->assertHasErrors(['email']);
    }

    public function test_keeping_your_own_email_is_not_a_uniqueness_conflict(): void
    {
        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('name', 'IC')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_cancelling_discards_unsaved_edits(): void
    {
        Livewire::test(AccountPanel::class)
            ->call('startEdit')
            ->set('name', 'Discarded')
            ->call('cancelEdit')
            ->assertSet('name', 'Iverson Craig')
            ->assertSet('editing', false);

        $this->assertSame('Iverson Craig', $this->user->fresh()->name);
    }
}

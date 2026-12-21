<?php

namespace App\Platform\Livewire\Settings;

use App\Platform\Settings\Settings;
use App\Platform\Settings\SettingsRegistry;
use App\Platform\Settings\SettingsSection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * The one place for settings: a menu of sections and the open one beside it.
 * Sections come from SettingsRegistry, so a new tool or app shows up here by
 * declaring its settings in config/tools.php.
 */
#[Layout('layouts.app', ['title' => 'ICVault — Settings'])]
class SettingsPage extends Component
{
    #[Locked]
    public string $section = 'account';

    /** @var array<string, mixed> The open section's fields, by key. */
    public array $values = [];

    public function mount(?string $section = null): void
    {
        $this->section = $section ?? 'account';
        $this->load();
    }

    /** Saves a field the moment it changes — there is no separate "Save" step. */
    public function updatedValues(mixed $value, string $key): void
    {
        $field = $this->open()->fields[$key] ?? null;
        $value = $field?->normalise($value);

        if ($field?->accepts($value)) {
            app(Settings::class)->set($this->section, $key, $value);
            $this->dispatch('toast', message: '✓ Setting saved');
            // For a panel that shows something the setting decides.
            $this->dispatch('setting-saved');
        }

        // Whatever wasn't accepted goes back to what is saved.
        $this->load();
    }

    private function load(): void
    {
        $this->values = array_intersect_key(app(Settings::class)->all($this->section), $this->open()->fields);
    }

    private function open(): SettingsSection
    {
        return app(SettingsRegistry::class)->find($this->section) ?? abort(404);
    }

    public function render(SettingsRegistry $registry)
    {
        return view('platform.settings.settings-page', [
            'open' => $this->open(),
            'general' => $registry->general(),
            'tools' => $registry->tools(),
        ]);
    }
}

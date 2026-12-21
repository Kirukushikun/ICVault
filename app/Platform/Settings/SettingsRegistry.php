<?php

namespace App\Platform\Settings;

use App\Platform\Livewire\Settings\AccountPanel;
use App\Platform\Livewire\Settings\BackupPanel;
use App\Platform\Support\Tool;
use App\Platform\Support\ToolRegistry;

/**
 * Every section of the Settings page. The platform's own come first; the rest
 * are whatever the tools declare in config/tools.php.
 */
final readonly class SettingsRegistry
{
    public function __construct(private ToolRegistry $tools) {}

    /** @return array<string, SettingsSection> */
    public function general(): array
    {
        return [
            'account' => new SettingsSection('account', 'Account', 'Who you sign in as.', 'user', panel: AccountPanel::class),
            'backup' => new SettingsSection('backup', 'Backup & data', 'Save everything to one file, or bring it back.', 'archive', panel: BackupPanel::class),
        ];
    }

    /**
     * The enabled tools with something to set.
     *
     * @return array<string, Tool>
     */
    public function tools(): array
    {
        return $this->tools->enabled()->filter(fn (Tool $tool) => $tool->hasSettings())->all();
    }

    /** The section at that address, or null when there is nothing to show there. */
    public function find(string $key): ?SettingsSection
    {
        if ($section = $this->general()[$key] ?? null) {
            return $section;
        }

        foreach ($this->tools() as $tool) {
            foreach ($tool->settingsSections() as $section) {
                if ($section->key === $key) {
                    return $section;
                }
            }
        }

        return null;
    }
}

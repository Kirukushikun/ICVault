<?php

namespace App\Platform\Settings;

/**
 * One entry in the Settings page's side menu: fields the page draws itself, a
 * Livewire panel for anything a field can't express, or both.
 *
 * The key is the last part of its address (/settings/quiz) and the scope its
 * values are stored under. An app inside a tool is keyed "<tool>.<app>".
 */
final readonly class SettingsSection
{
    /**
     * @param  array<string, SettingField>  $fields
     * @param  class-string|null  $panel
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $description,
        public string $icon,
        public ?string $accent = null,
        public array $fields = [],
        public ?string $panel = null,
    ) {}

    /** @param array<string, mixed> $config */
    public static function fromConfig(string $key, array $config): self
    {
        $fields = $config['fields'] ?? [];

        return new self(
            key: $key,
            name: $config['name'],
            description: $config['description'] ?? '',
            icon: $config['icon'] ?? 'settings',
            accent: $config['accent'] ?? null,
            fields: array_combine(
                array_keys($fields),
                array_map(SettingField::fromConfig(...), array_keys($fields), $fields),
            ),
            panel: $config['panel'] ?? null,
        );
    }

    /** Whether opening it would show anything. */
    public function hasContent(): bool
    {
        return $this->fields !== [] || $this->panel !== null;
    }

    public function url(): string
    {
        return route('settings', $this->key);
    }

    public function iconComponent(): string
    {
        return 'lucide-'.$this->icon;
    }
}

<?php

namespace App\Platform\Support;

use App\Platform\Contracts\ProvidesToolSummary;
use App\Platform\Settings\SettingsSection;

/**
 * A single entry from config/tools.php. Tools are described as plain data so
 * the sidebar, the Hub, and anything else can render them without knowing
 * what any particular tool does.
 */
final readonly class Tool
{
    public function __construct(
        public string $key,
        public string $name,
        public string $tagline,
        public string $icon,
        public string $accent,
        public string $route,
        public string $routePattern,
        public string $status,
        public bool $enabled,
        public ?string $summaryProvider,
        /** @var array<int, NavItem> */
        public array $navItems,
        /** @var array<int, string> Tables to back up, parents before the tables that reference them. */
        public array $backupTables = [],
        /** @var array<string, array{disk: string, path: string}> Backed-up tables whose rows point at a stored file. */
        public array $backupFiles = [],
        /** @var class-string|null Rewrites backups made before this tool's tables changed. */
        public ?string $backupUpgrade = null,
        /** @var array<string, mixed> Declared fields, panel and apps; read through settingsSections(). */
        private array $settings = [],
    ) {}

    /** @param array<string, mixed> $config */
    public static function fromConfig(string $key, array $config): self
    {
        return new self(
            key: $key,
            name: $config['name'],
            tagline: $config['tagline'] ?? '',
            icon: $config['icon'] ?? 'square',
            accent: $config['accent'] ?? '#C3073F',
            route: $config['route'],
            routePattern: $config['route_pattern'] ?? $key.'.*',
            status: $config['status'] ?? 'active',
            enabled: $config['enabled'] ?? true,
            summaryProvider: $config['summary'] ?? null,
            navItems: array_map(
                fn (array $item) => NavItem::fromConfig($item),
                $config['nav'] ?? []
            ),
            backupTables: $config['backup']['tables'] ?? [],
            backupFiles: $config['backup']['files'] ?? [],
            backupUpgrade: $config['backup']['upgrade'] ?? null,
            settings: $config['settings'] ?? [],
        );
    }

    /** Whether this tool exposes inner pages worth showing in the sidebar. */
    public function hasNav(): bool
    {
        return $this->navItems !== [];
    }

    /**
     * Its sections on the Settings page: the tool's own, then one per app
     * inside it. Those with nothing to set are left out.
     *
     * @return array<int, SettingsSection>
     */
    public function settingsSections(): array
    {
        $look = ['name' => $this->name, 'icon' => $this->icon, 'accent' => $this->accent];
        $sections = [SettingsSection::fromConfig($this->key, $this->settings + $look)];

        foreach ($this->settings['apps'] ?? [] as $app => $config) {
            $sections[] = SettingsSection::fromConfig($this->key.'.'.$app, $config + $look);
        }

        return array_values(array_filter($sections, fn (SettingsSection $section) => $section->hasContent()));
    }

    public function hasSettings(): bool
    {
        return $this->settingsSections() !== [];
    }

    /** Where this tool's settings open, or null when it has none. */
    public function settingsUrl(): ?string
    {
        return ($this->settingsSections()[0] ?? null)?->url();
    }

    public function url(): string
    {
        return route($this->route);
    }

    /** Blade component name for this tool's icon, e.g. "lucide-flask-conical". */
    public function iconComponent(): string
    {
        return 'lucide-'.$this->icon;
    }

    public function isCurrent(): bool
    {
        return request()->routeIs($this->routePattern);
    }

    /** Live status line from the owning tool, or null when it provides none. */
    public function summary(): ?string
    {
        if ($this->summaryProvider === null) {
            return null;
        }

        $provider = app($this->summaryProvider);

        return $provider instanceof ProvidesToolSummary ? $provider->summary() : null;
    }

    /**
     * Inline custom properties so accent colours survive Tailwind's static
     * class scan — the palette lives in config, not in generated class names.
     */
    public function accentStyle(): string
    {
        return sprintf(
            '--accent: %1$s; --accent-bg: color-mix(in srgb, %1$s 14%%, transparent); --accent-border: color-mix(in srgb, %1$s 38%%, transparent); --accent-glow: color-mix(in srgb, %1$s 9%%, transparent);',
            $this->accent
        );
    }
}

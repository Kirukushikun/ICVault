<?php

namespace App\Platform\Settings;

use InvalidArgumentException;

/**
 * One setting, as declared under `settings.fields` in config/tools.php. The
 * Settings page draws the control from this, and the store takes the default
 * from it, so declaring a field is all it takes to add one.
 */
final readonly class SettingField
{
    /** @param array<string, string> $options */
    public function __construct(
        public string $key,
        public string $label,
        public string $help,
        public string $icon,
        public string $type,
        public bool|int|string $default,
        public array $options = [],
        public int $min = 0,
        public int $max = PHP_INT_MAX,
    ) {
        if (! in_array($type, ['toggle', 'number', 'choice'], true)) {
            throw new InvalidArgumentException("Setting [{$key}] has an unknown type [{$type}].");
        }

        if (! $this->accepts($default)) {
            throw new InvalidArgumentException("Setting [{$key}] has a default its own rules refuse.");
        }
    }

    /** @param array<string, mixed> $config */
    public static function fromConfig(string $key, array $config): self
    {
        return new self(
            key: $key,
            label: $config['label'],
            help: $config['help'] ?? '',
            icon: $config['icon'] ?? 'sliders-horizontal',
            type: $config['type'],
            default: $config['default'],
            options: $config['options'] ?? [],
            min: $config['min'] ?? 0,
            max: $config['max'] ?? PHP_INT_MAX,
        );
    }

    /** Turns what a form sends into the setting's own type; anything else comes back unchanged and is refused. */
    public function normalise(mixed $value): mixed
    {
        return match ($this->type) {
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $value,
            'number' => filter_var($value, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE) ?? $value,
            'choice' => $value,
        };
    }

    public function accepts(mixed $value): bool
    {
        return match ($this->type) {
            'toggle' => is_bool($value),
            'number' => is_int($value) && $value >= $this->min && $value <= $this->max,
            'choice' => is_string($value) && array_key_exists($value, $this->options),
        };
    }

    public function iconComponent(): string
    {
        return 'lucide-'.$this->icon;
    }
}

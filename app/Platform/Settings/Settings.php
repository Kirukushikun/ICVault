<?php

namespace App\Platform\Settings;

use App\Platform\Support\ToolRegistry;
use Illuminate\Support\Facades\DB;

/**
 * Reads and writes every saved setting, whichever tool it belongs to:
 *
 *     $settings->get('quiz', 'daily_quota');
 *
 * Only values that were changed are stored. The rest come from the defaults in
 * config/tools.php, and so does any stored value its field no longer accepts.
 */
final readonly class Settings
{
    public function __construct(private ToolRegistry $tools) {}

    /**
     * Everything in a section, defaults included.
     *
     * @return array<string, mixed>
     */
    public function all(string $scope): array
    {
        $fields = $this->fields($scope);
        $values = array_map(fn (SettingField $field) => $field->default, $fields);

        foreach (DB::table('settings')->where('scope', $scope)->pluck('value', 'key') as $key => $json) {
            $value = json_decode($json, true);

            // A key with no field is a tool's own bookkeeping, kept as it is.
            if (! isset($fields[$key]) || $fields[$key]->accepts($value)) {
                $values[$key] = $value;
            }
        }

        return $values;
    }

    public function get(string $scope, string $key): mixed
    {
        return $this->all($scope)[$key] ?? null;
    }

    public function set(string $scope, string $key, mixed $value): void
    {
        DB::table('settings')->upsert(
            [['scope' => $scope, 'key' => $key, 'value' => json_encode($value), 'created_at' => now(), 'updated_at' => now()]],
            ['scope', 'key'],
            ['value', 'updated_at'],
        );
    }

    /** @return array<string, SettingField> */
    private function fields(string $scope): array
    {
        $sections = $this->tools->find(explode('.', $scope)[0])?->settingsSections() ?? [];

        foreach ($sections as $section) {
            if ($section->key === $scope) {
                return $section->fields;
            }
        }

        return [];
    }
}

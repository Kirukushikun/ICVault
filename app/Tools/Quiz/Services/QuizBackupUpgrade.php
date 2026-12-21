<?php

namespace App\Tools\Quiz\Services;

use App\Platform\Contracts\UpgradesBackup;
use Illuminate\Support\Facades\DB;

/**
 * Backups made before the shared `settings` table kept the quiz preferences in
 * a one-row table of their own.
 */
final class QuizBackupUpgrade implements UpgradesBackup
{
    public function upgrade(array $tables): array
    {
        $old = $tables['quiz_preferences'][0] ?? null;
        unset($tables['quiz_preferences']);

        if (! is_array($old) || isset($tables['settings'])) {
            return $tables;
        }

        // That backup knows nothing of other tools' settings, so they stay as they are.
        $rows = DB::table('settings')->where('scope', '!=', 'quiz')->get()->map(fn ($row) => (array) $row)->all();
        $id = max([0, ...array_column($rows, 'id')]);

        $values = [
            'default_mode' => (string) ($old['default_mode'] ?? 'shuffle'),
            'daily_quota' => (int) ($old['daily_quota'] ?? 8),
            'auto_reveal' => (bool) ($old['auto_reveal'] ?? true),
            'shuffle_order' => (bool) ($old['shuffle_order'] ?? true),
            'show_difficulty' => (bool) ($old['show_difficulty'] ?? true),
            'timed_mode' => (bool) ($old['timed_mode'] ?? false),
            'streak_broken_at' => $old['streak_broken_at'] ?? null,
        ];

        foreach ($values as $key => $value) {
            $rows[] = [
                'id' => ++$id, 'scope' => 'quiz', 'key' => $key, 'value' => json_encode($value),
                'created_at' => $old['created_at'] ?? null, 'updated_at' => $old['updated_at'] ?? null,
            ];
        }

        return ['settings' => $rows] + $tables;
    }
}

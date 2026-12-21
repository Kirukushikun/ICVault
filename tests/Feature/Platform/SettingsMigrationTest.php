<?php

namespace Tests\Feature\Platform;

use App\Platform\Settings\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SettingsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_quiz_preferences_survive_the_move_in_both_directions(): void
    {
        $migration = require database_path('migrations/2026_12_21_090000_create_settings_table.php');

        $migration->down();
        $this->assertFalse(Schema::hasTable('settings'));

        DB::table('quiz_preferences')->insert([
            'default_mode' => 'fill', 'daily_quota' => 14, 'auto_reveal' => false, 'timed_mode' => true,
            'streak_broken_at' => '2026-12-01 08:00:00', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $migration->up();
        $this->assertFalse(Schema::hasTable('quiz_preferences'));

        $quiz = app(Settings::class)->all('quiz');
        $this->assertSame('fill', $quiz['default_mode']);
        $this->assertSame(14, $quiz['daily_quota']);
        $this->assertFalse($quiz['auto_reveal']);
        $this->assertTrue($quiz['timed_mode']);
        $this->assertSame('2026-12-01 08:00:00', $quiz['streak_broken_at']);

        $migration->down();
        $this->assertSame(14, (int) DB::table('quiz_preferences')->value('daily_quota'));

        $migration->up();
    }
}

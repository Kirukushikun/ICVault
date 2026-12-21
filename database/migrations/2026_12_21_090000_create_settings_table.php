<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One table for every tool's settings. The quiz preferences move into it; the
 * three notification switches are dropped, since nothing ever sent anything.
 */
return new class extends Migration
{
    private const TOGGLES = ['auto_reveal', 'shuffle_order', 'show_difficulty', 'timed_mode'];

    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 100);
            $table->string('key', 100);
            $table->json('value');
            $table->timestamps();
            $table->unique(['scope', 'key']);
        });

        if ($old = DB::table('quiz_preferences')->orderBy('id')->first()) {
            $values = [
                'default_mode' => $old->default_mode,
                'daily_quota' => (int) $old->daily_quota,
                'streak_broken_at' => $old->streak_broken_at,
            ];

            foreach (self::TOGGLES as $key) {
                $values[$key] = (bool) $old->{$key};
            }

            foreach ($values as $key => $value) {
                DB::table('settings')->insert([
                    'scope' => 'quiz', 'key' => $key, 'value' => json_encode($value),
                    'created_at' => $old->created_at, 'updated_at' => $old->updated_at,
                ]);
            }
        }

        Schema::drop('quiz_preferences');
    }

    public function down(): void
    {
        Schema::create('quiz_preferences', function (Blueprint $table) {
            $table->id();
            $table->string('default_mode')->default('shuffle');
            $table->unsignedInteger('daily_quota')->default(8);
            $table->boolean('auto_reveal')->default(true);
            $table->boolean('shuffle_order')->default(true);
            $table->boolean('show_difficulty')->default(true);
            $table->boolean('timed_mode')->default(false);
            $table->boolean('streak_reminder')->default(true);
            $table->boolean('weekly_summary')->default(true);
            $table->boolean('new_questions_notif')->default(false);
            $table->timestamp('streak_broken_at')->nullable();
            $table->timestamps();
        });

        $values = DB::table('settings')->where('scope', 'quiz')->pluck('value', 'key')
            ->map(fn ($json) => json_decode($json, true))
            ->only(['default_mode', 'daily_quota', 'streak_broken_at', ...self::TOGGLES]);

        if ($values->isNotEmpty()) {
            DB::table('quiz_preferences')->insert($values->all() + ['created_at' => now(), 'updated_at' => now()]);
        }

        Schema::drop('settings');
    }
};

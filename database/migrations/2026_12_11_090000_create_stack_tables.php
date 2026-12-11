<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stack_layers', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('position')->default(0);
            $table->string('name');
            $table->string('zone', 20);
            $table->string('icon', 20);
            $table->string('accent', 7);
            $table->string('status', 20)->default('stable');
            $table->string('tech')->nullable();
            $table->string('version')->nullable();
            $table->json('tags')->nullable();
            $table->timestamps();
        });

        Schema::create('stack_playbooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stack_layer_id')->constrained()->cascadeOnDelete();
            $table->string('filename', 120);
            $table->mediumText('content');
            $table->timestamps();

            $table->unique(['stack_layer_id', 'filename']);
        });

        // Starter layers live here rather than in a seeder so a deployed copy
        // gets them from `migrate` alone: `db:seed` also resets the IDP Tracker.
        $layers = [
            ['Planning', 'plan', 'planning', '#ec5c86'],
            ['Frontend', 'client', 'frontend', '#e5487f'],
            ['Styling', 'client', 'styling', '#e07a2f'],
            ['State & data', 'client', 'state', '#b98900'],
            ['Backend', 'server', 'backend', '#2f9e5a'],
            ['Database', 'server', 'database', '#1f8fc4'],
            ['Testing', 'server', 'testing', '#7a5cf0'],
            ['CI/CD', 'delivery', 'cicd', '#5865c9'],
            ['Containers & VMs', 'infra', 'containers', '#0b7a75'],
            ['Observability', 'infra', 'observability', '#8c959f'],
        ];

        foreach ($layers as $position => [$name, $zone, $icon, $accent]) {
            DB::table('stack_layers')->insert([
                'position' => $position,
                'name' => $name,
                'zone' => $zone,
                'icon' => $icon,
                'accent' => $accent,
                'status' => 'stable',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stack_playbooks');
        Schema::dropIfExists('stack_layers');
    }
};

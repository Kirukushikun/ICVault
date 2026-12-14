<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Existing playbooks all start at 0, so they keep the order they were added in.
    public function up(): void
    {
        Schema::table('stack_playbooks', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0)->after('stack_layer_id');
        });
    }

    public function down(): void
    {
        Schema::table('stack_playbooks', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};

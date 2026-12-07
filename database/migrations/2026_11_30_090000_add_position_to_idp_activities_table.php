<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('idp_activities', function (Blueprint $table) {
            $table->unsignedSmallInteger('position')->default(0)->after('id');
        });

        // Existing rows keep their current on-screen order, which was by id.
        DB::table('idp_activities')->update(['position' => DB::raw('id')]);
    }

    public function down(): void
    {
        Schema::table('idp_activities', function (Blueprint $table) {
            $table->dropColumn('position');
        });
    }
};

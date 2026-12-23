<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stem_split_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Also the id the finished song is saved under, so the asking device knows it.
            $table->uuid('uuid')->unique();
            $table->string('url', 500);
            $table->string('title')->nullable();
            // waiting, splitting, done or failed.
            $table->string('status', 12)->default('waiting');
            $table->unsignedTinyInteger('progress')->default(0);
            $table->string('error', 300)->nullable();
            $table->timestamps();
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stem_split_requests');
    }
};

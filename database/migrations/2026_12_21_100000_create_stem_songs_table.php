<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stem_songs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // The id the page gave the song, which it keeps on every device.
            $table->uuid('uuid');
            $table->string('title');
            $table->string('artist')->default('');
            $table->string('source')->nullable();
            $table->float('seconds')->default(0);
            // The song's chords, beats, lyrics and edits, exactly as the page sent them.
            $table->longText('meta');
            $table->unsignedInteger('version')->default(1);
            $table->unsignedBigInteger('bytes');
            // Set once all of the audio has arrived.
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'uuid']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stem_songs');
    }
};

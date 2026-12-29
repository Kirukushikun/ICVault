<?php

namespace App\Tools\Lab\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** A split song saved from the Stem Splitter page. Its tracks are one file, see StemSongStore. */
#[Fillable(['user_id', 'uuid', 'title', 'artist', 'source', 'seconds', 'meta', 'version', 'bytes', 'ready_at'])]
class StemSong extends Model
{
    protected $attributes = ['version' => 1];

    protected function casts(): array
    {
        return ['seconds' => 'float', 'version' => 'integer', 'bytes' => 'integer', 'ready_at' => 'datetime'];
    }

    /** Where its audio is, on the private disk. */
    public function path(): string
    {
        return "stem-songs/{$this->user_id}/{$this->uuid}.stems";
    }

    /** Where the rhythm part added to it is, if one was: a clip of the owner's own, kept apart from the split audio. */
    public function rhythmPath(): string
    {
        return "stem-songs/{$this->user_id}/{$this->uuid}.rhythm";
    }

    /** The separate clips the rhythm part is mixed from, kept so they can be moved or removed later. */
    public function clipsPath(): string
    {
        return "stem-songs/{$this->user_id}/{$this->uuid}.clips";
    }
}

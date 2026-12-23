<?php

namespace App\Tools\Lab\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A YouTube link sent from a phone or tablet for the owner's computer to split. The
 * computer, with the Stem Splitter open as a splitting station, picks it up, splits it
 * and saves the song under this request's uuid.
 */
#[Fillable(['user_id', 'uuid', 'url', 'title', 'status', 'progress', 'error'])]
class StemSplitRequest extends Model
{
    public const WAITING = 'waiting';

    public const SPLITTING = 'splitting';

    public const DONE = 'done';

    public const FAILED = 'failed';

    protected $attributes = ['status' => self::WAITING, 'progress' => 0];

    protected function casts(): array
    {
        return ['progress' => 'integer'];
    }

    /** How the page sees it. */
    public function toPage(): array
    {
        return [
            'id' => $this->uuid, 'url' => $this->url, 'title' => $this->title, 'status' => $this->status,
            'progress' => $this->progress, 'error' => $this->error, 'added' => $this->created_at->getTimestampMs(),
        ];
    }
}

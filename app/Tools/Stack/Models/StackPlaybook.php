<?php

namespace App\Tools\Stack\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[Fillable(['position', 'filename', 'content'])]
class StackPlaybook extends Model
{
    public function layer(): BelongsTo
    {
        return $this->belongsTo(StackLayer::class, 'stack_layer_id');
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'filename' => $this->filename,
            'content' => $this->content,
            'html' => $this->html(),
            'updated' => $this->updated_at->toIso8601String(),
        ];
    }

    /** Raw HTML in a playbook is shown as text, never executed. */
    public function html(): string
    {
        return Str::markdown($this->content, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ]);
    }
}

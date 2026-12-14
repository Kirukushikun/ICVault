<?php

namespace App\Tools\Stack\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['position', 'name', 'zone', 'icon', 'accent', 'status', 'tech', 'version', 'tags'])]
class StackLayer extends Model
{
    /** Depth bands on the chart, surface first. */
    public const ZONES = ['plan', 'client', 'server', 'delivery', 'infra'];

    /** "Empty" isn't stored: the page shows it for any layer with no playbooks. */
    public const STATUSES = ['stable', 'upgrading'];

    /** Every icon, each a drawing in tools/stack/art, and what its stage is about. */
    public const ABOUT = [
        'planning' => 'What to build and why: the idea, the scope and the order of work.',
        'frontend' => 'What people see and click: pages, components and how they respond.',
        'styling' => 'How it looks and feels: colour, type, spacing and motion.',
        'state' => 'What the page remembers, and how changes reach every part of it.',
        'backend' => 'The rules behind every action: requests, checks and the work they set off.',
        'database' => 'Where everything is kept: tables, relations and the queries that read them.',
        'testing' => 'How you know it works, and still works after the next change.',
        'cicd' => 'How code gets from a commit to the live site.',
        'containers' => 'What the app runs on: machines, images and the setup around them.',
        'observability' => 'How you find out what is happening, and when something breaks.',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'tags' => 'array',
        ];
    }

    /** The layers on the journey, in order. */
    public static function stages(): Builder
    {
        return static::orderBy('position')->orderBy('id');
    }

    public function about(): string
    {
        return self::ABOUT[$this->icon];
    }

    /**
     * The technologies field as separate badges.
     *
     * @return list<string>
     */
    public function technologies(): array
    {
        return array_values(array_unique(array_filter(array_map('trim', preg_split('/[,·]/u', $this->tech ?? '')))));
    }

    public function playbooks(): HasMany
    {
        return $this->hasMany(StackPlaybook::class)->orderBy('position')->orderBy('id');
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'zone' => $this->zone,
            'icon' => $this->icon,
            'accent' => $this->accent,
            'status' => $this->status,
            'tech' => $this->tech ?? '',
            'version' => $this->version ?? '',
            'tags' => $this->tags ?? [],
            'playbooks' => $this->playbooks->map->payload()->values(),
        ];
    }
}

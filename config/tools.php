<?php

use App\Tools\Lab\LabTool;
use App\Tools\Quiz\QuizTool;
use App\Tools\Stack\StackTool;
use App\Tools\Visualizer\VisualizerTool;

/*
|--------------------------------------------------------------------------
| Installed Tools
|--------------------------------------------------------------------------
|
| ICVault is a personal platform: the shell in app/Platform stays fixed and
| each capability lives in its own app/Tools/<Name> folder. This file is the
| seam between them — the sidebar and the Hub render whatever is listed here.
|
| To add a tool:
|   1. Create app/Tools/<Name>/ with its own Livewire, Models, Services.
|   2. Register its routes under a matching prefix in routes/web.php.
|   3. Add an entry below.
|
| Nothing else needs to change. Keep this file pure data so `config:cache`
| keeps working — live numbers come from the `summary` provider class.
|
| A tool with data of its own lists it under `backup` so Settings can save and
| restore it: `tables` parent-first (a table comes after the ones its foreign
| keys point to), and `files` for any table whose rows point at a file on a
| disk, naming the disk and path columns.
|
*/

return [

    'quiz' => [
        'name' => 'Quiz Vault',
        'tagline' => 'Spaced-recall drills across your knowledge pool — multiple choice, fill-in, write-the-code.',
        'icon' => 'brain-circuit',
        'accent' => '#C3073F',
        'route' => 'quiz.dashboard',
        'route_pattern' => 'quiz.*',
        'settings_route' => 'quiz.settings',
        'status' => 'active',
        'enabled' => true,
        'summary' => QuizTool::class,

        'backup' => [
            'tables' => [
                'categories', 'quiz_preferences', 'quiz_sessions', 'import_batches',
                'questions', 'attempts', 'tips',
            ],
        ],

        // Inner pages, shown nested in the sidebar while this tool is open.
        'nav' => [
            ['label' => 'Dashboard', 'route' => 'quiz.dashboard', 'icon' => 'gauge'],
            ['label' => 'Quiz Session', 'route' => 'quiz.session', 'icon' => 'zap'],
            ['label' => 'Import & Logs', 'route' => 'quiz.import', 'icon' => 'upload'],
            ['label' => 'Library', 'route' => 'quiz.library', 'icon' => 'library'],
            ['label' => 'Quiz Settings', 'route' => 'quiz.settings', 'icon' => 'sliders-horizontal'],
        ],
    ],

    'visualizer' => [
        'name' => 'Concept Vault',
        'tagline' => 'Interactive, step-by-step walkthroughs of a topic — built as hand-authored field guides.',
        'icon' => 'route',
        'accent' => '#2E9CCA',
        'route' => 'visualizer.index',
        'route_pattern' => 'visualizer.*',
        'status' => 'active',
        'enabled' => true,
        'summary' => VisualizerTool::class,
    ],

    'stack' => [
        'name' => 'Stack Vault',
        'tagline' => 'Your tech stack from first plan to server — each stage holding its own Markdown playbooks.',
        'icon' => 'layers',
        'accent' => '#14A38B',
        'route' => 'stack.index',
        'route_pattern' => 'stack.*',
        'status' => 'active',
        'enabled' => true,
        'summary' => StackTool::class,

        'backup' => [
            'tables' => ['stack_layers', 'stack_playbooks'],
        ],
    ],

    'lab' => [
        'name' => 'Lab Vault',
        'tagline' => 'Loose mini-systems parked here — static pages and localStorage prototypes, some destined for a real backing store.',
        'icon' => 'flask-conical',
        'accent' => '#7C5CFC',
        'route' => 'lab.index',
        'route_pattern' => 'lab.*',
        'status' => 'active',
        'enabled' => true,
        'summary' => LabTool::class,

        'backup' => [
            'tables' => [
                'idp_activities', 'idp_sources', 'idp_attachments', 'idp_reviews', 'idp_snapshots',
            ],
            'files' => [
                'idp_attachments' => ['disk' => 'disk', 'path' => 'path'],
            ],
        ],
    ],

];

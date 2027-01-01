<?php

use App\Tools\Lab\LabTool;
use App\Tools\Lab\Livewire\StemStorage;
use App\Tools\Quiz\Livewire\QuizDangerZone;
use App\Tools\Quiz\QuizTool;
use App\Tools\Quiz\Services\QuizBackupUpgrade;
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
| disk, naming the disk and path columns. Stem Splitter's saved songs are left
| out on purpose: the backup is built in memory, and they are gigabytes of audio.
|
| A tool with something to set lists it under `settings`, and it gets a section
| on the Settings page:
|   fields  The page draws these and saves each change at once. `type` is
|           toggle, number (min, max) or choice (options). Read a value with
|           app(Settings::class)->get('<tool>', '<field>').
|   panel   A Livewire component shown under the fields, for anything else.
|   apps    Apps inside the tool, each with its own name, fields and panel.
|           Their values are read under '<tool>.<app>'.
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
        'status' => 'active',
        'enabled' => true,
        'summary' => QuizTool::class,

        'backup' => [
            'tables' => [
                'categories', 'quiz_sessions', 'import_batches',
                'questions', 'attempts', 'tips',
            ],
            'upgrade' => QuizBackupUpgrade::class,
        ],

        'settings' => [
            'description' => 'How your drills run. Changes save as you make them.',
            'fields' => [
                'default_mode' => [
                    'type' => 'choice',
                    'label' => 'Default Mode',
                    'help' => 'Which mode is preselected when you open a session',
                    'icon' => 'arrow-left-right',
                    'options' => ['shuffle' => 'Shuffle', 'mc' => 'Multiple Choice', 'fill' => 'Fill in the Blank', 'code' => 'Write the Code'],
                    'default' => 'shuffle',
                ],
                'daily_quota' => [
                    'type' => 'number',
                    'label' => 'Daily Quota',
                    'help' => "Number of questions to complete each day — applies from tomorrow's session onward",
                    'icon' => 'clipboard-list',
                    'min' => 1,
                    'max' => 30,
                    'default' => 8,
                ],
                'auto_reveal' => [
                    'type' => 'toggle',
                    'label' => 'Auto-reveal Answers',
                    'help' => 'Show the correct answer immediately on submit, instead of requiring a separate "Reveal" step',
                    'icon' => 'lightbulb',
                    'default' => true,
                ],
                'shuffle_order' => [
                    'type' => 'toggle',
                    'label' => 'Shuffle Question Order',
                    'help' => 'Randomize the sequence instead of serving oldest-first',
                    'icon' => 'dices',
                    'default' => true,
                ],
                'show_difficulty' => [
                    'type' => 'toggle',
                    'label' => 'Show Difficulty Badge',
                    'help' => 'Display Easy / Medium / Hard label on each question',
                    'icon' => 'tag',
                    'default' => true,
                ],
                'timed_mode' => [
                    'type' => 'toggle',
                    'label' => 'Timed Mode',
                    'help' => 'Each question has a 60-second countdown that auto-submits when it runs out',
                    'icon' => 'timer',
                    'default' => false,
                ],
            ],
            'panel' => QuizDangerZone::class,
        ],

        // Inner pages, shown nested in the sidebar while this tool is open.
        'nav' => [
            ['label' => 'Dashboard', 'route' => 'quiz.dashboard', 'icon' => 'gauge'],
            ['label' => 'Quiz Session', 'route' => 'quiz.session', 'icon' => 'zap'],
            ['label' => 'Import & Logs', 'route' => 'quiz.import', 'icon' => 'upload'],
            ['label' => 'Library', 'route' => 'quiz.library', 'icon' => 'library'],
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

        // Keyed by project slug, see ProjectLibrary.
        'settings' => [
            'apps' => [
                'stem-splitter' => [
                    'name' => 'Stem Splitter',
                    'description' => 'Songs you save to the server, to open on any device.',
                    'icon' => 'audio-lines',
                    'accent' => '#EC5C86',
                    'fields' => [
                        'cap_gb' => [
                            'type' => 'number',
                            'label' => 'Storage cap (GB)',
                            'help' => 'The most all saved songs may take together, about 25 songs per GB. Lowering it removes nothing.',
                            'icon' => 'hard-drive',
                            'min' => 1,
                            'max' => 100,
                            'default' => 8,
                        ],
                        'auto_save' => [
                            'type' => 'toggle',
                            'label' => 'Save new splits to the server',
                            'help' => 'Every song you split goes to the server by itself, ready to open on any device. Off, it stays in that browser until you choose Save to server in its menu.',
                            'icon' => 'cloud-upload',
                            'default' => false,
                        ],
                    ],
                    'panel' => StemStorage::class,
                ],
            ],
        ],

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

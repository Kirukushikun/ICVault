<?php

namespace App\Tools\Lab;

/**
 * Lab projects are one-off mini-systems that don't warrant their own
 * app/Tools module yet — static pages or localStorage-backed CRUD, parked
 * here until (if ever) one earns real persistence and graduates out.
 *
 * To add a project:
 *   1. Create resources/views/tools/lab/projects/<slug>.blade.php
 *   2. Add an entry below keyed by that slug.
 *
 * A finished standalone page (one self-contained index.html) needs no Blade
 * view of its own: put it at resources/lab/<slug>/index.html and mark the
 * entry `'frame' => true`. It is then shown in a frame, served behind the
 * login, so its own styles and scripts can't touch the platform header.
 *
 * `'isolated' => true` lets the page use every processor core (it needs
 * SharedArrayBuffer), which only works when the page is opened on its own:
 * a page inside ICVault's frame inherits the platform's ordinary context.
 *
 * `'standalone' => true` skips the frame altogether: Lab Vault links straight
 * to the page, which then fills the window and brings its own way back.
 *
 * `storage` says what backs a project right now: 'localStorage' for a
 * browser-only prototype, 'database' once it has been wired to real Eloquent
 * models. Flipping that value doesn't touch this class or the route — the
 * Blade view just starts calling the server instead of window.localStorage,
 * which is the seam this registry exists to keep clean.
 */
final class ProjectLibrary
{
    /** @var array<string, array<string, string|int|bool>> */
    private const PROJECTS = [
        'idp-tracker' => [
            'title' => 'IDP Tracker',
            'subtitle' => 'Individual Development Plan',
            'eyebrow' => 'Lab 01',
            'blurb' => 'Dashboard, 70-20-10 learning mix, progress-over-time chart, and a quarterly review log against a Dec 2026 deadline — attachments live on the server, not in the browser.',
            'accent' => '#C3073F',
            'storage' => 'database',
        ],
        'card-forge' => [
            'title' => 'CardForge',
            'subtitle' => 'Flashcard Studio',
            'eyebrow' => 'Lab 02',
            'blurb' => 'Build flashcard decks by project, import them or generate them with AI, then study with streaks — everything stays in this browser.',
            'accent' => '#F97316',
            'storage' => 'localStorage',
            'frame' => true,
        ],
        'clip-forge' => [
            'title' => 'ClipForge',
            'subtitle' => 'Video Clipper',
            'eyebrow' => 'Lab 03',
            'blurb' => 'Drop in a video, drag the start and end on a waveform timeline and export just that clip — nothing is uploaded anywhere.',
            'accent' => '#34D399',
            'storage' => 'localStorage',
            'frame' => true,
        ],
        'lift-lens' => [
            'title' => 'LiftLens',
            'subtitle' => 'Background Remover',
            'eyebrow' => 'Lab 04',
            'blurb' => 'Click the background to lift it out, then crop, round the corners and download a PNG or ICO — all processed locally.',
            'accent' => '#06B6D4',
            'storage' => 'localStorage',
            'frame' => true,
        ],
        'thumb-kit' => [
            'title' => 'ThumbKit',
            'subtitle' => 'Thumbnail Layouts',
            'eyebrow' => 'Lab 05',
            'blurb' => 'A collection of ready-made thumbnail layouts, from stacked showcases to phone mockups — pick one and make it yours.',
            'accent' => '#818CF8',
            'storage' => 'localStorage',
            'frame' => true,
        ],
        'stem-splitter' => [
            'title' => 'Stem Splitter',
            'subtitle' => 'Test build',
            'eyebrow' => 'Lab 06',
            'blurb' => 'Split a song into vocals, drums, bass, guitar, piano and the rest with an AI model that runs on this computer — nothing is uploaded.',
            'accent' => '#EC5C86',
            'storage' => 'localStorage',
            'frame' => true,
            'isolated' => true,
            'standalone' => true,
        ],
    ];

    /** @return array<string, array<string, string|int|bool>> */
    public function all(): array
    {
        return self::PROJECTS;
    }

    public function count(): int
    {
        return count(self::PROJECTS);
    }

    public function exists(string $slug): bool
    {
        return array_key_exists($slug, self::PROJECTS);
    }

    /** @return array<string, string|int|bool>|null */
    public function find(string $slug): ?array
    {
        return self::PROJECTS[$slug] ?? null;
    }

    /** Blade view backing a project slug. */
    public function view(string $slug): string
    {
        return $this->isFramed($slug) ? 'tools.lab.frame' : 'tools.lab.projects.'.$slug;
    }

    /** Whether the project is a standalone page shown in a frame. */
    public function isFramed(string $slug): bool
    {
        return (self::PROJECTS[$slug]['frame'] ?? false) === true;
    }

    /** Whether the framed page asks the browser for cross-origin isolation. */
    public function isIsolated(string $slug): bool
    {
        return $this->isFramed($slug) && (self::PROJECTS[$slug]['isolated'] ?? false) === true;
    }

    /** Whether the project opens as a page of its own rather than inside the frame. */
    public function isStandalone(string $slug): bool
    {
        return $this->isFramed($slug) && (self::PROJECTS[$slug]['standalone'] ?? false) === true;
    }

    /** Where Lab Vault's card for a project leads. */
    public function url(string $slug): string
    {
        return route($this->isStandalone($slug) ? 'lab.frame' : 'lab.project', $slug);
    }

    /** The standalone page of a framed project, or null for any other slug. */
    public function framePath(string $slug): ?string
    {
        return $this->isFramed($slug) ? resource_path('lab/'.$slug.'/index.html') : null;
    }
}

<?php

namespace App\Tools\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Tools\Lab\ProjectLibrary;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Serves a standalone project's own HTML to the frame on its project page.
 * The files live outside public/ so they're only reachable when logged in.
 *
 * Sent as a file rather than a rendered response on purpose: Livewire adds
 * its own styles and scripts to any HTML response it sees, which would change
 * the page, and even text inside the page's own scripts.
 */
class ProjectFrameController extends Controller
{
    public function __invoke(string $project, ProjectLibrary $projects): BinaryFileResponse
    {
        $path = $projects->framePath($project);

        abort_unless($path !== null && is_file($path), 404);

        $headers = [
            'Content-Type' => 'text/html; charset=utf-8',
            // Only ICVault's own pages may frame it.
            'X-Frame-Options' => 'SAMEORIGIN',
        ];

        // Lets the page share memory between threads. "credentialless" still
        // allows its libraries and models to load from public CDNs.
        if ($projects->isIsolated($project)) {
            $headers['Cross-Origin-Opener-Policy'] = 'same-origin';
            $headers['Cross-Origin-Embedder-Policy'] = 'credentialless';
        }

        return response()->file($path, $headers);
    }
}

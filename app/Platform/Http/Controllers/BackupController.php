<?php

namespace App\Platform\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Platform\Backup\BackupException;
use App\Platform\Backup\BackupService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BackupController extends Controller
{
    public function __construct(private readonly BackupService $backups) {}

    public function export(): BinaryFileResponse|RedirectResponse
    {
        try {
            $path = $this->backups->export();
        } catch (BackupException $e) {
            return to_route('settings', 'backup')->with('backup', ['error' => $e->getMessage()]);
        }

        return response()
            ->download($path, 'icvault-backup-'.now()->format('Y-m-d-Hi').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['backup' => ['required', 'file', 'extensions:zip']], [
            'backup.required' => 'Choose a backup file first.',
            'backup.file' => 'The backup file did not upload. It may be larger than this server accepts.',
            'backup.extensions' => 'A backup is a .zip file.',
        ]);

        try {
            $done = $this->backups->restore($request->file('backup')->getRealPath());
        } catch (BackupException $e) {
            return to_route('settings', 'backup')->with('backup', ['error' => $e->getMessage()]);
        }

        return to_route('settings', 'backup')->with('backup', ['restored' => $done]);
    }
}

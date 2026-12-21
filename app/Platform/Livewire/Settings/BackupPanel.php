<?php

namespace App\Platform\Livewire\Settings;

use App\Platform\Backup\BackupService;
use Livewire\Component;

/** One zip of every tool's data, and the way back in. */
class BackupPanel extends Component
{
    public function render(BackupService $backups)
    {
        return view('platform.settings.backup-panel', ['backupTools' => $backups->tools()]);
    }
}

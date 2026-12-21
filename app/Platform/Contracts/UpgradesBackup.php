<?php

namespace App\Platform\Contracts;

/**
 * Lets a tool keep reading backups made before its tables changed. Named under
 * `backup.upgrade` in config/tools.php; runs before a backup is checked.
 */
interface UpgradesBackup
{
    /**
     * @param  array<string, mixed>  $tables  Rows by table name, exactly as the backup has them.
     * @return array<string, mixed>
     */
    public function upgrade(array $tables): array;
}

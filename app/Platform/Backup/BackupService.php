<?php

namespace App\Platform\Backup;

use App\Platform\Support\Tool;
use App\Platform\Support\ToolRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;
use ZipArchive;

/**
 * Saves every tool's data into one .zip and puts it back.
 *
 * The zip holds `data.json` (every row of every table the tools list under
 * `backup` in config/tools.php) and `files/<table>/<id>` for each stored file
 * those rows point at. The platform's own settings go with them. Rows are copied as they are, ids included, so the
 * relations between them survive a round trip.
 *
 * The account (users, sessions) is left out on purpose: restoring a backup
 * must never change who can log in.
 *
 * A restore replaces what's there. Before touching anything it writes a copy
 * of the current data to storage/app/private/backups, so a wrong file can be
 * undone by restoring that copy.
 */
final class BackupService
{
    public const FORMAT = 1;

    private const DATA = 'data.json';

    /** Tables that belong to the platform rather than to one tool. */
    private const PLATFORM_TABLES = ['settings'];

    public function __construct(private readonly ToolRegistry $registry) {}

    /** Writes the backup to a temporary file and returns its path. The caller deletes it. */
    public function export(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'icvault-backup-');
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new BackupException('The backup file could not be created.');
        }

        $tables = [];
        $files = 0;
        $missing = [];

        foreach ($this->plan() as $table => $file) {
            $rows = DB::table($table)->orderBy('id')->get()->map(fn ($row) => (array) $row)->all();
            $tables[$table] = $rows;

            if ($file === null) {
                continue;
            }

            foreach ($rows as $row) {
                $disk = Storage::disk($row[$file['disk']]);

                if (! $disk->exists($row[$file['path']])) {
                    $missing[] = $table.'/'.$row['id'];

                    continue;
                }

                $zip->addFromString("files/{$table}/{$row['id']}", $disk->get($row[$file['path']]));
                $files++;
            }
        }

        $zip->addFromString(self::DATA, json_encode([
            'app' => 'ICVault',
            'format' => self::FORMAT,
            'created_at' => now()->toIso8601String(),
            'files' => $files,
            'missing_files' => $missing,
            'tables' => $tables,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));

        $zip->close();

        return $path;
    }

    /**
     * Replaces the tools' data with the backup's.
     *
     * Tables the backup doesn't have (it predates that tool) are left alone.
     *
     * @return array{rows: int, files: int, safety_copy: string}
     */
    public function restore(string $path): array
    {
        [$zip, $backup] = $this->open($path);
        $plan = $this->plan();
        $restoring = array_intersect_key($plan, $backup['tables']);

        $safety = $this->keepCurrent();

        // New files first: if the database step fails, the only harm is a few unreferenced files, which are removed again.
        $before = $this->storedFiles($restoring);
        $written = [];
        $files = 0;

        try {
            foreach ($restoring as $table => $file) {
                if ($file === null) {
                    continue;
                }

                foreach ($backup['tables'][$table] as $row) {
                    $contents = $zip->getFromName("files/{$table}/{$row['id']}");

                    if ($contents === false) {
                        continue;
                    }

                    $disk = Storage::disk($row[$file['disk']]);

                    if (! $disk->exists($row[$file['path']])) {
                        $written[] = [$row[$file['disk']], $row[$file['path']]];
                    }

                    $disk->put($row[$file['path']], $contents);
                    $files++;
                }
            }

            DB::transaction(function () use ($restoring, $backup) {
                foreach (array_reverse(array_keys($restoring)) as $table) {
                    DB::table($table)->delete();
                }

                foreach (array_keys($restoring) as $table) {
                    $columns = count($backup['tables'][$table][0] ?? []) ?: 1;

                    // SQLite allows 999 bound values in one statement.
                    foreach (array_chunk($backup['tables'][$table], max(1, intdiv(900, $columns))) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        } catch (Throwable $e) {
            foreach ($written as [$disk, $file]) {
                Storage::disk($disk)->delete($file);
            }

            throw new BackupException('The restore failed and nothing was changed: '.$e->getMessage(), previous: $e);
        } finally {
            $zip->close();
        }

        // Files the old rows pointed at that the restored rows no longer do.
        $kept = $this->storedFiles($restoring);
        foreach (array_diff_key($before, $kept) as [$disk, $file]) {
            Storage::disk($disk)->delete($file);
        }

        return [
            'rows' => array_sum(array_map('count', array_intersect_key($backup['tables'], $restoring))),
            'files' => $files,
            'safety_copy' => $safety,
        ];
    }

    /**
     * Every backed-up table, parent-first, mapped to the columns naming its stored file (or null).
     *
     * @return array<string, array{disk: string, path: string}|null>
     */
    public function plan(): array
    {
        $plan = array_fill_keys(self::PLATFORM_TABLES, null);

        foreach ($this->registry->all() as $tool) {
            /** @var Tool $tool */
            foreach ($tool->backupTables as $table) {
                $plan[$table] = $tool->backupFiles[$table] ?? null;
            }
        }

        return $plan;
    }

    /**
     * The tools with something to back up, for the Settings page.
     *
     * @return array<int, Tool>
     */
    public function tools(): array
    {
        return $this->registry->all()->filter(fn (Tool $tool) => $tool->backupTables !== [])->values()->all();
    }

    /** @return array{0: ZipArchive, 1: array{created_at: string, files: int, tables: array<string, array<int, array<string, mixed>>>}} */
    private function open(string $path): array
    {
        $zip = new ZipArchive;

        if ($zip->open($path) !== true) {
            throw new BackupException('That file is not a zip, so it is not an ICVault backup.');
        }

        $json = $zip->getFromName(self::DATA);
        $backup = is_string($json) ? json_decode($json, true) : null;

        if (! is_array($backup) || ($backup['app'] ?? null) !== 'ICVault' || ! is_array($backup['tables'] ?? null)) {
            $zip->close();

            throw new BackupException('That zip is not an ICVault backup.');
        }

        if (($backup['format'] ?? null) !== self::FORMAT) {
            $zip->close();

            throw new BackupException('This backup was made by a different version of ICVault and cannot be read.');
        }

        foreach ($this->registry->all() as $tool) {
            if ($tool->backupUpgrade !== null) {
                $backup['tables'] = app($tool->backupUpgrade)->upgrade($backup['tables']);
            }
        }

        try {
            $this->check($zip, $backup);
        } catch (BackupException $e) {
            $zip->close();

            throw $e;
        }

        return [$zip, $backup];
    }

    /** @param array<string, mixed> $backup */
    private function check(ZipArchive $zip, array $backup): void
    {
        $plan = $this->plan();

        foreach ($backup['tables'] as $table => $rows) {
            // A table this version doesn't know about is not restored, so it isn't checked.
            if (! array_key_exists($table, $plan)) {
                continue;
            }

            if (! is_array($rows) || ! array_is_list($rows)) {
                throw new BackupException("The backup's {$table} data is damaged.");
            }

            $known = Schema::getColumnListing($table);

            foreach ($rows as $row) {
                if (! is_array($row) || ! isset($row['id']) || array_diff(array_keys($row), $known) !== []) {
                    throw new BackupException("The backup's {$table} data does not match this version of ICVault. It was probably made by a newer one.");
                }

                $file = $plan[$table];

                if ($file !== null && ! $this->safe($row[$file['disk']] ?? null, $row[$file['path']] ?? null)) {
                    throw new BackupException("The backup's {$table} data points at a file location that is not allowed.");
                }
            }
        }
    }

    /** Only stored files on a real disk, inside it. */
    private function safe(mixed $disk, mixed $path): bool
    {
        return is_string($disk) && is_string($path)
            && array_key_exists($disk, config('filesystems.disks'))
            && $path !== ''
            && ! str_starts_with($path, '/')
            && ! preg_match('#(^|[\\\\/])\.\.([\\\\/]|$)#', $path)
            && ! str_contains($path, "\0");
    }

    /**
     * Where each stored file of the given tables lives now.
     *
     * @param  array<string, array{disk: string, path: string}|null>  $tables
     * @return array<string, array{0: string, 1: string}>
     */
    private function storedFiles(array $tables): array
    {
        $found = [];

        foreach ($tables as $table => $file) {
            if ($file === null) {
                continue;
            }

            foreach (DB::table($table)->get([$file['disk'], $file['path']]) as $row) {
                $found[$row->{$file['disk']}.':'.$row->{$file['path']}] = [$row->{$file['disk']}, $row->{$file['path']}];
            }
        }

        return $found;
    }

    /** Saves the data as it is now, so a restore can be undone. Returns the file's name. */
    private function keepCurrent(): string
    {
        $temporary = $this->export();
        $name = 'backups/before-restore-'.now()->format('Y-m-d-His').'.zip';

        try {
            Storage::disk('local')->put($name, fopen($temporary, 'r'));
        } finally {
            @unlink($temporary);
        }

        return $name;
    }
}

<?php

namespace App\Platform\Backup;

use RuntimeException;

/** A backup that can't be made or restored, with a message fit to show on the Settings page. */
final class BackupException extends RuntimeException {}

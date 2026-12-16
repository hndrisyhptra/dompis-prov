<?php

namespace App\Support;

class WorkOrderActions
{
    public const PROGRESS_CATEGORIES = ['OGP BIMA' => 'OGP BIMA', 'RESUBMIT AO' => 'Resubmit AO', 'SURVEY' => 'SURVEY', 'JT' => 'JT', 'INSTALASI' => 'INSTALASI'];

    public const ISSUE_CATEGORIES = ['CANCEL' => 'Cancel Order', 'HOLD' => 'HOLD', 'BUTUH QE' => 'Butuh QE', 'PERIZINAN' => 'Perizinan'];

    public const MODES = [
        'progress' => ['title' => 'Update Progress & Kendala', 'categories' => self::PROGRESS_CATEGORIES + self::ISSUE_CATEGORIES],
        'close' => ['title' => 'Close', 'categories' => ['CLOSE' => 'CLOSE']],
    ];

    public static function definition(string $mode): array
    {
        if ($mode === 'issue') {
            return ['title' => 'Kendala', 'categories' => self::ISSUE_CATEGORIES];
        }

        abort_unless(isset(self::MODES[$mode]), 404);

        return self::MODES[$mode];
    }
}

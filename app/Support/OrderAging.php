<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class OrderAging
{
    public const LABELS = ['0_7' => '0-7 HARI', '7_14' => '7-14 HARI', '14_28' => '14-28 HARI', 'over_28' => '> 28 HARI', 'unknown' => 'Tanggal belum terisi'];
    /** Match the owner's >28 / >14 / >7 formula against calendar dates, not stored age. */
    public static function expression(CarbonImmutable $date, string $column = 'work_orders.tgl_order'): array
    {
        return ["CASE WHEN $column IS NULL THEN 'unknown' WHEN $column < ? THEN 'over_28' WHEN $column < ? THEN '14_28' WHEN $column < ? THEN '7_14' ELSE '0_7' END",
            [$date->subDays(28)->toDateString(), $date->subDays(14)->toDateString(), $date->subDays(7)->toDateString()]];
    }

    public static function filter(Builder $query, string $bucket, string $date, string $column = 'work_orders.tgl_order'): Builder
    {
        [$expression, $bindings] = self::expression(CarbonImmutable::createFromFormat('!Y-m-d', $date, 'Asia/Jakarta'), $column);

        return $query->whereRaw($expression.' = ?', [...$bindings, $bucket]);
    }
}

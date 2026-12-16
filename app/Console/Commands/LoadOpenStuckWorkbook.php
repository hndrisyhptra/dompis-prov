<?php

namespace App\Console\Commands;

use App\Services\ExcelWorkOrderMapper;
use App\Services\OpenStuckSnapshot;
use App\Services\WorkOrderXlsxReader;
use Illuminate\Console\Command;
use InvalidArgumentException;

class LoadOpenStuckWorkbook extends Command
{
    protected $signature = 'olo:load-open-stuck-workbook {path : Lokasi file Excel BIMA}';

    protected $description = 'Perbarui sumber OPEN & STUCK dari workbook untuk Dashboard Area';

    public function handle(OpenStuckSnapshot $snapshot, WorkOrderXlsxReader $reader, ExcelWorkOrderMapper $mapper): int
    {
        try {
            $report = $snapshot->import($this->argument('path'), $reader, $mapper);
        } catch (InvalidArgumentException $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
        $this->info($report['date'].' · '.$report['counts']['OPEN'].' OPEN · '.$report['counts']['STUCK'].' STUCK');

        return self::SUCCESS;
    }
}

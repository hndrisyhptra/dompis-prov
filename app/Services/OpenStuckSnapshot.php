<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;

class OpenStuckSnapshot
{
    private const SHEET = 'Work Orders';

    private const HEADERS = [1 => 'Date Modified', 3 => 'ORDER-ID', 11 => 'Product Name', 29 => 'Regional TIF',
        33 => 'MAPPING-ORDER', 34 => 'UMUR (HARI)', 35 => 'KATEGORI UMUR'];

    private function path(): string
    {
        $directory = app()->runningUnitTests() ? 'framework/testing' : 'app/private';

        return config('olo.open_stuck_snapshot_path') ?? storage_path($directory.'/open-stuck-report.enc');
    }

    public function load(): ?array
    {
        return File::exists($this->path()) ? json_decode(Crypt::decryptString(File::get($this->path())), true, flags: JSON_THROW_ON_ERROR) : null;
    }

    public function import(string $path, WorkOrderXlsxReader $reader, ExcelWorkOrderMapper $mapper): array
    {
        $workbook = $reader->read($path, self::SHEET, selectedColumns: array_keys(self::HEADERS), maxRows: 50000);
        foreach (self::HEADERS as $column => $label) {
            if (($workbook['headers'][$column] ?? null) !== $label) {
                throw new InvalidArgumentException('Kolom '.$label.' tidak ditemukan pada posisi yang diperiksa dalam sheet Work Orders.');
            }
        }
        $orders = [];
        $counts = ['OPEN' => 0, 'STUCK' => 0];
        $date = null;
        foreach ($workbook['rows'] as $line => $cells) {
            $id = $cells[3]['value'] ?? '';
            $category = trim($cells[33]['value'] ?? '');
            $product = trim($cells[11]['value'] ?? '');
            if ($id === '' || ! isset($counts[$category]) || ! OpenStuckReport::includesProduct($product)) {
                continue;
            }
            $key = 'wo:'.$id;
            $age = $cells[34]['value'] ?? '';
            $modified = $mapper->dateCell($cells[1] ?? [], $workbook['date1904'], 'Date Modified');
            if (isset($orders[$key]) || mb_strlen($id) > 191 || trim($id) !== $id
                || ! $modified || ! preg_match('/\A-?\d{1,5}\z/', $age)) {
                throw new InvalidArgumentException('ORDER-ID ganda atau data umur tidak valid pada baris '.$line.'.');
            }
            $asOf = CarbonImmutable::parse($modified, 'Asia/Jakarta')->addDays((int) $age)->toDateString();
            $date ??= $asOf;
            if ($date !== $asOf) {
                throw new InvalidArgumentException('Acuan umur antarbaris berbeda. Hitung ulang workbook dan simpan sebelum dimuat.');
            }
            $bucket = match (true) {
                (int) $age > 28 => 'over_28',
                (int) $age > 14 => '14_28',
                (int) $age > 7 => '7_14',
                default => '0_7',
            };
            $orders[$key] = ['id' => $id, 'category' => $category, 'bucket' => $bucket,
                'region' => trim($cells[29]['value'] ?? '') ?: null];
            $counts[$category]++;
        }
        if (! $orders || $date < '2000-01-01' || $date > '2100-12-31') {
            throw new InvalidArgumentException('Workbook tidak memiliki rekap OPEN & STUCK dengan tanggal acuan yang valid.');
        }

        File::ensureDirectoryExists(dirname($this->path()), 0700);
        File::replace($this->path(), Crypt::encryptString(json_encode(compact('date', 'orders'), JSON_THROW_ON_ERROR)), 0644);

        return compact('date', 'counts');
    }

    public function filter(Builder $orders, array $snapshot, array $filters = []): Builder
    {
        $category = $filters['mapping_order'] ?? 'open_stuck';
        $bucket = $filters['aging_bucket'] ?? null;
        $region = $filters['open_stuck_region'] ?? null;
        $ids = [];
        foreach ($snapshot['orders'] as $row) {
            if (($category === 'open_stuck' || $row['category'] === $category)
                && ($bucket === null || $row['bucket'] === $bucket)
                && ($region === null || ($row['region'] ?? 'Tanpa Region') === $region)) {
                $ids[] = $row['id'];
            }
        }
        $number = new Expression($orders->getConnection()->getDriverName() === 'mysql'
            ? 'BINARY work_orders.no_tq_sc_id' : 'work_orders.no_tq_sc_id');

        return $orders->where('work_orders.source_system', 'BIMA')->whereIn($number, $ids);
    }
}

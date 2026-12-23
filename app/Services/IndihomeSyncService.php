<?php

namespace App\Services;

use App\Models\IndihomeWorkOrder;
use App\Support\IndihomeColumns;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use SplTempFileObject;

class IndihomeSyncService
{
    public function __construct(private BimaOrderResolver $branches) {}

    public function import(iterable $rows, ?callable $beforeSave = null): array
    {
        $names = null;
        $stats = array_fill_keys(['read', 'new', 'updated', 'unchanged', 'rejected', 'duplicates', 'unassigned'], 0);
        $seen = $invalid = [];
        // Keep only WONUM counts in memory. Do not begin writing until every page has been read.
        $staged = new SplTempFileObject(2 * 1024 * 1024);
        foreach ($rows as $row) {
            if ($names === null) {
                $headers = array_map(fn ($header) => strtoupper(trim((string) $header)), $row);
                if (count($headers) !== count(IndihomeColumns::HEADERS) || array_diff(IndihomeColumns::HEADERS, $headers)) {
                    throw new InvalidArgumentException('Header sheet IndiHome harus memuat 38 kolom yang telah ditentukan.');
                }
                $names = array_map(IndihomeColumns::name(...), $headers);
                continue;
            }
            $values = array_map(fn ($value) => trim((string) $value), array_slice(array_pad($row, count($names), ''), 0, count($names)));
            if (! array_filter($values, fn ($value) => $value !== '')) {
                continue;
            }
            $stats['read']++;
            if ($stats['read'] > config('olo.indihome.max_rows')) {
                throw new InvalidArgumentException('Jumlah baris IndiHome melebihi batas sinkronisasi.');
            }
            $data = array_combine($names, array_map(fn ($value) => $value === '' ? null : $value, $values));
            $number = $data['wonum'];
            if ($number !== null && mb_strlen($number) <= 191) {
                $key = 'wo:'.$number;
                $seen[$key] = ($seen[$key] ?? 0) + 1;
            }
            if ($number === null || mb_strlen($number) > 191 || array_filter($values, fn ($value) => mb_strlen($value) > 8192)) {
                $invalid[] = $number === null ? null : 'wo:'.$number;
                continue;
            }
            $staged->fwrite(json_encode($data, JSON_THROW_ON_ERROR)."\n");
        }
        if ($names === null) {
            throw new InvalidArgumentException('Header sheet IndiHome belum tersedia.');
        }
        foreach ($invalid as $key) {
            $stats['rejected'] += (int) (($seen[$key ?? ''] ?? 0) < 2);
        }
        foreach ($seen as $count) {
            if ($count > 1) {
                $stats['duplicates'] += $count;
            }
        }

        if ($beforeSave !== null) {
            $beforeSave();
        }

        return $this->branches->withRoutingCache(fn () => DB::transaction(function () use ($staged, $seen, $stats) {
            foreach ($this->chunks($staged, $seen) as $chunk) {
                $existing = IndihomeWorkOrder::query()->whereIn('wonum', array_column($chunk, 'wonum'))
                    ->get(['wonum', 'source_hash', 'id_branches'])->keyBy(fn ($order) => 'wo:'.$order->wonum);
                $upserts = [];
                $now = now();
                foreach ($chunk as $key => $data) {
                    $branch = $this->branches->resolve(['branch' => $data['datel_baru'], 'sto' => $data['sto']]);
                    $stats['unassigned'] += (int) ($branch === null);
                    ksort($data);
                    $hash = hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
                    $previous = $existing->get($key);
                    if ($previous?->source_hash === $hash && (string) $previous->id_branches === (string) $branch) {
                        $stats['unchanged']++;
                        continue;
                    }
                    foreach (IndihomeColumns::PRIVATE_FIELDS as $field) {
                        if ($data[$field] !== null) {
                            $data[$field] = Crypt::encryptString($data[$field]);
                        }
                    }
                    $stats[$previous ? 'updated' : 'new']++;
                    $upserts[] = $data + ['id_branches' => $branch, 'source_hash' => $hash, 'created_at' => $now, 'updated_at' => $now];
                }
                if ($upserts) {
                    DB::table('indihome_work_orders')->upsert($upserts, ['wonum'],
                        array_values(array_diff(array_keys($upserts[0]), ['wonum', 'created_at'])));
                }
            }

            return $stats;
        }, 3));
    }

    private function chunks(SplTempFileObject $staged, array $seen): iterable
    {
        $staged->rewind();
        $chunk = [];
        while (! $staged->eof()) {
            $line = $staged->fgets();
            if ($line === '') {
                continue;
            }
            $data = json_decode($line, true, flags: JSON_THROW_ON_ERROR);
            $key = 'wo:'.$data['wonum'];
            if ($seen[$key] === 1) {
                $chunk[$key] = $data;
            }
            if (count($chunk) === 200) {
                yield $chunk;
                $chunk = [];
            }
        }
        if ($chunk) {
            yield $chunk;
        }
    }
}

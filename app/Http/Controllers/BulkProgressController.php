<?php

namespace App\Http\Controllers;

use App\Models\ProgressStatusOption;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\BranchProgressService;
use App\Services\PriorityMonitoringService;
use App\Services\PriorityOrderQuery;
use App\Support\BulkWorkOrderNumbers;
use App\Support\WorkOrderActions;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BulkProgressController extends Controller
{
    public function __construct(private PriorityOrderQuery $priorities, private PriorityMonitoringService $monitoring) {}

    public function create(Request $request)
    {
        abort_unless($request->user()->role->progress(), 403);

        return $this->numberPage($request);
    }

    public function preview(Request $request)
    {
        $actor = $request->user();
        abort_unless($actor->role->progress(), 403);
        $input = $request->validate(['numbers' => 'required|string|max:10000'])['numbers'];
        $numbers = BulkWorkOrderNumbers::parse($input);
        $priorityOnly = $request->routeIs('priorities.monitoring.progress.preview');
        $orders = $this->scope($actor, $priorityOnly)->whereIn('no_tq_sc_id', $numbers)
            ->with('assignedBranch:id_branches,name')->get()->groupBy(fn (WorkOrder $order) => 'wo:'.$order->no_tq_sc_id);
        $seen = $entries = $rows = [];
        foreach ($numbers as $number) {
            $key = 'wo:'.$number;
            $matches = $orders->get($key, collect());
            $order = $matches->count() === 1 ? $matches->first() : null;
            $state = match (true) {
                isset($seen[$key]) => 'duplicate',
                $matches->isEmpty() => 'missing',
                $matches->count() > 1 => 'ambiguous',
                !$actor->role->areaScope() && $order->terminal() => 'closed',
                default => 'ready',
            };
            $seen[$key] = true;
            $rows[] = ['number' => $number, 'state' => $state, 'branch' => $order?->assignedBranch?->name, 'progress' => $order?->progressLabel()];
            if ($state === 'ready') {
                $entries[$order->getKey()] = [
                    'revision' => $order->revision, 'branch' => $order->id_branches, 'number' => $order->no_tq_sc_id,
                ];
            }
        }
        $token = $entries ? Crypt::encryptString(json_encode([
            'kind' => 'bulk-progress-numbers', 'actor' => $actor->getKey(), 'role' => $actor->role->value,
            'priority' => $priorityOnly, 'expires' => now()->addMinutes(15)->timestamp, 'entries' => $entries,
        ], JSON_THROW_ON_ERROR)) : null;

        return $this->numberPage($request, $input, $rows, $token, count($entries));
    }

    public function __invoke(Request $request, BranchProgressService $progress)
    {
        $actor = $request->user();
        $priorityOnly = $request->routeIs('priorities.monitoring.progress');
        abort_unless($actor->role->progress(), 403);
        $options = ProgressStatusOption::choices()->filter(fn ($option) => isset(WorkOrderActions::MODES['progress']['categories'][$option->base_category]));
        $selection = $request->input('progress_category');
        $option = is_string($selection) ? $options->get($selection) : null;
        $isIssue = isset(WorkOrderActions::ISSUE_CATEGORIES[$option?->base_category]);
        $byNumber = $request->filled('token');
        $data = $request->validate([
            'orders' => ['required_without:token', 'prohibits:token', 'array', 'list', 'min:1', 'max:25'],
            'orders.*' => ['required', 'string', 'distinct', 'regex:/\A[1-9][0-9]{0,17}:[0-9]{1,10}\z/'],
            'token' => ['nullable', 'string', 'max:32000'],
            'original_numbers' => ['nullable', 'string', 'max:10000'],
            'progress_category' => ['required', 'string', Rule::in($options->keys()->all())],
            'notes' => ['required', 'string', 'max:2000'],
            'resolve_issues' => ['sometimes', 'boolean', Rule::prohibitedIf($isIssue)],
        ], [
            'orders.required_without' => 'Pilih minimal satu Work Order.',
            'orders.max' => 'Pilih maksimal 25 Work Order per pembaruan.',
            'progress_category.in' => 'Status tidak tersedia. Pilih status dari daftar.',
            'notes.required' => 'Catatan pembaruan wajib diisi.',
        ]);

        $entries = [];
        if ($byNumber) {
            $entries = $this->confirmedEntries($actor, $priorityOnly, $data['token']);
        } else {
            foreach ($data['orders'] as $selectedOrder) {
                [$id, $revision] = explode(':', $selectedOrder);
                if (isset($entries[$id])) {
                    throw ValidationException::withMessages(['orders' => 'Pilih setiap Work Order satu kali.']);
                }
                $entries[$id] = ['revision' => (int) $revision];
            }
        }

        DB::transaction(function () use ($actor, $progress, $entries, $data, $option, $isIssue, $priorityOnly, $byNumber) {
            $orders = $this->scope($actor, $priorityOnly)->whereKey(array_keys($entries))->orderBy('id_work_orders')->lockForUpdate()->get();
            if ($orders->count() !== count($entries) && $byNumber) {
                throw ValidationException::withMessages(['token' => 'Cakupan order berubah. Periksa kembali daftar No WO.']);
            }
            abort_unless($orders->count() === count($entries), 403, 'Sebagian Work Order tidak tersedia dalam cakupan Anda.');

            foreach ($orders as $order) {
                $entry = $entries[$order->getKey()];
                if ($order->revision !== $entry['revision'] || ($byNumber && (
                    $order->id_branches !== $entry['branch'] || $order->no_tq_sc_id !== $entry['number']
                    || (!$actor->role->areaScope() && $order->terminal())
                ))) {
                    throw ValidationException::withMessages([($byNumber ? 'token' : 'orders') => 'Ada Work Order yang sudah berubah. Periksa data terbaru dan pilih kembali order.']);
                }
            }
            foreach ($orders as $order) {
                $progress->update($actor, $order, [
                    'revision' => $entries[$order->getKey()]['revision'],
                    'progress_category' => $option->base_category,
                    'progress_status_label' => $option->snapshotLabel(),
                    'workflow_mode' => $isIssue ? 'issue' : 'progress',
                    'notes' => $data['notes'],
                    'resolve_issues' => $data['resolve_issues'] ?? false,
                ]);
            }
        }, 3);

        $redirect = $byNumber ? redirect()->route($priorityOnly ? 'priorities.monitoring' : 'work-orders.index',
            $priorityOnly ? ['tab' => 'issues'] : ['jenis_pekerjaan' => 'all']) : back();

        return $redirect->with('status', 'Pembaruan massal diproses untuk '.count($entries).' Work Order.');
    }

    private function scope(User $actor, bool $priorityOnly): Builder
    {
        return $priorityOnly
            ? $this->monitoring->updatedOrders($this->priorities->base($actor, []))->without('issues')
            : WorkOrder::visibleTo($actor);
    }

    private function confirmedEntries(User $actor, bool $priorityOnly, string $token): array
    {
        try {
            $payload = json_decode(Crypt::decryptString($token), true, flags: JSON_THROW_ON_ERROR);
        } catch (DecryptException|\JsonException) {
            $payload = null;
        }
        if (($payload['kind'] ?? null) !== 'bulk-progress-numbers'
            || ($payload['actor'] ?? null) !== $actor->getKey() || ($payload['role'] ?? null) !== $actor->role->value
            || ($payload['priority'] ?? null) !== $priorityOnly || ($payload['expires'] ?? 0) <= now()->timestamp
            || ! is_array($payload['entries'] ?? null) || count($payload['entries']) < 1 || count($payload['entries']) > 50) {
            throw ValidationException::withMessages(['token' => 'Pratinjau kedaluwarsa atau tidak valid. Periksa daftar No WO kembali.']);
        }

        return $payload['entries'];
    }

    private function numberPage(Request $request, string $numbers = '', ?array $rows = null, ?string $token = null, int $ready = 0)
    {
        $priorityOnly = $request->routeIs('priorities.monitoring.progress.*');

        return response()->view('work-orders.bulk-progress-numbers', [
            'priorityOnly' => $priorityOnly, 'numbers' => $numbers, 'rows' => $rows, 'token' => $token, 'ready' => $ready,
            'progressOptions' => $token ? ProgressStatusOption::choices() : collect(),
        ])->header('Cache-Control', 'private, no-store');
    }
}

<?php


namespace App\Repository\StockAdjustment;


use App\Events\StockAdjustmentApplied;
use App\Events\StockAdjustmentCreated;
use App\Interfaces\StockAdjustment\StockAdjustmentInterface;
use App\Models\Material;
use App\Models\StockAdjustment;
use App\Models\StockBatch;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockAdjustmentRepository implements StockAdjustmentInterface
{
    public function index()
    {
        $data['header_title'] = __('admin/sideBar.stock-adjustments');
        $data['adjustments']  = StockAdjustment::with(['warehouse', 'requester'])->latest()->get();

        return view('admin.stockAdjustment.index', $data);
    }

    public function create()
    {
        $data = $this->formData(null);
        $data['header_title'] = __('general.add') . ' ' . __('admin/sideBar.stock-adjustments');

        return view('admin.stockAdjustment.add', $data);
    }

    public function store($request)
    {
        $this->checkItems($request);

        $adjustment = DB::transaction(function () use ($request) {
            $adjustment = StockAdjustment::create([
                'adjustment_number' => StockAdjustment::generateNumber(),
                'warehouse_id'      => $request->input('warehouse_id'),
                'type'              => $request->input('type'),
                'status'            => StockAdjustment::STATUS_PENDING,
                'requested_by'      => auth('admin')->id(),
                'notes'             => $request->input('notes'),
            ]);

            $this->saveItems($adjustment, $request->input('items'));

            return $adjustment;
        });

        StockAdjustmentCreated::dispatch($adjustment);

        return redirect()->route('admin.stockAdjustment')->with('success', __('general.add-s'));
    }

    public function show($stockAdjustment)
    {
        $data['header_title'] = __('admin/body.adjustment_details') . ' ' . $stockAdjustment->adjustment_number;
        $data['adjustment']   = $stockAdjustment->load([
            'warehouse', 'requester', 'approver', 'applier', 'items.material.unit', 'items.batch',
        ]);

        return view('admin.stockAdjustment.show', $data);
    }

    public function edit($stockAdjustment)
    {
        if (!$stockAdjustment->isEditable()) {
            return redirect()->route('admin.stockAdjustment')->with('error', __('messages.not_editable'));
        }

        $data = $this->formData($stockAdjustment->load('items'));
        $data['header_title']    = __('general.edit') . ' ' . $stockAdjustment->adjustment_number;
        $data['stockAdjustment'] = $stockAdjustment;

        return view('admin.stockAdjustment.edit', $data);
    }

    public function update($request)
    {
        $adjustment = StockAdjustment::findOrFail($request->input('id'));

        if (!$adjustment->isEditable()) {
            return redirect()->route('admin.stockAdjustment')->with('error', __('messages.not_editable'));
        }

        $this->checkItems($request);

        DB::transaction(function () use ($request, $adjustment) {
            $adjustment->update([
                'warehouse_id' => $request->input('warehouse_id'),
                'type'         => $request->input('type'),
                'notes'        => $request->input('notes'),
            ]);

            $this->saveItems($adjustment, $request->input('items'));
        });

        return redirect()->route('admin.stockAdjustment')->with('success', __('general.update-s'));
    }

    public function updateStatus($request)
    {
        $request->validate([
            'id'     => 'required|exists:stock_adjustments,id',
            'status' => 'required|in:' . StockAdjustment::STATUS_APPROVED . ',' . StockAdjustment::STATUS_CANCELLED,
        ]);

        $adjustment = StockAdjustment::withCount('items')->findOrFail($request->input('id'));

        if ($request->input('status') === StockAdjustment::STATUS_APPROVED) {
            if ($adjustment->status !== StockAdjustment::STATUS_PENDING) {
                return back()->with('error', __('admin/body.status_not_allowed'));
            }
            if ($adjustment->items_count < 1) {
                return back()->with('error', __('admin/body.no_items'));
            }

            $adjustment->update([
                'status'      => StockAdjustment::STATUS_APPROVED,
                'approved_by' => auth('admin')->id(),
                'approved_at' => now(),
            ]);
        } else {
            if (!in_array($adjustment->status, [StockAdjustment::STATUS_PENDING, StockAdjustment::STATUS_APPROVED], true)) {
                return back()->with('error', __('admin/body.status_not_allowed'));
            }

            $adjustment->update(['status' => StockAdjustment::STATUS_CANCELLED]);
        }

        return back()->with('success', __('messages.status_updated'));
    }

    public function apply($request, $service)
    {
        $request->validate(['id' => 'required|exists:stock_adjustments,id']);

        $adjustment = StockAdjustment::findOrFail($request->input('id'));

        try {
            $adjustment = $service->apply($adjustment, auth('admin')->id());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        StockAdjustmentApplied::dispatch($adjustment);

        return back()->with('success', __('admin/body.adj_applied_done'));
    }

    public function destroy($request)
    {
        $request->validate(['id' => 'required|exists:stock_adjustments,id']);

        $adjustment = StockAdjustment::findOrFail($request->input('id'));

        if (!in_array($adjustment->status, [StockAdjustment::STATUS_PENDING, StockAdjustment::STATUS_CANCELLED], true)) {
            return back()->with('error', __('messages.delete_not_allowed'));
        }

        $adjustment->delete(); // soft delete

        return back()->with('success', __('messages.true'));
    }

            ############### Additional Function  ##########################

    private  function formData($adjustment): array
    {
        $batches = StockBatch::where('status', StockBatch::STATUS_ACTIVE)
            ->where('remaining_quantity', '>', 0)
            ->orderByRaw('expiry_date is null')
            ->orderBy('expiry_date')
            ->get()
            ->map(fn ($b) => [
                'id'           => $b->id,
                'warehouse_id' => $b->warehouse_id,
                'material_id'  => $b->material_id,
                'label'        => $b->batch_number
                    . ($b->expiry_date ? ' | ' . $b->expiry_date->format('Y-m-d') : '')
                    . ' | ' . rtrim(rtrim(number_format((float) $b->remaining_quantity, 3, '.', ''), '0'), '.'),
            ])->values();

        return [
            'warehouses' => Warehouse::active(),
            'materials'  => Material::active(),
            'batches'    => $batches,
            'rows'       => $this->rows($adjustment),
        ];
    }

    private function rows($adjustment): array
    {
        if (old('items')) {
            // بنحتفظ برقم البند الأصلي (key) عشان خطأ كل بند يظهر تحت خانته
            return collect(old('items'))
                ->map(fn ($row, $key) => array_merge($row, ['key' => $key]))
                ->values()
                ->all();
        }

        if ($adjustment) {
            return $adjustment->items->map(fn ($item) => [
                'material_id' => $item->material_id,
                'direction'   => $item->direction,
                'batch_id'    => $item->batch_id,
                'quantity'    => (float) $item->quantity,
            ])->all();
        }

        return [['material_id' => '', 'direction' => 'decrease', 'batch_id' => '', 'quantity' => '']];
    }

    private function checkItems($request): void
    {
        $errors  = [];
        $type    = $request->input('type');
        $used    = [];     // batch_id => الكمية المطلوبة من نفس الدفعة في البنود
        $warehouse = (int) $request->input('warehouse_id');

        foreach ($request->input('items', []) as $key => $row) {
            $direction = $row['direction'] ?? null;

            if ($direction === 'increase') {
                if (in_array($type, StockAdjustment::DECREASE_ONLY_TYPES, true)) {
                    $errors["items.$key.direction"] = __('admin/body.adj_decrease_only');
                }
                if (!empty($row['batch_id'])) {
                    $errors["items.$key.batch_id"] = __('admin/body.adj_increase_no_batch');
                }
                continue;
            }

            if (empty($row['batch_id'])) {
                $errors["items.$key.batch_id"] = __('admin/body.adj_batch_required');
                continue;
            }

            $batch = StockBatch::find($row['batch_id']);

            if (!$batch
                || (int) $batch->warehouse_id !== $warehouse
                || (int) $batch->material_id !== (int) ($row['material_id'] ?? 0)
                || $batch->status !== StockBatch::STATUS_ACTIVE) {
                $errors["items.$key.batch_id"] = __('admin/body.adj_batch_invalid');
                continue;
            }

            $used[$batch->id] = round(($used[$batch->id] ?? 0) + (float) ($row['quantity'] ?? 0), 3);

            if ($used[$batch->id] > (float) $batch->remaining_quantity) {
                $errors["items.$key.quantity"] = __('admin/body.adj_batch_insufficient', [
                    'max' => rtrim(rtrim(number_format((float) $batch->remaining_quantity, 3, '.', ''), '0'), '.'),
                ]);
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function saveItems($adjustment, $items): void
    {
        $adjustment->items()->delete();

        foreach ($items as $row) {
            $adjustment->items()->create([
                'material_id' => $row['material_id'],
                'direction'   => $row['direction'],
                'batch_id'    => $row['direction'] === 'decrease' ? $row['batch_id'] : null,
                'quantity'    => $row['quantity'],
            ]);
        }
    }
}

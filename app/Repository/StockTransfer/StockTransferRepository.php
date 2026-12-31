<?php


namespace App\Repository\StockTransfer;


use App\Events\StockTransferCreated;
use App\Interfaces\StockTransfer\StockTransferInterface;
use App\Models\Branch;
use App\Models\Material;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Services\StockTransferService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockTransferRepository implements StockTransferInterface
{
    public function index()
    {
        $data['header_title'] = __('admin/sideBar.stock-transfers');
        $data['transfers']    = StockTransfer::with(['fromWarehouse', 'toWarehouse', 'toBranch', 'requester'])
            ->latest()->get();

        return view('admin.stockTransfer.index', $data);
    }

    public function create()
    {
        $data = $this->formData(null);
        $data['header_title'] = __('general.add') . ' ' . __('admin/sideBar.stock-transfers');

        return view('admin.stockTransfer.add', $data);
    }

    public function store($request)
    {
        [$toWarehouseId, $toBranchId] = $this->resolveDestination($request);
        $this->checkStock($request);

        $transfer = DB::transaction(function () use ($request, $toWarehouseId, $toBranchId) {
            $transfer = StockTransfer::create([
                'transfer_number'   => StockTransfer::generateNumber(),
                'from_warehouse_id' => $request->input('from_warehouse_id'),
                'to_warehouse_id'   => $toWarehouseId,
                'to_branch_id'      => $toBranchId,
                'status'            => StockTransfer::STATUS_PENDING,
                'requested_by'      => auth('admin')->id(),
                'notes'             => $request->input('notes'),
            ]);

            $this->saveItems($transfer, $request->input('items'));

            return $transfer;
        });

        StockTransferCreated::dispatch($transfer);

        return redirect()->route('admin.stockTransfer')->with('success', __('general.add-s'));
    }

    public function edit($stockTransfer)
    {
        if (!$stockTransfer->isEditable()) {
            return redirect()->route('admin.stockTransfer')->with('error', __('messages.not_editable'));
        }

        $data = $this->formData($stockTransfer->load('items'));
        $data['header_title']  = __('general.edit') . ' ' . $stockTransfer->transfer_number;
        $data['stockTransfer'] = $stockTransfer;

        return view('admin.stockTransfer.edit', $data);
    }

    public function update($request)
    {
        $transfer = StockTransfer::findOrFail($request->input('id'));

        if (!$transfer->isEditable()) {
            return redirect()->route('admin.stockTransfer')->with('error', __('messages.not_editable'));
        }

        [$toWarehouseId, $toBranchId] = $this->resolveDestination($request);
        $this->checkStock($request);

        DB::transaction(function () use ($request, $transfer, $toWarehouseId, $toBranchId) {
            $transfer->update([
                'from_warehouse_id' => $request->input('from_warehouse_id'),
                'to_warehouse_id'   => $toWarehouseId,
                'to_branch_id'      => $toBranchId,
                'notes'             => $request->input('notes'),
            ]);

            $this->saveItems($transfer, $request->input('items'));
        });

        return redirect()->route('admin.stockTransfer')->with('success', __('general.update-s'));
    }

    public function updateStatus($request)
    {
        $request->validate([
            'id'     => 'required|exists:stock_transfers,id',
            'status' => 'required|in:' . StockTransfer::STATUS_APPROVED . ',' . StockTransfer::STATUS_CANCELLED,
        ]);

        $transfer = StockTransfer::withCount('items')->findOrFail($request->input('id'));

        if ($request->input('status') === StockTransfer::STATUS_APPROVED) {
            if ($transfer->status !== StockTransfer::STATUS_PENDING) {
                return back()->with('error', __('admin/body.status_not_allowed'));
            }
            if ($transfer->items_count < 1) {
                return back()->with('error', __('admin/body.no_items'));
            }

            $transfer->update([
                'status'      => StockTransfer::STATUS_APPROVED,
                'approved_by' => auth('admin')->id(),
                'approved_at' => now(),
            ]);
        } else {
            if (!in_array($transfer->status, [StockTransfer::STATUS_PENDING, StockTransfer::STATUS_APPROVED], true)) {
                return back()->with('error', __('admin/body.status_not_allowed'));
            }

            $transfer->update(['status' => StockTransfer::STATUS_CANCELLED]);
        }

        return back()->with('success', __('messages.status_updated'));
    }

    public function destroy($request)
    {
        $request->validate(['id' => 'required|exists:stock_transfers,id']);

        $transfer = StockTransfer::findOrFail($request->input('id'));

        if (!in_array($transfer->status, [StockTransfer::STATUS_PENDING, StockTransfer::STATUS_CANCELLED], true)) {
            return back()->with('error', __('messages.delete_not_allowed'));
        }

        $transfer->delete(); // soft delete

        return back()->with('success', __('messages.true'));
    }

        ########  ِAddition Function

    private function formData($transfer): array
    {
        return [
            'warehouses'            => Warehouse::active(),
            // الوجهة: مخازن رئيسية/أونلاين، أو فرع (النظام بيستلم على مخزن الفرع)
            'destinationWarehouses' => Warehouse::active()->filter(fn ($w) => $w->type !== 'branch'),
            'branches'              => Branch::active(),
            'materials'             => Material::active(),
            'rows'                  => $this->rows($transfer),
            'selectedDestination'   => $transfer
                ? ($transfer->to_branch_id ? 'b:' . $transfer->to_branch_id : 'w:' . $transfer->to_warehouse_id)
                : null,
        ];
    }

    private function rows($transfer): array
    {
        if (old('items')) {

            return collect(old('items'))
                ->map(fn ($row, $key) => array_merge($row, ['key' => $key]))
                ->values()
                ->all();
        }

        if ($transfer) {
            return $transfer->items->map(fn ($item) => [
                'material_id'        => $item->material_id,
                'requested_quantity' => (float) $item->requested_quantity,
                'notes'              => $item->notes,
            ])->all();
        }

        return [['material_id' => '', 'requested_quantity' => '', 'notes' => '']];
    }

    private function checkStock($request): void
    {
        $service = app(StockTransferService::class);
        $from    = (int) $request->input('from_warehouse_id');
        $errors  = [];

        foreach ($request->input('items', []) as $key => $row) {
            $available = $service->availableQuantity($from, (int) $row['material_id']);

            if ((float) $row['requested_quantity'] > $available + 0.0005) {
                $errors["items.$key.requested_quantity"] = __('admin/body.available_only', [
                    'available' => rtrim(rtrim(number_format($available, 3, '.', ''), '0'), '.') ?: '0',
                ]);
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param $request
     * @return array
     * @throws ValidationException
     */
    private function resolveDestination($request): array
    {
        $from = (int) $request->input('from_warehouse_id');
        [$kind, $id] = explode(':', $request->input('destination'), 2);
        $id = (int) $id;

        if ($kind === 'b') {
            $warehouse = Warehouse::where('branch_id', $id)
                ->where('type', 'branch')
                ->where('is_active', 1)
                ->first();

            if (!$warehouse) {
                throw ValidationException::withMessages(['destination' => __('admin/body.branch_no_warehouse')]);
            }

            $toWarehouseId = $warehouse->id;
            $toBranchId    = $id;
        } else {
            if (!Warehouse::whereKey($id)->exists()) {
                throw ValidationException::withMessages(['destination' => __('messages.not value')]);
            }

            $toWarehouseId = $id;
            $toBranchId    = null;
        }

        if ($toWarehouseId === $from) {
            throw ValidationException::withMessages(['destination' => __('admin/body.same_warehouse')]);
        }

        return [$toWarehouseId, $toBranchId];
    }

    private function saveItems(StockTransfer $transfer, array $items): void
    {
        $transfer->items()->delete();

        foreach ($items as $item) {
            $transfer->items()->create([
                'material_id'        => $item['material_id'],
                'requested_quantity' => (float) $item['requested_quantity'],
                'notes'              => $item['notes'] ?? null,
            ]);
        }
    }
}

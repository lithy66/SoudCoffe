<?php


namespace App\Repository\PurchaseOrderReceive;


use App\Events\PurchaseOrderReceived;
use App\Interfaces\PurchaseOrderReceive\PurchaseOrderReceiveInterface;
use App\Models\PurchaseOrder;
use Carbon\Carbon;

class PurchaseOrderReceiveRepository implements PurchaseOrderReceiveInterface
{
    public function create($purchaseOrder)
    {
        if (!$purchaseOrder->isReceivable()) {
            return redirect()->route('admin.purchaseOrder')
                ->with('error', __('admin/receive.not_receivable'));
        }

        $data['header_title']  = __('admin/receive.title') . ' ' . $purchaseOrder->po_number;
        $data['purchaseOrder'] = $purchaseOrder->load(['items.material', 'supplier', 'warehouse']);

        return view('admin.purchaseOrder.receive', $data);
    }

    public function store($request, $stock)
    {
        $purchaseOrder = PurchaseOrder::findOrFail($request->input('id'));

        $purchaseOrder = $stock->receivePurchaseOrder(
            $purchaseOrder,
            $request->input('items', []),
            Carbon::parse($request->input('received_date')),
            auth('admin')->id()
        );

        // بعد نجاح الاستلام بالكامل: إشعار لمنشئ الأمر
        PurchaseOrderReceived::dispatch($purchaseOrder, auth('admin')->id());

        return redirect()->route('admin.purchaseOrder')->with('success', __('admin/receive.done'));
    }
}

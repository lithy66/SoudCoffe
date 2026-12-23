<?php


namespace App\Repository\StockTransferFlow;


use App\Events\StockTransferDispatched;
use App\Events\StockTransferReceived;
use App\Interfaces\StockTransferFlow\StockTransferFlowInterface;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Validation\ValidationException;

class StockTransferFlowRepository implements StockTransferFlowInterface
{

    public function show($stockTransfer)
    {
        $data['header_title'] = __('admin/body.transfer_details') . ' ' . $stockTransfer->transfer_number;
        $data['transfer']     = $stockTransfer->load([
            'fromWarehouse', 'toWarehouse', 'toBranch',
            'requester', 'approver', 'dispatcher', 'receiver',
            'items.material.unit', 'items.resolver',
        ]);

        return view('admin.stockTransfer.show', $data);
    }

    public function dispatchTransfer($request, $service)
    {
        $request->validate(['id' => 'required|exists:stock_transfers,id']);

        $transfer = StockTransfer::findOrFail($request->input('id'));

        try {
            $transfer = $service->dispatch($transfer, auth('admin')->id());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        StockTransferDispatched::dispatch($transfer);

        return back()->with('success', __('admin/body.dispatched_done'));
    }

    public function receive($stockTransfer)
    {
        if (!$stockTransfer->isReceivable()) {
            return redirect()->route('admin.stockTransfer')->with('error', __('admin/body.not_in_transit'));
        }

        $data['header_title'] = __('admin/body.receive_transfer') . ' ' . $stockTransfer->transfer_number;
        $data['transfer']     = $stockTransfer->load(['fromWarehouse', 'toWarehouse', 'toBranch', 'dispatcher', 'items.material.unit']);

        return view('admin.stockTransfer.receive', $data);
    }

    public function receiveStore($request, $service)
    {
        $transfer = StockTransfer::findOrFail($request->input('id'));

        $transfer = $service->receive($transfer, $request->input('items', []), auth('admin')->id());

        StockTransferReceived::dispatch($transfer);

        return redirect()->route('admin.stockTransfer.show', $transfer->id)
            ->with('success', __('admin/body.received_done'));
    }

    public function resolve($request, $service)
    {
        if (!auth('admin')->user()->hasRole('admin', 'admin')) {
            return back()->with('error', __('messages.no approve'));
        }

        $request->validate([
            'item_id'  => 'required|exists:stock_transfer_items,id',
            'decision' => 'required|in:' . StockTransferItem::VARIANCE_ACCEPTED_LOSS . ',' . StockTransferItem::VARIANCE_RETURNED_TO_SOURCE . ',' . StockTransferItem::VARIANCE_CHARGED_TO_RECEIVER,
        ], [
            'item_id.required'  => __('messages.required'),
            'item_id.exists'    => __('messages.not value'),
            'decision.required' => __('messages.required'),
            'decision.in'       => __('messages.not value'),
        ]);

        $item = StockTransferItem::findOrFail($request->input('item_id'));

        try {
            $service->resolveVariance($item, $request->input('decision'), auth('admin')->id());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', __('admin/body.variance_resolved'));
    }

}

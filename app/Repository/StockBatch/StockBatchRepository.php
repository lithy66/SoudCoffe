<?php


namespace App\Repository\StockBatch;


use App\Interfaces\StockBatch\StockBatchInterface;
use App\Models\StockBatch;
use App\Models\Warehouse;

class StockBatchRepository implements StockBatchInterface
{
    public function index($request)
    {
        $data['header_title'] = __('admin/sidebar.batches');
        $data['warehouseId']  = $request->query('warehouse_id');
        $data['warehouses']   = Warehouse::active();
        $data['batches']      = StockBatch::with(['warehouse', 'material', 'supplier'])
            ->forWarehouse($data['warehouseId'])
            ->orderBy('expiry_date')
            ->get();

        return view('admin.stock.batches', $data);
    }
}

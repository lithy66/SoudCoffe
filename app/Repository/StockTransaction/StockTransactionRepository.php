<?php


namespace App\Repository\StockTransaction;


use App\Interfaces\StockTransaction\StockTransactionInterface;
use App\Models\StockTransaction;
use App\Models\Warehouse;

class StockTransactionRepository implements StockTransactionInterface
{
    public function index($request)
    {
        $data['header_title'] = __('admin/sidebar.transactions');
        $data['warehouseId']  = $request->query('warehouse_id');
        $data['type']         = $request->query('type');
        $data['warehouses']   = Warehouse::active();
        $data['transactions'] = StockTransaction::with(['warehouse', 'material', 'batch', 'performer'])
            ->forWarehouse($data['warehouseId'])->ofType($data['type'])
            ->latest('id')->limit(500)->get();

        return view('admin.stock.transactions', $data);
    }

}

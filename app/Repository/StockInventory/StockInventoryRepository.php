<?php


namespace App\Repository\StockInventory;


use App\Interfaces\StockInventory\StockInventoryInterface;
use App\Models\StockInventory;
use App\Models\Warehouse;

class StockInventoryRepository implements StockInventoryInterface
{
    public function index($request)
    {
        $data['header_title'] = __('admin/body.inve');
        $data['warehouseId'] = $request->query('warehouse_id');
        $data['warehouses'] = Warehouse::Active();
        $data['stocks'] = StockInventory::with(['warehouse', 'material'])
        ->forWarehouse($data['warehouseId'])->get();

        return view('admin.stock.index', $data);
    }
}

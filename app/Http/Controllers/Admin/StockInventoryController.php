<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\StockInventory\StockInventoryInterface;
use Illuminate\Http\Request;

class StockInventoryController extends Controller
{
    private $stock;

    public function __construct(StockInventoryInterface $stock)
    {
        $this->stock = $stock;
    }

    public function index(Request $request)
    {
        return $this->stock->index($request);
    }
}

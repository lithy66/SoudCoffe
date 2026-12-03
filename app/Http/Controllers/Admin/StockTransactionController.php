<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\StockTransaction\StockTransactionInterface;
use Illuminate\Http\Request;

class StockTransactionController extends Controller
{
    private $stock;

    public function __construct(StockTransactionInterface $stock)
    {
        $this->stock = $stock;
    }

    public function index(Request $request)
    {
        return $this->stock->index($request);
    }
}

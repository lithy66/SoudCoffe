<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\StockBatch\StockBatchInterface;
use Illuminate\Http\Request;

class StockBatchController extends Controller
{
    private $batch;

    public function __construct(StockBatchInterface $batch)
    {
        $this->batch = $batch;
    }

    public function index(Request $request)
    {
        return $this->batch->index($request);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Interfaces\StockTransferFlow\StockTransferFlowInterface;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Http\Request;

class StockTransferFlowController extends Controller
{
    private $flow;

    public function __construct(StockTransferFlowInterface $flow)
    {
        $this->flow = $flow;
    }

    public function show(StockTransfer $stockTransfer)
    {
        return $this->flow->show($stockTransfer);
    }

    public function dispatchTransfer(Request $request, StockTransferService $service)
    {
        return $this->flow->dispatchTransfer($request, $service);
    }

    public function receive(StockTransfer $stockTransfer)
    {
        return $this->flow->receive($stockTransfer);
    }

    public function receiveStore(Request $request, StockTransferService $service)
    {
        return $this->flow->receiveStore($request, $service);
    }

    public function resolve(Request $request, StockTransferService $service)
    {
        return $this->flow->resolve($request, $service);
    }
}

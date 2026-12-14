<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\PurchaseOrderReceiveRequest;
use App\Interfaces\PurchaseOrderReceive\PurchaseOrderReceiveInterface;
use App\Models\PurchaseOrder;
use App\Services\StockService;
use Illuminate\Http\Request;

class PurchaseOrderReceiveController extends Controller
{
    /**
     * @var PurchaseOrderReceiveInterface
     */
    private $Receive;

    public function __construct(PurchaseOrderReceiveInterface $receive)
    {
        $this->Receive = $receive;
    }

    public function create(PurchaseOrder $purchaseOrder)
    {
        return $this->Receive->create($purchaseOrder);
    }

    public function store(PurchaseOrderReceiveRequest $request, StockService $stock)
    {
        return $this->Receive->store($request, $stock);
    }
}

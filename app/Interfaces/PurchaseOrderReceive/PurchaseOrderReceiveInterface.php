<?php


namespace App\Interfaces\PurchaseOrderReceive;


interface PurchaseOrderReceiveInterface
{
    public function create($purchaseOrder);

    public function store($request, $stock);

}

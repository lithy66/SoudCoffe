<?php


namespace App\Interfaces\StockTransferFlow;


interface StockTransferFlowInterface
{

    public function show($stockTransfer);

    public function dispatchTransfer($request, $service);

    public function receive ($stockTransfer);

    public function receiveStore($request, $service);

    public function resolve($request, $service);
}

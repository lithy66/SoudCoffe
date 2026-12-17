<?php


namespace App\Interfaces\StockTransfer;


interface StockTransferInterface
{

    public function index();

    public function create();

    public function store($request);

    public function edit($stockTransfer);

    public function update($request);

    public function updateStatus($request);

    public function destroy($request);

}

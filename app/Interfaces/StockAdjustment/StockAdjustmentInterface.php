<?php


namespace App\Interfaces\StockAdjustment;


interface StockAdjustmentInterface
{
    public function index();

    public function show($stockAdjustment);

    public function create();

    public function store($request);

    public function edit($stockAdjustment);

    public function update($request);

    public function updateStatus($request);

    public function apply($request, $service);

    public function destroy($request);

}

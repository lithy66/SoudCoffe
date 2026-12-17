<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockTransferRequest;
use App\Interfaces\StockTransfer\StockTransferInterface;
use App\Models\StockTransfer;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    private $stockTransfer;

    public function __construct (StockTransferInterface $stockTransfer)
    {
        $this->stockTransfer = $stockTransfer;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->stockTransfer->index();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return $this->stockTransfer->create();
    }

    /**
     * Store a newly created resource in storage.
     * @param StockTransferRequest $request
     */
    public function store(StockTransferRequest $request)
    {
        return $this->stockTransfer->store($request);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     * @param StockTransfer $stockTransfer
     */
    public function edit(StockTransfer $stockTransfer)
    {
        return $this->stockTransfer->edit($stockTransfer);
    }

    /**
     * Update the specified resource in storage.
     * @param StockTransferRequest $request
     */
    public function update(StockTransferRequest $request)
    {
        return $this->stockTransfer->update($request);
    }

    public function updateStatus(Request $request)
    {
        return $this->stockTransfer->updateStatus($request);
    }

    /**
     * Remove the specified resource from storage.
     * @param Request $request
     */
    public function destroy(Request $request)
    {
        return $this->stockTransfer->destroy($request);
    }
}

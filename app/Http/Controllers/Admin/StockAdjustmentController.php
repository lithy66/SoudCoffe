<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StockAdjustmentRequest;
use App\Interfaces\StockAdjustment\StockAdjustmentInterface;
use App\Models\StockAdjustment;
use App\Services\StockAdjustmentService;
use Illuminate\Http\Request;

class StockAdjustmentController extends Controller
{
    private $adjustment;

    public function __construct(StockAdjustmentInterface $adjustment)
    {
        $this->adjustment = $adjustment;
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return $this->adjustment->index();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return $this->adjustment->create();
    }

    /**
     * Store a newly created resource in storage.
     * @param StockAdjustmentRequest $request
     */
    public function store(StockAdjustmentRequest $request)
    {
        return $this->adjustment->store($request);
    }

    /**
     * Display the specified resource.
     * @param StockAdjustment $stockAdjustment
     */
    public function show(StockAdjustment $stockAdjustment)
    {
        return $this->adjustment->show($stockAdjustment);
    }

    /**
     * Show the form for editing the specified resource.
     * @param StockAdjustment $stockAdjustment
     */
    public function edit(StockAdjustment $stockAdjustment)
    {
        return $this->adjustment->edit($stockAdjustment);
    }

    /**
     * Update the specified resource in storage.
     * @param StockAdjustmentRequest $request
     */
    public function update(StockAdjustmentRequest $request)
    {
        return $this->adjustment->update($request);
    }

    public function updateStatus(Request $request)
    {
        return $this->adjustment->updateStatus($request);
    }

    public function apply(Request $request, StockAdjustmentService $service)
    {
        return $this->adjustment->apply($request, $service);
    }

    /**
     * Remove the specified resource from storage.
     * @param Request $request
     */
    public function destroy(Request $request)
    {
        return $this->adjustment->destroy($request);
    }
}

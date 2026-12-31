{{-- الحقول المشتركة بين add و edit. $stockAdjustment موجود في التعديل بس --}}
@php $adj = $stockAdjustment ?? null; @endphp

<div class="row">
    <div class="col-lg-12 col-xl-12 col-md-12 col-sm-12">
        <div class="card">
            <div class="card-header bg-dark">
                <h4 class="card-title tx-white mb-1">
                    {{__('admin/sideBar.stock-adjustments')}}
                    @if($adj) - {{$adj->adjustment_number}} @endif
                </h4>
            </div>
            <div class="card-body">

                <div class="row form-group">
                    <div class="col-md-6">
                        <label>{{__('admin/body.adj_warehouse')}}</label>
                        <select name="warehouse_id" id="warehouse_id" class="form-control">
                            <option value="" disabled @selected(!old('warehouse_id', $adj?->warehouse_id))>--{{__('admin/body.chose')}}--</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{$warehouse->id}}" @selected(old('warehouse_id', $adj?->warehouse_id) == $warehouse->id)>{{$warehouse->name}}</option>
                            @endforeach
                        </select>
                        @error('warehouse_id') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                    <div class="col-md-6">
                        <label>{{__('admin/body.adjustment_type')}}</label>
                        <select name="type" id="adj_type" class="form-control">
                            <option value="" disabled @selected(!old('type', $adj?->type))>--{{__('admin/body.chose')}}--</option>
                            @foreach(\App\Models\StockAdjustment::TYPES as $type)
                                <option value="{{$type}}" @selected(old('type', $adj?->type) == $type)>{{__('admin/body.adjustment_types.'.$type)}}</option>
                            @endforeach
                        </select>
                        @error('type') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                </div>

                {{-- البنود --}}
                <h5 class="mt-4">{{__('admin/body.items')}}</h5>

                <div class="table-responsive">
                    <table class="table table-bordered" id="items-table">
                        <thead>
                        <tr>
                            <th style="min-width:220px">{{__('admin/body.material')}}</th>
                            <th style="width:140px">{{__('admin/body.direction')}}</th>
                            <th style="min-width:230px">{{__('admin/body.batch')}}</th>
                            <th style="width:170px">{{__('admin/body.quantity')}}</th>
                            <th style="width:60px"></th>
                        </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>
                </div>
                @error('items') <div class="text-danger mb-2">{{$message}}</div> @enderror
                <button type="button" class="btn btn-outline-primary btn-sm" id="add-item">
                    + {{__('admin/body.add_item')}}
                </button>

                <template id="row-template">
                    <tr>
                        <td>
                            <select name="items[__IDX__][material_id]" class="form-control item-material">
                                <option value="" disabled selected>--{{__('admin/body.chose')}}--</option>
                                @foreach($materials as $material)
                                    <option value="{{$material->id}}"
                                            data-unit="{{$material->unit?->name}}">{{$material->code ? $material->code.' - ' : ''}}{{$material->name}}</option>
                                @endforeach
                            </select>
                            <div class="text-danger small item-error" data-field="material_id"></div>
                        </td>
                        <td>
                            <select name="items[__IDX__][direction]" class="form-control item-direction">
                                <option value="decrease">{{__('admin/body.directions.decrease')}}</option>
                                <option value="increase">{{__('admin/body.directions.increase')}}</option>
                            </select>
                            <div class="text-danger small item-error" data-field="direction"></div>
                        </td>
                        <td>
                            <select name="items[__IDX__][batch_id]" class="form-control item-batch">
                                <option value="">--{{__('admin/body.chose')}}--</option>
                            </select>
                            <small class="text-muted item-batch-hint" style="display:none">{{__('admin/body.adj_new_batch_hint')}}</small>
                            <div class="text-danger small item-error" data-field="batch_id"></div>
                        </td>
                        <td>
                            <div class="input-group">
                                <input type="number" step="0.001" min="0.001" name="items[__IDX__][quantity]" class="form-control">
                                <div class="input-group-append"><span class="input-group-text item-unit"></span></div>
                            </div>
                            <div class="text-danger small item-error" data-field="quantity"></div>
                        </td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-danger remove-item" title="{{__('admin/body.remove')}}">&times;</button>
                        </td>
                    </tr>
                </template>

                <div class="row mt-4">
                    <div class="col-md-8">
                        <label>{{__('admin/body.adj_reason')}}</label>
                        <textarea name="notes" rows="3" class="form-control">{{old('notes', $adj?->notes)}}</textarea>
                        @error('notes') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                </div>

                <div class="form-group mb-0 mt-3 justify-content-end">
                    <button type="submit" class="btn btn-primary">{{__('general.save')}}</button>
                    <a href="{{route('admin.stockAdjustment')}}" class="btn btn-secondary">{{__('general.cancel')}}</a>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- الحقول المشتركة بين add و edit. $stockTransfer موجود في التعديل بس --}}
@php $tr = $stockTransfer ?? null; @endphp

<div class="row">
    <div class="col-lg-12 col-xl-12 col-md-12 col-sm-12">
        <div class="card">
            <div class="card-header bg-dark">
                <h4 class="card-title tx-white mb-1">
                    {{__('admin/sidebar.stock-transfers')}}
                    @if($tr) - {{$tr->transfer_number}} @endif
                </h4>
            </div>
            <div class="card-body">

                <div class="row form-group">
                    <div class="col-md-6">
                        <label>{{__('admin/body.from_warehouse')}}</label>
                        <select name="from_warehouse_id" class="form-control">
                            <option value="" disabled @selected(!old('from_warehouse_id', $tr?->from_warehouse_id))>--{{__('admin/body.chose')}}--</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{$warehouse->id}}" @selected(old('from_warehouse_id', $tr?->from_warehouse_id) == $warehouse->id)>{{$warehouse->name}}</option>
                            @endforeach
                        </select>
                        @error('from_warehouse_id') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                    <div class="col-md-6">
                        <label>{{__('admin/body.destination')}}</label>
                        @php $dest = old('destination', $selectedDestination); @endphp
                        <select name="destination" class="form-control">
                            <option value="" disabled @selected(!$dest)>--{{__('admin/body.chose')}}--</option>
                            <optgroup label="{{__('admin/body.warehouses_group')}}">
                                @foreach($destinationWarehouses as $warehouse)
                                    <option value="w:{{$warehouse->id}}" @selected($dest == 'w:'.$warehouse->id)>{{$warehouse->name}}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="{{__('admin/body.branches_group')}}">
                                @foreach($branches as $branch)
                                    <option value="b:{{$branch->id}}" @selected($dest == 'b:'.$branch->id)>{{$branch->name}}</option>
                                @endforeach
                            </optgroup>
                        </select>
                        @error('destination') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                </div>

                {{-- البنود --}}
                <h5 class="mt-4">{{__('admin/body.items')}}</h5>

                <div class="table-responsive">
                    <table class="table table-bordered" id="items-table">
                        <thead>
                        <tr>
                            <th style="min-width:240px">{{__('admin/sidebar.materials')}}</th>
                            <th style="width:110px">{{__('admin/sidebar.unit')}}</th>
                            <th style="width:180px">{{__('admin/body.requested_quantity')}}</th>
                            <th style="width:60px"></th>
                        </tr>
                        </thead>
                        <tbody id="items-body"></tbody>
                    </table>
                </div>
                @error('items') <div class="text-danger mb-2">{{$message}}</div> @enderror
                <button type="button" class="btn btn-outline-primary btn-sm" id="add-item">
                    + {{__('general.add').' '.__('admin/body.items')}}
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
                        <td class="item-unit align-middle"></td>
                        <td>
                            <input type="number" step="0.001" min="0.001" name="items[__IDX__][requested_quantity]" class="form-control">
                            <div class="text-danger small item-error" data-field="requested_quantity"></div>
                        </td>
                        <td class="text-center align-middle">
                            <button type="button" class="btn btn-sm btn-danger remove-item" title="{{__('admin/body.remove')}}">&times;</button>
                        </td>
                    </tr>
                </template>

                <div class="row mt-4">
                    <div class="col-md-6">
                        <label>{{__('admin/body.notes')}}</label>
                        <textarea name="notes" rows="4" class="form-control">{{old('notes', $tr?->notes)}}</textarea>
                        @error('notes') <span class="alert text-danger">{{$message}}</span> @enderror
                    </div>
                </div>

                <div class="form-group mb-0 mt-3 justify-content-end">
                    <button type="submit" class="btn btn-primary">{{__('general.save')}}</button>
                    <a href="{{route('admin.stockTransfer')}}" class="btn btn-secondary">{{__('general.cancel')}}</a>
                </div>
            </div>
        </div>
    </div>
</div>

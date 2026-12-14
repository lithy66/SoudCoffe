@extends('admin.layouts.master')
@section('css')
    <link href="{{URL::asset('assets/admin/plugins/notify/css/notifIt.css')}}" rel="stylesheet"/>
@endsection

@section('page-header')
    <!-- breadcrumb -->
    <div class="breadcrumb-header justify-content-between">
        <div class="my-auto">
            <div class="d-flex">
                <h4 class="content-title mb-0 my-auto">{{$header_title}}</h4><a href="{{route('admin.dashboard')}}" class="text-muted mt-1 tx-13 mr-2 mb-0">/ {{__('admin/body.home')}}</a>
            </div>
        </div>
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')

    <form action="{{route('admin.purchaseOrder.receive.store')}}" method="post" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{$purchaseOrder->id}}">
        <div class="row">
            <div class="col-lg-12 col-xl-12 col-md-12 col-sm-12">
                <div class="card">
                    <div class="card-header bg-dark">
                        <h4 class="card-title tx-white mb-1">{{$purchaseOrder->po_number}}</h4>
                    </div>
                    <div class="card-body">

                        {{-- ملخص الأمر --}}
                        <div class="row form-group">
                            <div class="col-md-4"><strong>{{__('admin/body.supplier')}}:</strong> {{$purchaseOrder->supplier?->company_name}}</div>
                            <div class="col-md-4"><strong>{{__('admin/sidebar.warehouse')}}:</strong> {{$purchaseOrder->warehouse?->name}}</div>
                            <div class="col-md-4"><strong>{{__('admin/body.status')}}:</strong> {{__('admin/body.statuses.'.$purchaseOrder->status)}}</div>
                        </div>

                        <div class="row form-group">
                            <div class="col-md-4">
                                <label>{{__('admin/body.received_date')}}</label>
                                <input type="date" name="received_date" class="form-control"
                                       value="{{old('received_date', now()->format('Y-m-d'))}}">
                                @error('received_date') <span class="alert text-danger">{{$message}}</span> @enderror
                            </div>
                        </div>

                        @error('items') <div class="alert alert-danger">{{$message}}</div> @enderror
                        @error('id') <div class="alert alert-danger">{{$message}}</div> @enderror

                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                <tr>
                                    <th style="min-width:200px">{{__('admin/sidebar.materials')}}</th>
                                    <th>{{__('admin/receive.ordered')}}</th>
                                    <th>{{__('admin/receive.received_before')}}</th>
                                    <th>{{__('admin/receive.remaining')}}</th>
                                    <th style="width:140px">{{__('admin/receive.receive_quantity')}}</th>
                                    <th style="width:190px">{{__('admin/body.batch_number')}}</th>
                                    <th style="width:170px">{{__('admin/body.expiry_date')}}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($purchaseOrder->items as $item)
                                    @php
                                        $material  = $item->material;
                                        $unit      = $material?->unit?->name;
                                        $remaining = round((float) $item->ordered_quantity - (float) $item->received_quantity, 3);
                                        $plain     = fn ($n) => rtrim(rtrim(number_format($n, 3, '.', ''), '0'), '.');
                                        $defaultExpiry = ($material?->is_perishable && $material?->shelf_life_days)
                                            ? now()->addDays($material->shelf_life_days)->format('Y-m-d') : '';
                                    @endphp
                                    <tr class="@if($remaining <= 0) bg-gray-100 @endif">
                                        <td>{{$material?->code ? $material->code.' - ' : ''}}{{$material?->name}}</td>
                                        <td>{{$plain($item->ordered_quantity)}} {{$unit}}</td>
                                        <td>{{$plain($item->received_quantity)}}</td>
                                        <td>{{$plain($remaining)}}</td>
                                        @if($remaining > 0)
                                            <td>
                                                <input type="number" step="0.001" min="0" class="form-control"
                                                       name="items[{{$item->id}}][quantity]"
                                                       value="{{old('items.'.$item->id.'.quantity', $plain($remaining))}}">
                                                @error('items.'.$item->id.'.quantity') <div class="text-danger small">{{$message}}</div> @enderror
                                            </td>
                                            <td>
                                                <input type="text" maxlength="50" class="form-control"
                                                       name="items[{{$item->id}}][batch_number]"
                                                       placeholder="{{__('admin/receive.batch_auto')}}"
                                                       value="{{old('items.'.$item->id.'.batch_number')}}">
                                                @error('items.'.$item->id.'.batch_number') <div class="text-danger small">{{$message}}</div> @enderror
                                            </td>
                                            <td>
                                                <input type="date" class="form-control"
                                                       name="items[{{$item->id}}][expiry_date]"
                                                       value="{{old('items.'.$item->id.'.expiry_date', $defaultExpiry)}}">
                                                @if($material?->is_perishable)
                                                    <small class="text-muted">{{__('admin/receive.perishable')}}</small>
                                                @endif
                                                @error('items.'.$item->id.'.expiry_date') <div class="text-danger small">{{$message}}</div> @enderror
                                            </td>
                                        @else
                                            <td colspan="3" class="text-success">{{__('admin/receive.fully_received')}}</td>
                                        @endif
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="form-group mb-0 mt-3 justify-content-end">
                            <button type="submit" class="btn btn-primary">{{__('admin/receive.confirm')}}</button>
                            <a href="{{route('admin.purchaseOrder')}}" class="btn btn-secondary">{{__('general.cancel')}}</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifIt.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifit-custom.js')}}"></script>
@endsection

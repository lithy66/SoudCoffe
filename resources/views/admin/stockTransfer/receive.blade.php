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
    @php $plain = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0'; @endphp

    <form action="{{route('admin.stockTransfer.receive.store')}}" method="post" autocomplete="off" novalidate>
        @csrf
        <input type="hidden" name="id" value="{{$transfer->id}}">
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-dark">
                        <h4 class="card-title tx-white mb-1">{{$transfer->transfer_number}}</h4>
                    </div>
                    <div class="card-body">

                        <div class="row form-group">
                            <div class="col-md-4"><strong>{{__('admin/body.from_warehouse')}}:</strong> {{$transfer->fromWarehouse?->name}}</div>
                            <div class="col-md-4"><strong>{{__('admin/body.destination')}}:</strong> {{$transfer->toBranch ? $transfer->toBranch->name : $transfer->toWarehouse?->name}}</div>
                            <div class="col-md-4"><strong>{{__('admin/body.dispatched_by')}}:</strong> {{$transfer->dispatcher?->name}}</div>
                        </div>

                        <div class="alert alert-warning">{{__('admin/body.variance_rule_hint')}}</div>

                        @error('items') <div class="alert alert-danger">{{$message}}</div> @enderror
                        @error('id') <div class="alert alert-danger">{{$message}}</div> @enderror

                        <div class="table-responsive">
                            <table class="table table-bordered" id="receive-table">
                                <thead>
                                <tr>
                                    <th style="min-width:200px">{{__('admin/body.material')}}</th>
                                    <th>{{__('admin/body.dispatched_quantity')}}</th>
                                    <th style="width:160px">{{__('admin/body.received_quantity')}}</th>
                                    <th style="min-width:340px">{{__('admin/body.variance')}}</th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($transfer->items as $item)
                                    @php
                                        $unit = $item->material?->unit?->name;
                                        $oldRec = old('items.'.$item->id.'.received_quantity', $plain($item->dispatched_quantity));
                                    @endphp
                                    <tr data-dispatched="{{(float) $item->dispatched_quantity}}">
                                        <td>{{$item->material?->code ? $item->material->code.' - ' : ''}}{{$item->material?->name}}</td>
                                        <td>{{$plain($item->dispatched_quantity)}} {{$unit}}</td>
                                        <td>
                                            <input type="number" step="0.001" min="0" class="form-control received-input"
                                                   name="items[{{$item->id}}][received_quantity]" value="{{$oldRec}}">
                                            @error('items.'.$item->id.'.received_quantity') <div class="text-danger small">{{$message}}</div> @enderror
                                        </td>
                                        <td>
                                            <div class="variance-box" style="display:none">
                                                <select name="items[{{$item->id}}][variance_reason]" class="form-control mb-2">
                                                    <option value="">--{{__('admin/body.variance_reason')}}--</option>
                                                    @foreach(\App\Models\StockTransferItem::VARIANCE_REASONS as $reason)
                                                        <option value="{{$reason}}" @selected(old('items.'.$item->id.'.variance_reason') == $reason)>{{__('admin/body.variance_reasons.'.$reason)}}</option>
                                                    @endforeach
                                                </select>
                                                @error('items.'.$item->id.'.variance_reason') <div class="text-danger small mb-2">{{$message}}</div> @enderror
                                                <textarea name="items[{{$item->id}}][variance_notes]" rows="2" class="form-control"
                                                          placeholder="{{__('admin/body.variance_notes')}}">{{old('items.'.$item->id.'.variance_notes')}}</textarea>
                                                @error('items.'.$item->id.'.variance_notes') <div class="text-danger small">{{$message}}</div> @enderror
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="form-group mb-0 mt-3 justify-content-end">
                            <button type="submit" class="btn btn-primary">{{__('admin/body.confirm_receive')}}</button>
                            <a href="{{route('admin.stockTransfer')}}" class="btn btn-secondary">{{__('general.cancel')}}</a>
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
    <script>
        $(function () {
            // إظهار خانات السبب والتوضيح لما المستلم يبقى أقل من المشحون (للعرض بس، السيرفر هو اللي بيفرض)
            function toggle($row) {
                var dispatched = parseFloat($row.data('dispatched'));
                var received   = parseFloat($row.find('.received-input').val());
                $row.find('.variance-box').toggle(!isNaN(received) && received < dispatched);
            }
            $('#receive-table tbody tr').each(function () { toggle($(this)); });
            $('.received-input').on('input change', function () { toggle($(this).closest('tr')); });
        });
    </script>
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifIt.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifit-custom.js')}}"></script>
@endsection

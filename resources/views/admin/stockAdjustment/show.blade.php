@extends('admin.layouts.master')
@section('css')
    <link href="{{URL::asset('assets/admin/plugins/notify/css/notifIt.css')}}" rel="stylesheet"/>
@endsection

@section('page-header')
    @include('admin.include.messages_alert')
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
    @php
        $plain = fn ($n) => rtrim(rtrim(number_format((float) $n, 3, '.', ''), '0'), '.') ?: '0';
        $badge = ['pending' => 'badge-secondary', 'approved' => 'badge-primary', 'applied' => 'badge-success',
                  'cancelled' => 'badge-danger'][$adjustment->status] ?? 'badge-secondary';
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark">
                    <h4 class="card-title tx-white mb-1">{{$adjustment->adjustment_number}}
                        <span class="badge {{$badge}} mr-2">{{__('admin/body.statuses.'.$adjustment->status)}}</span>
                    </h4>
                </div>
                <div class="card-body">

                    <div class="row form-group">
                        <div class="col-md-4"><strong>{{__('admin/body.adj_warehouse')}}:</strong> {{$adjustment->warehouse?->name}}</div>
                        <div class="col-md-4"><strong>{{__('admin/body.adjustment_type')}}:</strong> {{__('admin/body.adjustment_types.'.$adjustment->type)}}</div>
                        <div class="col-md-4"><strong>{{__('admin/body.requested_by')}}:</strong> {{$adjustment->requester?->name}} <small class="text-muted">{{$adjustment->created_at?->format('Y-m-d H:i')}}</small></div>
                    </div>

                    <div class="row form-group">
                        <div class="col-md-4"><strong>{{__('admin/body.approved by')}}:</strong> {{$adjustment->approver?->name ?? '-'}} <small class="text-muted">{{$adjustment->approved_at?->format('Y-m-d H:i')}}</small></div>
                        <div class="col-md-4"><strong>{{__('admin/body.applied_by')}}:</strong> {{$adjustment->applier?->name ?? '-'}} <small class="text-muted">{{$adjustment->applied_at?->format('Y-m-d H:i')}}</small></div>
                    </div>

                    <div class="form-group"><strong>{{__('admin/body.adj_reason')}}:</strong> {{$adjustment->notes}}</div>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>{{__('admin/body.material')}}</th>
                                <th>{{__('admin/body.direction')}}</th>
                                <th>{{__('admin/body.batch')}}</th>
                                <th>{{__('admin/body.quantity')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($adjustment->items as $item)
                                @php $unit = $item->material?->unit?->name; @endphp
                                <tr>
                                    <td>{{$item->material?->code ? $item->material->code.' - ' : ''}}{{$item->material?->name}}</td>
                                    <td>
                                        <span class="badge {{$item->direction == 'increase' ? 'badge-success' : 'badge-danger'}}">{{__('admin/body.directions.'.$item->direction)}}</span>
                                    </td>
                                    <td>
                                        @if($item->batch)
                                            {{$item->batch->batch_number}}
                                            @if($item->batch->expiry_date) <small class="text-muted">| {{$item->batch->expiry_date->format('Y-m-d')}}</small> @endif
                                        @else
                                            <small class="text-muted">{{__('admin/body.adj_new_batch_hint')}}</small>
                                        @endif
                                    </td>
                                    <td>{{$plain($item->quantity)}} {{$unit}}</td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <a href="{{route('admin.stockAdjustment')}}" class="btn btn-secondary">{{__('general.close')}}</a>
                </div>
            </div>
        </div>
    </div>
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifIt.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifit-custom.js')}}"></script>
@endsection

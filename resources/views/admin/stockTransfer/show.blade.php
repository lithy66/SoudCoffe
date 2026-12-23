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
        $badge = ['pending' => 'badge-secondary', 'approved' => 'badge-primary', 'in_transit' => 'badge-warning',
                  'received' => 'badge-success', 'cancelled' => 'badge-danger'][$transfer->status] ?? 'badge-secondary';
        $vBadge = ['none' => 'badge-light', 'pending' => 'badge-danger', 'accepted_loss' => 'badge-warning', 'returned_to_source' => 'badge-info', 'charged_to_receiver' => 'badge-dark'];
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark">
                    <h4 class="card-title tx-white mb-1">{{$transfer->transfer_number}}
                        <span class="badge {{$badge}} mr-2">{{__('admin/body.statuses.'.$transfer->status)}}</span>
                    </h4>
                </div>
                <div class="card-body">

                    <div class="row form-group">
                        <div class="col-md-4"><strong>{{__('admin/body.from_warehouse')}}:</strong> {{$transfer->fromWarehouse?->name}}</div>
                        <div class="col-md-4"><strong>{{__('admin/body.destination')}}:</strong> {{$transfer->toBranch ? $transfer->toBranch->name : $transfer->toWarehouse?->name}}</div>
                        <div class="col-md-4"><strong>{{__('admin/body.requested_by')}}:</strong> {{$transfer->requester?->name}}</div>
                    </div>

                    {{-- مين عمل ايه وامتى: ده اللي بيمنع أي طرف ينكر --}}
                    <div class="row form-group">
                        <div class="col-md-4"><strong>{{__('admin/body.approved by')}}:</strong> {{$transfer->approver?->name ?? '-'}} <small class="text-muted">{{$transfer->approved_at?->format('Y-m-d H:i')}}</small></div>
                        <div class="col-md-4"><strong>{{__('admin/body.dispatched_by')}}:</strong> {{$transfer->dispatcher?->name ?? '-'}} <small class="text-muted">{{$transfer->dispatched_at?->format('Y-m-d H:i')}}</small></div>
                        <div class="col-md-4"><strong>{{__('admin/body.received_by')}}:</strong> {{$transfer->receiver?->name ?? '-'}} <small class="text-muted">{{$transfer->received_at?->format('Y-m-d H:i')}}</small></div>
                    </div>

                    @if($transfer->notes)
                        <div class="form-group"><strong>{{__('admin/body.notes')}}:</strong> {{$transfer->notes}}</div>
                    @endif

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead>
                            <tr>
                                <th>{{__('admin/body.material')}}</th>
                                <th>{{__('admin/body.requested_quantity')}}</th>
                                <th>{{__('admin/body.dispatched_quantity')}}</th>
                                <th>{{__('admin/body.received_quantity')}}</th>
                                <th>{{__('admin/body.variance')}}</th>
                                <th>{{__('admin/body.variance_reason')}} / {{__('admin/body.variance_notes')}}</th>
                                <th>{{__('admin/body.status')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($transfer->items as $item)
                                @php
                                    $unit = $item->material?->unit?->name;
                                    $var  = $item->variance_quantity;
                                    $hasVariance = $item->variance_status !== 'none';
                                @endphp
                                <tr class="@if($item->variance_status == 'pending') bg-pink-transparent @endif">
                                    <td>{{$item->material?->code ? $item->material->code.' - ' : ''}}{{$item->material?->name}}</td>
                                    <td>{{$plain($item->requested_quantity)}} {{$unit}}</td>
                                    <td>{{$transfer->dispatched_at ? $plain($item->dispatched_quantity).' '.$unit : '-'}}</td>
                                    <td>{{$transfer->received_at ? $plain($item->received_quantity).' '.$unit : '-'}}</td>
                                    <td>
                                        @if($hasVariance)
                                            <span class="text-danger">{{$plain($var)}} {{$unit}}</span>
                                            <br><small class="text-muted">{{number_format($var * (float) $item->unit_cost, 2)}}</small>
                                        @else - @endif
                                    </td>
                                    <td>
                                        @if($hasVariance)
                                            <strong>{{__('admin/body.variance_reasons.'.$item->variance_reason)}}</strong><br>
                                            {{$item->variance_notes}}
                                        @else - @endif
                                    </td>
                                    <td>
                                        <span class="badge {{$vBadge[$item->variance_status] ?? 'badge-light'}}">{{__('admin/body.variance_statuses.'.$item->variance_status)}}</span>
                                        @if($item->variance_resolved_at)
                                            <br><small class="text-muted">{{$item->resolver?->name}} - {{$item->variance_resolved_at->format('Y-m-d H:i')}}</small>
                                        @endif
                                        @if(auth('admin')->user()->hasRole('admin', 'admin'))
                                            @if($item->variance_status == 'pending')
                                                <br><a class="btn btn-sm btn-outline-danger mt-1" href="#resolve{{$item->id}}" data-toggle="modal">{{__('admin/body.resolve_variance')}}</a>
                                            @endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>

                    <a href="{{route('admin.stockTransfer')}}" class="btn btn-secondary">{{__('general.close')}}</a>
                </div>
            </div>
        </div>
    </div>

    @if(auth('admin')->user()->hasRole('admin', 'admin'))
        @foreach($transfer->items->where('variance_status', 'pending') as $item)
            <div class="modal fade" id="resolve{{$item->id}}" tabindex="-1" role="dialog" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">{{__('admin/body.resolve_variance')}} - {{$item->material?->name}}</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        <form action="{{route('admin.stockTransfer.resolve')}}" method="post">
                            @csrf
                            <input type="hidden" name="item_id" value="{{$item->id}}">
                            <div class="modal-body">
                                <p>{{__('admin/body.variance')}}: <strong>{{$plain($item->variance_quantity)}} {{$item->material?->unit?->name}}</strong>
                                    ({{__('admin/body.variance_reasons.'.$item->variance_reason)}})</p>
                                <p class="text-muted">{{$item->variance_notes}}</p>
                                <div class="form-group">
                                    <div class="custom-control custom-radio">
                                        <input type="radio" class="custom-control-input" id="loss{{$item->id}}" name="decision" value="accepted_loss" required>
                                        <label class="custom-control-label" for="loss{{$item->id}}">{{__('admin/body.accepted_loss_option')}}</label>
                                    </div>
                                    <div class="custom-control custom-radio mt-2">
                                        <input type="radio" class="custom-control-input" id="ret{{$item->id}}" name="decision" value="returned_to_source">
                                        <label class="custom-control-label" for="ret{{$item->id}}">{{__('admin/body.returned_option')}}</label>
                                    </div>
                                    <div class="custom-control custom-radio mt-2">
                                        <input type="radio" class="custom-control-input" id="chg{{$item->id}}" name="decision" value="charged_to_receiver">
                                        <label class="custom-control-label" for="chg{{$item->id}}">{{__('admin/body.charged_option', ['name' => $transfer->receiver?->name])}}</label>
                                    </div>
                                </div>
                                <small class="text-muted">{{__('admin/body.resolve_hint')}}</small>
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{__('general.close')}}</button>
                                <button type="submit" class="btn btn-primary">{{__('general.confirm')}}</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
            @endforeach
            @endif
            </div>
            <!-- Container closed -->
            </div>
            <!-- main-content closed -->
@endsection
@section('js')
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifIt.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/notify/js/notifit-custom.js')}}"></script>
@endsection

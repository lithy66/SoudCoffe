@extends('admin.layouts.master')
@section('css')
    <link href="{{URL::asset('assets/admin/plugins/datatable/css/dataTables.bootstrap4.min.css')}}" rel="stylesheet" />
    <link href="{{URL::asset('assets/admin/plugins/datatable/css/buttons.bootstrap4.min.css')}}" rel="stylesheet">
    <link href="{{URL::asset('assets/admin/plugins/datatable/css/responsive.bootstrap4.min.css')}}" rel="stylesheet" />
    <link href="{{URL::asset('assets/admin/plugins/datatable/css/jquery.dataTables.min.css')}}" rel="stylesheet">
    <link href="{{URL::asset('assets/admin/plugins/datatable/css/responsive.dataTables.min.css')}}" rel="stylesheet">
    <link href="{{URL::asset('assets/admin/plugins/select2/css/select2.min.css')}}" rel="stylesheet">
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
        @can('create-transfer')
            <div class="d-flex my-xl-auto right-content">
                <div class="pr-1 mb-3 mb-xl-0">
                    <a href="{{route('admin.stockTransfer.add')}}" class="btn btn-primary btn-with-icon btn-block">{{__('general.add')}}<span class="material-symbols-outlined" style="margin-right: 5px">add_task</span></a>
                </div>
            </div>
        @endcan
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')

    <!-- table -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between">
                        <div class="d-flex justify-content-start">
                            <i class="fa-solid fa-truck-ramp-box custom-icon"></i>
                            <h4 class="card-title mg-b-0">{{__('general.all')}} {{$header_title}}</h4>
                        </div>
                        <i class="mdi mdi-dots-horizontal text-gray"></i>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                            <tr>
                                <th class="border-bottom-0">{{__('admin/body.transfer_number')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.from_warehouse')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.destination')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.status')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.requested_by')}}</th>
                                <th class="border-bottom-0">{{__('general.create-d')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.action')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($transfers as $value)
                                @php
                                    $badge = [
                                        'pending' => 'badge-secondary', 'approved' => 'badge-primary',
                                        'in_transit' => 'badge-warning', 'received' => 'badge-success',
                                        'cancelled' => 'badge-danger',
                                    ][$value->status] ?? 'badge-secondary';
                                    $canChangeStatus = in_array($value->status, ['pending', 'approved']);
                                    $canDelete       = in_array($value->status, ['pending', 'cancelled']);
                                @endphp
                                <tr class="@if($value->status == 'cancelled') bg-pink-transparent @endif">
                                    <td>{{$value->transfer_number}}</td>
                                    <td>{{$value->fromWarehouse?->name}}</td>
                                    <td>
                                        {{$value->toBranch ? $value->toBranch->name : $value->toWarehouse?->name}}
                                    </td>
                                    <td><span class="badge {{$badge}}">{{__('admin/body.statuses.'.$value->status)}}</span></td>
                                    <td>{{$value->requester?->name}}</td>
                                    <td>{{$value->created_at?->diffForHumans()}}</td>
                                    <td>
                                        <div class="dropdown">
                                            <button aria-expanded="false" aria-haspopup="true" class="btn ripple btn-outline-primary btn-sm" data-toggle="dropdown" type="button">{{__('admin/body.action')}}<i class="fas fa-caret-down notif-text-start"></i></button>
                                            <div class="dropdown-menu tx-13">
                                                <a class="dropdown-item" href="{{route('admin.stockTransfer.show',$value->id)}}"><i class="text-primary ti-eye"></i>&nbsp;&nbsp; {{__('admin/body.view_details')}}</a>
                                                @can('create-transfer')
                                                    @if($value->isEditable())
                                                        <a class="dropdown-item" href="{{route('admin.stockTransfer.edit',$value->id)}}"><i style="color: #0ba360" class="text-success ti-reload"></i>&nbsp;&nbsp; {{__('general.edit')}}</a>
                                                    @endif
                                                    @if($value->isDispatchable())
                                                        <a class="dropdown-item" href="#dispatch{{$value->id}}" data-toggle="modal"><i class="text-warning ti-truck"></i>&nbsp;&nbsp;{{__('admin/body.dispatch')}}</a>
                                                    @endif
                                                    @if($value->isReceivable())
                                                        <a class="dropdown-item" href="{{route('admin.stockTransfer.receive',$value->id)}}"><i class="text-success ti-check-box"></i>&nbsp;&nbsp;{{__('admin/body.receive_transfer')}}</a>
                                                    @endif
                                                @endcan
                                                @can('approve-transfer')
                                                    @if($canChangeStatus)
                                                        <a class="dropdown-item" href="#update_status{{$value->id}}" data-toggle="modal"><i class="text-warning ti-back-right"></i>&nbsp;&nbsp;{{__('admin/body.change_status')}}</a>
                                                    @endif
                                                    @if($canDelete)
                                                        <a class="dropdown-item" href="#delete{{$value->id}}" data-toggle="modal"><i class="text-danger ti-trash"></i>&nbsp;&nbsp; {{__('general.delete')}}</a>
                                                    @endif
                                                @endcan
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @can('approve-transfer')
                                    @include('admin.stockTransfer.delete')
                                    @include('admin.stockTransfer.update_status')
                                @endcan
                                @can('create-transfer')
                                    @if($value->isDispatchable())
                                        @include('admin.stockTransfer.dispatch')
                                    @endif
                                @endcan
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- row closed -->
    </div>
    <!-- Container closed -->
    </div>
    <!-- main-content closed -->
@endsection
@section('js')
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/jquery.dataTables.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/dataTables.dataTables.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/responsive.dataTables.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/jquery.dataTables.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/dataTables.bootstrap4.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/dataTables.buttons.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/buttons.bootstrap4.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/jszip.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/pdfmake.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/vfs_fonts.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/buttons.html5.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/buttons.print.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/buttons.colVis.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/dataTables.responsive.min.js')}}"></script>
    <script src="{{URL::asset('assets/admin/plugins/datatable/js/responsive.bootstrap4.min.js')}}"></script>
    <!--Internal  Datatable js -->
    <script src="{{URL::asset('assets/admin/js/table-data.js')}}"></script>
@endsection

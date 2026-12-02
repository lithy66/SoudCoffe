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
    </div>
    <!-- breadcrumb -->
@endsection
@section('content')

    <!-- فلتر المخزن -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-body">
                    <form action="{{route('admin.stock.batches')}}" method="get" class="form-inline">
                        <label class="ml-2">{{__('admin/sidebar.warehouse')}}</label>
                        <select name="warehouse_id" class="form-control ml-2" onchange="this.form.submit()">
                            <option value="">{{__('general.all').' '.__('admin/sidebar.storage')}}</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{$warehouse->id}}" @selected($warehouseId == $warehouse->id)>{{$warehouse->name}}</option>
                            @endforeach
                        </select>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- table -->
    <div class="row row-sm">
        <div class="col-xl-12">
            <div class="card">
                <div class="card-header pb-0">
                    <div class="d-flex justify-content-between">
                        <div class="d-flex justify-content-start">
                            <img width="30" height="30" class="custom-icon" src={{URL::asset('assets/admin/img/flags/icons8-wholesale-50.png')}} />
                            <h4 class="card-title mg-b-0">{{$header_title}}</h4>
                        </div>
                        <i class="mdi mdi-dots-horizontal text-gray"></i>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table text-md-nowrap" id="example1">
                            <thead>
                            <tr>
                                <th class="wd-5p border-bottom-0"> # </th>
                                <th class="border-bottom-0">{{__('admin/body.batch_number')}}</th>
                                <th class="border-bottom-0">{{__('admin/sidebar.warehouse')}}</th>
                                <th class="border-bottom-0">{{__('admin/sidebar.materials')}}</th>
                                <th class="border-bottom-0">{{__('admin/sidebar.suppliers')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.received_date')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.expiry_date')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.remaining_quantity')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.unit_cost')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.status')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($batches as $value)
                                @php
                                    $status = $value->display_status;
                                    $badge  = ['active' => 'badge-success', 'consumed' => 'badge-secondary', 'expired' => 'badge-danger', 'returned' => 'badge-info'][$status];
                                    $unit   = $value->material?->unit?->name;
                                @endphp
                                <tr class="@if($status == 'expired') bg-pink-transparent @endif">
                                    <td>{{$value->id}}</td>
                                    <td>{{$value->batch_number}}</td>
                                    <td>{{$value->warehouse?->name}}</td>
                                    <td>{{$value->material?->code ? $value->material->code.' - ' : ''}}{{$value->material?->name}}</td>
                                    <td>{{$value->supplier?->company_name}}</td>
                                    <td>{{$value->received_date?->format('Y-m-d')}}</td>
                                    <td>
                                        {{$value->expiry_date?->format('Y-m-d')}}
                                        @if($value->is_expiring_soon)
                                            <span class="badge badge-warning">{{__('admin/body.expiring_soon', ['days' => $value->days_to_expiry])}}</span>
                                        @endif
                                    </td>
                                    <td>{{rtrim(rtrim(number_format($value->remaining_quantity, 3), '0'), '.')}} {{$unit}}</td>
                                    <td>{{number_format($value->unit_cost, 2)}}</td>
                                    <td><span class="badge {{$badge}}">{{__('admin/body.batch_statuses.'.$status)}}</span></td>
                                </tr>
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

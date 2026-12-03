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
                    <form action="{{route('admin.stock.transactions')}}" method="get" class="form-inline">
                        <label class="ml-2">{{__('admin/sidebar.warehouse')}}</label>
                        <select name="warehouse_id" class="form-control ml-2" onchange="this.form.submit()">
                            <option value="">{{__('general.all').' '.__('admin/sidebar.warehouse')}}</option>
                            @foreach($warehouses as $warehouse)
                                <option value="{{$warehouse->id}}" @selected($warehouseId == $warehouse->id)>{{$warehouse->name}}</option>
                            @endforeach
                        </select>
                        <label class="ml-2 mr-3">{{__('admin/body.type')}}</label>
                        <select name="type" class="form-control ml-2" onchange="this.form.submit()">
                            <option value="">{{__('admin/body.all_types')}}</option>
                            @foreach(\App\Models\StockTransaction::TYPES as $t)
                                <option value="{{$t}}" @selected($type == $t)>{{__('admin/body.types.'.$t)}}</option>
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
                            <i class="fa-solid fa-right-left custom-icon"></i>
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
                                <th class="border-bottom-0">{{__('admin/body.transaction_number')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.date')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.type')}}</th>
                                <th class="border-bottom-0">{{__('admin/sidebar.warehouse')}}</th>
                                <th class="border-bottom-0">{{__('admin/sidebar.materials')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.quantity')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.cost_unit')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.total_value')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.batch_number')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.reference')}}</th>
                                <th class="border-bottom-0">{{__('admin/body.performed_by')}}</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($transactions as $value)
                                @php
                                    $in   = $value->direction == 'in';
                                    $unit = $value->material?->unit?->name;
                                    $qty  = rtrim(rtrim(number_format($value->quantity, 3), '0'), '.');
                                @endphp
                                <tr>
                                    <td>{{$value->id}}</td>
                                    <td>{{$value->transaction_number}}</td>
                                    <td>{{$value->created_at?->format('Y-m-d H:i')}}</td>
                                    <td>{{__('admin/body.types.'.$value->transaction_type)}}</td>
                                    <td>{{$value->warehouse?->name}}</td>
                                    <td>{{$value->material?->code ? $value->material->code.' - ' : ''}}{{$value->material?->name}}</td>
                                    <td>
                                        <span class="{{$in ? 'text-success' : 'text-danger'}}" dir="ltr">{{$in ? '+' : '-'}}{{$qty}}</span> {{$unit}}
                                    </td>
                                    <td>{{number_format($value->unit_cost, 2)}}</td>
                                    <td>{{number_format($value->total_cost, 2)}}</td>
                                    <td>{{$value->batch?->batch_number}}</td>
                                    <td>
                                        @if($value->reference_type)
                                            {{__('admin/body.reference_types.'.$value->reference_type)}} #{{$value->reference_id}}
                                        @endif
                                    </td>
                                    <td>{{$value->performer?->name}}</td>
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

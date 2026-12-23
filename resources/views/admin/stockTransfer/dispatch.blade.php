<!-- Modal -->
<div class="modal fade" id="dispatch{{ $value->id }}" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">{{__('admin/body.dispatch')}} {{ $value->transfer_number }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form action="{{route('admin.stockTransfer.dispatch')}}" method="post">
                @csrf
                <div class="modal-body">
                    <p>{{__('admin/body.dispatch_hint')}}</p>
                    <input type="hidden" name="id" value="{{ $value->id }}">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{__('general.close')}}</button>
                    <button type="submit" class="btn btn-primary">{{__('general.confirm')}}</button>
                </div>
            </form>
        </div>
    </div>
</div>

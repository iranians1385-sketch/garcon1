@extends('admin.layouts.main')
@section('title', 'درخواست‌های شارژ پیامکی')
@section('content')
    <div class="quick-card card">
        <div class="card-body">
            <div class="dataTables_wrapper">
                <table class="table table-striped" id="ajax_datatable"
                       data-jsonfile="{{ route('admin.sms-charge-requests.index') }}"
                       data-order-dir="desc">
                    <thead>
                    <tr>
                        <th width="60">#</th>
                        <th>مالک</th>
                        <th>پلن</th>
                        <th>مبلغ</th>
                        <th>تعداد</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th width="110" class="no-sort"></th>
                    </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts_at_top')
    <script type="text/javascript">
        "use strict";
        var QuickMenu = {"page": "membership", "subpage": "sms-charge-requests"};
    </script>
@endpush

@push('scripts_at_bottom')
<script>
    window.smsChargeApprove = function (id) {
        $.ajax({
            url: "{{ url('admin/sms-charge-requests') }}/" + id + "/approve",
            type: "POST",
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                Snackbar.show({ text: res.message || 'تأیید شد', pos: 'bottom-center' });
                $('#ajax_datatable').DataTable().ajax.reload(null, false);
            },
            error: function () {
                Snackbar.show({ text: 'خطا در تأیید', pos: 'bottom-center', actionTextColor: '#fff', backgroundColor: '#e7515a' });
            }
        });
    };

    window.smsChargeReject = function (id) {
        if (!confirm('این درخواست رد شود؟')) return;
        $.ajax({
            url: "{{ url('admin/sms-charge-requests') }}/" + id + "/reject",
            type: "POST",
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                Snackbar.show({ text: res.message || 'رد شد', pos: 'bottom-center' });
                $('#ajax_datatable').DataTable().ajax.reload(null, false);
            },
            error: function () {
                Snackbar.show({ text: 'خطا در رد درخواست', pos: 'bottom-center', actionTextColor: '#fff', backgroundColor: '#e7515a' });
            }
        });
    };

    window.smsChargeDelete = function (id) {
        if (!confirm('این درخواست حذف شود؟')) return;
        $.ajax({
            url: "{{ url('admin/sms-charge-requests') }}/" + id,
            type: "DELETE",
            data: { _token: $('meta[name="csrf-token"]').attr('content') },
            success: function (res) {
                Snackbar.show({ text: res.message || 'حذف شد', pos: 'bottom-center' });
                $('#ajax_datatable').DataTable().ajax.reload(null, false);
            },
            error: function () {
                Snackbar.show({ text: 'خطا در حذف', pos: 'bottom-center', actionTextColor: '#fff', backgroundColor: '#e7515a' });
            }
        });
    };
</script>
@endpush

@extends('admin.layouts.main')
@section('title', 'ارتباط با ما')
@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h4 class="mb-1">ارتباط با ما</h4>
            <p class="text-muted mb-0 small">درخواست‌های تماس از لندینگ و صفحه ارتباط با ما — پیگیری و ثبت نتیجه</p>
        </div>
        @if(($newCount ?? 0) > 0)
            <span class="badge bg-warning text-dark">{{ $newCount }} درخواست جدید</span>
        @endif
    </div>

    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach([
            'all' => 'همه',
            'new' => 'جدید',
            'contacted' => 'تماس گرفته شده',
            'done' => 'پیگیری‌شده',
            'closed' => 'بسته شده',
        ] as $value => $label)
            @php $count = $statusCounts[$value] ?? 0; @endphp
            <a href="{{ $value === 'all' ? route('admin.demo-requests.index') : route('admin.demo-requests.index', ['status' => $value]) }}"
               class="btn btn-sm {{ $activeStatus === $value ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $label }}
                <span class="badge {{ $activeStatus === $value ? 'bg-white text-primary' : 'bg-label-secondary' }} ms-1">{{ $count }}</span>
            </a>
        @endforeach
    </div>

    <div class="quick-card card">
        <div class="card-body">
            <div class="dataTables_wrapper">
                <table class="table table-striped" id="ajax_datatable"
                       data-jsonfile="{{ route('admin.demo-requests.index', request()->only('status')) }}"
                       data-order-dir="desc">
                    <thead>
                    <tr>
                        <th width="55">#</th>
                        <th>نام</th>
                        <th>شماره</th>
                        <th>موضوع</th>
                        <th>منبع</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th width="110" class="no-sort"></th>
                    </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="contactRequestModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">پیگیری درخواست تماس</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body" id="contactRequestModalBody">
                    <div class="text-center text-muted py-4">در حال بارگذاری...</div>
                </div>
                <div class="modal-footer flex-column align-items-stretch">
                    <label class="form-label mb-1" for="contactRequestAdminNote">یادداشت پیگیری</label>
                    <textarea id="contactRequestAdminNote" class="form-control mb-3" rows="3" placeholder="مثلاً: تماس گرفته شد، علاقه‌مند به پلن حرفه‌ای، فردا پیگیری شود..."></textarea>
                    <div class="d-flex flex-wrap gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-primary" onclick="contactRequestUpdateStatus('contacted')">تماس گرفته شد</button>
                        <button type="button" class="btn btn-success" onclick="contactRequestUpdateStatus('done')">پیگیری شد</button>
                        <button type="button" class="btn btn-outline-secondary" onclick="contactRequestUpdateStatus('closed')">بستن</button>
                        <button type="button" class="btn btn-outline-warning" onclick="contactRequestUpdateStatus('new')">بازگشت به جدید</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts_at_top')
    <script type="text/javascript">
        "use strict";
        var QuickMenu = {"page": "membership", "subpage": "demo-requests"};
    </script>
@endpush

@push('scripts_at_bottom')
<script>
    let contactRequestCurrentId = null;

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    window.contactRequestOpen = function (id) {
        contactRequestCurrentId = id;
        $('#contactRequestAdminNote').val('');
        $('#contactRequestModalBody').html('<div class="text-center text-muted py-4">در حال بارگذاری...</div>');
        const modal = new bootstrap.Modal(document.getElementById('contactRequestModal'));
        modal.show();

        $.get("{{ url('admin/demo-requests') }}/" + id, function (data) {
            $('#contactRequestAdminNote').val(data.admin_note || '');
            const phone = escapeHtml(data.phone || '');
            $('#contactRequestModalBody').html(
                '<div class="row g-3 mb-3">' +
                    '<div class="col-md-6"><small class="text-muted d-block">نام</small><strong>' + escapeHtml(data.name || '—') + '</strong></div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">شماره تماس</small><strong dir="ltr"><a href="tel:' + phone + '">' + phone + '</a></strong></div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">موضوع</small><strong>' + escapeHtml(data.subject || '—') + '</strong></div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">منبع</small><strong>' + escapeHtml(data.source_label || '—') + '</strong></div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">وضعیت</small><strong>' + escapeHtml(data.status_label || data.status) + '</strong></div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">تاریخ ثبت</small><strong>' + escapeHtml(data.created_at || '—') + '</strong></div>' +
                    (data.plan_name ? '<div class="col-md-6"><small class="text-muted d-block">پلن</small><strong>' + escapeHtml(data.plan_name) + '</strong></div>' : '') +
                    (data.contacted_at ? '<div class="col-md-6"><small class="text-muted d-block">اولین تماس</small><strong>' + escapeHtml(data.contacted_at) + '</strong></div>' : '') +
                    (data.done_at ? '<div class="col-md-6"><small class="text-muted d-block">اتمام پیگیری</small><strong>' + escapeHtml(data.done_at) + '</strong></div>' : '') +
                '</div>' +
                '<div class="mb-0"><small class="text-muted d-block mb-1">پیام / جزئیات</small>' +
                    '<div class="border rounded p-3 bg-light" style="white-space:pre-wrap;line-height:1.8">' +
                        escapeHtml(data.message || '—') +
                    '</div></div>'
            );
        }).fail(function () {
            $('#contactRequestModalBody').html('<div class="alert alert-danger mb-0">خطا در بارگذاری جزئیات</div>');
        });
    };

    window.contactRequestUpdateStatus = function (status) {
        if (!contactRequestCurrentId) return;
        $.ajax({
            url: "{{ url('admin/demo-requests') }}/" + contactRequestCurrentId + "/status",
            type: "POST",
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: status,
                admin_note: $('#contactRequestAdminNote').val(),
            },
            success: function (res) {
                Snackbar.show({ text: res.message || 'ذخیره شد', pos: 'bottom-center' });
                bootstrap.Modal.getInstance(document.getElementById('contactRequestModal')).hide();
                $('#ajax_datatable').DataTable().ajax.reload(null, false);
            },
            error: function () {
                Snackbar.show({ text: 'خطا در به‌روزرسانی', pos: 'bottom-center', actionTextColor: '#fff', backgroundColor: '#e7515a' });
            }
        });
    };

    window.contactRequestDelete = function (id) {
        if (!confirm('این درخواست حذف شود؟')) return;
        $.ajax({
            url: "{{ url('admin/demo-requests') }}/" + id,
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

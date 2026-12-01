@extends('admin.layouts.main')
@section('title', 'درخواست‌های افزایش فروش')
@section('content')
    @include('admin.sales-boost.includes.nav', ['active' => 'requests', 'pendingCount' => $pendingCount, 'activeStatus' => $activeStatus])

    <div class="d-flex flex-wrap gap-2 mb-3">
        @foreach([
            'all' => 'همه',
            'pending' => 'در انتظار',
            'contacted' => 'تماس گرفته شده',
            'approved' => 'تأیید شده',
            'rejected' => 'رد شده',
        ] as $value => $label)
            <a href="{{ $value === 'all' ? route('admin.sales-boost.requests') : route('admin.sales-boost.requests', ['status' => $value]) }}"
               class="btn btn-sm {{ $activeStatus === $value ? 'btn-primary' : 'btn-outline-secondary' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="quick-card card">
        <div class="card-body">
            <div class="dataTables_wrapper">
                <table class="table table-striped" id="ajax_datatable"
                       data-jsonfile="{{ route('admin.sales-boost.requests', request()->only('status')) }}"
                       data-order-dir="desc">
                    <thead>
                    <tr>
                        <th width="55">#</th>
                        <th>مالک</th>
                        <th>مجموعه</th>
                        <th>نوع راه‌حل</th>
                        <th>هدف / نوع محتوا</th>
                        <th>مخاطب</th>
                        <th>برآورد</th>
                        <th>وضعیت</th>
                        <th>تاریخ</th>
                        <th width="70" class="no-sort"></th>
                    </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="salesBoostModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">بررسی درخواست افزایش فروش</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="بستن"></button>
                </div>
                <div class="modal-body" id="salesBoostModalBody">
                    <div class="text-center text-muted py-4">در حال بارگذاری...</div>
                </div>
                <div class="modal-footer flex-wrap gap-2">
                    <textarea id="salesBoostAdminNote" class="form-control mb-2" rows="2" placeholder="یادداشت ادمین (نتیجه تماس یا دلیل تصمیم)"></textarea>
                    <div class="w-100 d-flex flex-wrap gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-primary" onclick="salesBoostUpdateStatus('contacted')">تماس گرفته شد</button>
                        <button type="button" class="btn btn-outline-danger" onclick="salesBoostUpdateStatus('rejected')">رد درخواست</button>
                        <button type="button" class="btn btn-success" onclick="salesBoostUpdateStatus('approved')">تأیید درخواست</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts_at_top')
    <script type="text/javascript">
        "use strict";
        var QuickMenu = {"page": "sales-boost", "subpage": "sales-boost-requests"};
    </script>
@endpush

@push('scripts_at_bottom')
<script>
    let salesBoostCurrentId = null;
    const salesBoostStatusLabels = {
        pending: 'در انتظار',
        contacted: 'تماس گرفته شد',
        approved: 'تأیید شده',
        rejected: 'رد شده',
    };

    window.salesBoostOpen = function (id) {
        salesBoostCurrentId = id;
        $('#salesBoostAdminNote').val('');
        $('#salesBoostModalBody').html('<div class="text-center text-muted py-4">در حال بارگذاری...</div>');
        const modal = new bootstrap.Modal(document.getElementById('salesBoostModal'));
        modal.show();

        $.get("{{ url('admin/sales-boost/requests') }}/" + id, function (data) {
            $('#salesBoostAdminNote').val(data.admin_note || '');
            const isContent = data.solution_type === 'content_production';
            const filters = (data.filters || []).length
                ? data.filters.map(function (label) { return '<span class="badge bg-label-primary me-1 mb-1">' + label + '</span>'; }).join('')
                : '<span class="text-muted small">ارسال سراسری (بدون فیلتر)</span>';

            const campaignBlocks =
                '<div class="mb-3"><small class="text-muted d-block">متن پیشنهادی پیامک</small><div class="border rounded p-2 bg-light" style="white-space:pre-wrap;line-height:1.8">' + (data.message_body || '—') + '</div></div>' +
                (data.include_link ? '<div class="mb-3"><small class="text-muted d-block">لینک پیامک</small><div class="border rounded p-2 bg-light" dir="ltr"><a href="' + (data.message_link || '#') + '" target="_blank" rel="noopener">' + (data.message_link || '—') + '</a><div class="small text-muted mt-1">هزینه لینک (هر پیامک): ' + Number(data.link_surcharge || 0).toLocaleString('fa-IR') + ' تومان</div></div></div>' : '') +
                '<div class="mb-3"><small class="text-muted d-block">فیلترها</small><div>' + filters + '</div></div>' +
                '<div class="row g-2">' +
                    '<div class="col-md-4"><div class="border rounded p-2"><small class="text-muted d-block">مخاطب</small><strong>' + Number(data.audience_count || 0).toLocaleString('fa-IR') + ' نفر</strong></div></div>' +
                    '<div class="col-md-4"><div class="border rounded p-2"><small class="text-muted d-block">نرخ هر نفر</small><strong>' + Number(data.unit_price || 0).toLocaleString('fa-IR') + ' تومان</strong></div></div>' +
                    '<div class="col-md-4"><div class="border rounded p-2 bg-light"><small class="text-muted d-block">مبلغ برآورد</small><strong class="text-primary">' + Number(data.total_price || 0).toLocaleString('fa-IR') + ' تومان</strong></div></div>' +
                '</div>';

            $('#salesBoostModalBody').html(
                '<div class="mb-3"><span class="badge ' + (isContent ? 'bg-label-secondary' : 'bg-label-primary') + '">' + (data.solution_label || '—') + '</span></div>' +
                '<div class="row g-3 mb-3">' +
                    '<div class="col-md-6"><small class="text-muted d-block">مالک</small><strong>' + (data.user_name || '—') + '</strong>' +
                        (data.user_phone ? '<div dir="ltr" class="small"><a href="tel:' + data.user_phone + '">' + data.user_phone + '</a></div>' : '') + '</div>' +
                    '<div class="col-md-6"><small class="text-muted d-block">مجموعه</small><strong>' + (data.restaurant || '—') + '</strong></div>' +
                    (isContent ? '' : '<div class="col-md-6"><small class="text-muted d-block">زمان پیشنهادی</small><strong>' + (data.preferred_send_at || 'تعیین نشده') + '</strong></div>') +
                    '<div class="col-md-6"><small class="text-muted d-block">وضعیت</small><strong>' + (salesBoostStatusLabels[data.status] || data.status) + '</strong></div>' +
                '</div>' +
                '<div class="mb-3"><small class="text-muted d-block">' + (isContent ? 'نوع محتوا' : 'هدف کمپین') + '</small><strong>' + (data.goal || '—') + '</strong></div>' +
                (data.notes ? '<div class="mb-3"><small class="text-muted d-block">' + (isContent ? 'توضیحات مالک' : 'یادداشت مالک') + '</small><div class="border rounded p-2 bg-light" style="white-space:pre-wrap;line-height:1.8">' + data.notes + '</div></div>' : '') +
                (isContent ? '' : campaignBlocks)
            );
        }).fail(function () {
            $('#salesBoostModalBody').html('<div class="alert alert-danger mb-0">خطا در بارگذاری جزئیات</div>');
        });
    };

    window.salesBoostUpdateStatus = function (status) {
        if (!salesBoostCurrentId) return;
        $.ajax({
            url: "{{ url('admin/sales-boost/requests') }}/" + salesBoostCurrentId + "/status",
            type: "POST",
            data: {
                _token: $('meta[name="csrf-token"]').attr('content'),
                status: status,
                admin_note: $('#salesBoostAdminNote').val(),
            },
            success: function (res) {
                Snackbar.show({ text: res.message || 'ذخیره شد', pos: 'bottom-center' });
                bootstrap.Modal.getInstance(document.getElementById('salesBoostModal')).hide();
                $('#ajax_datatable').DataTable().ajax.reload(null, false);
            },
            error: function () {
                Snackbar.show({ text: 'خطا در به‌روزرسانی', pos: 'bottom-center', actionTextColor: '#fff', backgroundColor: '#e7515a' });
            }
        });
    };
</script>
@endpush

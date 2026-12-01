<div class="slidePanel-content">
    <header class="slidePanel-header">
        <div class="slidePanel-overlay-panel">
            <div class="slidePanel-heading">
                <h2>افزودن پکیج اعتبار پیامکی</h2>
            </div>
            <div class="slidePanel-actions">
                <button id="post_sidePanel_data" class="btn btn-icon btn-primary" title="{{___('Save')}}">
                    <i class="icon-feather-check"></i>
                </button>
                <button class="btn btn-icon btn-default slidePanel-close" title="{{___('Close')}}">
                    <i class="icon-feather-x"></i>
                </button>
            </div>
        </div>
    </header>
    <div class="slidePanel-inner">
        <form action="{{ route('admin.sms-credit-packages.store') }}" method="post" id="sidePanel_form">
            @csrf
            <div class="mb-3">
                <label class="form-label">نام *</label>
                <input type="text" name="name" class="form-control" required>
            </div>
            <div class="mb-3">
                <label class="form-label">دوره *</label>
                <select name="interval" class="form-select" required>
                    <option value="monthly">ماهانه</option>
                    <option value="annual">سالانه</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">قیمت *</label>
                <input type="number" name="price" class="form-control" min="0" value="0" required>
            </div>
            <div class="mb-3">
                <label class="form-label">تعداد پیامک *</label>
                <input type="number" name="sms_count" class="form-control" min="1" value="4000" required>
            </div>
            <div class="mb-3">
                <label class="form-label">نشان (مثلاً ۲ ماه مهمان ما باشید)</label>
                <input type="text" name="badge" class="form-control">
            </div>
            <div class="mb-3">
                <label class="form-label">توضیح</label>
                <textarea name="description" class="form-control" rows="3"></textarea>
            </div>
            <div class="mb-3">
                {{ quick_switch('فعال', 'status', true) }}
            </div>
        </form>
    </div>
</div>

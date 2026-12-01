<div class="slidePanel-content">
    <header class="slidePanel-header">
        <div class="slidePanel-overlay-panel">
            <div class="slidePanel-heading">
                <h2>ویرایش پکیج اعتبار پیامکی</h2>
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
        <form action="{{ route('admin.sms-credit-packages.update', $package->id) }}" method="post" id="sidePanel_form">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label">نام *</label>
                <input type="text" name="name" class="form-control" value="{{ $package->name }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">دوره *</label>
                <select name="interval" class="form-select" required>
                    <option value="monthly" @selected($package->interval === 'monthly')>ماهانه</option>
                    <option value="annual" @selected($package->interval === 'annual')>سالانه</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">قیمت *</label>
                <input type="number" name="price" class="form-control" min="0" value="{{ $package->price }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">تعداد پیامک *</label>
                <input type="number" name="sms_count" class="form-control" min="1" value="{{ $package->sms_count }}" required>
            </div>
            <div class="mb-3">
                <label class="form-label">نشان</label>
                <input type="text" name="badge" class="form-control" value="{{ $package->badge }}">
            </div>
            <div class="mb-3">
                <label class="form-label">توضیح</label>
                <textarea name="description" class="form-control" rows="3">{{ $package->description }}</textarea>
            </div>
            <div class="mb-3">
                {{ quick_switch('فعال', 'status', (bool) $package->status) }}
            </div>
        </form>
    </div>
</div>

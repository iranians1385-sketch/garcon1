<div class="tab-pane" id="quick_sms_credit">
    <form class="ajax_submit_form" data-action="{{ route('admin.settings.update') }}" method="POST">
        <input type="hidden" name="sms_credit_settings" value="1">
        <div class="card">
            <div class="card-header">
                <h5>تنظیمات اعتبار پیامکی</h5>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    {{ quick_switch('کد تایید (OTP) رایگان باشد', 'sms_otp_free', (string) (@$settings->sms_otp_free ?? '1') === '1') }}
                    <small class="form-text">اگر خاموش شود، OTP مجموعه از اعتبار مالک کم می‌شود.</small>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">آستانه هشدار موجودی</label>
                            <input type="number" name="sms_low_balance_threshold" class="form-control" min="1"
                                   value="{{ @$settings->sms_low_balance_threshold ?? 400 }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">کاراکتر در هر پیامک</label>
                            <input type="number" name="sms_chars_per_unit" class="form-control" min="1"
                                   value="{{ @$settings->sms_chars_per_unit ?? 64 }}">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label class="form-label">شماره تأمین‌کننده پیامک</label>
                            <input type="text" name="sms_provider_notify_phone" class="form-control" dir="ltr"
                                   value="{{ @$settings->sms_provider_notify_phone ?? '09020479012' }}">
                        </div>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">قالب پیام درخواست شارژ (به تأمین‌کننده)</label>
                    <textarea name="sms_charge_request_message" class="form-control" rows="5">{{ @$settings->sms_charge_request_message }}</textarea>
                    <small class="form-text">متغیرها: {name} {phone} {package} {count} {price}</small>
                </div>
                <div class="mb-3">
                    <label class="form-label">قالب پیام هشدار موجودی کم (به مالک)</label>
                    <textarea name="sms_low_balance_message" class="form-control" rows="3">{{ @$settings->sms_low_balance_message }}</textarea>
                    <small class="form-text">متغیرها: {balance} {name}</small>
                </div>
                <button type="submit" class="btn btn-primary">{{ ___('Save Changes') }}</button>
            </div>
        </div>
    </form>
</div>

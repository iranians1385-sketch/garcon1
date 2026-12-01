@php
    use App\Models\WaiterCall;

    $callWaiterReasons = WaiterCall::reasonOptions();
    $callWaiterDefaultTable = $defaultTable ?? request('table');
    $callWaiterDefaultTableId = $defaultTableId ?? request('table_id');
    $callWaiterSeatingTables = collect($seatingTables ?? [])->values()->all();
    $callWaiterUseSeatingPicker = count($callWaiterSeatingTables) > 0;
    $callWaiterSource = $source ?? 'menu';
    $callWaiterPart = $part ?? 'all';
    $callWaiterSimpleMode = !empty($simpleMode);
    $callWaiterTitle = $title ?? 'فراخوان گارسون';
@endphp

@if (!empty($postOptions->allow_call_waiter))
    @if (in_array($callWaiterPart, ['all', 'trigger'], true))
    <button type="button" class="cw-trigger-btn {{ $triggerClass ?? 'call-waiter-btn' }}" id="call-the-waiter-btn">
        <i class="fa-solid fa-bell"></i>
        <span>{{ $callWaiterTitle }}</span>
    </button>
    @endif

    @if (in_array($callWaiterPart, ['all', 'modal'], true))
    <div id="call-waiter-box" class="cw-sheet" aria-hidden="true">
        <div class="cw-sheet-backdrop" id="call-waiter-backdrop"></div>
        <div class="cw-sheet-panel" role="dialog" aria-labelledby="call-waiter-title" dir="rtl" lang="fa">
            <div class="cw-sheet-header">
                <div>
                    <p class="cw-sheet-kicker">نیاز به کمک دارید؟</p>
                    <h4 id="call-waiter-title">{{ $callWaiterTitle }}</h4>
                    <p class="cw-sheet-subtitle" id="call-waiter-step-desc">
                        {{ $callWaiterSimpleMode
                            ? ($callWaiterUseSeatingPicker
                                ? 'توضیح درخواست را بنویسید و میز را انتخاب کنید'
                                : 'توضیح درخواست و شماره میز را وارد کنید')
                            : 'مرحله ۱ از ۳ — دلیل درخواست را انتخاب کنید' }}
                    </p>
                </div>
                <button type="button" class="cw-close-btn" id="call-waiter-dismiss" aria-label="بستن">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <div class="cw-stepper" id="call-waiter-stepper" @if($callWaiterSimpleMode) hidden @endif>
                <div class="cw-stepper-item is-active" data-step-indicator="1">
                    <span class="cw-stepper-dot">1</span>
                    <span class="cw-stepper-label">دلیل</span>
                </div>
                <div class="cw-stepper-line"></div>
                <div class="cw-stepper-item" data-step-indicator="2">
                    <span class="cw-stepper-dot">2</span>
                    <span class="cw-stepper-label">میز</span>
                </div>
                <div class="cw-stepper-line"></div>
                <div class="cw-stepper-item" data-step-indicator="3">
                    <span class="cw-stepper-dot">3</span>
                    <span class="cw-stepper-label">تایید</span>
                </div>
            </div>

            <form action="{{ route('restaurant.callTheWaiter', $post->id) }}" id="call-waiter-form" class="cw-form">
                @csrf
                <input type="hidden" name="source" value="{{ $callWaiterSource }}">
                @if (!$callWaiterUseSeatingPicker && !empty($callWaiterDefaultTableId))
                    <input type="hidden" name="table_id" id="call-waiter-table-id" value="{{ (int) $callWaiterDefaultTableId }}">
                @endif

                @if ($callWaiterSimpleMode)
                <input type="hidden" name="reason" value="{{ WaiterCall::REASON_OTHER }}">

                <div class="cw-step-panel is-active" data-step="1">
                    <div class="cw-field-group">
                        <label class="cw-label" for="call-waiter-note">توضیح درخواست شما</label>
                        <textarea
                            id="call-waiter-note"
                            name="note"
                            class="cw-textarea"
                            rows="4"
                            maxlength="500"
                            placeholder="مثلاً لطفاً گارسون برای راهنمایی سفارش به میز ما بیاید..."
                            required
                        ></textarea>
                    </div>

                    <div class="cw-field-group">
                        @include('partials.call-waiter-table-field', [
                            'callWaiterUseSeatingPicker' => $callWaiterUseSeatingPicker,
                            'callWaiterSeatingTables' => $callWaiterSeatingTables,
                            'callWaiterDefaultTable' => $callWaiterDefaultTable,
                            'callWaiterDefaultTableId' => $callWaiterDefaultTableId,
                        ])
                    </div>
                </div>

                <div class="cw-nav">
                    <button type="submit" class="cw-nav-btn cw-nav-submit" id="send-call-waiter">
                        <i class="fa-solid fa-paper-plane"></i>
                        ارسال درخواست
                    </button>
                </div>
                @else
                <div class="cw-step-panel is-active" data-step="1">
                    <label class="cw-label">چرا گارسون را صدا می‌زنید؟</label>
                    <div class="cw-reason-grid">
                        @foreach ($callWaiterReasons as $reasonKey => $reasonMeta)
                            <label class="cw-reason-card">
                                <input type="radio" name="reason" value="{{ $reasonKey }}" {{ $loop->first ? 'checked' : '' }} required>
                                <span class="cw-reason-icon"><i class="fa-solid {{ $reasonMeta['icon'] }}"></i></span>
                                <span class="cw-reason-title">{{ $reasonMeta['label'] }}</span>
                                <span class="cw-reason-desc">{{ $reasonMeta['description'] }}</span>
                            </label>
                        @endforeach
                    </div>

                    <div class="cw-other-explain" id="call-waiter-other-wrap" hidden>
                        <label class="cw-label" for="call-waiter-other-detail">توضیح درخواست شما</label>
                        <textarea
                            id="call-waiter-other-detail"
                            class="cw-textarea"
                            rows="3"
                            maxlength="500"
                            placeholder="لطفاً بنویسید دقیقاً چه کمکی نیاز دارید..."
                        ></textarea>
                        <p class="cw-hint">برای گزینه «سایر» نوشتن توضیح الزامی است.</p>
                    </div>
                </div>

                <div class="cw-step-panel" data-step="2">
                    @include('partials.call-waiter-table-field', [
                        'callWaiterUseSeatingPicker' => $callWaiterUseSeatingPicker,
                        'callWaiterSeatingTables' => $callWaiterSeatingTables,
                        'callWaiterDefaultTable' => $callWaiterDefaultTable,
                        'callWaiterDefaultTableId' => $callWaiterDefaultTableId,
                    ])
                </div>

                <div class="cw-step-panel" data-step="3">
                    <div id="call-waiter-extra-note-wrap">
                        <label class="cw-label" for="call-waiter-note">توضیح بیشتر (اختیاری)</label>
                        <textarea
                            id="call-waiter-note"
                            name="note"
                            class="cw-textarea"
                            rows="3"
                            maxlength="500"
                            placeholder="اگر نکته‌ای هست اینجا بنویسید..."
                        ></textarea>
                    </div>

                    <div class="cw-review-card" id="call-waiter-review">
                        <h5>خلاصه درخواست</h5>
                        <dl>
                            <div><dt>دلیل</dt><dd id="review-reason">—</dd></div>
                            <div><dt>میز</dt><dd id="review-table">—</dd></div>
                            <div><dt>توضیح</dt><dd id="review-note">—</dd></div>
                        </dl>
                    </div>
                </div>

                <div class="cw-nav">
                    <button type="button" class="cw-nav-btn cw-nav-back" id="call-waiter-back" hidden>
                        قبلی
                        <i class="fa-solid fa-arrow-right"></i>

                    </button>
                    <button type="button" class="cw-nav-btn cw-nav-next" id="call-waiter-next">
                        <i class="fa-solid fa-arrow-left"></i>
                        بعدی
                    </button>
                    <button type="submit" class="cw-nav-btn cw-nav-submit" id="send-call-waiter" hidden>
                        <i class="fa-solid fa-paper-plane"></i>
                        ارسال فراخوان
                    </button>
                </div>
                @endif
            </form>

            <div class="cw-success" id="call-waiter-success" hidden>
                <div class="cw-success-icon"><i class="fa-solid fa-circle-check"></i></div>
                <h5>با موفقیت ثبت شد</h5>
                <p id="call-waiter-success-text">گارسون به زودی سر میز شما می‌آید.</p>
                <button type="button" class="cw-submit-btn cw-success-close" id="call-waiter-success-close">باشه، متوجه شدم</button>
            </div>
        </div>
    </div>

    <style>
        .cw-trigger-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            width: 100%;
            border-radius: 999px;
            padding: 0.65rem 1rem;
            border: 1px solid #b45309;
            background: linear-gradient(135deg, #f59e0b, #d97706);
            color: #fff;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            box-shadow: 0 8px 20px rgba(217, 119, 6, 0.25);
        }

        .cw-sheet {
            position: fixed;
            inset: 0;
            z-index: 10050;
            pointer-events: none;
            visibility: hidden;
        }

        .cw-sheet[aria-hidden="false"] {
            pointer-events: auto;
            visibility: visible;
        }

        .cw-sheet[aria-hidden="true"] .cw-sheet-panel {
            transform: translate(-50%, 100%);
        }

        .cw-sheet-backdrop {
            position: absolute;
            inset: 0;
            background: rgba(15, 23, 42, 0.55);
            opacity: 0;
            transition: opacity 0.25s ease;
        }

        .cw-sheet[aria-hidden="false"] .cw-sheet-backdrop { opacity: 1; }

        .cw-sheet-panel {
            position: absolute;
            left: 50%;
            bottom: 0;
            width: min(100%, 460px);
            max-height: min(92vh, 720px);
            overflow: auto;
            transform: translate(-50%, 100%);
            transition: transform 0.28s ease;
            background: #fff;
            border-radius: 20px 20px 0 0;
            box-shadow: 0 -12px 40px rgba(15, 23, 42, 0.18);
            padding: 1rem 1rem calc(1rem + env(safe-area-inset-bottom));
            direction: rtl;
            text-align: right;
        }

        .cw-sheet[aria-hidden="false"] .cw-sheet-panel { transform: translate(-50%, 0); }

        .cw-sheet-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 0.75rem;
            margin-bottom: 0.65rem;
            text-align: right;
        }

        .cw-sheet-kicker {
            margin: 0 0 0.2rem;
            color: #d97706;
            font-size: 0.78rem;
            font-weight: 700;
        }

        .cw-sheet-header h4 {
            margin: 0;
            font-size: 1.1rem;
            color: #111827;
        }

        .cw-sheet-subtitle {
            margin: 0.35rem 0 0;
            color: #6b7280;
            font-size: 0.8rem;
            line-height: 1.55;
        }

        .cw-close-btn {
            border: none;
            background: #f3f4f6;
            color: #4b5563;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            cursor: pointer;
            flex-shrink: 0;
        }

        .cw-stepper {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
            margin: 0.75rem 0 1rem;
            padding: 0.5rem;
            background: #f9fafb;
            border-radius: 12px;
        }

        .cw-stepper-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.2rem;
            min-width: 3rem;
        }

        .cw-stepper-dot {
            width: 1.75rem;
            height: 1.75rem;
            border-radius: 50%;
            display: grid;
            place-items: center;
            font-size: 0.75rem;
            font-weight: 700;
            background: #e5e7eb;
            color: #6b7280;
            transition: all 0.2s ease;
        }

        .cw-stepper-item.is-active .cw-stepper-dot,
        .cw-stepper-item.is-done .cw-stepper-dot {
            background: #f59e0b;
            color: #fff;
        }

        .cw-stepper-item.is-done .cw-stepper-dot::after {
            content: '✓';
        }

        .cw-stepper-item.is-done .cw-stepper-dot {
            font-size: 0;
        }

        .cw-stepper-label {
            font-size: 0.68rem;
            color: #9ca3af;
            font-weight: 600;
        }

        .cw-stepper-item.is-active .cw-stepper-label { color: #b45309; }

        .cw-stepper-line {
            flex: 1;
            max-width: 2.5rem;
            height: 2px;
            background: #e5e7eb;
            margin-bottom: 1rem;
        }

        .cw-step-panel { display: none; }
        .cw-step-panel.is-active { display: block; }

        .cw-label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.84rem;
            font-weight: 600;
            color: #374151;
            text-align: right;
        }

        .cw-reason-grid {
            display: grid;
            gap: 0.5rem;
        }

        .cw-reason-card {
            display: grid;
            grid-template-columns: 1fr auto;
            grid-template-areas:
                "title icon"
                "desc icon";
            gap: 0.15rem 0.65rem;
            padding: 0.65rem 0.75rem;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            cursor: pointer;
            transition: border-color 0.2s ease, background 0.2s ease;
            text-align: right;
            align-items: start;
        }

        .cw-reason-card input { display: none; }

        .cw-reason-card:has(input:checked) {
            border-color: #f59e0b;
            background: #fffbeb;
        }

        .cw-reason-icon {
            grid-area: icon;
            width: 32px;
            height: 32px;
            border-radius: 10px;
            display: grid;
            place-items: center;
            background: #f3f4f6;
            color: #6b7280;
            font-size: 0.85rem;
        }

        .cw-reason-card:has(input:checked) .cw-reason-icon {
            background: #fde68a;
            color: #b45309;
        }

        .cw-reason-title {
            grid-area: title;
            font-size: 0.84rem;
            font-weight: 700;
            color: #111827;
        }

        .cw-reason-desc {
            grid-area: desc;
            font-size: 0.74rem;
            color: #6b7280;
            line-height: 1.45;
        }

        .cw-input, .cw-textarea {
            width: 100%;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            padding: 0.65rem 0.75rem;
            font-size: 0.9rem;
            color: #111827;
            background: #fff;
            box-sizing: border-box;
            direction: rtl;
            text-align: right;
        }

        .cw-input-lg {
            font-size: 1.25rem;
            text-align: center;
            font-weight: 700;
            padding: 0.85rem;
        }

        select.cw-select {
            appearance: none;
            -webkit-appearance: none;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='8' viewBox='0 0 12 8'%3E%3Cpath fill='%236b7280' d='M1.4.6 6 5.2 10.6.6 12 2 6 8 0 2z'/%3E%3C/svg%3E");
            background-repeat: no-repeat;
            background-position: left 0.9rem center;
            padding-left: 2.2rem;
            cursor: pointer;
        }

        .cw-textarea {
            resize: vertical;
            min-height: 72px;
        }

        .cw-hint {
            margin: 0.35rem 0 0;
            font-size: 0.75rem;
            color: #9ca3af;
            text-align: right;
        }

        .cw-field-group + .cw-field-group {
            margin-top: 0.85rem;
        }

        .cw-review-card {
            margin-top: 0.85rem;
            padding: 0.75rem;
            border-radius: 12px;
            background: #f9fafb;
            border: 1px solid #e5e7eb;
        }

        .cw-review-card h5 {
            margin: 0 0 0.5rem;
            font-size: 0.82rem;
            color: #374151;
            text-align: right;
        }

        .cw-review-card dl { margin: 0; }

        .cw-review-card dl > div {
            display: flex;
            justify-content: space-between;
            gap: 0.5rem;
            padding: 0.35rem 0;
            border-bottom: 1px dashed #e5e7eb;
            font-size: 0.8rem;
        }

        .cw-review-card dl > div:last-child { border-bottom: none; }

        .cw-review-card dt {
            color: #6b7280;
            font-weight: 500;
            text-align: right;
        }

        .cw-review-card dd {
            margin: 0;
            color: #111827;
            font-weight: 600;
            text-align: right;
        }

        .cw-nav {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .cw-nav-btn {
            flex: 1;
            border: none;
            border-radius: 999px;
            padding: 0.72rem 1rem;
            font-size: 0.88rem;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
            flex-direction: row-reverse;
        }

        .cw-nav-back {
            background: #f3f4f6;
            color: #374151;
            flex: 0 0 auto;
            min-width: 5.5rem;
        }

        .cw-nav-next, .cw-nav-submit {
            background: #111827;
            color: #fff;
        }

        .cw-nav-btn:disabled { opacity: 0.65; cursor: wait; }

        .cw-submit-btn {
            width: 100%;
            border: none;
            border-radius: 999px;
            padding: 0.75rem 1rem;
            background: #111827;
            color: #fff;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
        }

        .cw-success {
            text-align: right;
            padding: 1.25rem 0.5rem 0.5rem;
        }

        .cw-success-icon {
            font-size: 2.4rem;
            color: #16a34a;
            margin-bottom: 0.5rem;
        }

        .cw-success h5 { margin: 0 0 0.35rem; color: #111827; }

        .cw-success p {
            margin: 0 0 1rem;
            color: #6b7280;
            font-size: 0.86rem;
            line-height: 1.6;
        }

        .cw-error {
            color: #dc2626;
            font-size: 0.82rem;
            margin-top: 0.5rem;
            text-align: right;
        }

        .cw-other-explain {
            margin-top: 0.75rem;
            padding: 0.75rem;
            border-radius: 12px;
            border: 1px solid #fde68a;
            background: #fffbeb;
            text-align: right;
        }

        .cw-form,
        .cw-step-panel {
            text-align: right;
        }

        .cw-success-icon {
            text-align: center;
        }

        body.cw-noscroll {
            overflow: hidden;
            position: fixed;
            width: 100%;
            left: 0;
            right: 0;
        }

        @media (max-width: 380px) {
            .cw-stepper-label { display: none; }
            .cw-stepper-line { max-width: 1.5rem; }
        }
    </style>
    @endif

    @if (in_array($callWaiterPart, ['all', 'modal'], true))
    <script>
        (function initCallWaiterPanel() {
            const $box = $('#call-waiter-box');
            if (!$box.length || $box.data('initialized')) return;
            $box.data('initialized', true);

            const $form = $('#call-waiter-form');
            const $success = $('#call-waiter-success');
            const $back = $('#call-waiter-back');
            const $next = $('#call-waiter-next');
            const $submit = $('#send-call-waiter');
            const $stepDesc = $('#call-waiter-step-desc');
            const isSimpleMode = @json($callWaiterSimpleMode);
            const useSeatingPicker = @json($callWaiterUseSeatingPicker);
            const reasonLabels = @json(collect($callWaiterReasons)->mapWithKeys(fn($m, $k) => [$k => $m['label']]), JSON_UNESCAPED_UNICODE);
            const defaultTable = @json($callWaiterDefaultTable);
            const defaultTableId = @json($callWaiterDefaultTableId ? (int) $callWaiterDefaultTableId : null);
            const REASON_OTHER = 'other';
            const stepTexts = {
                1: 'مرحله ۱ از ۳ — دلیل درخواست را انتخاب کنید',
                2: useSeatingPicker
                    ? 'مرحله ۲ از ۳ — میز را انتخاب کنید'
                    : 'مرحله ۲ از ۳ — شماره میز را وارد کنید',
                3: 'مرحله ۳ از ۳ — بررسی و ارسال درخواست',
            };
            let currentStep = 1;
            let savedScrollY = 0;

            const lockPageScroll = () => {
                savedScrollY = window.scrollY || document.documentElement.scrollTop || 0;
                document.body.style.top = '-' + savedScrollY + 'px';
                document.body.classList.add('cw-noscroll');
            };

            const unlockPageScroll = () => {
                document.body.classList.remove('cw-noscroll');
                document.body.style.top = '';
                window.scrollTo(0, savedScrollY);
            };

            const openPanel = () => {
                $box.attr('aria-hidden', 'false');
                lockPageScroll();
            };

            const closePanel = () => {
                $box.attr('aria-hidden', 'true');
                unlockPageScroll();
            };

            closePanel();

            const getSelectedReason = () => {
                const key = $form.find('input[name="reason"]:checked').val() || $form.find('input[name="reason"]').val();
                return { key, label: reasonLabels[key] || '—' };
            };

            const isOtherReason = () => getSelectedReason().key === REASON_OTHER;

            const isTableSelected = () => {
                const value = $('#call-waiter-table').val();
                if (useSeatingPicker) {
                    return Boolean(value);
                }
                return Number(value) > 0;
            };

            const getTableReviewLabel = () => {
                const $table = $('#call-waiter-table');
                if (useSeatingPicker) {
                    const text = ($table.find('option:selected').text() || '').trim();
                    return text || '—';
                }
                return $table.val() || '—';
            };

            const applyDefaultTable = () => {
                const $table = $('#call-waiter-table');
                if (useSeatingPicker) {
                    if (defaultTableId) {
                        $table.val(String(defaultTableId));
                    }
                    return;
                }
                if (defaultTable) {
                    $table.val(defaultTable);
                    if (defaultTableId) {
                        $table.prop('readonly', true);
                        $('#call-waiter-table-id').val(defaultTableId);
                    }
                }
            };

            const getCombinedNote = () => {
                const otherDetail = ($('#call-waiter-other-detail').val() || '').trim();
                const extraNote = ($('#call-waiter-note').val() || '').trim();

                if (isOtherReason()) {
                    if (otherDetail && extraNote) {
                        return otherDetail + '\n' + extraNote;
                    }
                    return otherDetail || extraNote;
                }

                return extraNote;
            };

            const toggleOtherExplain = () => {
                const isOther = isOtherReason();
                const $wrap = $('#call-waiter-other-wrap');
                const $detail = $('#call-waiter-other-detail');
                const $extraWrap = $('#call-waiter-extra-note-wrap');

                $wrap.prop('hidden', !isOther);
                $detail.prop('required', isOther);

                if (!isOther) {
                    $detail.val('');
                }

                if ($extraWrap.length) {
                    $extraWrap.toggle(!isOther);
                }

                if (currentStep === 3) {
                    updateReview();
                }
            };

            const updateReview = () => {
                const reason = getSelectedReason();
                const table = getTableReviewLabel();
                const note = getCombinedNote() || '—';
                $('#review-reason').text(reason.label);
                $('#review-table').text(table);
                $('#review-note').text(note);
            };

            const goToStep = (step) => {
                if (isSimpleMode) {
                    currentStep = 1;
                    $form.find('.cw-step-panel').removeClass('is-active');
                    $form.find('.cw-step-panel[data-step="1"]').addClass('is-active');
                    $box.find('#call-waiter-stepper').prop('hidden', true);
                    $stepDesc.text(useSeatingPicker
                        ? 'توضیح درخواست را بنویسید و میز را انتخاب کنید'
                        : 'توضیح درخواست و شماره میز را وارد کنید');
                    $back.prop('hidden', true);
                    $next.prop('hidden', true);
                    $submit.prop('hidden', false);
                    return;
                }

                currentStep = step;
                $form.find('.cw-step-panel').removeClass('is-active');
                $form.find(`.cw-step-panel[data-step="${step}"]`).addClass('is-active');
                $box.find('[data-step-indicator]').each(function() {
                    const indicator = Number($(this).data('step-indicator'));
                    $(this).toggleClass('is-active', indicator === step);
                    $(this).toggleClass('is-done', indicator < step);
                });
                $stepDesc.text(stepTexts[step] || '');
                $back.prop('hidden', step === 1);
                $next.prop('hidden', step === 3);
                $submit.prop('hidden', step !== 3);
                if (step === 3) updateReview();
            };

            const showSuccessState = (message) => {
                $form.prop('hidden', true);
                $box.find('#call-waiter-stepper').prop('hidden', true);
                $box.find('.cw-sheet-header').prop('hidden', true);
                $('#call-waiter-success-text').text(message || 'گارسون به زودی سر میز شما می‌آید.');
                $success.prop('hidden', false);
            };

            const resetPanel = () => {
                $form.prop('hidden', false).show()[0].reset();
                $success.prop('hidden', true);
                $box.find('#call-waiter-stepper').prop('hidden', isSimpleMode).show();
                $box.find('.cw-sheet-header').prop('hidden', false).show();
                $form.find('.cw-error').remove();
                $('#call-waiter-other-detail').val('');
                const $firstReason = $form.find('input[name="reason"]').first();
                if ($firstReason.length) $firstReason.prop('checked', true);
                applyDefaultTable();
                toggleOtherExplain();
                goToStep(1);
            };

            const validateStep = (step) => {
                if (isSimpleMode) {
                    const note = ($('#call-waiter-note').val() || '').trim();
                    return note.length >= 3 && isTableSelected();
                }

                if (step === 1) {
                    if (!$form.find('input[name="reason"]:checked').val()) {
                        return false;
                    }
                    if (isOtherReason()) {
                        return ($('#call-waiter-other-detail').val() || '').trim().length >= 3;
                    }
                    return true;
                }
                if (step === 2) {
                    return isTableSelected();
                }
                return true;
            };

            $('#call-the-waiter-btn').on('click', function() {
                resetPanel();
                openPanel();
            });

            $('#call-waiter-dismiss, #call-waiter-backdrop, #call-waiter-success-close').on('click', function() {
                closePanel();
                resetPanel();
            });

            $back.on('click', function() {
                if (currentStep > 1) goToStep(currentStep - 1);
            });

            $next.on('click', function() {
                $form.find('.cw-error').remove();
                if (!validateStep(currentStep)) {
                    const message = currentStep === 1 && isOtherReason()
                        ? 'لطفاً توضیح درخواست خود را بنویسید.'
                        : (currentStep === 2 && useSeatingPicker
                            ? 'لطفاً میز را انتخاب کنید.'
                            : 'لطفاً این مرحله را کامل کنید.');
                    $('<p class="cw-error"></p>').text(message).appendTo($form.find('.cw-nav'));
                    return;
                }
                if (currentStep < 3) goToStep(currentStep + 1);
            });

            $form.find('input[name="reason"]').on('change', function() {
                toggleOtherExplain();
            });

            $('#call-waiter-table, #call-waiter-note, #call-waiter-other-detail').on('input change', function() {
                if (currentStep === 3) updateReview();
            });

            const backdropEl = document.getElementById('call-waiter-backdrop');
            if (backdropEl) {
                backdropEl.addEventListener('touchmove', function(e) {
                    e.preventDefault();
                }, { passive: false });
            }

            $form.on('submit', function(e) {
                e.preventDefault();
                $form.find('.cw-error').remove();
                if (isSimpleMode && !validateStep(1)) {
                    $('<p class="cw-error"></p>').text(
                        useSeatingPicker
                            ? 'لطفاً توضیح درخواست را بنویسید و میز را انتخاب کنید.'
                            : 'لطفاً توضیح درخواست و شماره میز را کامل کنید.'
                    ).appendTo($form.find('.cw-nav'));
                    return;
                }
                if (!validateStep(1)) {
                    goToStep(1);
                    $('<p class="cw-error"></p>').text(
                        isOtherReason() ? 'لطفاً توضیح درخواست خود را بنویسید.' : 'لطفاً دلیل درخواست را انتخاب کنید.'
                    ).appendTo($form.find('.cw-nav'));
                    return;
                }
                if (!validateStep(2)) {
                    goToStep(2);
                    return;
                }
                $submit.prop('disabled', true);

                const payload = $form.serializeArray().filter(function(item) {
                    return item.name !== 'note';
                });
                const combinedNote = getCombinedNote();
                if (combinedNote) {
                    payload.push({ name: 'note', value: combinedNote });
                }

                $.ajax({
                    type: 'POST',
                    url: $form.attr('action'),
                    data: payload,
                    dataType: 'json',
                    success: function(response) {
                        $submit.prop('disabled', false);
                        if (response.success) {
                            showSuccessState(response.message || 'با موفقیت ثبت شد. گارسون به زودی سر میز شما می‌آید.');
                        } else {
                            $('<p class="cw-error"></p>').text(response.message || 'خطا در ارسال').appendTo($form.find('.cw-nav'));
                        }
                    },
                    error: function(xhr) {
                        $submit.prop('disabled', false);
                        const message = xhr.responseJSON?.message || 'خطا در ارسال درخواست';
                        $('<p class="cw-error"></p>').text(message).appendTo($form.find('.cw-nav'));
                    }
                });
            });

            applyDefaultTable();
            toggleOtherExplain();
        })();
    </script>
    @endif
@endif

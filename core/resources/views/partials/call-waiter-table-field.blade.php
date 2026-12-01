@php
    $useSeatingPicker = !empty($callWaiterUseSeatingPicker);
    $tables = $callWaiterSeatingTables ?? [];
    $defaultId = !empty($callWaiterDefaultTableId) ? (int) $callWaiterDefaultTableId : null;
    $defaultNumber = $callWaiterDefaultTable ?? null;
@endphp

@if ($useSeatingPicker)
    <label class="cw-label" for="call-waiter-table">میز شما</label>
    <select
        id="call-waiter-table"
        name="table_id"
        class="cw-input cw-input-lg cw-select"
        required
    >
        <option value="" disabled {{ $defaultId ? '' : 'selected' }}>انتخاب میز</option>
        @foreach ($tables as $table)
            @php
                $tableId = (int) ($table['id'] ?? 0);
                $tableLabel = $table['label'] ?? $table['code'] ?? (string) $tableId;
            @endphp
            <option
                value="{{ $tableId }}"
                {{ $defaultId && $defaultId === $tableId ? 'selected' : '' }}
            >
                {{ $tableLabel }}
            </option>
        @endforeach
    </select>
    <p class="cw-hint">میز سفارش شما به‌صورت پیش‌فرض انتخاب شده؛ در صورت نیاز می‌توانید تغییر دهید.</p>
@else
    <label class="cw-label" for="call-waiter-table">شماره میز شما</label>
    <input
        type="number"
        id="call-waiter-table"
        name="table"
        class="cw-input cw-input-lg"
        min="1"
        inputmode="numeric"
        placeholder="مثلاً ۱۲"
        value="{{ $defaultNumber }}"
        required
    >
    <p class="cw-hint">شماره میز روی میز یا QR شما نوشته شده است.</p>
@endif

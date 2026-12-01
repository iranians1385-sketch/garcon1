@props([
    'id',
    'title',
    'value' => null,
    'translations' => null
])

@php
    $defaultLang = config('app.locale');
    if (!$admin_languages->contains('code', $defaultLang)) {
        $defaultLang = optional($admin_languages->first())->code;
    }
@endphp

<div class="mb-3 form-group">
    <label class="d-flex align-items-end m-b-5" for="{{ $id }}">
        {{ $title }} *
        <div class="d-flex align-items-center translate-picker">
            <i class="fa fa-language"></i>
            <select class="custom-select custom-select-sm ml-1">
                @foreach ($admin_languages as $language)
                    <option value="{{ $language->code }}" @selected($language->code == $defaultLang)>{{ $language->name }}</option>
                @endforeach
            </select>
        </div>
    </label>
    <div class="translate-fields translate-fields-default" style="display: none">
        <input name="{{ $id }}" id="{{ $id }}" type="text" class="form-control" value="{{$value}}" required>
    </div>
    @foreach ($admin_languages as $language)
        <div class="translate-fields translate-fields-{{ $language->code }}"
             @if($language->code != $defaultLang) style="display: none" @endif>
            <input type="text"
                   class="form-control @if($language->code == $defaultLang) translation-input-default @endif"
                   name="translations[{{ $language->code }}][{{ $id }}]"
                   value="{{ !empty($translations->{$language->code}->{$id})
                        ? $translations->{$language->code}->{$id}
                        : $value }}">
        </div>
    @endforeach
</div>

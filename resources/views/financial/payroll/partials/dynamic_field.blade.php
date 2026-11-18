{{-- حقل محسوب من بيانات الموظف، مع خيار التجاوز اليدوي --}}
@php
    $isOverridden = in_array($field, $overridden, true);
    $fieldValue = $isOverridden ? $value($field) : $expected[$field];
@endphp
<div>
    <label for="{{ $field }}" class="block text-sm font-medium text-gray-700">{{ __('word.' . $field) }}</label>
    <input type="number" step="1" min="0" name="{{ $field }}" id="{{ $field }}" value="{{ $fieldValue }}"
        data-expected="{{ $expected[$field] }}" data-kind="{{ $kind }}" @readonly(!$isOverridden)
        class="{{ $inputClass }} js-amount {{ $isOverridden ? 'bg-yellow-50' : $readonlyClass }}">
    <label class="inline-flex items-center mt-1 text-xs text-gray-600">
        <input type="checkbox" name="override[]" value="{{ $field }}" data-input="{{ $field }}" @checked($isOverridden)
            class="js-override rounded border-gray-300 text-blue-600 ml-1">
        تعديل يدوي
        @if ($isOverridden)
            <span class="mr-1 text-gray-400">(المحسوب: {{ number_format($expected[$field]) }})</span>
        @endif
    </label>
</div>

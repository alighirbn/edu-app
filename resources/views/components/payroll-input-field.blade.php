@props([
    'id',
    'name',
    'label',
    'type' => 'number',
    'hasCheckbox' => false,
    'checkboxData' => [],
    'cssClass' => '',
    'width' => 'w-48',
    'value' => null
])

<div class="mx-4 my-4 {{ $width }}">
    <x-input-label for="{{ $id }}" class="{{ $width }} mb-1" :value="__('word.' . $label)" />

    @if($hasCheckbox)
        <div class="inline-flex items-center">
            <input
                type="checkbox"
                id="ch_{{ $id }}"
                class="m-2 payroll-checkbox"
                data-changesource="{{ $checkboxData['changesource'] ?? '' }}"
                data-change="{{ $checkboxData['change'] ?? '' }}"
                data-input="{{ $id }}"
                data-type="{{ $checkboxData['type'] ?? 'static' }}"
                data-sourcetype="{{ $checkboxData['sourcetype'] ?? '' }}"
                data-source="{{ $checkboxData['source'] ?? '' }}"
            >
            <x-text-input
                id="{{ $id }}"
                class="{{ $width }} block mt-1 {{ $cssClass }}"
                type="{{ $type }}"
                name="{{ $name }}"
                :value="old($name) ?? $value"
            />
        </div>
    @else
        <x-text-input
            id="{{ $id }}"
            class="{{ $width }} block mt-1 {{ $cssClass }}"
            type="{{ $type }}"
            name="{{ $name }}"
            :value="old($name) ?? $value"
        />
    @endif

    <x-input-error :messages="$errors->get($name)" class="{{ $width }} mt-2" />
</div>

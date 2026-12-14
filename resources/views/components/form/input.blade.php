{{--
    Text input with its label and error message.
    value: the current value (e.g. of the apartment in the edit form); after a validation error, the old input wins.
--}}
@props([
    'name',
    'label',
    'type' => 'text',
    'hint' => null,
    'value' => null,
])

@php
    $hasError = $errors->has($name);
    $keepsOldValue = $type !== 'password';
@endphp

<div class="flex flex-col gap-2">
    <label for="{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($keepsOldValue) value="{{ (string) old($name, $value) }}" @endif
        @if ($hasError) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif
        {{ $attributes->class([
            'rounded-md border px-3 py-2.5 focus:outline-2',
            'border-stone-400 focus:border-blue-600 focus:outline-blue-600/30' => ! $hasError,
            'border-red-700 focus:outline-red-700/30' => $hasError,
        ]) }}
    >
    @error($name)
        <p id="{{ $name }}-error" class="text-sm text-red-800">{{ $message }}</p>
    @else
        @if ($hint)
            <p class="text-sm text-stone-600">{{ $hint }}</p>
        @endif
    @enderror
</div>

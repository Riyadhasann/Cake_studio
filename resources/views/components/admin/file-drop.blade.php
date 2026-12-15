{{--
    A file picker to drop pictures on or click. With :auto="true" the form is sent as soon as a file is picked or
    dropped (the form then needs no upload button); otherwise the picked names are shown until the form is sent.
--}}
@props([
    'name',
    'id',
    'accept' => 'image/png,image/jpeg,image/webp',
    'multiple' => false,
    'required' => false,
    'auto' => false,
    'text' => null,
    'hint' => null,
])

@php
    $text ??= $multiple ? 'Drop photos here, or click to choose' : 'Drop a picture here, or click to choose';
@endphp

<div x-data="fileDrop(@js((bool) $auto))" {{ $attributes->class('min-w-0') }}>
    <label for="{{ $id }}"
           @dragover.prevent="over = true" @dragleave.prevent="over = false" @drop.prevent="drop($event)"
           :class="over ? 'border-primary bg-mint' : 'border-border bg-white hover:border-primary hover:bg-bg-soft'"
           class="flex cursor-pointer items-center gap-3 rounded-lg border-2 border-dashed border-border bg-white px-3 py-2.5 transition-colors focus-within:border-primary">
        <input id="{{ $id }}" name="{{ $name }}" type="file" accept="{{ $accept }}" class="sr-only"
               @if ($multiple) multiple @endif @if ($required) required @endif
               x-ref="input" @change="picked()">
        <span class="grid size-8 shrink-0 place-items-center rounded-md bg-mint text-primary" aria-hidden="true">
            <svg x-show="!busy" class="size-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4m0 0-4 4m4-4 4 4M4 16v3a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-3"/></svg>
            <svg x-show="busy" x-cloak class="size-4.5 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 3a9 9 0 1 0 9 9" stroke-linecap="round"/></svg>
        </span>
        <span class="min-w-0 text-sm">
            <span class="block truncate font-semibold text-ink" x-text="busy ? 'Uploading ' + names + '…' : (names || @js($text))">{{ $text }}</span>
            <span class="block truncate text-xs text-text-secondary">{{ $hint ?? ($auto ? 'Uploads as soon as you pick it.' : 'PNG, JPG or WebP.') }}</span>
        </span>
    </label>
</div>

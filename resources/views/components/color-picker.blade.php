@props(['colors', 'model', 'live' => false, 'defaultLabel' => null, 'defaultColor' => null])
<div class="flex flex-wrap gap-2" x-data="{ value: $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }}, presets: @js($colors) }">
    @if ($defaultLabel)
        <button
            type="button"
            class="flex h-9 items-center gap-2 rounded-full border border-slate-300 pr-3 pl-1 text-sm ring-offset-2 transition dark:border-slate-600 dark:ring-offset-slate-900"
            :class="{ 'ring-2 ring-slate-400': !value }"
            @click="value = null"
        >
            <span class="flex size-7 items-center justify-center rounded-full" style="background: {{ $defaultColor ?? '#9aa0a6' }}">
                <x-icon name="check" :size="16" class="text-white" x-show="!value" />
            </span>
            {{ $defaultLabel }}
        </button>
    @endif
    @foreach ($colors as $color)
        <button
            type="button"
            class="flex size-9 items-center justify-center rounded-full ring-offset-2 transition dark:ring-offset-slate-900"
            :class="{ 'ring-2 ring-slate-400': value === '{{ $color }}' }"
            style="background: {{ $color }}"
            aria-label="{{ $color }}"
            @click="value = '{{ $color }}'"
        >
            <x-icon name="check" :size="18" class="text-white" x-show="value === '{{ $color }}'" />
        </button>
    @endforeach
    <label class="relative flex size-9 cursor-pointer items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-slate-300 dark:border-slate-600" title="{{ __('common.custom_color') }}" :style="value && !presets.includes(value) ? { background: value, borderStyle: 'solid', borderColor: value } : {}">
        <span class="text-xs font-bold text-slate-500" x-show="!value || presets.includes(value)">+</span>
        <x-icon name="check" :size="18" class="text-white" x-show="value && !presets.includes(value)" />
        <input type="color" :value="value || '#000000'" @input="value = $event.target.value" class="absolute inset-0 cursor-pointer opacity-0" />
    </label>
</div>

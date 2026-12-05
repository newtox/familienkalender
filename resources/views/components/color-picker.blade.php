@props(['colors', 'model', 'live' => false])
<div class="flex flex-wrap gap-2" x-data="{ value: $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }} }">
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
    <label class="relative flex size-9 cursor-pointer items-center justify-center overflow-hidden rounded-full border-2 border-dashed border-slate-300 dark:border-slate-600" title="{{ __('common.custom_color') }}">
        <span class="text-xs font-bold text-slate-500">+</span>
        <input type="color" x-model="value" class="absolute inset-0 cursor-pointer opacity-0" />
    </label>
</div>

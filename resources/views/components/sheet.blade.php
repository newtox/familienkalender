@props(['show', 'close', 'title' => '', 'wide' => false])
<template x-teleport="body">
    <div x-show="{{ $show }}" x-cloak @keydown.escape.window="{{ $show }} && ({{ $close }})" class="relative z-50">
        <div
            x-show="{{ $show }}"
            x-transition.opacity.duration.200ms
            class="fixed inset-0 bg-slate-900/40 backdrop-blur-[1px]"
            @click="{{ $close }}"
        ></div>
        <div
            x-show="{{ $show }}"
            x-transition:enter="transition duration-250 ease-out"
            x-transition:enter-start="translate-y-full sm:translate-y-4 sm:opacity-0"
            x-transition:leave="transition duration-150 ease-in"
            x-transition:leave-end="translate-y-full sm:translate-y-4 sm:opacity-0"
            role="dialog"
            aria-modal="true"
            {{ $attributes->class([
                'fixed inset-x-0 bottom-0 flex max-h-[92dvh] flex-col rounded-t-3xl bg-white shadow-2xl sm:inset-auto sm:top-1/2 sm:left-1/2 sm:max-h-[88dvh] sm:w-full sm:-translate-x-1/2 sm:-translate-y-1/2 sm:rounded-3xl dark:bg-slate-900',
                'sm:max-w-2xl' => $wide,
                'sm:max-w-lg' => ! $wide,
            ]) }}
        >
            <div class="mx-auto mt-2 h-1.5 w-10 shrink-0 rounded-full bg-slate-300 sm:hidden dark:bg-slate-700"></div>
            <div class="flex shrink-0 items-center gap-2 px-4 pt-2 pb-1 sm:px-6 sm:pt-4">
                <h2 class="min-w-0 flex-1 truncate text-lg font-semibold">{{ $title }}</h2>
                {{ $actions ?? '' }}
                <button type="button" class="icon-btn -mr-2" aria-label="{{ __('common.close') }}" @click="{{ $close }}">
                    <x-icon name="close" />
                </button>
            </div>
            <div class="safe-bottom min-h-0 flex-1 overflow-y-auto overscroll-contain px-4 pb-4 sm:px-6 sm:pb-6">
                {{ $slot }}
            </div>
        </div>
    </div>
</template>

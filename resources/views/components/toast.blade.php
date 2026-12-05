@php
    $initial = session('error') ? ['message' => session('error'), 'type' => 'error'] : (session('success') ? ['message' => session('success'), 'type' => 'success'] : null);
@endphp
<div x-data="toast(@js($initial))" @toast.window="show($event.detail)">
    <template x-teleport="body">
        <div
            x-show="message"
            x-cloak
            x-transition:enter="transition duration-200"
            x-transition:enter-start="translate-y-4 opacity-0"
            x-transition:leave="transition duration-200"
            x-transition:leave-end="translate-y-4 opacity-0"
            class="fixed inset-x-4 bottom-24 z-[60] mx-auto max-w-sm rounded-2xl px-4 py-3 text-sm font-medium text-white shadow-lg sm:bottom-6"
            :class="type === 'error' ? 'bg-red-600' : 'bg-slate-900 dark:bg-slate-700'"
            role="status"
            x-text="message"
            @click="message = null"
        ></div>
    </template>
</div>

{{-- Kontainer toast (Alpine store "toast") + flash message server. --}}
<div class="pointer-events-none fixed bottom-5 right-5 z-[60] flex w-full max-w-sm flex-col gap-2.5 px-4 sm:px-0" aria-live="polite"
    x-data x-init="
        @if (session('success')) $store.toast.show(@js(session('success'))); @endif
        @if (session('error')) $store.toast.show(@js(session('error')), 'error'); @endif
    ">
    <template x-for="t in $store.toast.items" :key="t.id">
        <div class="toast-enter pointer-events-auto flex items-start gap-3 rounded-2xl border bg-white p-4 text-sm font-medium shadow-lg"
            :class="{ 'border-emerald-200 text-emerald-800': t.type === 'success', 'border-rose-200 text-rose-800': t.type === 'error', 'border-slate-200 text-slate-700': t.type === 'info' }">
            <span class="mt-0.5 size-2 shrink-0 rounded-full" :class="{ 'bg-emerald-500': t.type === 'success', 'bg-rose-500': t.type === 'error', 'bg-slate-400': t.type === 'info' }"></span>
            <p class="flex-1" x-text="t.message"></p>
            <button type="button" class="text-slate-400 hover:text-slate-700" @click="$store.toast.dismiss(t.id)" aria-label="Tutup">✕</button>
        </div>
    </template>
</div>

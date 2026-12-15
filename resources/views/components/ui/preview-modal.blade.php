{{-- Modal pratinjau iframe (PDF, Google Drive, dsb). Buka dari mana saja:
     @click="$store.preview.open({url:'https://...', raw:'https://...', title:'Nama file', ping:'/log/preview/1'})" --}}
<div x-data x-show="$store.preview.show" x-cloak x-transition.opacity @keydown.escape.window="$store.preview.close()"
     class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/70 p-3 backdrop-blur-sm sm:p-8">
    <div @click.outside="$store.preview.close()" class="flex h-full w-full max-w-6xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="flex items-center gap-3 border-b border-slate-200 px-5 py-3">
            <div class="grid h-9 w-9 place-items-center rounded-lg bg-rose-50 text-rose-600"><i data-lucide="file-text" class="h-5 w-5"></i></div>
            <div class="min-w-0">
                <div class="truncate text-sm font-bold" x-text="$store.preview.title"></div>
                <div class="text-[11px] text-slate-500">Pratinjau</div>
            </div>
            <a :href="$store.preview.raw" target="_blank" rel="noopener" class="ml-auto inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50"><i data-lucide="external-link" class="h-3.5 w-3.5"></i>Buka di tab baru</a>
            <button @click="$store.preview.close()" class="rounded-lg p-2 text-slate-500 hover:bg-slate-100">✕</button>
        </div>
        <div class="relative flex-1 bg-slate-100">
            <div x-show="$store.preview.loading" class="absolute inset-0 grid place-items-center text-sm text-slate-500">
                <div class="flex items-center gap-3"><svg class="h-5 w-5 animate-spin text-brand-600" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" opacity=".25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>Memuat…</div>
            </div>
            <template x-if="$store.preview.show"><iframe :src="$store.preview.url" @load="$store.preview.loading=false" class="relative h-full w-full"></iframe></template>
        </div>
    </div>
</div>

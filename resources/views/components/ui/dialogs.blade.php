{{--
  Dialog konfirmasi + toast. Dipasang sekali di layout.
  - Konfirmasi: tambah atribut di <form>:  data-confirm="Pesan" data-judul="Judul" data-tombol="Ya, hapus" data-tipe="bahaya|info"
  - Toast dari controller: return back()->with('sukses', '...')  atau  ->with('gagal', '...')
  - Toast dari JS: $store.toast.push('Pesan', 'sukses'|'gagal'|'info')
--}}
{{-- ===== TOAST ===== --}}
@foreach (['sukses', 'gagal'] as $k)
    @if (session($k))<div x-data x-init="$store.toast.push(@js(session($k)), '{{ $k }}')"></div>@endif
@endforeach
<div x-data class="pointer-events-none fixed inset-x-4 top-5 z-[70] flex sm:left-auto sm:right-5 sm:w-full sm:max-w-sm flex-col gap-3">
    <template x-for="t in $store.toast.items" :key="t.id">
        <div x-transition.opacity.duration.300ms
             class="pointer-events-auto flex items-start gap-3 rounded-xl border bg-white p-4 shadow-xl"
             :class="{'border-emerald-200': t.tipe==='sukses', 'border-rose-200': t.tipe==='gagal', 'border-brand-200': t.tipe==='info'}">
            <svg class="mt-0.5 h-5 w-5 shrink-0" :class="{'text-emerald-500': t.tipe==='sukses', 'text-rose-500': t.tipe==='gagal', 'text-brand-500': t.tipe==='info'}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <g x-show="t.tipe==='sukses'"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></g>
                <g x-show="t.tipe==='gagal'"><circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/></g>
                <g x-show="t.tipe==='info'"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></g>
            </svg>
            <p class="flex-1 text-sm font-medium text-slate-700" x-text="t.pesan"></p>
            <button @click="$store.toast.hapus(t.id)" class="text-slate-400 hover:text-slate-600">✕</button>
        </div>
    </template>
</div>

{{-- ===== DIALOG KONFIRMASI (pengganti confirm() bawaan browser) ===== --}}
<div x-data x-show="$store.dialog.show" x-cloak @keydown.escape.window="$store.dialog.batal()"
     x-transition:enter="transition ease-out duration-150" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
     x-transition:leave="transition ease-in duration-100" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
     class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true">
    <div @click.outside="$store.dialog.batal()" x-show="$store.dialog.show"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="scale-95 opacity-0" x-transition:enter-end="scale-100 opacity-100"
         class="w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="px-6 pb-2 pt-6 text-center">
            <div class="mx-auto mb-4 grid h-14 w-14 place-items-center rounded-full"
                 :class="$store.dialog.tipe === 'bahaya' ? 'bg-rose-50 text-rose-500 ring-8 ring-rose-50/60' : 'bg-brand-50 text-brand-600 ring-8 ring-brand-50/60'">
                <svg x-show="$store.dialog.tipe === 'bahaya'" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                <svg x-show="$store.dialog.tipe !== 'bahaya'" class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/></svg>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900" x-text="$store.dialog.judul"></h3>
            <p class="mt-1.5 text-sm leading-relaxed text-slate-500" x-text="$store.dialog.pesan"></p>
        </div>
        <div class="flex gap-3 px-6 pb-6 pt-5">
            <button type="button" @click="$store.dialog.batal()" class="flex-1 rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</button>
            <button type="button" @click="$store.dialog.ya()" x-text="$store.dialog.tombol"
                    class="flex-1 rounded-xl px-4 py-2.5 text-sm font-bold text-white shadow-lg transition"
                    :class="$store.dialog.tipe === 'bahaya' ? 'bg-rose-600 shadow-rose-500/30 hover:bg-rose-700' : 'bg-brand-600 shadow-brand-500/30 hover:bg-brand-700'"></button>
        </div>
    </div>
</div>

<script>
    // Form ber-atribut data-confirm memunculkan dialog di atas, bukan confirm() bawaan browser.
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (!f.dataset || !f.dataset.confirm || f.dataset.confirmed === '1') return;
        e.preventDefault();
        Alpine.store('dialog').buka(f);
    }, true);
</script>

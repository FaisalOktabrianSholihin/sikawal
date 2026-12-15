{{-- Lonceng temuan baru. Memeriksa /notifikasi setiap 30 detik dan memunculkan toast bila bertambah. --}}
<div class="relative shrink-0" x-data="notifikasi(@js(route('notifikasi')))" @click.outside="buka=false">
    <button type="button" @click="buka=!buka" class="relative rounded-xl border border-slate-200 bg-white p-2.5 text-slate-600 shadow-sm hover:border-brand-300" :aria-label="jumlah + ' temuan baru'">
        <i data-lucide="bell" class="h-5 w-5"></i>
        <span x-show="jumlah" x-cloak x-text="jumlah" class="absolute -right-1.5 -top-1.5 grid h-5 min-w-5 place-items-center rounded-full bg-rose-600 px-1 text-[11px] font-bold text-white ring-2 ring-white"></span>
    </button>
    <div x-show="buka" x-cloak x-transition class="fixed inset-x-4 top-16 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl sm:absolute sm:inset-x-auto sm:right-0 sm:top-auto sm:mt-2 sm:w-80">
        <div class="border-b border-slate-100 px-4 py-3 text-sm font-bold">Temuan baru</div>
        <template x-for="t in items" :key="t.id">
            <a :href="t.url" class="block border-b border-slate-100 px-4 py-3 hover:bg-slate-50">
                <div class="flex justify-between gap-3 text-sm font-semibold"><span x-text="t.titik"></span><span class="shrink-0 text-xs font-normal text-slate-500" x-text="t.waktu"></span></div>
                <p class="mt-0.5 line-clamp-2 text-xs text-slate-500" x-text="t.catatan"></p>
            </a>
        </template>
        <p x-show="!items.length" class="px-4 py-6 text-center text-sm text-slate-500">Tidak ada temuan yang menunggu.</p>
        <a href="{{ route('temuan.index') }}" class="block px-4 py-3 text-center text-sm font-semibold text-brand-700 hover:bg-brand-50">Lihat semua temuan</a>
    </div>
</div>
<script>
    document.addEventListener('alpine:init', () => Alpine.data('notifikasi', (url) => ({
        buka: false, jumlah: 0, items: [], kenal: null,
        init() { this.muat(); setInterval(() => document.hidden || this.muat(), 30000); },
        async muat() {
            try {
                const r = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!r.ok) return;
                const d = await r.json();
                const baru = this.kenal && d.items.find(t => !this.kenal.includes(t.id));
                if (baru) this.$store.toast.push('Temuan baru di ' + baru.titik, 'gagal');
                this.kenal = d.items.map(t => t.id); this.jumlah = d.jumlah; this.items = d.items;
            } catch (e) { /* koneksi putus: coba lagi pada putaran berikutnya */ }
        },
    })));
</script>

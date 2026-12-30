{{-- Petunjuk pasang untuk iPhone/iPad (Safari tidak punya tombol pasang otomatis). Sekali per layout. --}}
<div x-data x-show="$store.pasang.petunjuk" x-cloak class="fixed inset-0 z-[80] flex items-end justify-center bg-slate-900/50 p-4 sm:items-center" @click.self="$store.pasang.petunjuk=false" @keydown.escape.window="$store.pasang.petunjuk=false">
    <div class="w-full max-w-sm rounded-2xl bg-white p-6 text-slate-800 shadow-xl" role="dialog" aria-modal="true" aria-labelledby="judul-pasang">
        <h2 id="judul-pasang" class="text-lg font-extrabold">Pasang di iPhone atau iPad</h2>
        <ol class="mt-4 space-y-3 text-sm">
            <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">1</span><span>Buka halaman ini di <b>Safari</b>, lalu ketuk tombol <b>Bagikan</b> <i data-lucide="share" class="inline h-4 w-4 align-text-bottom"></i> di bawah atau di atas layar.</span></li>
            <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">2</span><span>Pilih <b>Tambah ke Layar Utama</b> <i data-lucide="square-plus" class="inline h-4 w-4 align-text-bottom"></i>.</span></li>
            <li class="flex gap-3"><span class="grid h-6 w-6 shrink-0 place-items-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">3</span><span>Ketuk <b>Tambah</b>. Ikon SIKAWAL muncul di layar utama.</span></li>
        </ol>
        <button type="button" @click="$store.pasang.petunjuk=false" class="mt-6 w-full rounded-xl bg-brand-600 py-3 text-sm font-bold text-white">Mengerti</button>
    </div>
</div>

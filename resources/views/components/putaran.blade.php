{{--
  Tanda tiap cek untuk satu titik: centang = aman, ! = temuan, angka = belum.
  <x-putaran :p="$p" />   $p dari Shift::progres()
--}}
@props(['p', 'selesai' => false])
<span {{ $attributes->merge(['class' => 'flex shrink-0 items-center gap-1']) }}>
    @foreach ($p->semua as $ke => $s)
        @php
            [$kelas, $ket] = match (true) {
                $s?->status === 'temuan' => ['bg-rose-600 text-white', 'ada temuan pukul '.$s->waktu->format('H.i')],
                (bool) $s => ['bg-brand-500 text-white', 'aman pukul '.$s->waktu->format('H.i')],
                $selesai => ['bg-amber-100 text-amber-800 ring-1 ring-amber-400', 'terlewat'],
                default => ['bg-white text-slate-500 ring-1 ring-slate-300', 'belum'],
            };
        @endphp
        <span title="Cek ke-{{ $ke }}: {{ $ket }}" class="grid h-6 w-6 place-items-center rounded-full text-[11px] font-bold {{ $kelas }}">
            @if ($s)<i data-lucide="{{ $s->status === 'temuan' ? 'triangle-alert' : 'check' }}" class="h-3.5 w-3.5"></i>@else{{ $ke }}@endif
            <span class="sr-only">Cek ke-{{ $ke }}: {{ $ket }}</span>
        </span>
    @endforeach
</span>

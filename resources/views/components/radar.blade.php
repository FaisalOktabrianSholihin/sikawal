{{--
  Radar kelengkapan patroli: satu bulatan = satu titik, urut searah jarum jam dari atas.
  <x-radar :progres="$progres" tema="gelap|terang" class="w-56" />   $progres = [{titik, scan|null}]
--}}
@props(['progres', 'tema' => 'gelap'])
@php
    $n = max(1, $progres->count());
    $cek = $progres->whereNotNull('scan')->count();
    $r = min(13, 260 / $n);
    $gelap = $tema === 'gelap';
@endphp
<svg viewBox="0 0 320 320" role="img" aria-label="{{ $cek }} dari {{ $progres->count() }} titik sudah dicek" {{ $attributes }}>
    <x-radar-rangka :tema="$tema" />
    @foreach ($progres->values() as $i => $p)
        @php
            $x = round(160 + 108 * sin($i * 2 * M_PI / $n), 1);
            $y = round(160 - 108 * cos($i * 2 * M_PI / $n), 1);
            $st = $p->scan?->status;
        @endphp
        <g><title>{{ $p->titik->nama }}: {{ $st === 'temuan' ? 'ada temuan' : ($st ? 'aman' : 'belum dicek') }}</title>
            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" stroke-width="3"
                fill="{{ $st === 'temuan' ? '#e11d48' : ($st ? ($gelap ? 'var(--lime)' : 'var(--b500)') : ($gelap ? 'var(--b900)' : '#fff')) }}"
                stroke="{{ $st ? ($gelap ? 'var(--b900)' : '#fff') : ($gelap ? 'rgba(255,255,255,.5)' : '#cbd5e1') }}"/>
            <g transform="translate({{ $x }} {{ $y }}) scale({{ $r / 13 }})" fill="none" stroke="#fff" stroke-width="2.8" stroke-linecap="round" stroke-linejoin="round">
                @if ($st === 'temuan')<path d="M0 -5.5 V1"/><path d="M0 5.5 h.01"/>@elseif ($st)<path d="m-5.5 .5 3.8 3.8 7-8"/>@endif
            </g>
        </g>
    @endforeach
    <text x="160" y="172" text-anchor="middle" font-size="62" font-weight="800" fill="{{ $gelap ? '#fff' : 'var(--b900)' }}">{{ $cek }}</text>
    <text x="160" y="200" text-anchor="middle" font-size="17" font-weight="600" fill="{{ $gelap ? 'var(--b200)' : '#64748b' }}">dari {{ $progres->count() }} titik</text>
</svg>

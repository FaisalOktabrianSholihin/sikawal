{{-- Dua lingkaran dan garis bidik seperti pada logo. Dipakai di dalam <svg viewBox="0 0 320 320">. --}}
@props(['tema' => 'gelap'])
@php [$kiri, $kanan, $dalam] = $tema === 'gelap' ? ['rgba(255,255,255,.38)', 'var(--lime)', 'rgba(255,255,255,.22)'] : ['var(--b800)', 'var(--lime)', 'var(--b200)']; @endphp
<g fill="none" stroke-width="6">
    <path d="M160 20 A140 140 0 0 0 133 297.4" stroke="{{ $kiri }}"/><path d="M160 20 A140 140 0 0 1 187 297.4" stroke="{{ $kanan }}"/>
    <path d="M2 160 H44" stroke="{{ $kiri }}"/><path d="M276 160 H318" stroke="{{ $kanan }}"/><path d="M160 2 V36" stroke="{{ $kanan }}"/>
    <circle cx="160" cy="160" r="108" stroke="{{ $dalam }}" stroke-width="5"/>
</g>

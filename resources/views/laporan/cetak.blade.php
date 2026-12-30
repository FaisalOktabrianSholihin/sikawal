@php
    $angka = fn ($n) => number_format($n, 0, ',', '.');
    $persen = fn ($n) => $n === null ? '-' : rtrim(rtrim(number_format($n, 1, ',', '.'), '0'), ',').'%';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Laporan Patroli {{ $f->dari->format('Y-m-d') }} sd {{ $f->sampai->format('Y-m-d') }}</title>
<style>
    @page{size:A4;margin:16mm 15mm 18mm}
    *{box-sizing:border-box}
    body{margin:0;background:#e5e7e6;font:10.5pt/1.45 Arial,Helvetica,sans-serif;color:#111}
    .lembar{width:210mm;max-width:100%;min-height:297mm;margin:20px auto;padding:16mm 15mm;background:#fff;box-shadow:0 4px 24px rgba(0,0,0,.15)}
    .kop{display:flex;align-items:center;gap:14px;border-bottom:2.5pt solid #185726;padding-bottom:10px}
    .kop img{height:20mm}.kop b{display:block;font-size:15pt}
    h1{margin:18px 0 2px;text-align:center;font-size:14pt}.periode{margin:0 0 16px;text-align:center}
    h2{margin:20px 0 6px;font-size:11.5pt;break-after:avoid}
    table{width:100%;border-collapse:collapse;font-size:9.5pt}
    th,td{border:.5pt solid #8a948d;padding:4px 6px;text-align:left;vertical-align:top}
    th{background:#e6f0e3;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    thead{display:table-header-group}tr{break-inside:avoid}
    .n{text-align:right;white-space:nowrap}.t{text-align:center}.kurang{font-weight:bold;background:#fdebc8;-webkit-print-color-adjust:exact;print-color-adjust:exact}
    tfoot{display:table-row-group}tfoot td{font-weight:bold}
    .ket{font-size:9pt;color:#444}
    .ttd{display:grid;grid-template-columns:repeat(3,1fr);gap:8mm;margin-top:12mm;text-align:center;break-inside:avoid}
    .ttd .ruang{height:22mm}.ttd .nama{border-top:.75pt solid #111;padding-top:3px;font-weight:bold;min-height:1.6em}
    .lampiran{break-before:page}
    .aksi{position:sticky;top:0;display:flex;justify-content:center;align-items:center;gap:14px;background:#185726;color:#fff;padding:10px;font-size:10pt;z-index:2}
    .aksi button{border:0;border-radius:8px;background:#fff;color:#185726;font:bold 10.5pt Arial;padding:9px 18px;cursor:pointer}
    @media print{body{background:#fff}.aksi{display:none}.lembar{width:auto;min-height:0;margin:0;padding:0;box-shadow:none}}
    @media screen and (max-width:700px){.lembar{padding:16px;overflow-x:auto}}
</style>
</head>
<body>
<div class="aksi"><span>Pilih tujuan "Simpan sebagai PDF" di jendela cetak.</span><button onclick="window.print()">Cetak / simpan PDF</button></div>
<div class="lembar">
    <div class="kop"><img src="{{ asset(config('ui.logo.mark')) }}" alt=""><div><b>{{ $atur['perusahaan'] }}</b>{{ $atur['alamat'] }}</div></div>
    <h1>Laporan Patroli dan Kontrol Titik Pengamanan</h1>
    <p class="periode">{{ $f->dari->translatedFormat('j F Y') }} sampai {{ $f->sampai->translatedFormat('j F Y') }}</p>

    <h2>A. Ringkasan</h2>
    <table><tbody>
        <tr><th style="width:32%">Cakupan</th><td colspan="3">{{ $namaShift }}, {{ $f->titik ? $namaTitik : 'semua titik' }}</td></tr>
        <tr><th>Pengecekan per shift</th><td colspan="3">{{ $putaranTeks }}</td></tr>
        <tr><th>Pengecekan wajib</th><td>{{ $angka($r->target) }}</td><th style="width:25%">Kelengkapan</th><td><b>{{ $persen($r->persen) }}</b></td></tr>
        <tr><th>Pengecekan dilakukan</th><td>{{ $angka($r->tercek) }}</td><th>Terlewat</th><td>{{ $angka($r->terlewat) }}</td></tr>
        <tr><th>Temuan dilaporkan</th><td>{{ $r->temuan->count() }}, selesai {{ $r->temuan->where('status', 'selesai')->count() }}</td><th>GPS bermasalah</th><td>{{ $angka($r->luar) }} scan</td></tr>
    </tbody></table>

    <h2>B. Kelengkapan per titik</h2>
    <table><thead><tr><th>Kode</th><th>Titik</th><th class="n">Wajib</th><th class="n">Dicek</th><th class="n">Terlewat</th><th class="n">Kelengkapan</th><th class="n">Temuan</th></tr></thead>
        <tbody>@foreach ($r->perTitik as $b)<tr><td>{{ $b->titik->kode }}</td><td>{{ $b->titik->nama }}</td><td class="n">{{ $b->target }}</td><td class="n">{{ $b->tercek }}</td><td class="n">{{ $b->terlewat }}</td><td class="n">{{ $persen($b->persen) }}</td><td class="n">{{ $b->temuan }}</td></tr>@endforeach</tbody>
        <tfoot><tr><td colspan="2">Jumlah</td><td class="n">{{ $r->target }}</td><td class="n">{{ $r->tercek }}</td><td class="n">{{ $r->terlewat }}</td><td class="n">{{ $persen($r->persen) }}</td><td class="n">{{ $r->temuan->count() }}</td></tr></tfoot></table>

    <h2>C. Kelengkapan harian (pengecekan dilakukan / wajib)</h2>
    <table><thead><tr><th>Tanggal</th>@foreach ($r->harian->first()->shift as $k => $x)<th class="t">{{ ucfirst($k) }}</th>@endforeach</tr></thead>
        <tbody>@foreach ($r->harian as $h)<tr><td>{{ $h->tanggal->translatedFormat('l, j M Y') }}</td>@foreach ($h->shift as $x)<td class="t {{ $x->selesai && $x->tercek < $x->target ? 'kurang' : '' }}">{{ $x->selesai ? "{$x->tercek} / {$x->target}" : '-' }}</td>@endforeach</tr>@endforeach</tbody></table>
    <p class="ket">Sel berwarna: ada titik yang terlewat. Tanda "-": shift belum selesai atau belum ada data.</p>

    <h2>D. Temuan dan tindak lanjut</h2>
    @if ($r->temuan->isEmpty())<p>Tidak ada temuan pada periode ini.</p>@else
    <table><thead><tr><th>Waktu</th><th>Titik</th><th>Uraian</th><th>Bahaya</th><th>Status</th><th>Tindak lanjut terakhir</th></tr></thead>
        <tbody>@foreach ($r->temuan->reverse() as $t)<tr><td style="white-space:nowrap">{{ $t->waktu->translatedFormat('j M Y') }}<br>{{ $t->waktu->format('H.i') }}</td><td>{{ $t->titik->nama }}</td><td>{{ $t->catatan }}<br><span class="ket">{{ $t->kategori }}, {{ $t->petugas->name }}</span></td><td>{{ config("sikawal.tingkat.{$t->tingkat}.label") }}</td><td>{{ config("sikawal.status_temuan.{$t->status}.label") }}</td><td>{{ $t->status === 'baru' ? 'Belum ada' : $t->riwayat->last()->catatan }}</td></tr>@endforeach</tbody></table>@endif

    <div class="ttd">@foreach ($atur['ttd'] as $x)<div>{{ $x['peran'] }},<div class="ruang"></div><div class="nama">{{ $x['nama'] }}</div>{{ $x['jabatan'] }}</div>@endforeach</div>
    <p class="ket" style="margin-top:10mm">Dibuat dari SIKAWAL pada {{ now()->translatedFormat('j F Y') }} pukul {{ now()->format('H.i') }} oleh {{ auth()->user()->name }}.</p>

    @if ($scan)
        <div class="lampiran"><h2>Lampiran. Log scan</h2>
        <table style="font-size:8.5pt"><thead><tr><th>Waktu scan</th><th>Shift, cek ke</th><th>Titik</th><th>Petugas</th><th>Lokasi</th><th>Kondisi</th></tr></thead>
            <tbody>@foreach ($scan as $s)<tr><td>{{ $s->waktu->format('d/m/Y H.i') }}</td><td>{{ $s->shift_putaran }}</td><td>{{ $s->titik->nama }}</td><td>{{ $s->petugas->name }}</td><td>{{ config("sikawal.gps.{$s->gps}.label") }}{{ $s->jarak !== null ? ', '.$angka($s->jarak).' m' : '' }}</td><td>{{ $s->status === 'temuan' ? 'Ada temuan' : 'Aman' }}</td></tr>@endforeach</tbody></table></div>
    @endif
</div>
</body>
</html>

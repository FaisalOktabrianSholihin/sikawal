<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>QR Titik Patroli SIKAWAL</title>
<script src="https://cdn.jsdelivr.net/npm/qrcode-generator@1.4.4/qrcode.js"></script>
<style>
    @page{size:A4;margin:10mm}
    *{box-sizing:border-box}body{margin:0;background:#e5e7e6;font-family:Arial,Helvetica,sans-serif;color:#12431e}
    .aksi{position:sticky;top:0;display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:14px;background:#185726;color:#fff;padding:10px;font-size:14px;z-index:2}
    .aksi button,.aksi a{border:0;border-radius:8px;background:#fff;color:#185726;font:bold 14px Arial;padding:9px 18px;cursor:pointer;text-decoration:none}.aksi a{background:none;color:#fff;border:1px solid #fff}
    .hal{display:grid;width:190mm;height:276mm;margin:20px auto;gap:6mm;background:#fff;break-after:page}.hal:last-child{break-after:auto}
    .p4{grid-template:1fr 1fr/1fr 1fr}
    .kartu{display:flex;flex-direction:column;align-items:center;justify-content:space-between;border:1.2mm solid #185726;border-radius:6mm;padding:5mm;text-align:center;overflow:hidden}
    .kepala{display:flex;align-items:center;gap:3mm;font-weight:bold;font-size:5mm;letter-spacing:.3mm;text-align:left}.kepala img{height:14mm}.kepala small{display:block;font-size:2.9mm;font-weight:normal;letter-spacing:0}
    .qr{width:58mm}.qr svg{display:block;width:100%;height:auto}
    .nama{font-size:6.4mm;font-weight:bold;line-height:1.15}.kode{font-size:3.6mm;margin-top:1mm}
    .petunjuk{font-size:3.2mm;color:#333}
    .p1 .kartu{padding:14mm}.p1 .qr{width:130mm}.p1 .nama{font-size:14mm}.p1 .kode{font-size:7mm}.p1 .petunjuk{font-size:5.5mm}.p1 .kepala{font-size:11mm}.p1 .kepala img{height:30mm}.p1 .kepala small{font-size:5.5mm}
    @media print{body{background:#fff}.aksi{display:none}.hal{margin:0}}
</style>
</head>
<body>
<div class="aksi"><span>{{ $titik->count() }} QR, {{ $per }} per halaman A4</span><a href="{{ request()->fullUrlWithQuery(['per' => $per === 1 ? 4 : 1]) }}">Ubah ke {{ $per === 1 ? 4 : 1 }} per halaman</a><button onclick="window.print()">Cetak</button></div>
@foreach ($titik->chunk($per) as $hal)
    <div class="hal p{{ $per }}">@foreach ($hal as $t)
        <div class="kartu"><div class="kepala"><img src="{{ asset(config('ui.logo.mark')) }}" alt=""><span>SIKAWAL<small>{{ $perusahaan }}</small></span></div>
            <div class="qr" data-isi="SIKAWAL:{{ $t->token }}"></div>
            <div><div class="nama">{{ $t->nama }}</div><div class="kode">{{ $t->kode }}</div></div><div class="petunjuk">Pindai lewat menu Scan QR di SIKAWAL</div></div>
    @endforeach</div>
@endforeach
<script>document.querySelectorAll('.qr').forEach(e => { const q = qrcode(0, 'Q'); q.addData(e.dataset.isi); q.make(); e.innerHTML = q.createSvgTag({ scalable: true, margin: 4 }); });</script>
</body>
</html>

@extends('layouts.app')
@section('title', 'Log Patroli')
@section('subtitle', 'Semua scan QR yang tercatat')

@section('content')
<div class="space-y-5" x-data="{ s: {} }">
    <x-filter-periode :f="$f" :titik="$titik" :shift="$shift">
        <div><label class="lbl" for="petugas">Petugas</label><select id="petugas" name="petugas" class="field sm:w-44"><option value="">Semua</option>@foreach ($petugas as $p)<option value="{{ $p->id }}" @selected($petugasId === $p->id)>{{ $p->name }}</option>@endforeach</select></div>
        <div><label class="lbl" for="status">Kondisi</label><select id="status" name="status" class="field sm:w-44"><option value="">Semua</option>@foreach (['aman' => 'Aman', 'temuan' => 'Ada temuan', 'luar' => 'GPS bermasalah'] as $k => $l)<option value="{{ $k }}" @selected($status === $k)>{{ $l }}</option>@endforeach</select></div>
    </x-filter-periode>

    <p class="text-sm text-slate-500">{{ number_format($data->total(), 0, ',', '.') }} scan ditemukan</p>

    @if ($data->isEmpty())
        <x-ui.card><x-ui.empty icon="footprints" title="Tidak ada scan pada filter ini" text="Perlebar rentang tanggal atau kosongkan filter lain." /></x-ui.card>
    @else
        <x-ui.table :pagination="$data">
            <x-slot:head>@foreach (['Waktu', 'Titik', 'Shift', 'Petugas', 'Lokasi', 'Kondisi', ''] as $h)<th class="px-5 py-3.5">{{ $h }}</th>@endforeach</x-slot:head>
            @foreach ($data as $s)
                @php $g = config("sikawal.gps.{$s->gps}"); $jarak = $s->jarak !== null ? number_format($s->jarak, 0, ',', '.').' m' : null;
                    $detail = [
                        'titik' => $s->titik->nama, 'waktu' => $s->waktu->translatedFormat('l, j F Y').' pukul '.$s->waktu->format('H.i'), 'petugas' => $s->petugas->name, 'shift' => $s->shift_putaran,
                        'gps' => $g['label'].($jarak ? ", {$jarak} dari titik" : '').($s->akurasi ? " (akurasi ±{$s->akurasi} m)" : ''), 'kondisi' => $s->status === 'temuan' ? 'Ada temuan' : 'Aman',
                        'catatan' => $s->catatan ?: 'Tidak ada catatan', 'foto' => $s->foto ? route('foto', $s->foto) : null, 'temuan' => $s->temuan && auth()->user()->bisa('temuan.lihat') ? route('temuan.show', $s->temuan->id) : null,
                    ]; @endphp
                <tr class="hover:bg-slate-50/70">
                    <td class="whitespace-nowrap px-5 py-3 tabular-nums"><span class="font-semibold">{{ $s->waktu->format('H.i') }}</span><span class="block text-xs text-slate-500">{{ $s->waktu->translatedFormat('j M Y') }}</span></td>
                    <td class="px-5 py-3"><span class="whitespace-nowrap font-semibold">{{ $s->titik->nama }}</span><span class="block text-xs text-slate-500">{{ $s->titik->kode }}</span></td>
                    <td class="whitespace-nowrap px-5 py-3">{{ $s->shift_label }}<span class="block text-xs text-slate-500">Cek ke-{{ $s->putaran }}</span></td>
                    <td class="whitespace-nowrap px-5 py-3">{{ $s->petugas->name }}</td>
                    <td class="whitespace-nowrap px-5 py-3"><x-ui.badge :color="$g['warna']">{{ $g['label'] }}{{ $jarak ? ', '.$jarak : '' }}</x-ui.badge></td>
                    <td class="px-5 py-3"><x-status-scan :scan="$s" /></td>
                    <td class="px-5 py-3 text-right"><x-ui.icon-button icon="eye" :title="'Detail '.$s->titik->nama" @click="s = {{ \Illuminate\Support\Js::from($detail) }}; $dispatch('open-modal','detail')" /></td>
                </tr>
            @endforeach
        </x-ui.table>
    @endif

    <x-ui.modal name="detail" title="Detail scan" icon="footprints">
        <dl class="grid grid-cols-[7rem_1fr] gap-x-4 gap-y-3 text-sm">
            @foreach (['titik' => 'Titik', 'waktu' => 'Waktu', 'shift' => 'Shift', 'petugas' => 'Petugas', 'gps' => 'Lokasi', 'kondisi' => 'Kondisi', 'catatan' => 'Catatan'] as $k => $l)<dt class="text-slate-500">{{ $l }}</dt><dd class="font-semibold" x-text="s.{{ $k }}"></dd>@endforeach
        </dl>
        <template x-if="s.foto"><a :href="s.foto" target="_blank"><img :src="s.foto" alt="Foto bukti" class="mt-5 w-full rounded-xl"></a></template>
        <p x-show="!s.foto" class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Tidak ada foto pada scan ini.</p>
        <template x-if="s.temuan"><a :href="s.temuan" class="mt-5 inline-block text-sm font-bold text-brand-700 underline">Buka tindak lanjut temuan</a></template>
    </x-ui.modal>
</div>
@endsection

{{-- Filter tanggal, shift, dan titik (form GET). Slot = filter tambahan. --}}
@props(['f', 'titik', 'shift', 'tombol' => 'Terapkan'])
<form method="GET" {{ $attributes->merge(['class' => 'grid grid-cols-2 items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex sm:flex-wrap']) }}>
    <div class="min-w-0"><label class="lbl" for="dari">Dari</label><input id="dari" type="date" name="dari" value="{{ $f->dari->toDateString() }}" max="{{ today()->toDateString() }}" class="field sm:w-40"></div>
    <div class="min-w-0"><label class="lbl" for="sampai">Sampai</label><input id="sampai" type="date" name="sampai" value="{{ $f->sampai->toDateString() }}" max="{{ today()->toDateString() }}" class="field sm:w-40"></div>
    <div><label class="lbl" for="shift">Shift</label><select id="shift" name="shift" class="field sm:w-36"><option value="">Semua</option>@foreach ($shift as $s)<option value="{{ $s->key }}" @selected($f->shift === $s->key)>{{ $s->label }}</option>@endforeach</select></div>
    <div><label class="lbl" for="titik">Titik</label><select id="titik" name="titik" class="field sm:w-48"><option value="">Semua</option>@foreach ($titik as $t)<option value="{{ $t->id }}" @selected($f->titik === $t->id)>{{ $t->nama }}</option>@endforeach</select></div>
    {{ $slot }}
    <x-ui.button class="col-span-2 h-[2.875rem]">{{ $tombol }}</x-ui.button>
</form>

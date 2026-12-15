{{-- Field form + label + error + hint.
     Input biasa :  <x-ui.field label="Nama" name="name" :value="$x->name" required hint="..." />
     Select/lainnya: <x-ui.field label="Role" name="role_id" required> <select name="role_id" class="field">..</select> </x-ui.field> --}}
@props(['label', 'name', 'type' => 'text', 'required' => false, 'hint' => null, 'value' => null])
<div {{ $attributes->only('class') }}>
    <label class="lbl" for="{{ $name }}">{{ $label }}@if ($required) *@endif</label>
    @if ($slot->isEmpty())
        <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $value) }}" @required($required)
               {{ $attributes->except('class')->merge(['class' => 'field ' . ($errors->has($name) ? 'err' : '')]) }}>
    @else
        {{ $slot }}
    @endif
    @error($name)<p class="mt-1 text-xs text-rose-600">{{ $message }}</p>@enderror
    @if ($hint)<p class="mt-1 text-xs text-slate-400">{{ $hint }}</p>@endif
</div>

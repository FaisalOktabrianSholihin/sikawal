{{-- Tabel standar + paginasi.
     <x-ui.table :pagination="$data">
        <x-slot:head> <th class="px-5 py-3.5">Nama</th> <x-ui.th-sort label="Role" col="role" :sort="$sort" :dir="$dir" /> </x-slot:head>
        @foreach ($data as $x) <tr class="hover:bg-slate-50/70"> <td class="px-5 py-3">..</td> </tr> @endforeach
     </x-ui.table> --}}
@props(['pagination' => null])
<div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr>{{ $head }}</tr></thead>
            <tbody class="divide-y divide-slate-100">{{ $slot }}</tbody>
        </table>
    </div>
    @if ($pagination && method_exists($pagination, 'hasPages') && $pagination->hasPages())
        <div class="border-t border-slate-100 px-5 py-4">{{ $pagination->links() }}</div>
    @endif
</div>

<?php

namespace App\Http\Controllers;

use App\Models\Scan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Foto bukti disimpan di storage/app/private/patroli (bukan folder public). Hanya pengawas dan
 * petugas yang mengambil fotonya yang bisa membuka.
 */
class FotoController extends Controller
{
    public function __invoke(Request $request, string $nama)
    {
        $scan = Scan::where('foto', $nama)->firstOrFail();
        abort_unless($scan->user_id === $request->user()->id || $request->user()->bisa(['log.lihat', 'temuan.lihat']), 403);
        abort_unless(Storage::disk('local')->exists("patroli/{$nama}"), 404);

        return Storage::disk('local')->response("patroli/{$nama}", null, ['Cache-Control' => 'private, max-age=86400']);
    }
}

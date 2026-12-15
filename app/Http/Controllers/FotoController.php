<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/** Foto bukti disimpan di storage/app/private (bukan folder public), jadi hanya bisa dibuka setelah login. */
class FotoController extends Controller
{
    public function __invoke(string $nama)
    {
        abort_unless(Storage::disk('local')->exists("patroli/{$nama}"), 404);

        return Storage::disk('local')->response("patroli/{$nama}", null, ['Cache-Control' => 'private, max-age=86400']);
    }
}

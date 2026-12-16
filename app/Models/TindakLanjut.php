<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TindakLanjut extends Model
{
    protected $table = 'tindak_lanjut';

    public $timestamps = false;

    protected $fillable = ['user_id', 'status', 'catatan', 'waktu'];

    protected $casts = ['waktu' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function oleh(): Attribute
    {
        return Attribute::get(fn () => $this->user->name);
    }
}

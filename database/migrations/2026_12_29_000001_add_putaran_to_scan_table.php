<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Satu titik dicek beberapa kali per shift (putaran). Scan lama dianggap putaran 1. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('scan', function (Blueprint $table) {
            $table->unsignedTinyInteger('putaran')->default(1)->after('shift');
            $table->unique(['tanggal', 'shift', 'titik_id', 'putaran'], 'scan_titik_putaran_unique');
        });
        Schema::table('scan', function (Blueprint $table) {
            $table->dropUnique(['tanggal', 'shift', 'titik_id']);
        });
    }

    public function down(): void
    {
        Schema::table('scan', function (Blueprint $table) {
            $table->unique(['tanggal', 'shift', 'titik_id']);
        });
        Schema::table('scan', function (Blueprint $table) {
            $table->dropUnique('scan_titik_putaran_unique');
            $table->dropColumn('putaran');
        });
    }
};

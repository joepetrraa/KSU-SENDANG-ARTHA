<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->date('tanggal_mulai')
                ->nullable()
                ->change();

            $table->string('status')
                ->default('menunggu')
                ->change();

            $table->text('catatan_admin')
                ->nullable()
                ->after('status');

            $table->date('tanggal_keputusan')
                ->nullable()
                ->after('catatan_admin');
        });

        // Pengajuan lama tetap dianggap pinjaman berjalan.
        // Hanya pengajuan baru yang menggunakan status menunggu.
    }

    public function down(): void
    {
        Schema::table('pinjaman', function (Blueprint $table) {
            $table->dropColumn([
                'catatan_admin',
                'tanggal_keputusan',
            ]);

            $table->date('tanggal_mulai')
                ->nullable(false)
                ->change();

            $table->string('status')
                ->default('berjalan')
                ->change();
        });
    }
};

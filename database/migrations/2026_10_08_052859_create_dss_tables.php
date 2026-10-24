<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('anggota', function (Blueprint $table) {
            $table->id();
            $table->string('kode_anggota')->unique();
            $table->string('nama');
            $table->string('pekerjaan');
            $table->unsignedBigInteger('penghasilan_bulanan');
            $table->string('no_telepon', 20)->nullable();
            $table->string('alamat')->nullable();
            $table->date('tanggal_bergabung');
            $table->timestamps();
        });

        Schema::create('pinjaman', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_id')->constrained('anggota')->cascadeOnDelete();
            $table->string('kode_pinjaman')->unique();
            $table->unsignedBigInteger('jumlah_pinjaman');
            $table->unsignedTinyInteger('tenor_bulan');
            $table->decimal('bunga_persen', 5, 2); // bunga flat total
            $table->string('tujuan');
            $table->boolean('jaminan')->default(false);
            $table->date('tanggal_mulai');
            $table->string('status')->default('berjalan'); // berjalan | lunas | gagal
            $table->timestamps();
        });

        Schema::create('angsuran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjaman')->cascadeOnDelete();
            $table->unsignedTinyInteger('angsuran_ke');
            $table->date('jatuh_tempo');
            $table->unsignedBigInteger('jumlah_tagihan');
            $table->unsignedBigInteger('jumlah_bayar')->default(0);
            $table->date('tanggal_bayar')->nullable();
            $table->timestamps();
        });

        Schema::create('model_weights', function (Blueprint $table) {
            $table->id();
            $table->json('features');    // urutan & nama fitur
            $table->json('weights');     // bobot hasil pelatihan
            $table->json('means');
            $table->json('stds');
            $table->double('bias');
            $table->double('accuracy');
            $table->timestamp('trained_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angsuran');
        Schema::dropIfExists('pinjaman');
        Schema::dropIfExists('anggota');
        Schema::dropIfExists('model_weights');
    }
};

<?php

namespace Database\Seeders;

use App\Models\Anggota;
use App\Models\Pinjaman;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
    ['email' => 'admin@ksu.id'],
    [
        'name'     => 'Admin KSU',
        'password' => Hash::make('admin123'),
        'role'     => 'admin',
    ]
);

        // Jika data anggota sudah ada, hentikan agar data dummy tidak duplikat
        if (Anggota::exists()) {
            return;
        }

        $gaji = [ 'PNS' => 5_200_000, 'Guru' => 4_300_000, 'Karyawan Swasta' => 3_500_000, 'Pedagang' => 3_100_000, 'Wiraswasta' => 2_800_000, 'Petani' => 2_200_000, ];$nama = ['Suprapto Handoyo','Siti Aminah','Joko Sasongko','Rina Marlina','Ahmad Fauzi',
            'Dewi Kartika','Bambang Setiawan','Nur Hidayah','Slamet Riyadi','Endang Sulastri',
            'Hendra Gunawan','Tri Wahyuni','Agus Prasetyo','Lilis Suryani','Doni Kurniawan',
            'Yuli Astuti','Rudi Hartono','Fitri Handayani','Wawan Setiawan','Ratna Kusuma',
            'Iwan Santoso','Maya Sari','Teguh Widodo','Nanik Haryanti','Gunawan Wibisono',
            'Sri Rejeki','Dedi Mulyadi','Wiwik Wahyuni','Hariyanto Putra','Sulistyowati',
            'Eko Purnomo','Nur Aini Kholifah','Sugiyanto','Retno Palupi','Zainal Arifin',
            'Ani Rahmawati','Purwanto Adi','Siti Maisaroh','Budi Utomo','Sri Wahyuni',
            'Cahyo Nugroho','Lestari Ningsih','Marno Wijaya','Puji Lestari','Sarwo Edhi',
            'Tutik Handayani','Sugeng Wardoyo','Imroatus Sholikhah','Kiptiyah','Suwarto'];
        $tujuan = ['Modal Usaha', 'Renovasi Rumah', 'Pendidikan', 'Biaya Kesehatan', 'Modal Dagang', 'Keperluan Keluarga'];$tenorList = [6, 12, 18, 24, 36];
        $bungaList = [8, 10, 12, 14];$stabilList = ['PNS', 'Guru', 'Karyawan Swasta'];

        $noAnggota =$noPinjaman = 0;
        $hariIni = now()->startOfDay();

        foreach ($nama as $n) {$noAnggota++;
            $pekerjaan = array_rand($gaji);
            $penghasilan = (int) (round($gaji[$pekerjaan] * mt_rand(80, 130) / 100 / 10000) * 10000);$disiplin = mt_rand(5, 95) / 100; // sifat kedisiplinan anggota (0–1)
            $bergabung =$hariIni->copy()->subDays(mt_rand(300, 2900));

            $anggota = Anggota::create([
                'kode_anggota' => 'ANG-' . str_pad($noAnggota, 3, '0', STR_PAD_LEFT),
                'nama' => $n,
                'pekerjaan' => $pekerjaan,
                'penghasilan' => $penghasilan,
                'disiplin' => $disiplin,
                'bergabung' => $bergabung,
            ]);
        }
    }
}

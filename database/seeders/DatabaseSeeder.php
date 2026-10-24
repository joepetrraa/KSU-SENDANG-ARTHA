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
        User::create([
            'name'     => 'Admin KSU',
            'email'    => 'admin@ksu.id',
            'password' => Hash::make('admin123'),
        ]);

        $gaji = [
            'PNS' => 5_200_000, 'Guru' => 4_300_000, 'Karyawan Swasta' => 3_500_000,
            'Pedagang' => 3_100_000, 'Wiraswasta' => 2_800_000, 'Petani' => 2_200_000,
        ];
        $nama = ['Suprapto Handoyo','Siti Aminah','Joko Sasongko','Rina Marlina','Ahmad Fauzi',
            'Dewi Kartika','Bambang Setiawan','Nur Hidayah','Slamet Riyadi','Endang Sulastri',
            'Hendra Gunawan','Tri Wahyuni','Agus Prasetyo','Lilis Suryani','Doni Kurniawan',
            'Yuli Astuti','Rudi Hartono','Fitri Handayani','Wawan Setiawan','Ratna Kusuma',
            'Iwan Santoso','Maya Sari','Teguh Widodo','Nanik Haryanti','Gunawan Wibisono',
            'Sri Rejeki','Dedi Mulyadi','Wiwik Wahyuni','Hariyanto Putra','Sulistyowati',
            'Eko Purnomo','Nur Aini Kholifah','Sugiyanto','Retno Palupi','Zainal Arifin',
            'Ani Rahmawati','Purwanto Adi','Siti Maisaroh','Budi Utomo','Sri Wahyuni',
            'Cahyo Nugroho','Lestari Ningsih','Marno Wijaya','Puji Lestari','Sarwo Edhi',
            'Tutik Handayani','Sugeng Wardoyo','Imroatus Sholikhah','Kiptiyah','Suwarto'];
        $tujuan = ['Modal Usaha', 'Renovasi Rumah', 'Pendidikan', 'Biaya Kesehatan', 'Modal Dagang', 'Keperluan Keluarga'];
        $tenorList = [6, 12, 18, 24, 36];
        $bungaList = [8, 10, 12, 14];
        $stabilList = ['PNS', 'Guru', 'Karyawan Swasta'];

        $noAnggota = $noPinjaman = 0;
        $hariIni = now()->startOfDay();

        foreach ($nama as $n) {
            $noAnggota++;
            $pekerjaan = array_rand($gaji);
            $penghasilan = (int) (round($gaji[$pekerjaan] * mt_rand(80, 130) / 100 / 10000) * 10000);
            $disiplin = mt_rand(5, 95) / 100; // sifat kedisiplinan anggota (0–1)
            $bergabung = $hariIni->copy()->subDays(mt_rand(300, 2900));

            $anggota = Anggota::create([
                'kode_anggota' => 'ANG-' . str_pad($noAnggota, 3, '0', STR_PAD_LEFT),
                'nama' => $n,
                'pekerjaan' => $pekerjaan,
                'penghasilan_bulanan' => $penghasilan,
                'no_telepon' => '08' . mt_rand(11, 89) . mt_rand(1000000, 9999999),
                'alamat' => 'Dusun Sendang No. ' . mt_rand(1, 120) . ', Sendang, Tulungagung',
                'tanggal_bergabung' => $bergabung,
            ]);

            $telatSebelumnya = 0;
            $mulai = $bergabung->copy()->addDays(mt_rand(30, 120));

            foreach (range(1, mt_rand(1, 3)) as $urut) {
                if ($mulai->gte($hariIni)) break;

                $noPinjaman++;
                $plafon = mt_rand(20, 280) * 100_000;
                $tenor = $tenorList[array_rand($tenorList)];
                $bunga = $bungaList[array_rand($bungaList)];
                $jaminan = $plafon > 15_000_000 ? mt_rand(1, 100) > 25 : mt_rand(1, 100) > 75;
                $stabil = in_array($pekerjaan, $stabilList);
                $tagihan = (int) round($plafon * (1 + $bunga / 100) / $tenor);
                $dsr = $tagihan / max($penghasilan, 1);

                // Peluang gagal dipengaruhi DSR, kedisiplinan, dan riwayat telat.
                $pGagal = 0.015
                    + 0.9 * ($dsr ** 1.3)
                    + 0.22 * (1 - $disiplin)
                    + 0.04 * $telatSebelumnya
                    - ($jaminan ? 0.03 : 0)
                    - ($stabil ? 0.02 : 0);
                $pGagal = max(0.01, min(0.85, $pGagal));

                $undian = mt_rand() / mt_getrandmax();
                $selesai = $mulai->copy()->addMonthsNoOverflow($tenor);
                $bulanBerjalan = (int) floor($mulai->diffInDays($hariIni) / 30);

                if ($selesai->lte($hariIni)) {
                    $status = $undian < $pGagal ? 'gagal' : 'lunas';
                } elseif ($bulanBerjalan >= 3 && $undian < $pGagal * 0.9) {
                    $status = 'gagal'; // berhenti bayar di tengah jalan
                } else {
                    $status = 'berjalan';
                }

                $pinjaman = Pinjaman::create([
                    'anggota_id' => $anggota->id,
                    'kode_pinjaman' => 'PJM-' . str_pad($noPinjaman, 4, '0', STR_PAD_LEFT),
                    'jumlah_pinjaman' => $plafon,
                    'tenor_bulan' => $tenor,
                    'bunga_persen' => $bunga,
                    'tujuan' => $tujuan[array_rand($tujuan)],
                    'jaminan' => $jaminan,
                    'tanggal_mulai' => $mulai->copy(),
                    'status' => $status,
                ]);

                $gagalPada = max(1, (int) round($tenor * (0.3 + mt_rand() / mt_getrandmax() * 0.5)));
                $baris = [];

                foreach (range(1, $tenor) as $ke) {
                    $jatuhTempo = $mulai->copy()->addMonthsNoOverflow($ke);

                    if ($jatuhTempo->gt($hariIni)) {
                        $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, 0, null);
                        continue;
                    }

                    if ($status === 'gagal' && $ke >= $gagalPada) {
                        $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, 0, null);
                        continue;
                    }

                    if ($status === 'berjalan') {
                        $undianBayar = mt_rand(1, 100);
                        if ($undianBayar <= $disiplin * 100) {
                            $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, $tagihan, $jatuhTempo->copy()->subDays(mt_rand(0, 3)));
                        } elseif ($undianBayar <= $disiplin * 100 + (1 - $disiplin) * 55) {
                            $telatSebelumnya++;
                            $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, $tagihan, $jatuhTempo->copy()->addDays(mt_rand(1, 25)));
                        } else {
                            $telatSebelumnya++;
                            $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, 0, null);
                        }
                        continue;
                    }

                    // Pinjaman lunas / gagal sebelum titik berhenti: kepatuhan mengikuti sifat disiplin.
                    if (mt_rand(1, 100) <= $disiplin * 100 + 15) {
                        $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, $tagihan, $jatuhTempo->copy()->subDays(mt_rand(0, 4)));
                    } else {
                        $telatSebelumnya++;
                        $baris[] = $this->baris($pinjaman->id, $ke, $jatuhTempo, $tagihan, $tagihan, $jatuhTempo->copy()->addDays(mt_rand(1, 30)));
                    }
                }

                DB::table('angsuran')->insert($baris);

                $mulai = $selesai->addDays(mt_rand(30, 200));
            }
        }
    }

    private function baris(int $pinjamanId, int $ke, $jatuhTempo, int $tagihan, int $bayar, $tanggalBayar): array
    {
        return [
            'pinjaman_id' => $pinjamanId,
            'angsuran_ke' => $ke,
            'jatuh_tempo' => $jatuhTempo->toDateString(),
            'jumlah_tagihan' => $tagihan,
            'jumlah_bayar' => $bayar,
            'tanggal_bayar' => $tanggalBayar?->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}

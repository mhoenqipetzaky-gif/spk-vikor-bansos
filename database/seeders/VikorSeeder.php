<?php

namespace Database\Seeders;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use Illuminate\Database\Seeder;

class VikorSeeder extends Seeder
{
    public function run(): void
    {
        $kriterias = [
            ['kode' => 'C1', 'nama' => 'Penghasilan Bulanan', 'tipe' => 'cost', 'bobot' => 0.30],
            ['kode' => 'C2', 'nama' => 'Jumlah Tanggungan', 'tipe' => 'benefit', 'bobot' => 0.25],
            ['kode' => 'C3', 'nama' => 'Kondisi Rumah', 'tipe' => 'benefit', 'bobot' => 0.20],
            ['kode' => 'C4', 'nama' => 'Status Pekerjaan', 'tipe' => 'benefit', 'bobot' => 0.15],
            ['kode' => 'C5', 'nama' => 'Kepemilikan Aset', 'tipe' => 'cost', 'bobot' => 0.10],
        ];

        $kriteriaMap = [];
        foreach ($kriterias as $k) {
            $item = Kriteria::updateOrCreate(['kode' => $k['kode']], $k);
            $kriteriaMap[$k['kode']] = $item->id;
        }

        $alternatifs = [
            ['nik' => '3404010101850001', 'nama' => 'Siti Aminah', 'alamat' => 'RT 01 / RW 02'],
            ['nik' => '3404010202820002', 'nama' => 'Budi Santoso', 'alamat' => 'RT 02 / RW 02'],
            ['nik' => '3404010303790003', 'nama' => 'Rina Wijaya', 'alamat' => 'RT 03 / RW 01'],
            ['nik' => '3404010404880004', 'nama' => 'Ahmad Fauzi', 'alamat' => 'RT 01 / RW 03'],
            ['nik' => '3404010505900005', 'nama' => 'Dewi Lestari', 'alamat' => 'RT 04 / RW 02'],
            ['nik' => '3404010606750006', 'nama' => 'Joko Prasetyo', 'alamat' => 'RT 02 / RW 01'],
        ];

        $scores = [
            '3404010101850001' => ['C1' => 1, 'C2' => 5, 'C3' => 4, 'C4' => 5, 'C5' => 1],
            '3404010202820002' => ['C1' => 3, 'C2' => 3, 'C3' => 3, 'C4' => 3, 'C5' => 3],
            '3404010303790003' => ['C1' => 2, 'C2' => 4, 'C3' => 5, 'C4' => 4, 'C5' => 2],
            '3404010404880004' => ['C1' => 4, 'C2' => 2, 'C3' => 2, 'C4' => 2, 'C5' => 4],
            '3404010505900005' => ['C1' => 2, 'C2' => 5, 'C3' => 3, 'C4' => 4, 'C5' => 1],
            '3404010606750006' => ['C1' => 5, 'C2' => 1, 'C3' => 1, 'C4' => 1, 'C5' => 5],
        ];

        foreach ($alternatifs as $a) {
            $alt = Alternatif::updateOrCreate(['nik' => $a['nik']], $a);
            foreach ($scores[$a['nik']] as $kode => $nilai) {
                Penilaian::updateOrCreate(
                    ['alternatif_id' => $alt->id, 'kriteria_id' => $kriteriaMap[$kode]],
                    ['nilai' => $nilai]
                );
            }
        }
    }
}
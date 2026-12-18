<?php

namespace App\Http\Controllers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\Penilaian;
use App\Models\Penyaluran;
use App\Services\VikorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VikorController extends Controller
{
    public function publicIndex(Request $request, VikorService $vikorService): View
    {
        return $this->renderDashboard($request, $vikorService, true);
    }

    public function index(Request $request, VikorService $vikorService): View
    {
        return $this->renderDashboard($request, $vikorService, false);
    }

    private function renderDashboard(Request $request, VikorService $vikorService, bool $isPublic): View
    {
        $v = max(0, min(1, (float) $request->input('v', 0.5)));
        $kuota = max(1, (int) $request->input('kuota', 3));
        $periode = $request->input('periode', 'Tahap 1');

        $kriterias = Kriteria::orderBy('kode')->get();
        $alternatifs = Alternatif::orderBy('nama')->get();

        $matrix = [];
        foreach (Penilaian::all() as $p) {
            $matrix[$p->alternatif_id][$p->kriteria_id] = (float) $p->nilai;
        }

        $hasil = $vikorService->hitung($kriterias, $alternatifs, $matrix, $v);

        $penyalurans = Penyaluran::with('alternatif')
            ->where('periode', $periode)
            ->get()
            ->keyBy('alternatif_id');

        return view('vikor.index', compact(
            'kriterias',
            'alternatifs',
            'matrix',
            'hasil',
            'v',
            'kuota',
            'periode',
            'penyalurans',
            'isPublic'
        ));
    }

    public function storeKriteria(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => 'required|string|max:20|unique:kriterias,kode',
            'nama' => 'required|string|max:120',
            'tipe' => 'required|in:benefit,cost',
            'bobot' => 'required|numeric|gt:0',
        ]);

        Kriteria::create($data);

        return back()->with('success', 'Kriteria berhasil ditambahkan.');
    }

    public function updateKriteria(Request $request, Kriteria $kriteria): RedirectResponse
    {
        $data = $request->validate([
            'kode' => 'required|string|max:20|unique:kriterias,kode,' . $kriteria->id,
            'nama' => 'required|string|max:120',
            'tipe' => 'required|in:benefit,cost',
            'bobot' => 'required|numeric|gt:0',
        ]);

        $kriteria->update($data);

        return back()->with('success', 'Kriteria berhasil diperbarui.');
    }

    public function destroyKriteria(Kriteria $kriteria): RedirectResponse
    {
        $kriteria->delete();

        return back()->with('success', 'Kriteria berhasil dihapus.');
    }

    public function storeAlternatif(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nik' => 'required|string|max:30|unique:alternatifs,nik',
            'nama' => 'required|string|max:120',
            'alamat' => 'nullable|string|max:255',
        ]);

        Alternatif::create($data);

        return back()->with('success', 'Calon penerima berhasil ditambahkan.');
    }

    public function updateAlternatif(Request $request, Alternatif $alternatif): RedirectResponse
    {
        $data = $request->validate([
            'nik' => 'required|string|max:30|unique:alternatifs,nik,' . $alternatif->id,
            'nama' => 'required|string|max:120',
            'alamat' => 'nullable|string|max:255',
        ]);

        $alternatif->update($data);

        return back()->with('success', 'Data calon penerima berhasil diperbarui.');
    }

    public function destroyAlternatif(Alternatif $alternatif): RedirectResponse
    {
        $alternatif->delete();

        return back()->with('success', 'Data calon penerima berhasil dihapus.');
    }

    public function storePenilaian(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nilai' => 'nullable|array',
            'nilai.*.*' => 'nullable|numeric|min:0',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['nilai'] ?? [] as $alternatifId => $kriteriaScores) {
                foreach ($kriteriaScores as $kriteriaId => $nilai) {
                    if ($nilai === null || $nilai === '') {
                        Penilaian::where('alternatif_id', $alternatifId)
                            ->where('kriteria_id', $kriteriaId)
                            ->delete();
                        continue;
                    }

                    Penilaian::updateOrCreate(
                        [
                            'alternatif_id' => $alternatifId,
                            'kriteria_id' => $kriteriaId,
                        ],
                        [
                            'nilai' => (float) $nilai,
                        ]
                    );
                }
            }
        });

        return back()->with('success', 'Matriks penilaian berhasil disimpan dan dihitung ulang.');
    }

    public function storePenyaluran(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'alternatif_id' => 'required|exists:alternatifs,id',
            'periode' => 'required|string|max:40',
            'nominal' => 'required|numeric|min:0',
            'catatan' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($data) {
            Penyaluran::updateOrCreate(
                [
                    'alternatif_id' => $data['alternatif_id'],
                    'periode' => $data['periode'],
                ],
                [
                    'nominal' => $data['nominal'],
                    'catatan' => $data['catatan'] ?? null,
                ]
            );
        });

        return back()->with('success', 'Data transaksi penyaluran berhasil disimpan.');
    }

    public function markDisalurkan(Penyaluran $penyaluran): RedirectResponse
    {
        DB::transaction(function () use ($penyaluran) {
            $penyaluran->update([
                'status' => 'disalurkan',
                'tanggal_salur' => now(),
            ]);
        });

        return back()->with('success', 'Status penyaluran berhasil ditandai Disalurkan.');
    }

    public function exportCsv(Request $request, VikorService $vikorService)
    {
        $v = max(0, min(1, (float) $request->input('v', 0.5)));
        $kuota = max(1, (int) $request->input('kuota', 3));

        $kriterias = Kriteria::orderBy('kode')->get();
        $alternatifs = Alternatif::orderBy('nama')->get();

        $matrix = [];
        foreach (Penilaian::all() as $p) {
            $matrix[$p->alternatif_id][$p->kriteria_id] = (float) $p->nilai;
        }

        $hasil = $vikorService->hitung($kriterias, $alternatifs, $matrix, $v);
        $filename = 'hasil-vikor-bansos-v' . $v . '-kuota' . $kuota . '.csv';

        return response()->streamDownload(function () use ($hasil, $kuota, $v) {
            $handle = fopen('php://output', 'w');

            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($handle, ['Parameter v', $v, 'Kuota Prioritas', $kuota]);
            fputcsv($handle, []);
            fputcsv($handle, ['Ranking', 'NIK', 'Nama Lengkap', 'Alamat', 'Nilai S', 'Nilai R', 'Indeks Q', 'Status']);

            foreach ($hasil['rows'] as $row) {
                $status = $row['rank'] <= $kuota ? 'Prioritas Utama' : 'Cadangan';
                fputcsv($handle, [
                    $row['rank'],
                    "'" . $row['alternatif']->nik,
                    $row['alternatif']->nama,
                    $row['alternatif']->alamat ?? '-',
                    number_format($row['S'], 4, '.', ''),
                    number_format($row['R'], 4, '.', ''),
                    number_format($row['Q'], 4, '.', ''),
                    $status,
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
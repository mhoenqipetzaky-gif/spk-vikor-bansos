<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Bansos — Metode VIKOR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(21, 128, 61, 0.16), transparent 42%),
                linear-gradient(180deg, #dde4df 0%, #cdd7d0 100%) !important;
            min-height: 100vh;
        }
        header {
            background-color: #eef2ef !important;
            border-bottom-color: #c2cfc6 !important;
        }
        main section,
        main nav {
            border-color: #c2cfc6 !important;
        }
        .tab-btn.active {
            background-color: #14532d;
            color: #ffffff;
            box-shadow: 0 6px 16px -4px rgba(20, 83, 45, 0.35);
        }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen">
    @php
        $publicMode = $isPublic ?? false;
        $totalKriteria = $kriterias->count();
        $totalAlternatif = $alternatifs->count();
        $expectedCells = $totalKriteria * $totalAlternatif;
        $filledCells = 0;
        foreach ($alternatifs as $alt) {
            foreach ($kriterias as $k) {
                if (isset($matrix[$alt->id][$k->id]) && $matrix[$alt->id][$k->id] !== '') {
                    $filledCells++;
                }
            }
        }
        $completionPct = $expectedCells > 0 ? round(($filledCells / $expectedCells) * 100) : 0;

        $maskNik = function (string $nik) use ($publicMode): string {
            if (! $publicMode) {
                return $nik;
            }
            $len = strlen($nik);
            if ($len <= 8) {
                return str_repeat('*', $len);
            }
            return substr($nik, 0, 4) . str_repeat('*', $len - 8) . substr($nik, -4);
        };
    @endphp

    <!-- Top Header -->
    <header class="backdrop-blur border-b sticky top-0 z-30 no-print">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 min-h-16 py-2 flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-emerald-700 to-emerald-900 text-white flex items-center justify-center font-bold text-sm shadow-sm">
                    VK
                </div>
                <div>
                    <h1 class="text-sm sm:text-base font-bold text-slate-900 leading-tight">SPK Penerima Bansos</h1>
                    <p class="text-[11px] text-slate-600">
                        Metode VIKOR • {{ $publicMode ? 'Mode Publik (Baca Saja)' : 'Panel Admin' }}
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-xs sm:text-sm">
                <form method="GET" action="{{ $publicMode ? route('vikor.public') : route('vikor.index') }}" class="flex flex-wrap items-center gap-2">
                    <label class="hidden sm:inline text-slate-600 font-medium">Periode:</label>
                    <input type="text" name="periode" value="{{ $periode ?? 'Tahap 1' }}"
                           class="border border-slate-300 bg-slate-50 rounded-lg px-2.5 py-1.5 w-24 text-center focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    @unless($publicMode)
                        <label class="hidden sm:inline text-slate-600 font-medium">Bobot v:</label>
                        <input type="number" step="0.1" min="0" max="1" name="v" value="{{ $v }}"
                               class="border border-slate-300 bg-slate-50 rounded-lg px-2.5 py-1.5 w-16 text-center focus:outline-none focus:ring-2 focus:ring-emerald-600">
                        <label class="hidden sm:inline text-slate-600 font-medium ml-1">Kuota:</label>
                        <input type="number" min="1" name="kuota" value="{{ $kuota }}"
                               class="border border-slate-300 bg-slate-50 rounded-lg px-2.5 py-1.5 w-16 text-center focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    @endunless
                    <button class="bg-emerald-700 hover:bg-emerald-800 text-white px-3.5 py-1.5 rounded-lg font-medium transition shadow-sm">
                        Terapkan
                    </button>
                    @unless($publicMode)
                        <button type="button" onclick="window.print()" class="border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 px-3 py-1.5 rounded-lg font-medium transition">
                            Cetak
                        </button>
                        <a href="{{ route('vikor.export.csv', ['v' => $v, 'kuota' => $kuota]) }}"
                           class="border border-emerald-700/30 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 px-3 py-1.5 rounded-lg font-medium transition">
                            Export CSV
                        </a>
                    @endunless
                </form>

                @auth
                    <form method="POST" action="{{ route('logout') }}" class="inline">
                        @csrf
                        <button class="border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 px-3 py-1.5 rounded-lg font-medium transition">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="border border-emerald-700/30 bg-emerald-50 hover:bg-emerald-100 text-emerald-900 px-3 py-1.5 rounded-lg font-medium transition">
                        Login Admin
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 space-y-6">
        <!-- Alert -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-3 rounded-xl text-sm flex items-center justify-between shadow-sm">
                <span>{{ session('success') }}</span>
                <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-950 font-bold">&times;</button>
            </div>
        @endif

        @if(!$publicMode && $expectedCells > 0 && $filledCells < $expectedCells)
            <div class="bg-amber-50 border border-amber-200 text-amber-900 px-4 py-3 rounded-xl text-sm flex flex-wrap items-center justify-between gap-2 shadow-sm">
                <span>
                    Matriks penilaian baru terisi <strong>{{ $filledCells }}/{{ $expectedCells }}</strong> sel ({{ $completionPct }}%). Lengkapi nilai yang kosong agar hasil VIKOR akurat.
                </span>
                <button type="button" onclick="switchTab('penilaian')" class="text-xs font-semibold underline">
                    Lengkapi Penilaian
                </button>
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl text-sm shadow-sm">
                <p class="font-semibold mb-1">Periksa kembali input Anda:</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Stat Cards -->
        <section class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white/95 border border-slate-200/90 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Total Kriteria</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $totalKriteria }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Total bobot: {{ number_format($kriterias->sum('bobot'), 2) }}</p>
            </div>
            <div class="bg-white/95 border border-slate-200/90 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Calon Penerima</p>
                <p class="text-2xl font-bold text-slate-900 mt-1">{{ $totalAlternatif }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Kelengkapan matriks: {{ $completionPct }}%</p>
            </div>
            <div class="bg-gradient-to-br from-emerald-50 to-white border border-emerald-200/90 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-emerald-800">Prioritas Teratas</p>
                <p class="text-lg font-bold text-emerald-950 mt-1 truncate">
                    {{ $hasil['rows']->first()['alternatif']->nama ?? 'Belum ada' }}
                </p>
                <p class="text-[11px] text-emerald-700/80 mt-1">
                    Nilai Q: {{ isset($hasil['rows'][0]) ? number_format($hasil['rows'][0]['Q'], 4) : '-' }}
                </p>
            </div>
            <div class="bg-white/95 border border-slate-200/90 rounded-2xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500">Kuota Penerima</p>
                <p class="text-2xl font-bold text-emerald-700 mt-1">{{ min($kuota, $totalAlternatif) }}</p>
                <p class="text-[11px] text-slate-400 mt-1">Bobot strategi v = {{ $v }}</p>
            </div>
        </section>

        <!-- Navigation Tabs -->
        <nav class="flex flex-wrap gap-2 bg-slate-200/80 border p-1.5 rounded-2xl no-print">
            <button data-tab="ranking" class="tab-btn active px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                Hasil &amp; Perankingan
            </button>
            @unless($publicMode)
                <button data-tab="kriteria" class="tab-btn px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                    Data Kriteria
                </button>
                <button data-tab="alternatif" class="tab-btn px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                    Data Alternatif
                </button>
                <button data-tab="penilaian" class="tab-btn px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                    Matriks Penilaian
                </button>
                <button data-tab="detail" class="tab-btn px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                    Detail Hitung VIKOR
                </button>
            @endunless
            <button data-tab="transaksi" class="tab-btn px-4 py-2 rounded-xl text-sm font-medium text-slate-700 hover:text-slate-900 transition">
                Status Penyaluran
            </button>
        </nav>

        <!-- TAB 1: HASIL & PERANKINGAN -->
        <section id="tab-ranking" class="tab-panel space-y-6">
            <div class="bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200/70 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-bold text-slate-900">Hasil Akhir Perankingan VIKOR</h2>
                        <p class="text-xs text-slate-500">Diurutkan dari nilai <strong>Q</strong> terkecil ke terbesar. {{ $kuota }} peringkat teratas berstatus <strong>Prioritas Utama</strong>.</p>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 text-center">Rank</th>
                                <th class="px-5 py-3 text-left">NIK</th>
                                <th class="px-5 py-3 text-left">Nama Lengkap</th>
                                <th class="px-5 py-3 text-right">Nilai S</th>
                                <th class="px-5 py-3 text-right">Nilai R</th>
                                <th class="px-5 py-3 text-right">Indeks Q</th>
                                <th class="px-5 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($hasil['rows'] as $row)
                                <tr class="hover:bg-emerald-50/40 transition {{ $row['rank'] === 1 ? 'bg-emerald-50/70' : '' }}">
                                    <td class="px-5 py-3.5 text-center font-bold text-slate-900">#{{ $row['rank'] }}</td>
                                    <td class="px-5 py-3.5 text-slate-600 font-mono text-xs">{{ $maskNik($row['alternatif']->nik) }}</td>
                                    <td class="px-5 py-3.5 font-semibold text-slate-900">
                                        {{ $row['alternatif']->nama }}
                                        @if(!$publicMode && $row['alternatif']->alamat)
                                            <span class="block text-xs font-normal text-slate-400">{{ $row['alternatif']->alamat }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-600">{{ number_format($row['S'], 4) }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono text-xs text-slate-600">{{ number_format($row['R'], 4) }}</td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold text-emerald-900">{{ number_format($row['Q'], 4) }}</td>
                                    <td class="px-5 py-3.5 text-center">
                                        @if($row['rank'] <= $kuota)
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-900 border border-emerald-200">
                                                Prioritas Utama
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                                Cadangan
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-slate-400">
                                        Belum ada data perhitungan.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($hasil['rows']->isNotEmpty())
                <div class="bg-white/95 border rounded-2xl p-5 shadow-sm no-print">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="font-bold text-slate-900">Visualisasi Indeks Q</h3>
                            <p class="text-xs text-slate-500">Batang hijau menandakan kandidat masuk kuota prioritas utama.</p>
                        </div>
                    </div>
                    <div class="h-72">
                        <canvas id="vikorChart"></canvas>
                    </div>
                </div>
            @endif
        </section>

        @unless($publicMode)
            <!-- TAB 2: DATA KRITERIA -->
            <section id="tab-kriteria" class="tab-panel hidden grid lg:grid-cols-3 gap-6">
                <form method="POST" action="{{ route('kriteria.store') }}" class="bg-white/95 border rounded-2xl p-5 shadow-sm space-y-4 h-fit">
                    @csrf
                    <h2 class="font-bold text-slate-900">Tambah Kriteria Baru</h2>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Kode</label>
                            <input type="text" name="kode" placeholder="C1" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Atribut</label>
                            <select name="tipe" class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                <option value="benefit">Benefit</option>
                                <option value="cost">Cost</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Kriteria</label>
                        <input type="text" name="nama" placeholder="Mis. Penghasilan Bulanan" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Bobot</label>
                        <input type="number" step="0.01" name="bobot" placeholder="Mis. 0.35 atau 35" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                    </div>
                    <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white py-2.5 rounded-xl text-sm font-semibold transition shadow-sm">
                        Simpan Kriteria
                    </button>
                </form>

                <div class="lg:col-span-2 bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-200/70">
                        <h2 class="font-bold text-slate-900">Daftar Kriteria Aktif</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3 text-left">Kode</th>
                                    <th class="px-5 py-3 text-left">Nama Kriteria</th>
                                    <th class="px-5 py-3 text-center">Atribut</th>
                                    <th class="px-5 py-3 text-right">Bobot</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($kriterias as $k)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3 font-mono font-bold text-emerald-900">{{ $k->kode }}</td>
                                        <td class="px-5 py-3">{{ $k->nama }}</td>
                                        <td class="px-5 py-3 text-center">
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $k->tipe === 'benefit' ? 'bg-emerald-100 text-emerald-900' : 'bg-slate-200 text-slate-700' }}">
                                                {{ strtoupper($k->tipe) }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono">{{ $k->bobot }}</td>
                                        <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                                            <button type="button"
                                                    onclick="openEditKriteria('{{ route('kriteria.update', $k) }}', '{{ $k->kode }}', '{{ addslashes($k->nama) }}', '{{ $k->tipe }}', '{{ $k->bobot }}')"
                                                    class="text-xs font-semibold text-emerald-700 hover:text-emerald-950">Edit</button>
                                            <form method="POST" action="{{ route('kriteria.destroy', $k) }}" class="inline" onsubmit="return confirm('Hapus kriteria {{ $k->kode }}?')">
                                                @csrf @method('DELETE')
                                                <button class="text-xs font-semibold text-rose-600 hover:text-rose-900">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="px-5 py-8 text-center text-slate-400">Belum ada kriteria.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 3: DATA ALTERNATIF -->
            <section id="tab-alternatif" class="tab-panel hidden grid lg:grid-cols-3 gap-6">
                <form method="POST" action="{{ route('alternatif.store') }}" class="bg-white/95 border rounded-2xl p-5 shadow-sm space-y-4 h-fit">
                    @csrf
                    <h2 class="font-bold text-slate-900">Tambah Calon Penerima</h2>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">NIK</label>
                        <input type="text" name="nik" placeholder="16 digit NIK" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Nama Lengkap</label>
                        <input type="text" name="nama" placeholder="Nama warga" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Alamat / RT-RW</label>
                        <input type="text" name="alamat" placeholder="Opsional" class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                    </div>
                    <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white py-2.5 rounded-xl text-sm font-semibold transition shadow-sm">
                        Simpan Alternatif
                    </button>
                </form>

                <div class="lg:col-span-2 bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-200/70">
                        <h2 class="font-bold text-slate-900">Daftar Calon Penerima (Alternatif)</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3 text-left">NIK</th>
                                    <th class="px-5 py-3 text-left">Nama</th>
                                    <th class="px-5 py-3 text-left">Alamat</th>
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($alternatifs as $alt)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $alt->nik }}</td>
                                        <td class="px-5 py-3 font-semibold text-slate-900">{{ $alt->nama }}</td>
                                        <td class="px-5 py-3 text-slate-500">{{ $alt->alamat ?? '-' }}</td>
                                        <td class="px-5 py-3 text-right space-x-2 whitespace-nowrap">
                                            <button type="button"
                                                    onclick="openEditAlternatif('{{ route('alternatif.update', $alt) }}', '{{ $alt->nik }}', '{{ addslashes($alt->nama) }}', '{{ addslashes($alt->alamat ?? '') }}')"
                                                    class="text-xs font-semibold text-emerald-700 hover:text-emerald-950">Edit</button>
                                            <form method="POST" action="{{ route('alternatif.destroy', $alt) }}" class="inline" onsubmit="return confirm('Hapus data {{ $alt->nama }}?')">
                                                @csrf @method('DELETE')
                                                <button class="text-xs font-semibold text-rose-600 hover:text-rose-900">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="4" class="px-5 py-8 text-center text-slate-400">Belum ada data calon penerima.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>

            <!-- TAB 4: MATRIKS PENILAIAN -->
            <section id="tab-penilaian" class="tab-panel hidden">
                <form method="POST" action="{{ route('penilaian.store') }}" class="bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                    @csrf
                    <div class="p-5 border-b border-slate-200/70 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-bold text-slate-900">Input Matriks Penilaian Alternatif</h2>
                            <p class="text-xs text-slate-500">Terisi {{ $filledCells }}/{{ $expectedCells }} sel ({{ $completionPct }}%). Masukkan skor tiap warga lalu simpan.</p>
                        </div>
                        <button class="bg-emerald-700 hover:bg-emerald-800 text-white px-5 py-2 rounded-xl text-sm font-semibold transition shadow-sm">
                            Simpan &amp; Hitung
                        </button>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase tracking-wider">
                                <tr>
                                    <th class="px-5 py-3 text-left">NIK</th>
                                    <th class="px-5 py-3 text-left">Nama</th>
                                    @foreach($kriterias as $k)
                                        <th class="px-4 py-3 text-center">
                                            {{ $k->kode }}
                                            <span class="block text-[10px] font-normal text-slate-400">{{ $k->nama }} ({{ strtoupper($k->tipe) }})</span>
                                        </th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($alternatifs as $alt)
                                    <tr class="hover:bg-slate-50">
                                        <td class="px-5 py-3 font-mono text-xs text-slate-500">{{ $alt->nik }}</td>
                                        <td class="px-5 py-3 font-semibold text-slate-900">{{ $alt->nama }}</td>
                                        @foreach($kriterias as $k)
                                            @php $val = $matrix[$alt->id][$k->id] ?? ''; @endphp
                                            <td class="px-4 py-3 text-center">
                                                <input type="number" step="0.01" name="nilai[{{ $alt->id }}][{{ $k->id }}]"
                                                       value="{{ $val }}"
                                                       class="border {{ $val === '' ? 'border-amber-300 bg-amber-50/40' : 'border-slate-300 bg-slate-50' }} rounded-lg px-2.5 py-1.5 w-24 text-right text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                            </td>
                                        @endforeach
                                    </tr>
                                @empty
                                    <tr><td colspan="{{ 2 + $totalKriteria }}" class="px-5 py-8 text-center text-slate-400">Tambahkan data alternatif dan kriteria terlebih dahulu.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </form>
            </section>

            <!-- TAB 5: DETAIL PERHITUNGAN VIKOR -->
            <section id="tab-detail" class="tab-panel hidden space-y-6">
                <div class="bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-200/70">
                        <h2 class="font-bold text-slate-900">1. Bobot Normalisasi &amp; Nilai Ideal (f* / f-)</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase">
                                <tr>
                                    <th class="px-5 py-3 text-left">Parameter</th>
                                    @foreach($kriterias as $k)
                                        <th class="px-4 py-3 text-right">{{ $k->kode }} ({{ strtoupper($k->tipe) }})</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-mono text-xs">
                                <tr>
                                    <td class="px-5 py-3 font-sans font-semibold text-slate-700">Bobot Ternormalisasi (w)</td>
                                    @foreach($kriterias as $k)
                                        <td class="px-4 py-3 text-right">{{ number_format($hasil['normalisasi_bobot'][$k->id] ?? 0, 4) }}</td>
                                    @endforeach
                                </tr>
                                <tr>
                                    <td class="px-5 py-3 font-sans font-semibold text-emerald-800">Nilai Terbaik (f*)</td>
                                    @foreach($kriterias as $k)
                                        <td class="px-4 py-3 text-right text-emerald-800 font-semibold">{{ number_format($hasil['f_star'][$k->id] ?? 0, 4) }}</td>
                                    @endforeach
                                </tr>
                                <tr>
                                    <td class="px-5 py-3 font-sans font-semibold text-slate-600">Nilai Terburuk (f-)</td>
                                    @foreach($kriterias as $k)
                                        <td class="px-4 py-3 text-right text-slate-600">{{ number_format($hasil['f_minus'][$k->id] ?? 0, 4) }}</td>
                                    @endforeach
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-200/70">
                        <h2 class="font-bold text-slate-900">2. Ringkasan Batas S &amp; R</h2>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-5 text-center">
                        <div class="bg-slate-100/80 rounded-xl p-3">
                            <p class="text-xs text-slate-500">S* (min)</p>
                            <p class="font-mono font-bold text-slate-900 mt-1">{{ number_format($hasil['s_star'], 4) }}</p>
                        </div>
                        <div class="bg-slate-100/80 rounded-xl p-3">
                            <p class="text-xs text-slate-500">S- (max)</p>
                            <p class="font-mono font-bold text-slate-900 mt-1">{{ number_format($hasil['s_minus'], 4) }}</p>
                        </div>
                        <div class="bg-emerald-50 border border-emerald-200/70 rounded-xl p-3">
                            <p class="text-xs text-emerald-800">R* (min)</p>
                            <p class="font-mono font-bold text-emerald-950 mt-1">{{ number_format($hasil['r_star'], 4) }}</p>
                        </div>
                        <div class="bg-slate-100/80 rounded-xl p-3">
                            <p class="text-xs text-slate-500">R- (max)</p>
                            <p class="font-mono font-bold text-slate-900 mt-1">{{ number_format($hasil['r_minus'], 4) }}</p>
                        </div>
                    </div>
                </div>
            </section>
        @endunless

        <!-- TAB 6: TRANSAKSI / STATUS PENYALURAN -->
        <section id="tab-transaksi" class="tab-panel hidden grid {{ $publicMode ? 'grid-cols-1' : 'lg:grid-cols-3' }} gap-6">
            @unless($publicMode)
                <form method="POST" action="{{ route('penyaluran.store') }}" class="bg-white/95 border rounded-2xl p-5 shadow-sm space-y-4 h-fit">
                    @csrf
                    <h2 class="font-bold text-slate-900">Catat Transaksi Bansos</h2>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Penerima</label>
                        <select name="alternatif_id" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                            @foreach($alternatifs as $alt)
                                <option value="{{ $alt->id }}">{{ $alt->nama }} ({{ $alt->nik }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Periode</label>
                            <input type="text" name="periode" value="{{ $periode ?? 'Tahap 1' }}" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Nominal (Rp)</label>
                            <input type="number" step="1000" min="0" name="nominal" value="300000" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Catatan</label>
                        <input type="text" name="catatan" placeholder="Opsional (mis. Tunai / Transfer)" class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                    </div>
                    <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white py-2.5 rounded-xl text-sm font-semibold transition shadow-sm">
                        Simpan Transaksi
                    </button>
                </form>
            @endunless

            <div class="{{ $publicMode ? '' : 'lg:col-span-2' }} bg-white/95 border rounded-2xl shadow-sm overflow-hidden">
                <div class="p-5 border-b border-slate-200/70">
                    <h2 class="font-bold text-slate-900">Riwayat Penyaluran ({{ $periode ?? 'Tahap 1' }})</h2>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-100/90 text-slate-600 text-xs uppercase tracking-wider">
                            <tr>
                                <th class="px-5 py-3 text-left">Penerima</th>
                                <th class="px-5 py-3 text-right">Nominal</th>
                                <th class="px-5 py-3 text-center">Status</th>
                                @unless($publicMode)
                                    <th class="px-5 py-3 text-right">Aksi</th>
                                @endunless
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse(($penyalurans ?? collect()) as $trx)
                                <tr class="hover:bg-slate-50">
                                    <td class="px-5 py-3">
                                        <span class="font-semibold text-slate-900">{{ $trx->alternatif->nama }}</span>
                                        <span class="block text-xs text-slate-400">
                                            {{ $trx->tanggal_salur ? $trx->tanggal_salur->format('d/m/Y H:i') : 'Belum disalurkan' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3 text-right font-mono">Rp {{ number_format($trx->nominal, 0, ',', '.') }}</td>
                                    <td class="px-5 py-3 text-center">
                                        @if($trx->status === 'disalurkan')
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-900">Disalurkan</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-900">Pending</span>
                                        @endif
                                    </td>
                                    @unless($publicMode)
                                        <td class="px-5 py-3 text-right">
                                            @if($trx->status !== 'disalurkan')
                                                <form method="POST" action="{{ route('penyaluran.salurkan', $trx) }}" class="inline">
                                                    @csrf @method('PATCH')
                                                    <button class="text-xs font-semibold text-emerald-700 hover:text-emerald-950">Tandai Salur</button>
                                                </form>
                                            @else
                                                <span class="text-xs text-slate-400">Selesai</span>
                                            @endif
                                        </td>
                                    @endunless
                                </tr>
                            @empty
                                <tr><td colspan="{{ $publicMode ? 3 : 4 }}" class="px-5 py-8 text-center text-slate-400">Belum ada transaksi di periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>

    @unless($publicMode)
        <!-- Modal Edit Kriteria -->
        <div id="modalKriteria" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <form id="formEditKriteria" method="POST" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
                @csrf @method('PUT')
                <h3 class="font-bold text-lg text-slate-900">Edit Kriteria</h3>
                <div class="grid grid-cols-2 gap-3">
                    <input type="text" id="ek_kode" name="kode" required class="border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                    <select id="ek_tipe" name="tipe" class="border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                        <option value="benefit">Benefit</option>
                        <option value="cost">Cost</option>
                    </select>
                </div>
                <input type="text" id="ek_nama" name="nama" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                <input type="number" step="0.01" id="ek_bobot" name="bobot" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModals()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>

        <!-- Modal Edit Alternatif -->
        <div id="modalAlternatif" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 flex items-center justify-center p-4">
            <form id="formEditAlternatif" method="POST" class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6 space-y-4">
                @csrf @method('PUT')
                <h3 class="font-bold text-lg text-slate-900">Edit Calon Penerima</h3>
                <input type="text" id="ea_nik" name="nik" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                <input type="text" id="ea_nama" name="nama" required class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                <input type="text" id="ea_alamat" name="alamat" class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3 py-2 text-sm">
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModals()" class="px-4 py-2 rounded-xl border border-slate-300 text-sm">Batal</button>
                    <button class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-sm font-semibold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    @endunless

    <script>
        const buttons = document.querySelectorAll('.tab-btn');
        const panels = document.querySelectorAll('.tab-panel');

        function switchTab(tabName) {
            buttons.forEach(b => b.classList.toggle('active', b.dataset.tab === tabName));
            panels.forEach(p => p.classList.toggle('hidden', p.id !== 'tab-' + tabName));
        }

        buttons.forEach(btn => {
            btn.addEventListener('click', () => switchTab(btn.dataset.tab));
        });

        function openEditKriteria(action, kode, nama, tipe, bobot) {
            document.getElementById('formEditKriteria').action = action;
            document.getElementById('ek_kode').value = kode;
            document.getElementById('ek_nama').value = nama;
            document.getElementById('ek_tipe').value = tipe;
            document.getElementById('ek_bobot').value = bobot;
            document.getElementById('modalKriteria').classList.remove('hidden');
        }

        function openEditAlternatif(action, nik, nama, alamat) {
            document.getElementById('formEditAlternatif').action = action;
            document.getElementById('ea_nik').value = nik;
            document.getElementById('ea_nama').value = nama;
            document.getElementById('ea_alamat').value = alamat;
            document.getElementById('modalAlternatif').classList.remove('hidden');
        }

        function closeModals() {
            const mk = document.getElementById('modalKriteria');
            const ma = document.getElementById('modalAlternatif');
            if (mk) mk.classList.add('hidden');
            if (ma) ma.classList.add('hidden');
        }

        @if($hasil['rows']->isNotEmpty())
            const chartEl = document.getElementById('vikorChart');
            if (chartEl) {
                const labels = @json($hasil['rows']->map(fn($r) => '#' . $r['rank'] . ' ' . $r['alternatif']->nama)->values());
                const values = @json($hasil['rows']->map(fn($r) => round($r['Q'], 4))->values());
                const quota = {{ $kuota }};
                const colors = values.map((_, idx) => idx < quota ? '#15803d' : '#94a3b8');

                new Chart(chartEl, {
                    type: 'bar',
                    data: {
                        labels,
                        datasets: [{
                            label: 'Indeks Q (lebih kecil = lebih prioritas)',
                            data: values,
                            backgroundColor: colors,
                            borderRadius: 8,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: {
                            y: { beginAtZero: true, max: 1, grid: { color: '#e2e8f0' } },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }
        @endif
    </script>
</body>
</html>
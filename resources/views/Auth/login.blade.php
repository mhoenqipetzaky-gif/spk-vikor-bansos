<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin — SPK Bansos VIKOR</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background:
                radial-gradient(circle at top left, rgba(21, 128, 61, 0.18), transparent 42%),
                linear-gradient(180deg, #dde4df 0%, #cdd7d0 100%);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 text-slate-800">
    <div class="w-full max-w-md bg-white/95 border border-slate-200 rounded-2xl shadow-lg p-7 space-y-6">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl bg-gradient-to-br from-emerald-700 to-emerald-900 text-white flex items-center justify-center font-bold">
                VK
            </div>
            <div>
                <h1 class="text-lg font-bold text-slate-900">Login Admin SPK</h1>
                <p class="text-xs text-slate-500">Seleksi Penerima Bantuan Sosial (VIKOR)</p>
            </div>
        </div>

        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-900 px-4 py-2.5 rounded-xl text-xs">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-2.5 rounded-xl text-xs">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required autofocus
                       class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Kata Sandi</label>
                <input type="password" name="password" required
                       class="w-full border border-slate-300 bg-slate-50 rounded-xl px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
            </div>
            <label class="flex items-center gap-2 text-xs text-slate-600">
                <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600">
                Ingat sesi saya
            </label>
            <button class="w-full bg-emerald-700 hover:bg-emerald-800 text-white py-2.5 rounded-xl text-sm font-semibold transition shadow-sm">
                Masuk
            </button>
        </form>
    </div>
</body>
</html>
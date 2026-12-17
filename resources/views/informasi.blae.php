<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Informasi</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-gray-100 p-8">
    <h1 class="text-3xl font-bold mb-6">Informasi</h1>

    <div class="rounded-xl border bg-white p-5">
        <p>Halo, {{ auth()->user()->name }}</p>
        <p class="text-sm text-gray-500">Ini halaman informasi.</p>
    </div>
</body>
</html>

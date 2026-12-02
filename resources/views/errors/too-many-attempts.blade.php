<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Terlalu banyak percobaan · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-surface-muted p-4">
        <main class="w-full max-w-md rounded-card border border-border bg-surface p-6 text-center shadow-card sm:p-8">
            <span class="mx-auto flex size-12 items-center justify-center rounded-full bg-warning/10 text-warning">
                <x-icon name="clock" class="size-6" />
            </span>
            <h1 class="mt-4 text-2xl font-bold text-text">Terlalu banyak percobaan</h1>
            <p class="mt-2 text-sm text-text-muted">Tunggu sebentar sebelum mencoba masuk kembali.</p>
            <a href="{{ route('login') }}" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-control bg-primary px-4 py-2 text-sm font-semibold text-on-primary hover:bg-primary-hover">Kembali ke halaman masuk</a>
        </main>
    </body>
</html>

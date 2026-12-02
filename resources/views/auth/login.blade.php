<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fafaf9">
        <title>Masuk · {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-surface-muted p-4">
        <main class="w-full max-w-md">
            <section class="rounded-card border border-border bg-surface p-6 shadow-card sm:p-8">
                <header class="mb-6 flex flex-col items-center gap-3 text-center">
                    <span class="flex size-14 items-center justify-center rounded-card bg-primary text-on-primary">
                        <x-icon name="mountain" class="size-8" />
                    </span>
                    <div class="flex flex-col gap-1">
                        <h1 class="text-2xl font-bold text-text">Masuk ke {{ config('app.name') }}</h1>
                        <p class="text-sm text-text-muted">Gunakan akun admin atau kasir yang telah dibuat.</p>
                    </div>
                </header>

                @if (session('status'))
                    <p role="status" class="mb-4 rounded-control bg-success/10 p-3 text-sm font-semibold text-success">{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-control border border-danger/30 bg-danger/10 p-3 text-sm text-danger">
                        <p class="font-semibold">Email atau kata sandi tidak dapat digunakan.</p>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('login.store') }}" method="POST" class="flex flex-col gap-5">
                    @csrf
                    <x-input
                        name="email"
                        label="Email"
                        type="email"
                        autocomplete="username"
                        value="{{ old('email') }}"
                        required
                        autofocus
                    />
                    <x-input
                        name="password"
                        label="Kata sandi"
                        type="password"
                        autocomplete="current-password"
                        required
                    />
                    <x-button type="submit" size="large" class="w-full">Masuk</x-button>
                </form>
            </section>
            <p class="mt-4 text-center text-sm text-text-muted">Akses hanya untuk pengguna yang terdaftar.</p>
        </main>
        <x-toast />
    </body>
</html>

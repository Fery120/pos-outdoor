<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#fafaf9">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>@yield('title', config('app.name'))</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen">
        @php
            $user = auth()->user();
            $userRole = $user?->role?->value ?? 'cashier';
            $isAdmin = $userRole === 'admin';
            $navigation = [
                ['label' => 'Beranda', 'icon' => 'home', 'route' => 'home', 'active' => request()->routeIs('home'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Sewa Baru', 'icon' => 'plus', 'route' => 'rentals.create', 'active' => request()->routeIs('rentals.create'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Pengembalian', 'icon' => 'return', 'route' => 'returns.index', 'active' => request()->routeIs('returns.*'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Transaksi', 'icon' => 'receipt', 'route' => 'rentals.index', 'active' => request()->routeIs('rentals.index'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Katalog Alat', 'icon' => 'box', 'route' => 'items.index', 'active' => request()->routeIs('items.*'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Kategori', 'icon' => 'box', 'route' => 'categories.index', 'active' => request()->routeIs('categories.*'), 'roles' => ['admin', 'cashier']],
                ['label' => 'Laporan', 'icon' => 'chart', 'route' => 'admin.reports.index', 'active' => request()->routeIs('admin.reports.*'), 'roles' => ['admin']],
                ['label' => 'Pengguna', 'icon' => 'users', 'route' => 'admin.users.index', 'active' => request()->routeIs('admin.users.*'), 'roles' => ['admin']],
                ['label' => 'Pengaturan', 'icon' => 'settings', 'route' => 'home', 'active' => false, 'roles' => ['admin']],
            ];
            $visibleNavigation = array_filter($navigation, fn (array $item): bool => in_array($userRole, $item['roles'], true));
            $bottomNavigation = array_slice($visibleNavigation, 0, 5, true);
        @endphp

        <a href="#main-content" class="sr-only z-50 rounded-control bg-surface px-4 py-3 text-text focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
            Lewati ke konten utama
        </a>

        <div class="min-h-screen md:flex" x-data="{ sidebarCollapsed: false }">
            <aside
                class="hidden border-r border-border bg-surface transition-[width] duration-200 motion-reduce:transition-none md:fixed md:inset-y-0 md:flex md:flex-col"
                :class="sidebarCollapsed ? 'md:w-20' : 'md:w-64'"
                aria-label="Navigasi utama"
            >
                <div class="flex h-16 items-center gap-3 border-b border-border px-4">
                    <a href="{{ route('home') }}" class="flex min-w-0 items-center gap-3 rounded-control text-text focus-visible:outline-offset-2">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-card bg-primary text-on-primary">
                            <x-icon name="mountain" class="size-6" />
                        </span>
                        <span x-show="!sidebarCollapsed" class="truncate text-base font-bold">{{ config('app.name') }}</span>
                    </a>
                    <button
                        type="button"
                        class="ml-auto inline-flex size-10 shrink-0 items-center justify-center rounded-control text-text-muted hover:bg-surface-muted"
                        x-on:click="sidebarCollapsed = !sidebarCollapsed"
                        x-bind:aria-expanded="!sidebarCollapsed"
                        aria-label="Ciutkan atau lebarkan navigasi"
                    >
                        <x-icon name="chevron" class="size-5 transition-transform" x-bind:class="sidebarCollapsed ? 'rotate-180' : ''" />
                    </button>
                </div>

                <nav class="flex-1 overflow-y-auto p-3" aria-label="Menu aplikasi">
                    <ul class="flex flex-col gap-1">
                        @foreach ($visibleNavigation as $item)
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    title="{{ $item['label'] }}"
                                    class="{{ $item['active'] ? 'bg-primary/10 text-primary' : 'text-text-muted hover:bg-surface-muted hover:text-text' }} flex min-h-11 items-center gap-3 rounded-control px-3 py-2 text-sm font-semibold transition-colors"
                                >
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                                    <span x-show="!sidebarCollapsed" class="truncate">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                        @if (app()->environment('local'))
                            <li>
                                <a
                                    href="{{ route('design') }}"
                                    title="Panduan desain"
                                    class="flex min-h-11 items-center gap-3 rounded-control px-3 py-2 text-sm font-semibold text-text-muted transition-colors hover:bg-surface-muted hover:text-text"
                                >
                                    <x-icon name="sparkles" class="size-5 shrink-0" />
                                    <span x-show="!sidebarCollapsed">Panduan desain</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </nav>

                <div class="border-t border-border p-3">
                    <div class="flex items-center gap-3 rounded-card bg-surface-muted p-3">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 font-bold text-primary" aria-hidden="true">
                            {{ mb_strtoupper(mb_substr($user?->name ?? 'P', 0, 1)) }}
                        </span>
                        <div x-show="!sidebarCollapsed" class="min-w-0">
                            <p class="truncate text-sm font-semibold text-text">{{ $user?->name ?? 'Pengunjung' }}</p>
                            <p class="text-sm text-text-muted">{{ $isAdmin ? 'Admin' : 'Kasir' }}</p>
                        </div>
                    </div>
                </div>
            </aside>

            <div class="min-w-0 flex-1 md:transition-[margin] md:duration-200" :class="sidebarCollapsed ? 'md:ml-20' : 'md:ml-64'">
                <header class="sticky top-0 z-30 border-b border-border bg-surface/95 backdrop-blur">
                    <div class="mx-auto flex h-16 max-w-screen-2xl items-center gap-3 px-4 sm:px-6 lg:px-8">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-control bg-primary text-on-primary md:hidden" aria-hidden="true">
                            <x-icon name="mountain" class="size-6" />
                        </span>
                        <form action="{{ route('rentals.index') }}" method="GET" role="search" class="relative min-w-0 flex-1">
                            <label for="global-search" class="sr-only">Cari transaksi atau pelanggan</label>
                            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-text-muted" />
                            <input
                                id="global-search"
                                name="q"
                                type="search"
                                placeholder="Cari transaksi atau pelanggan"
                                class="h-11 w-full rounded-control border border-border bg-surface-muted py-2 pl-10 pr-16 text-base text-text placeholder:text-text-muted"
                            >
                            <kbd class="absolute right-3 top-1/2 hidden -translate-y-1/2 rounded border border-border bg-surface px-2 py-1 text-sm text-text-muted sm:inline-flex">/</kbd>
                        </form>

                        <div class="relative" x-data="{ userMenuOpen: false }" x-on:keydown.escape.window="userMenuOpen = false">
                            <button
                                type="button"
                                class="inline-flex min-h-11 items-center gap-2 rounded-control px-2 text-text hover:bg-surface-muted sm:px-3"
                                x-on:click="userMenuOpen = !userMenuOpen"
                                x-bind:aria-expanded="userMenuOpen"
                                aria-haspopup="menu"
                                aria-label="Buka menu pengguna"
                            >
                                <span class="flex size-9 items-center justify-center rounded-full bg-primary/10 font-bold text-primary" aria-hidden="true">
                                    {{ mb_strtoupper(mb_substr($user?->name ?? 'P', 0, 1)) }}
                                </span>
                                <span class="hidden max-w-32 truncate text-sm font-semibold sm:block">{{ $user?->name ?? 'Pengunjung' }}</span>
                                <x-icon name="chevron-down" class="hidden size-4 sm:block" />
                            </button>
                            <div
                                x-cloak
                                x-show="userMenuOpen"
                                x-on:click.outside="userMenuOpen = false"
                                x-transition.opacity.duration.150ms
                                class="absolute right-0 top-full z-40 mt-2 w-56 rounded-card border border-border bg-surface p-2 shadow-card"
                                aria-label="Menu pengguna"
                            >
                                <p class="truncate px-3 py-2 text-sm font-semibold text-text">{{ $user?->name ?? 'Pengunjung' }}</p>
                                <p class="px-3 pb-2 text-sm text-text-muted">{{ $isAdmin ? 'Admin' : 'Kasir' }}</p>
                                @auth
                                    <a href="{{ route('profile.edit') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm text-text hover:bg-surface-muted">
                                        <x-icon name="users" class="size-5" />
                                        Profil dan kata sandi
                                    </a>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-control px-3 text-left text-sm font-semibold text-danger hover:bg-danger/10">
                                            <x-icon name="return" class="size-5" />
                                            Keluar
                                        </button>
                                    </form>
                                @endauth
                                @if (app()->environment('local'))
                                    <a href="{{ route('design') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm text-text hover:bg-surface-muted">
                                        <x-icon name="sparkles" class="size-5" />
                                        Panduan desain
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </header>

                <main id="main-content" tabindex="-1" class="mx-auto min-h-[calc(100vh-4rem)] max-w-screen-2xl px-4 py-6 pb-28 sm:px-6 lg:px-8 md:pb-8">
                    @yield('content')
                </main>
            </div>
        </div>

        <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-border bg-surface pb-[env(safe-area-inset-bottom)] md:hidden" aria-label="Navigasi bawah">
            <ul class="mx-auto flex max-w-lg items-stretch justify-around px-1">
                @foreach ($bottomNavigation as $item)
                    <li class="min-w-0 flex-1">
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="{{ $item['active'] ? 'text-primary' : 'text-text-muted' }} flex min-h-16 flex-col items-center justify-center gap-1 rounded-control px-1 py-2 text-center text-sm font-semibold leading-tight"
                        >
                            <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                            <span>{{ $item['label'] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <x-toast />
    </body>
</html>

<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Evaluasi Supplier — Faency.id')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['"Plus Jakarta Sans"', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                        }
                    }
                }
            }
        </script>
    @endif

    <style>
        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background-color: #F4F6F8;
            color: #0F172A;
        }
        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }
        [data-cloak] {
            display: none !important;
        }
        @media print {
            .no-print { display: none !important; }
            body { background: #ffffff !important; color: #000000 !important; }
            .print-full { width: 100% !important; max-width: 100% !important; margin: 0 !important; padding: 0 !important; }
            .print-show { display: block !important; }
            .print-flat { border-color: #cbd5e1 !important; box-shadow: none !important; }
        }
    </style>
</head>
<body class="h-full antialiased selection:bg-teal-100 selection:text-teal-900">

@auth
<div class="min-h-full flex">
    <!-- Mobile Sidebar Backdrop -->
    <div id="sidebar-backdrop" onclick="toggleMobileSidebar(false)"
         class="no-print fixed inset-0 z-30 bg-slate-900/40 hidden lg:hidden transition-opacity"></div>

    <!-- Left Enterprise Sidebar -->
    <aside id="app-sidebar"
           class="no-print fixed inset-y-0 left-0 z-40 w-64 bg-white border-r border-slate-200 flex flex-col transform -translate-x-full lg:translate-x-0 lg:sticky lg:top-0 lg:h-screen lg:shrink-0 transition-transform duration-200 ease-out">

        <!-- Brand -->
        <div class="h-16 px-5 border-b border-slate-200/80 flex items-center justify-between shrink-0">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 group">
                <div class="w-8 h-8 rounded-md bg-teal-700 flex items-center justify-center text-white shrink-0">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                        <line x1="7" y1="7" x2="7.01" y2="7"/>
                    </svg>
                </div>
                <div>
                    <div class="text-[15px] font-bold text-slate-900 tracking-tight leading-none">Faency.id</div>
                    <div class="text-[11px] font-medium text-slate-500 mt-1 leading-none">Evaluasi Pemasok</div>
                </div>
            </a>
            <button type="button" onclick="toggleMobileSidebar(false)" class="lg:hidden p-1.5 rounded-md text-slate-400 hover:text-slate-600 hover:bg-slate-100">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 px-3 py-5 space-y-6 overflow-y-auto">
            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Menu Utama
                </div>
                <div class="space-y-0.5">
                    @php $isDashboard = request()->routeIs('dashboard'); @endphp
                    <a href="{{ route('dashboard') }}"
                       class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isDashboard ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                        @if ($isDashboard)
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                        @endif
                        <svg class="w-[18px] h-[18px] shrink-0 {{ $isDashboard ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                        </svg>
                        <span>Ringkasan</span>
                    </a>

                    @php $isSesi = request()->routeIs('sesi-keputusans.*'); @endphp
                    <a href="{{ route('sesi-keputusans.index') }}"
                       class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isSesi ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                        @if ($isSesi)
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                        @endif
                        <svg class="w-[18px] h-[18px] shrink-0 {{ $isSesi ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 11l3 3L22 4"/>
                            <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                        </svg>
                        <span>Penilaian Supplier</span>
                    </a>

                    @if (auth()->user()?->isManager())
                        @php $isRiwayat = request()->routeIs('riwayat-perhitungans.*'); @endphp
                        <a href="{{ route('riwayat-perhitungans.index') }}"
                           class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isRiwayat ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            @if ($isRiwayat)
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                            @endif
                            <svg class="w-[18px] h-[18px] shrink-0 {{ $isRiwayat ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="18" y1="20" x2="18" y2="10"/>
                                <line x1="12" y1="20" x2="12" y2="4"/>
                                <line x1="6" y1="20" x2="6" y2="14"/>
                            </svg>
                            <span>Hasil &amp; Riwayat</span>
                        </a>
                    @endif
                </div>
            </div>

            <div>
                <div class="px-3 mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
                    Data Referensi
                </div>
                <div class="space-y-0.5">
                    @php $isAlternatif = request()->routeIs('alternatifs.*'); @endphp
                    <a href="{{ route('alternatifs.index') }}"
                       class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isAlternatif ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                        @if ($isAlternatif)
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                        @endif
                        <svg class="w-[18px] h-[18px] shrink-0 {{ $isAlternatif ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l1.5-5h15L21 9"/>
                            <path d="M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0"/>
                            <path d="M5 12v8a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-8"/>
                        </svg>
                        <span>Daftar Supplier</span>
                    </a>

                    @php $isKriteria = request()->routeIs('kriterias.*'); @endphp
                    <a href="{{ route('kriterias.index') }}"
                       class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isKriteria ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                        @if ($isKriteria)
                            <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                        @endif
                        <svg class="w-[18px] h-[18px] shrink-0 {{ $isKriteria ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="4" y1="21" x2="4" y2="14"/>
                            <line x1="4" y1="10" x2="4" y2="3"/>
                            <line x1="12" y1="21" x2="12" y2="12"/>
                            <line x1="12" y1="8" x2="12" y2="3"/>
                            <line x1="20" y1="21" x2="20" y2="16"/>
                            <line x1="20" y1="12" x2="20" y2="3"/>
                            <line x1="1" y1="14" x2="7" y2="14"/>
                            <line x1="9" y1="8" x2="15" y2="8"/>
                            <line x1="17" y1="16" x2="23" y2="16"/>
                        </svg>
                        <span>Kriteria Penilaian</span>
                    </a>

                    @if (auth()->user()?->isManager())
                        @php $isUsers = request()->routeIs('users.*'); @endphp
                        <a href="{{ route('users.index') }}"
                           class="relative flex items-center gap-3 px-3 py-2 rounded-md text-[13.5px] transition {{ $isUsers ? 'bg-teal-50/90 text-teal-800 font-semibold' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium' }}">
                            @if ($isUsers)
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-[3px] rounded-r bg-teal-700"></span>
                            @endif
                            <svg class="w-[18px] h-[18px] shrink-0 {{ $isUsers ? 'text-teal-700' : 'text-slate-400' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                            <span>Kelola Pengguna</span>
                        </a>
                    @endif
                </div>
            </div>
        </nav>

        <!-- Account Footer -->
        @php
            $userName = auth()->user()->nama ?? 'Pengguna';
            $initials = collect(explode(' ', trim($userName)))->filter()->take(2)->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
        @endphp
        <div class="p-3 border-t border-slate-200/80 bg-slate-50/50 space-y-2">
            <a href="{{ route('profil.edit') }}" class="flex items-center gap-2.5 px-2 py-1.5 rounded-md hover:bg-slate-100 transition min-w-0 group">
                <div class="w-8 h-8 rounded-full bg-teal-700/10 border border-teal-700/20 text-teal-800 text-xs font-bold flex items-center justify-center shrink-0">
                    {{ $initials ?: 'U' }}
                </div>
                <div class="min-w-0">
                    <div class="text-xs font-semibold text-slate-800 truncate group-hover:text-teal-700 transition">{{ $userName }}</div>
                    <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()?->roleLabel() ?? 'Pengguna' }}</div>
                </div>
            </a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-md border border-rose-200 bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 text-xs font-semibold transition cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                        <polyline points="16 17 21 12 16 7"/>
                        <line x1="21" y1="12" x2="9" y2="12"/>
                    </svg>
                    <span>Logout / Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Workspace -->
    <div class="flex-1 flex flex-col min-w-0">
        <!-- Mobile Top Bar -->
        <header class="no-print lg:hidden h-14 bg-white border-b border-slate-200 px-4 flex items-center justify-between sticky top-0 z-20">
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleMobileSidebar(true)" class="p-1.5 -ml-1.5 rounded-md text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <span class="font-bold text-sm text-slate-900">Faency.id</span>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('profil.edit') }}" class="text-xs font-medium text-slate-600 hover:text-slate-900">{{ $userName }}</a>
                <form action="{{ route('logout') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded border border-rose-200 text-rose-600 hover:bg-rose-50 text-xs font-semibold cursor-pointer">
                        Logout
                    </button>
                </form>
            </div>
        </header>

        <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 print-full">
            @if (session('success'))

                <!-- Floating Toast Notice (tetap terlihat meski halaman sedang di-scroll ke bawah) -->
                <div id="toast-success" class="no-print fixed bottom-5 right-5 z-50 max-w-sm rounded-lg border border-teal-700 bg-slate-900 text-white px-4 py-3 text-xs shadow-lg flex items-center gap-3 transition-opacity duration-300">
                    <div class="w-5 h-5 rounded-full bg-teal-600 flex items-center justify-center shrink-0">
                        <svg class="w-3.5 h-3.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>
                    </div>
                    <span class="font-medium leading-snug">{{ session('success') }}</span>
                    <button type="button" onclick="document.getElementById('toast-success')?.remove()" class="text-slate-400 hover:text-white cursor-pointer p-0.5 ml-1">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                    </button>
                </div>
                <script>
                    setTimeout(() => {
                        const t = document.getElementById('toast-success');
                        if (t) {
                            t.style.opacity = '0';
                            setTimeout(() => t.remove(), 300);
                        }
                    }, 4500);
                </script>
            @endif

            @if ($errors->any())
                <div id="flash-error" class="no-print mb-6 rounded-lg border border-rose-200 border-l-4 border-l-rose-600 bg-white px-4 py-3.5 text-sm text-slate-800 shadow-xs">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="font-semibold text-rose-700 mb-1">Mohon periksa kembali data yang dimasukkan:</div>
                            <ul class="list-disc list-inside space-y-0.5 text-xs text-slate-600">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="button" onclick="document.getElementById('flash-error').remove()" class="text-slate-400 hover:text-slate-600 cursor-pointer p-1">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
@else
    <main class="min-h-full flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8">
        @yield('content')
    </main>
@endauth

<script>
    function toggleMobileSidebar(open) {
        const sidebar = document.getElementById('app-sidebar');
        const backdrop = document.getElementById('sidebar-backdrop');
        if (!sidebar || !backdrop) return;
        if (open) {
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
        }
    }

    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.remove('hidden');
        el.classList.add('flex');
        document.body.style.overflow = 'hidden';
        const firstInput = el.querySelector('input:not([type="hidden"]), select, textarea');
        if (firstInput) setTimeout(() => firstInput.focus(), 50);
    }

    function closeModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        el.classList.add('hidden');
        el.classList.remove('flex');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('[data-modal].flex').forEach(el => closeModal(el.id));
            toggleMobileSidebar(false);
        }
    });
</script>
@stack('scripts')
</body>
</html>

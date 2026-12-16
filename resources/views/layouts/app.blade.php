<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $header ?? 'Dashboard' }} · NEXTEAM</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- Chart.js served locally so the dashboard/TOPSIS charts render offline
         (important for exhibition/demo). Falls back to CDN only if the local
         asset is unavailable. --}}
    <script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
    <script>window.Chart || document.write('<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"><\/script>');</script>
</head>
<body class="h-full">
    <div x-data="nexteamShell()" class="min-h-full lg:flex">

        {{-- ============ SIDEBAR ============ --}}
        <aside class="fixed inset-y-0 left-0 z-40 w-[268px] -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-snap"
               :class="open && '!translate-x-0'"
               @keydown.escape.window="open = false">

            <div class="flex h-full flex-col bg-white border-r border-brand-100/70">
                {{-- Brand --}}
                <div class="flex items-center gap-3 px-5 h-[72px] border-b border-brand-100/60">
                    <div class="grid place-items-center h-10 w-10 rounded-xl bg-brand-gradient text-white shadow-glow shrink-0">
                        <svg viewBox="0 0 24 24" fill="none" class="h-6 w-6" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2 4 6v6c0 5 3.4 8.5 8 10 4.6-1.5 8-5 8-10V6l-8-4Z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <div class="leading-tight">
                        <div class="text-[15px] font-extrabold tracking-tight text-ink">NEXTEAM</div>
                        <div class="text-[10.5px] font-medium text-ink-muted">Find the Right Skills.</div>
                    </div>
                    <button class="ml-auto lg:hidden nt-btn-ghost !min-h-0 !px-2 !py-1.5" @click="open=false" aria-label="Tutup menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                    </button>
                </div>

                {{-- Nav --}}
                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
                    @php
                        $nav = [
                            ['route'=>'dashboard','pattern'=>'dashboard','label'=>'Dashboard','icon'=>'M3 13h8V3H3v10Zm0 8h8v-6H3v6Zm10 0h8V11h-8v10Zm0-18v6h8V3h-8Z'],
                            ['route'=>'projects.index','pattern'=>'projects.*','label'=>'Proyek','icon'=>'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z'],
                            ['route'=>'candidates.index','pattern'=>'candidates.*','label'=>'Kandidat','icon'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13A4 4 0 0 1 16 11'],
                            ['route'=>'criteria.index','pattern'=>'criteria.*','label'=>'Kriteria & Bobot','icon'=>'M4 6h16M4 12h10M4 18h6'],
                            ['route'=>'experiments.index','pattern'=>'experiments.*','label'=>'Eksperimen','icon'=>'M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3'],
                            ['route'=>'reports.index','pattern'=>'reports.*','label'=>'Laporan','icon'=>'M9 17v-6m3 6V7m3 10v-3M5 21h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z'],
                        ];
                    @endphp
                    @foreach($nav as $item)
                        <a href="{{ route($item['route']) }}"
                           class="nt-nav-link {{ request()->routeIs($item['pattern']) ? 'nt-nav-link-active' : '' }}"
                           @if(request()->routeIs($item['pattern'])) aria-current="page" @endif>
                            <svg class="h-[18px] w-[18px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item['icon'] }}"/></svg>
                            <span>{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </nav>

                {{-- User --}}
                <div class="border-t border-brand-100/60 p-3">
                    <div class="flex items-center gap-3 rounded-xl px-2 py-2 hover:bg-brand-50 transition-colors">
                        <div class="grid place-items-center h-9 w-9 rounded-full bg-brand-100 text-brand-700 font-bold text-sm uppercase">{{ substr(Auth::user()->name ?? 'N',0,1) }}</div>
                        <div class="min-w-0 flex-1">
                            <div class="truncate text-[13px] font-semibold text-ink">{{ Auth::user()->name ?? 'Pengguna' }}</div>
                            <div class="truncate text-[11px] text-ink-muted">{{ Auth::user()->email ?? '' }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="nt-btn-ghost !min-h-0 !px-2 !py-1.5" title="Keluar" aria-label="Keluar">
                                <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        {{-- Overlay mobile --}}
        <div x-show="open" x-transition.opacity @click="open=false"
             class="fixed inset-0 z-30 bg-brand-950/40 backdrop-blur-sm lg:hidden" style="display:none"></div>

        {{-- ============ MAIN ============ --}}
        <div class="flex-1 lg:pl-[268px] min-w-0 flex flex-col">

            {{-- Topbar --}}
            <header class="sticky top-0 z-20 h-[72px] nt-glass border-b border-brand-100/60">
                <div class="flex h-full items-center gap-3 px-4 sm:px-6 lg:px-8">
                    <button class="lg:hidden nt-btn-ghost !min-h-0 !px-2 !py-2" @click="open=true" aria-label="Buka menu">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
                    </button>

                    <div class="min-w-0">
                        <div class="text-[11px] font-semibold uppercase tracking-[0.12em] text-brand-600">NEXTEAM</div>
                        <h1 class="truncate text-[17px] font-bold tracking-tight text-ink">{{ $header ?? 'Dashboard' }}</h1>
                    </div>

                    <div class="ml-auto flex items-center gap-2">
                        <a href="{{ route('projects.create') }}" class="nt-btn-primary nt-btn-sm hidden sm:inline-flex">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                            Proyek Baru
                        </a>
                    </div>
                </div>
            </header>

            {{-- Content --}}
            <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 sm:py-8">
                <div class="mx-auto max-w-[1400px]">

                    @if(session('ok'))
                        <div class="nt-alert-ok mb-5 animate-fade-up">
                            <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m20 6-11 11-5-5"/></svg>
                            <span>{{ session('ok') }}</span>
                        </div>
                    @endif
                    @if(session('error'))
                        <div class="nt-alert-err mb-5 animate-fade-up">
                            <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif
                    @if($errors->any())
                        <div class="nt-alert-err mb-5 animate-fade-up">
                            <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg>
                            <ul class="list-disc pl-4 space-y-0.5">
                                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
                            </ul>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </main>
        </div>
    </div>

    <script>
        function nexteamShell() {
            return {
                open: false,
                init() {
                    // close sidebar on resize to desktop
                    window.addEventListener('resize', () => { if (window.innerWidth >= 1024) this.open = false; });
                }
            };
        }
    </script>
    @stack('scripts')
</body>
</html>
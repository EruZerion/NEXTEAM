@extends('layouts.app')
@section('header','Dashboard')

@section('content')
@php
    $totalKandidat = $stats['candidates'] ?? 0;
    $totalProyek   = $stats['projects'] ?? 0;
    $totalPenilaian= $stats['assessments'] ?? 0;
    $totalRuns     = $stats['runs'] ?? 0;
    $c = fn($n) => number_format($n, 0, ',', '.');
@endphp

{{-- ===== HERO ===== --}}
<section class="relative overflow-hidden rounded-3xl bg-brand-gradient text-white shadow-pop animate-fade-up">
    <div class="absolute inset-0 bg-hero-mesh"></div>
    <div class="relative px-6 sm:px-9 py-8 sm:py-10">
        <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[11px] font-semibold uppercase tracking-[0.14em] ring-1 ring-white/25">
                    <span class="h-1.5 w-1.5 rounded-full bg-accent-300"></span> Sistem Pendukung Keputusan
                </span>
                <h2 class="mt-4 text-[26px] sm:text-[34px] font-extrabold leading-tight tracking-tight nt-balance">
                        Ringkasan NEXTEAM — Selamat datang kembali, {{ \Illuminate\Support\Str::of(Auth::user()->name ?? 'Pengguna')->explode(' ')->first() }}.
                    </h2>
                <p class="mt-2 max-w-xl text-[13.5px] leading-relaxed text-white/90">
                    Petakan kompetensi mahasiswa, tetapkan kriteria, dan hasilkan peringkat kandidat secara transparan dengan metode TOPSIS.
                </p>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="{{ route('projects.create') }}" class="nt-btn bg-white text-brand-700 hover:bg-brand-50 nt-btn-sm">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                        Proyek Baru
                    </a>
                    <a href="{{ route('candidates.index') }}" class="nt-btn bg-white/12 text-white ring-1 ring-white/30 hover:bg-white/20 nt-btn-sm">
                        Kelola Kandidat
                    </a>
                    <a href="{{ route('criteria.index') }}" class="nt-btn bg-white/12 text-white ring-1 ring-white/30 hover:bg-white/20 nt-btn-sm">
                        Atur Bobot
                    </a>
                </div>
            </div>

            {{-- Mini highlight --}}
            <div class="grid grid-cols-2 gap-3 shrink-0">
                <div class="rounded-2xl bg-white/12 ring-1 ring-white/25 px-4 py-3.5 backdrop-blur-sm">
                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-white/80">Peringkat #1</div>
                    <div class="mt-1 text-[15px] font-bold">{{ $topCandidate['name'] ?? '—' }}</div>
                    <div class="text-[11px] text-white/80">Ci {{ $topCandidate['ci'] ?? '0,0000' }}</div>
                </div>
                <div class="rounded-2xl bg-white/12 ring-1 ring-white/25 px-4 py-3.5 backdrop-blur-sm">
                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-white/80">Proses TOPSIS</div>
                    <div class="mt-1 text-[15px] font-bold nums">{{ $c($totalRuns) }} run</div>
                    <div class="text-[11px] text-white/80">tersimpan sebagai snapshot</div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- ===== STAT CARDS ===== --}}
<section class="mt-6 grid grid-cols-2 xl:grid-cols-4 gap-3.5 sm:gap-4">
    @foreach([
        ['label'=>'Kandidat','value'=>$totalKandidat,'href'=>route('candidates.index'),'tint'=>'from-brand-500 to-brand-700','icon'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z'],
        ['label'=>'Proyek','value'=>$totalProyek,'href'=>route('projects.index'),'tint'=>'from-grape-500 to-grape-600','icon'=>'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z'],
        ['label'=>'Penilaian','value'=>$totalPenilaian,'href'=>route('criteria.index'),'tint'=>'from-accent-500 to-accent-600','icon'=>'M9 11l3 3 8-8M20 12v6a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h9'],
        ['label'=>'Run TOPSIS','value'=>$totalRuns,'href'=>route('experiments.index'),'tint'=>'from-emerald-500 to-teal-600','icon'=>'M3 3v18h18M7 14l4-4 3 3 5-6'],
    ] as $i => $s)
        <a href="{{ $s['href'] }}" class="nt-stat group animate-fade-up" style="animation-delay: {{ $i*60 }}ms">
            <div class="flex items-start justify-between">
                <div>
                    <div class="nt-stat-label">{{ $s['label'] }}</div>
                    <div class="nt-stat-value">{{ $c($s['value']) }}</div>
                </div>
                <span class="grid place-items-center h-10 w-10 rounded-xl bg-gradient-to-br {{ $s['tint'] }} text-white shadow-glow shrink-0">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $s['icon'] }}"/></svg>
                </span>
            </div>
        </a>
    @endforeach
</section>

{{-- ===== BODY GRID ===== --}}
<section class="mt-6 grid grid-cols-1 xl:grid-cols-3 gap-5">

    {{-- Recent runs --}}
    <div class="xl:col-span-2 nt-card overflow-hidden animate-fade-up">
        <div class="flex items-center justify-between px-5 sm:px-6 py-4 border-b border-brand-100/60">
            <div>
                <h3 class="nt-h2">Proses TOPSIS Terbaru</h3>
                <p class="text-[12.5px] text-ink-muted mt-0.5">Snapshot perhitungan yang tersimpan</p>
            </div>
            <a href="{{ route('experiments.index') }}" class="nt-btn-ghost nt-btn-sm">Lihat semua</a>
        </div>

        @if(($latestRuns ?? collect())->isEmpty())
            <div class="nt-empty">
                <div class="nt-empty-icon">
                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18M7 14l4-4 3 3 5-6"/></svg>
                </div>
                <h4 class="font-semibold text-ink">Belum ada proses TOPSIS</h4>
                <p class="mt-1 max-w-sm text-[13px] text-ink-muted">Tambahkan proyek, kandidat, kriteria, dan penilaian terlebih dahulu, lalu jalankan perhitungan.</p>
                <a href="{{ route('projects.create') }}" class="nt-btn-primary nt-btn-sm mt-4">Mulai dari Proyek</a>
            </div>
        @else
            <div class="nt-scroll-x">
                <table class="nt-table">
                    <thead>
                        <tr><th>Waktu</th><th>Proyek</th><th>Label</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($latestRuns as $run)
                            <tr>
                                <td class="text-ink-muted whitespace-nowrap nums">{{ optional($run->created_at)->format('d M Y H:i') }}</td>
                                <td class="font-medium text-ink">
                                    {{ $run->project->name ?? '—' }}
                                    @if($run->is_simulation)<span class="nt-badge-sim ml-1.5">Simulasi</span>@endif
                                </td>
                                <td class="text-ink-soft">{{ $run->label ?: '—' }}</td>
                                <td class="text-right">
                                    <a href="{{ route('topsis.show',$run) }}" class="nt-btn-secondary nt-btn-sm">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>

    {{-- Side column --}}
    <div class="space-y-5">
        {{-- Methodology note --}}
        <div class="nt-card nt-card-pad bg-brand-gradient-soft animate-fade-up" style="animation-delay:120ms">
            <div class="flex items-center gap-2">
                <span class="grid place-items-center h-8 w-8 rounded-lg bg-white text-brand-600 shadow-sm">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
                </span>
                <h3 class="text-[13.5px] font-bold text-ink">Cara kerja NEXTEAM</h3>
            </div>
            <ul class="mt-3 space-y-2 text-[12.5px] text-ink-soft">
                <li class="flex gap-2"><span class="text-brand-600 font-bold">1.</span> TOPSIS menghasilkan <b>peringkat kandidat</b>.</li>
                <li class="flex gap-2"><span class="text-brand-600 font-bold">2.</span> Bukan optimasi komposisi tim otomatis.</li>
                <li class="flex gap-2"><span class="text-brand-600 font-bold">3.</span> Keputusan akhir tim tetap pada pengguna.</li>
            </ul>
        </div>

        {{-- Criteria weights snapshot --}}
        @if(($criteria ?? collect())->isNotEmpty())
        <div class="nt-card nt-card-pad animate-fade-up" style="animation-delay:180ms">
            <h3 class="text-[13.5px] font-bold text-ink mb-3">Bobot Kriteria Aktif</h3>
            <div class="space-y-3">
                @foreach($criteria as $crit)
                    @php $pct = round(((float)$crit->default_weight) * 100); @endphp
                    <div>
                        <div class="flex items-center justify-between text-[12px]">
                            <span class="font-medium text-ink-soft">{{ $crit->code }} · {{ $crit->name }}</span>
                            <span class="font-bold text-brand-700 nums">{{ number_format($pct,0,',','.') }}%</span>
                        </div>
                        <div class="mt-1 h-1.5 rounded-full bg-brand-100 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-gradient" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</section>
@endsection

@extends('layouts.app')
@section('header','Hasil TOPSIS')
@section('content')
@php
    $rows = $run->results->map(fn($r)=>[
        'name'=>$r->candidate->name ?? ('#'.$r->candidate_id),
        'identifier'=>$r->candidate->identifier ?? null,
        'd_plus'=>(float)$r->d_plus,'d_minus'=>(float)$r->d_minus,
        'ci'=>(float)$r->ci,'rank'=>(int)$r->rank,
    ])->sortBy('rank')->values();
    $top = $rows->first();
    $maxCi = $rows->max('ci') ?: 1;
    $fmt = fn($v)=>number_format($v,4,',','.');
    $podium = $rows->take(3);
@endphp

{{-- Header row --}}
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <div class="flex items-center gap-2 flex-wrap">
            <p class="nt-eyebrow">Hasil Perhitungan</p>
            @if($run->is_simulation)<span class="nt-badge-sim">Data Simulasi</span>@endif
        </div>
        <h2 class="nt-h1 mt-1">{{ $run->project->name ?? 'Proyek' }}</h2>
        <p class="nt-muted mt-1 text-sm">{{ $run->label ?: 'Tanpa label' }} · {{ $run->created_at }}</p>
    </div>
    <a href="{{ route('teams.index',$run->project_id) }}" class="nt-btn-primary nt-btn-sm">Susun Tim Manual</a>
</div>

{{-- Methodology banner --}}
<div class="mt-5 nt-alert-info animate-fade-up">
    <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
    <span><b>Interpretasi:</b> TOPSIS menghasilkan <b>peringkat kandidat</b> berdasarkan kedekatan ke solusi ideal — bukan komposisi tim optimal otomatis. Keputusan akhir tim tetap pada pengguna.</span>
</div>

{{-- Podium top-3 --}}
@if($podium->count() >= 1)
<section class="mt-6 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
    @foreach($podium as $i => $r)
        @php
            $place = $i + 1;
            $isFirst = $place === 1;
            $ring = $isFirst ? 'ring-2 ring-amber-300 shadow-card-hover' : '';
            $h = $isFirst ? 'sm:-mt-2' : '';
        @endphp
        <article class="nt-card nt-card-pad {{ $ring }} {{ $h }} relative overflow-hidden animate-fade-up" style="animation-delay: {{ $i*80 }}ms">
            @if($isFirst)
                <div class="absolute -right-8 -top-8 h-24 w-24 rounded-full bg-amber-100/60 blur-xl"></div>
            @endif
            <div class="relative flex items-center gap-3">
                <span class="nt-rank {{ $place<=3 ? 'nt-rank-'.$place : 'nt-rank-n' }} !h-10 !w-10 !text-[15px]">{{ $place }}</span>
                <div class="min-w-0">
                    <h3 class="truncate font-bold text-ink">{{ $r['name'] }}</h3>
                    <p class="text-[11.5px] text-ink-muted">{{ $r['identifier'] ? 'Kode '.$r['identifier'] : 'Kandidat' }}</p>
                </div>
            </div>
            <div class="relative mt-4 flex items-end justify-between">
                <div>
                    <div class="text-[10.5px] font-semibold uppercase tracking-wider text-ink-muted">Nilai Ci</div>
                    <div class="text-[26px] font-extrabold leading-none text-brand-700 nums">{{ $fmt($r['ci']) }}</div>
                </div>
                <div class="text-right text-[11px] text-ink-soft nums">
                    <div>D+ {{ $fmt($r['d_plus']) }}</div>
                    <div>D− {{ $fmt($r['d_minus']) }}</div>
                </div>
            </div>
        </article>
    @endforeach
</section>
@endif

{{-- Chart + full table --}}
<section class="mt-5 grid grid-cols-1 xl:grid-cols-5 gap-5">
    <div class="xl:col-span-3 nt-card nt-card-pad animate-fade-up">
        <h3 class="nt-h2 mb-4">Perbandingan Nilai Preferensi (Ci)</h3>
        <div class="relative h-[300px]"><canvas id="chartCi"></canvas></div>
        {{-- CSS fallback: values/labels always visible even if Chart.js fails to load --}}
        <div class="mt-5 space-y-3" id="ciFallback">
            @foreach($rows as $r)
                @php $pct = $maxCi > 0 ? round(($r['ci'] / $maxCi) * 100) : 0; @endphp
                <div>
                    <div class="flex items-center justify-between text-[12px] mb-1">
                        <span class="font-medium text-ink-soft">{{ $r['rank'] }}. {{ $r['name'] }}</span>
                        <span class="font-bold text-brand-700 nums">{{ $fmt($r['ci']) }}</span>
                    </div>
                    <div class="h-2.5 rounded-full bg-brand-100 overflow-hidden">
                        <div class="h-full rounded-full bg-brand-gradient transition-[width] duration-700 ease-snap" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="xl:col-span-2 nt-card overflow-hidden animate-fade-up" style="animation-delay:80ms">
        <div class="px-5 py-4 border-b border-brand-100/60">
            <h3 class="nt-h2">Peringkat Lengkap</h3>
            <p class="text-[12px] text-ink-muted mt-0.5">{{ $rows->count() }} kandidat</p>
        </div>
        <div class="nt-scroll-x">
            <table class="nt-table">
                <thead><tr><th>#</th><th>Kandidat</th><th class="text-right">Ci</th></tr></thead>
                <tbody>
                @foreach($rows as $r)
                    <tr>
                        <td><span class="nt-rank {{ $r['rank']<=3 ? 'nt-rank-'.$r['rank'] : 'nt-rank-n' }} !h-7 !w-7 !text-[12px]">{{ $r['rank'] }}</span></td>
                        <td class="font-medium text-ink">{{ $r['name'] }}</td>
                        <td class="text-right font-bold text-brand-700 nums">{{ $fmt($r['ci']) }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>

{{-- Detailed comparison table --}}
<section class="mt-5 nt-card overflow-hidden animate-fade-up">
    <div class="px-5 py-4 border-b border-brand-100/60">
        <h3 class="nt-h2">Rincian D⁺, D⁻, dan Cᵢ</h3>
        <p class="text-[12px] text-ink-muted mt-0.5">Nilai dapat dibandingkan untuk melihat kedekatan tiap kandidat ke solusi ideal.</p>
    </div>
    <div class="nt-scroll-x">
        <table class="nt-table">
            <thead><tr><th>Peringkat</th><th>Kandidat</th><th class="text-right">D⁺</th><th class="text-right">D⁻</th><th class="text-right">Cᵢ</th></tr></thead>
            <tbody>
            @foreach($rows as $r)
                <tr>
                    <td><span class="nt-rank {{ $r['rank']<=3 ? 'nt-rank-'.$r['rank'] : 'nt-rank-n' }} !h-7 !w-7 !text-[12px]">{{ $r['rank'] }}</span></td>
                    <td class="font-medium text-ink">{{ $r['name'] }}</td>
                    <td class="text-right text-ink-soft nums">{{ $fmt($r['d_plus']) }}</td>
                    <td class="text-right text-ink-soft nums">{{ $fmt($r['d_minus']) }}</td>
                    <td class="text-right font-bold text-brand-700 nums">{{ $fmt($r['ci']) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</section>

{{-- Snapshot accordion --}}
<section class="mt-5 space-y-3">
    <details class="nt-card nt-card-pad group animate-fade-up">
        <summary class="flex cursor-pointer items-center justify-between list-none">
            <span class="flex items-center gap-2 font-semibold text-ink">
                <svg class="h-5 w-5 text-brand-600 transition-transform group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m9 18 6-6-6-6"/></svg>
                Snapshot Kriteria (imutabel)
            </span>
            <span class="nt-badge nt-badge-info"> tersimpan</span>
        </summary>
        <pre class="mt-4 max-h-80 overflow-auto rounded-xl bg-surface-sunken p-4 text-[11.5px] leading-relaxed text-ink-soft nums">{{ json_encode($run->criteria_snapshot, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
    </details>

    <details class="nt-card nt-card-pad group animate-fade-up" style="animation-delay:80ms">
        <summary class="flex cursor-pointer items-center justify-between list-none">
            <span class="flex items-center gap-2 font-semibold text-ink">
                <svg class="h-5 w-5 text-brand-600 transition-transform group-open:rotate-90" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m9 18 6-6-6-6"/></svg>
                Snapshot Perhitungan (matriks &amp; langkah)
            </span>
            <span class="nt-badge nt-badge-info"> audit</span>
        </summary>
        <pre class="mt-4 max-h-96 overflow-auto rounded-xl bg-surface-sunken p-4 text-[11.5px] leading-relaxed text-ink-soft nums">{{ json_encode($run->calculation_snapshot, JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
    </details>
</section>

@push('scripts')
<script>
const rows = @json($rows);
const ctx = document.getElementById('chartCi');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: rows.map(r => r.name),
            datasets: [{
                label: 'Nilai Preferensi (Ci)',
                data: rows.map(r => r.ci),
                backgroundColor: rows.map((r,i) => ['#F59E0B','#94A3B8','#D97706'][r.rank-1] || '#155EEF'),
                borderRadius: 8,
                maxBarThickness: 42,
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => 'Ci ' + Number(c.parsed.x).toFixed(4) } } },
            scales: {
                x: { beginAtZero: true, grid: { color: 'rgba(16,43,105,0.06)' }, ticks: { color: '#7A889E', font: { size: 11 } } },
                y: { grid: { display: false }, ticks: { color: '#172B4D', font: { size: 12, weight: '600' } } }
            }
        }
    });
}
</script>
@endpush
@endsection

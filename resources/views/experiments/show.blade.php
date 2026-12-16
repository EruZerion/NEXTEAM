@extends('layouts.app')
@section('header','Detail Eksperimen')
@section('content')
@php
    $p = $data['project'];
    $weights = $data['criteria_weights']['weights'] ?? [];
@endphp

<div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between animate-fade-up">
    <div>
        <div class="flex items-center gap-2 flex-wrap">
            <p class="nt-eyebrow">Eksperimen</p>
            <span class="nt-badge {{ $p->is_baseline ? 'nt-badge-sim' : 'nt-badge-ok' }}">{{ $p->is_baseline ? 'Baseline' : strtoupper($p->experiment_type ?? 'custom') }}</span>
        </div>
        <h2 class="nt-h1 mt-1">{{ $p->name }}</h2>
        <p class="nt-muted mt-1 text-sm">{{ $p->created_at }}</p>
    </div>
    <a href="{{ route('experiments.index') }}" class="nt-btn-ghost nt-btn-sm">← Daftar Eksperimen</a>
</div>

@if($p->is_baseline)
<div class="mt-5 nt-alert-warn animate-fade-up">
    <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
    <span><b>Baseline</b> — tidak dapat diubah atau dihapus. Data acuan manuscript.</span>
</div>
@endif

<div class="mt-5 grid grid-cols-1 lg:grid-cols-2 gap-5">
    {{-- Info --}}
    <div class="nt-card nt-card-pad animate-fade-up">
        <h3 class="nt-h2 mb-4">Informasi Eksperimen</h3>
        <dl class="grid grid-cols-2 gap-y-3 gap-x-4 text-[13px]">
            <dt class="text-ink-muted">Tipe</dt><dd class="font-medium text-ink">{{ $p->experiment_type ?? '—' }}</dd>
            <dt class="text-ink-muted">Status</dt><dd class="font-medium text-ink">{{ ucfirst($p->status ?? '—') }}</dd>
            <dt class="text-ink-muted">Data</dt><dd class="font-medium text-ink">{{ $p->is_simulation ? 'Simulasi' : 'Aktif' }}</dd>
            <dt class="text-ink-muted">Parent</dt><dd class="font-medium text-ink">{{ $p->parent_experiment_id ?? '—' }}</dd>
        </dl>

        @if($weights)
        <div class="mt-5">
            <h4 class="text-[12.5px] font-bold text-ink mb-2.5">Kriteria &amp; Bobot (sumber: {{ $data['criteria_weights']['source'] ?? '—' }})</h4>
            <div class="space-y-2.5">
                @foreach($weights as $w)
                @php $pct = round(((float)$w['weight'])*100); @endphp
                <div>
                    <div class="flex justify-between text-[12px]">
                        <span class="text-ink-soft">{{ $w['code'] }} · {{ $w['name'] }}</span>
                        <span class="font-bold text-brand-700 nums">{{ $pct }}%</span>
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

    {{-- Runs --}}
    <div class="nt-card nt-card-pad animate-fade-up" style="animation-delay:80ms">
        <h3 class="nt-h2 mb-3">Riwayat Run TOPSIS</h3>
        @if(($data['runs'] ?? collect())->isEmpty())
            <p class="text-[13px] text-ink-muted">Belum ada run TOPSIS untuk eksperimen ini.</p>
        @else
            <div class="space-y-4">
                @foreach($data['runs'] as $run)
                    <div class="rounded-xl border border-brand-100 p-3">
                        <div class="flex items-center justify-between">
                            <span class="text-[13px] font-semibold text-ink">{{ $run->label ?: 'Run #'.$run->id }}</span>
                            <span class="text-[11px] text-ink-muted">{{ $run->created_at }}</span>
                        </div>
                        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1">
                            @foreach($run->results->sortBy('rank') as $r)
                                <span class="text-[11.5px] text-ink-soft">
                                    <span class="nt-badge nt-badge-info !px-1.5 !py-0.5 !text-[10px]">#{{ $r->rank }}</span>
                                    {{ $r->candidate->name ?? ('#'.$r->candidate_id) }} · <span class="nums">{{ number_format($r->ci,4,',','.') }}</span>
                                </span>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Assessment matrix --}}
<div class="mt-5 nt-card overflow-hidden animate-fade-up" style="animation-delay:140ms">
    <div class="px-5 py-4 border-b border-brand-100/60">
        <h3 class="nt-h2">Matriks Penilaian</h3>
        <p class="text-[12px] text-ink-muted mt-0.5">Kandidat × Kriteria</p>
    </div>
    <div class="nt-scroll-x">
        <table class="nt-table min-w-[560px]">
            <thead>
                <tr>
                    <th>Kandidat</th>
                    @foreach($weights as $w)<th class="text-center">{{ $w['code'] }}</th>@endforeach
                </tr>
            </thead>
            <tbody>
                @foreach(($data['assessments'] ?? collect())->groupBy('candidate_id') as $cid => $rows)
                    <tr>
                        <td class="font-medium text-ink">{{ $rows->first()->candidate->name ?? ('#'.$cid) }}</td>
                        @foreach($weights as $w)
                            @php $cell = $rows->firstWhere('criteria_id', $w['criteria_id'] ?? $w['id'] ?? null); @endphp
                            <td class="text-center nums">{{ $cell->score ?? '—' }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

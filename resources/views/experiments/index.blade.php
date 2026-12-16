@extends('layouts.app')
@section('header','Eksperimen')
@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Multi-Dataset</p>
        <h2 class="nt-h1 mt-1">Manajemen Eksperimen</h2>
        <p class="nt-muted mt-1 text-sm">Kelola beberapa konfigurasi perhitungan TOPSIS.</p>
    </div>
    <form method="POST" action="{{ route('experiments.store') }}" class="flex flex-wrap items-center gap-2">
        @csrf
        <input type="hidden" name="base_project_id" value="{{ $experiments[0]['id'] ?? '' }}">
        <input type="hidden" name="experiment_type" value="weight_variation">
        <input type="text" name="name" required placeholder="Nama eksperimen baru..." class="nt-input !w-56">
        <button class="nt-btn-primary nt-btn-sm">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            Buat Eksperimen
        </button>
    </form>
</div>

<div class="mt-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
    @forelse($experiments as $exp)
        <article class="nt-card nt-card-hover nt-card-pad animate-fade-up">
            <div class="flex items-start justify-between gap-2">
                <h3 class="font-semibold text-ink leading-snug">{{ $exp['name'] }}</h3>
                <span class="nt-badge {{ $exp['is_baseline'] ? 'nt-badge-sim' : 'nt-badge-ok' }} shrink-0">
                    {{ $exp['is_baseline'] ? 'Baseline' : strtoupper($exp['experiment_type']) }}
                </span>
            </div>

            <div class="mt-3 grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-brand-50 py-2">
                    <div class="text-[15px] font-bold text-brand-700 nums">{{ $exp['candidate_count'] }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-ink-muted">Kandidat</div>
                </div>
                <div class="rounded-lg bg-brand-50 py-2">
                    <div class="text-[15px] font-bold text-brand-700 nums">{{ $exp['assessment_count'] }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-ink-muted">Penilaian</div>
                </div>
                <div class="rounded-lg bg-brand-50 py-2">
                    <div class="text-[15px] font-bold text-brand-700 nums">{{ $exp['run_count'] }}</div>
                    <div class="text-[10px] uppercase tracking-wide text-ink-muted">Run</div>
                </div>
            </div>

            @if($exp['latest_run'])
                <p class="mt-3 text-[11.5px] text-ink-muted">Run terakhir: {{ $exp['latest_run']->created_at }}</p>
            @endif

            <div class="mt-4 flex items-center gap-2">
                <a href="{{ route('experiments.show', $exp['id']) }}" class="nt-btn-secondary nt-btn-sm flex-1">Detail</a>
                @if(!$exp['is_baseline'])
                    <form method="POST" action="{{ route('experiments.duplicate', $exp['id']) }}" class="inline">
                        @csrf
                        <input type="hidden" name="name" value="{{ $exp['name'] }} (salinan)">
                        <button class="nt-btn-ghost nt-btn-sm" title="Duplikasi">Duplikasi</button>
                    </form>
                    <form method="POST" action="{{ route('experiments.destroy', $exp['id']) }}" onsubmit="return confirm('Hapus eksperimen ini?')">
                        @csrf @method('DELETE')
                        <button class="nt-btn-danger nt-btn-sm">Hapus</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="md:col-span-2 xl:col-span-3 nt-card nt-empty">
            <div class="nt-empty-icon">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 3h6M10 3v6l-5 9a2 2 0 0 0 1.7 3h10.6a2 2 0 0 0 1.7-3l-5-9V3"/></svg>
            </div>
            <h4 class="font-semibold text-ink">Belum ada eksperimen</h4>
            <p class="mt-1 text-[13px] text-ink-muted">Buat eksperimen pertama dari baseline.</p>
        </div>
    @endforelse
</div>
@endsection

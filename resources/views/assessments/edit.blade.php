@extends('layouts.app')
@section('header','Penilaian Kandidat')
@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Input Data</p>
        <h2 class="nt-h1 mt-1">Penilaian — {{ $project->name }}</h2>
        <p class="nt-muted mt-1 text-sm">Skala 1–5 (semakin tinggi semakin baik · benefit).</p>
    </div>
</div>

<div class="mt-5 nt-alert-warn animate-fade-up">
    <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
    <span>Rubrik indikator operasional per kriteria masih perlu disepakati sebelum pengisian data aktual.</span>
</div>

<form method="POST" action="{{ route('assessments.store',$project) }}" class="mt-5 animate-fade-up" style="animation-delay:60ms">
@csrf
<div class="nt-card overflow-hidden">
    <div class="nt-scroll-x">
        <table class="nt-table min-w-[640px]">
            <thead>
                <tr>
                    <th class="sticky left-0 bg-brand-50/60 z-10">Kandidat</th>
                    @foreach($criteria as $c)
                        <th class="text-center" title="{{ $c->name }}">
                            <span class="nt-badge nt-badge-info">{{ $c->code }}</span>
                            <div class="text-[9.5px] font-medium normal-case tracking-normal text-ink-muted mt-0.5">{{ $c->name }}</div>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
            @foreach($candidates as $cand)
                <tr>
                    <td class="sticky left-0 bg-white z-10 font-medium text-ink whitespace-nowrap">
                        <span class="inline-grid place-items-center h-6 w-6 rounded-md bg-brand-100 text-brand-700 text-[11px] font-bold mr-2">{{ strtoupper(substr($cand->name,0,1)) }}</span>
                        {{ $cand->name }}
                    </td>
                    @foreach($criteria as $c)
                        @php $val = optional(optional($existing[$cand->id] ?? collect())->firstWhere('criteria_id',$c->id))->score; @endphp
                        <td class="text-center">
                            <input class="nt-input !w-16 !px-2 !py-1.5 text-center nums" type="number" min="1" max="5"
                                   name="scores[{{ $cand->id }}][{{ $c->id }}]" value="{{ $val }}"
                                   oninput="this.classList.toggle('!border-brand-500', this.value>=1 && this.value<=5)">
                        </td>
                    @endforeach
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4 flex flex-wrap items-center gap-2">
    <button class="nt-btn-primary">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="m20 6-11 11-5-5"/></svg>
        Simpan Penilaian
    </button>
</div>
</form>

{{-- Run TOPSIS --}}
<form method="POST" action="{{ route('topsis.run',$project) }}" class="mt-5 nt-card nt-card-pad animate-fade-up" style="animation-delay:120ms">
@csrf
<div class="flex flex-col sm:flex-row sm:items-end gap-3">
    <div class="flex-1">
        <label class="nt-label">Label Run (opsional)</label>
        <input class="nt-input" name="label" placeholder="cth. Run Baseline, Uji Coba 1">
    </div>
    <button class="nt-btn-primary" onclick="return confirm('Jalankan TOPSIS? Hasil = peringkat kandidat, bukan optimasi tim otomatis.')">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v18l7-5 7 5V3l-7 5-7-5Z"/></svg>
        Jalankan TOPSIS
    </button>
</div>
</form>
@endsection

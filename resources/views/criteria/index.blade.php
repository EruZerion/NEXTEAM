@extends('layouts.app')
@section('header','Kriteria & Bobot')
@section('content')
<div class="animate-fade-up">
    <p class="nt-eyebrow">Konfigurasi</p>
    <h2 class="nt-h1 mt-1">Kriteria &amp; Bobot</h2>
    <p class="nt-muted mt-1 text-sm">Total bobot harus tepat 1,00 (100%).</p>
</div>

@php $total = $criteria->sum(fn($c)=>(float)$c->default_weight); @endphp

<div class="mt-5 grid grid-cols-1 xl:grid-cols-3 gap-5">
    <div class="xl:col-span-2 nt-card overflow-hidden animate-fade-up">
        <div class="px-5 py-4 border-b border-brand-100/60 flex items-center justify-between">
            <h3 class="nt-h2">Daftar Kriteria</h3>
            <span class="nt-badge {{ abs($total-1)<0.0001 ? 'nt-badge-ok' : 'nt-badge-sim' }}">Total {{ number_format($total,2,',','.') }}</span>
        </div>
        <div class="nt-scroll-x">
            <table class="nt-table">
                <thead><tr><th>Kode</th><th>Kriteria</th><th>Tipe</th><th class="text-right">Bobot</th></tr></thead>
                <tbody>
                @foreach($criteria as $c)
                    <tr>
                        <td><span class="nt-badge nt-badge-info">{{ $c->code }}</span></td>
                        <td class="font-medium text-ink">{{ $c->name }}</td>
                        <td><span class="nt-badge {{ $c->type==='benefit' ? 'nt-badge-ok' : 'nt-badge-sim' }}">{{ ucfirst($c->type) }}</span></td>
                        <td class="text-right font-bold text-brand-700 nums">{{ number_format((float)$c->default_weight,2,',','.') }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-5">
        <div class="nt-card nt-card-pad animate-fade-up" style="animation-delay:100ms">
            <h3 class="text-[13.5px] font-bold text-ink mb-4">Distribusi Bobot</h3>
            <div class="space-y-3">
                @foreach($criteria as $c)
                    @php $pct = round(((float)$c->default_weight)*100); @endphp
                    <div>
                        <div class="flex items-center justify-between text-[12px]">
                            <span class="font-medium text-ink-soft">{{ $c->code }} · {{ $c->name }}</span>
                            <span class="font-bold text-brand-700 nums">{{ $pct }}%</span>
                        </div>
                        <div class="mt-1 h-2 rounded-full bg-brand-100 overflow-hidden">
                            <div class="h-full rounded-full bg-brand-gradient transition-[width] duration-700 ease-snap" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <form method="POST" action="{{ route('criteria.update') }}" class="nt-card nt-card-pad space-y-3 animate-fade-up" style="animation-delay:160ms">
            @csrf
            <h3 class="text-[13.5px] font-bold text-ink">Ubah Bobot</h3>
            @foreach($criteria as $c)
                <div>
                    <label class="nt-label" for="w{{ $c->id }}">{{ $c->code }} — {{ $c->name }}</label>
                    <input id="w{{ $c->id }}" type="number" step="0.01" min="0" max="1" name="weights[{{ $c->id }}]"
                           value="{{ number_format((float)$c->default_weight,2,'.','') }}" class="nt-input">
                </div>
            @endforeach
            <button class="nt-btn-primary nt-btn-sm w-full mt-1">Simpan Bobot</button>
            <p class="text-[11px] text-ink-muted text-center">Jumlah total harus 1,00</p>
        </form>
    </div>
</div>
@endsection

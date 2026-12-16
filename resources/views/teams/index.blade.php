@extends('layouts.app')
@section('header','Penyusunan Tim (Manual)')
@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Keputusan Pengguna</p>
        <h2 class="nt-h1 mt-1">Penyusunan Tim — {{ $project->name }}</h2>
        <p class="nt-muted mt-1 text-sm">Peringkat TOPSIS sebagai masukan, keputusan akhir tetap manual.</p>
    </div>
</div>

<div class="mt-5 nt-alert-warn animate-fade-up">
    <svg class="h-5 w-5 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4m0-4h.01"/></svg>
    <span><b>Penting:</b> Ranking TOPSIS adalah masukan, bukan optimasi komposisi tim otomatis. Aturan jumlah anggota, cakupan peran, ambang kompetensi, dan larangan duplikasi ditetapkan pengguna.</span>
</div>

<div class="mt-5 grid grid-cols-1 xl:grid-cols-3 gap-5">
    {{-- Candidate selection --}}
    <form method="POST" action="{{ route('teams.store',$project) }}" class="xl:col-span-2 nt-card nt-card-pad animate-fade-up" x-data="teamBuilder()">
    @csrf
        <input type="hidden" name="topsis_run_id" value="{{ $latestRun->id ?? '' }}">

        <div>
            <label class="nt-label">Nama Tim / Komposisi</label>
            <input class="nt-input" name="name" required placeholder="cth. Tim Proyek A — Backend Focus">
        </div>

        <div class="mt-4 flex items-center justify-between">
            <label class="nt-label !mb-0">Pilih Anggota</label>
            <span class="nt-badge nt-badge-info"><span x-text="selected"></span> dipilih</span>
        </div>

        <div class="mt-2 grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-h-[420px] overflow-y-auto pr-1">
            @foreach($candidates as $c)
                @php $rank = $latestRun ? optional($latestRun->results->firstWhere('candidate_id',$c->id))->rank : null; @endphp
                <label class="flex items-center gap-3 rounded-xl border border-brand-100 bg-white p-3 cursor-pointer transition-all hover:border-brand-300 hover:bg-brand-50/40 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50 has-[:checked]:ring-2 has-[:checked]:ring-brand-500/15">
                    <input type="checkbox" name="members[{{ $loop->index }}][candidate_id]" value="{{ $c->id }}"
                           class="h-4 w-4 rounded border-brand-300 text-brand-600 focus:ring-brand-500"
                           x-model="picked" @change="sync()">
                    <span class="grid place-items-center h-9 w-9 rounded-lg bg-brand-100 text-brand-700 font-bold text-sm shrink-0">{{ strtoupper(substr($c->name,0,1)) }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-[13px] font-semibold text-ink">{{ $c->name }}</span>
                        <span class="block text-[11px] text-ink-muted">
                            {{ $c->identifier ? 'Kode '.$c->identifier : 'Kandidat' }}
                            @if($rank) · <span class="text-brand-600 font-semibold">Rank #{{ $rank }}</span> @endif
                        </span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="mt-4">
            <label class="nt-label">Catatan Keputusan</label>
            <textarea class="nt-input" name="notes" rows="3" placeholder="Jelaskan pertimbangan pemilihan anggota (opsional)"></textarea>
        </div>

        <button class="nt-btn-primary mt-4 w-full">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="m20 6-11 11-5-5"/></svg>
            Simpan Komposisi Tim
        </button>
    </form>

    {{-- Sidebar: rank reference + history --}}
    <div class="space-y-5">
        @if($latestRun)
        <div class="nt-card nt-card-pad animate-fade-up" style="animation-delay:80ms">
            <h3 class="text-[13.5px] font-bold text-ink mb-1">Referensi Ranking Terbaru</h3>
            <p class="text-[11.5px] text-ink-muted mb-3">{{ $latestRun->label }}
                @if($latestRun->is_simulation)<span class="nt-badge-sim ml-1">Simulasi</span>@endif
            </p>
            <ol class="space-y-2">
                @foreach($latestRun->results->sortBy('rank') as $r)
                <li class="flex items-center gap-2.5">
                    <span class="nt-rank {{ $r->rank<=3 ? 'nt-rank-'.$r->rank : 'nt-rank-n' }} !h-7 !w-7 !text-[12px]">{{ $r->rank }}</span>
                    <span class="flex-1 truncate text-[12.5px] text-ink">{{ $r->candidate->name ?? $r->candidate_id }}</span>
                    <span class="text-[12px] font-bold text-brand-700 nums">{{ number_format($r->ci,4,',','.') }}</span>
                </li>
                @endforeach
            </ol>
        </div>
        @endif

        <div class="nt-card nt-card-pad animate-fade-up" style="animation-delay:140ms">
            <h3 class="text-[13.5px] font-bold text-ink mb-3">Riwayat Komposisi Tersimpan</h3>
            @forelse($formations as $f)
                <div class="border-b border-brand-100/60 py-2.5 last:border-0">
                    <div class="text-[13px] font-semibold text-ink">{{ $f->name }}</div>
                    <div class="text-[11px] text-ink-muted">{{ $f->created_at }}</div>
                    <div class="mt-1 text-[11.5px] text-ink-soft">
                        {{ $f->members->map(fn($m)=>$m->candidate->name ?? $m->candidate_id)->join(', ') }}
                    </div>
                </div>
            @empty
                <p class="text-[12.5px] text-ink-muted">Belum ada komposisi tersimpan.</p>
            @endforelse
        </div>
    </div>
</div>

@push('scripts')
<script>
function teamBuilder(){
  return { picked: [], selected: 0,
    sync(){ this.selected = document.querySelectorAll('input[name^="members"]:checked').length; } };
}
</script>
@endpush
@endsection

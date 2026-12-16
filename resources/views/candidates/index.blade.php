@extends('layouts.app')
@section('header','Kandidat')
@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Manajemen</p>
        <h2 class="nt-h1 mt-1">Kandidat</h2>
        <p class="nt-muted mt-1 text-sm">{{ $candidates->total() }} kandidat terdaftar</p>
    </div>
    <a href="{{ route('candidates.create') }}" class="nt-btn-primary nt-btn-sm">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        Tambah Kandidat
    </a>
</div>

<form method="GET" class="mt-5 flex gap-2 animate-fade-up" style="animation-delay:60ms">
    <div class="relative flex-1 max-w-md">
        <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-ink-muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama kandidat..." class="nt-input pl-9">
    </div>
    <button class="nt-btn-secondary nt-btn-sm">Cari</button>
</form>

<div class="mt-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
    @forelse($candidates as $c)
        <article class="nt-card nt-card-hover nt-card-pad animate-fade-up">
            <div class="flex items-start gap-3">
                <div class="grid place-items-center h-11 w-11 rounded-xl bg-brand-gradient text-white font-bold text-[15px] shrink-0">
                    {{ strtoupper(substr($c->name,0,1)) }}
                </div>
                <div class="min-w-0 flex-1">
                    <h3 class="truncate font-semibold text-ink">{{ $c->name }}</h3>
                    <p class="text-[12px] text-ink-muted truncate">{{ $c->identifier ?: 'Tanpa kode' }}</p>
                </div>
                <span class="nt-badge {{ $c->is_active ? 'nt-badge-ok' : 'nt-badge-sim' }}">{{ $c->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>
            @if($c->email)
                <p class="mt-3 truncate text-[12.5px] text-ink-soft">{{ $c->email }}</p>
            @endif
            <div class="mt-4 flex items-center gap-2">
                <a href="{{ route('candidates.edit',$c) }}" class="nt-btn-secondary nt-btn-sm flex-1">Ubah</a>
                <form method="POST" action="{{ route('candidates.destroy',$c) }}" onsubmit="return confirm('Hapus kandidat ini?')">
                    @csrf @method('DELETE')
                    <button class="nt-btn-danger nt-btn-sm">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <div class="sm:col-span-2 xl:col-span-3 nt-card nt-empty">
            <div class="nt-empty-icon">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg>
            </div>
            <h4 class="font-semibold text-ink">Belum ada kandidat</h4>
            <p class="mt-1 text-[13px] text-ink-muted">Mulai dengan menambahkan kandidat pertama.</p>
            <a href="{{ route('candidates.create') }}" class="nt-btn-primary nt-btn-sm mt-4">Tambah Kandidat</a>
        </div>
    @endforelse
</div>

@if($candidates->hasPages())
    <div class="mt-6">{{ $candidates->links() }}</div>
@endif
@endsection

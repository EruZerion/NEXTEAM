@extends('layouts.app')
@section('header','Proyek')
@section('content')
<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Manajemen</p>
        <h2 class="nt-h1 mt-1">Proyek</h2>
        <p class="nt-muted mt-1 text-sm">{{ $projects->total() }} proyek terdaftar</p>
    </div>
    <a href="{{ route('projects.create') }}" class="nt-btn-primary nt-btn-sm">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
        Proyek Baru
    </a>
</div>

<div class="mt-5 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5">
    @forelse($projects as $p)
        <article class="nt-card nt-card-hover nt-card-pad animate-fade-up">
            <div class="flex items-start justify-between gap-3">
                <div class="grid place-items-center h-11 w-11 rounded-xl bg-grape-500/10 text-grape-600 shrink-0">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>
                </div>
                <span class="nt-badge nt-badge-info">{{ ucfirst($p->status ?: 'draft') }}</span>
            </div>
            <h3 class="mt-3 font-semibold text-ink leading-snug">{{ $p->name }}</h3>
            @if($p->description)
                <p class="mt-1 text-[12.5px] text-ink-soft line-clamp-2">{{ $p->description }}</p>
            @endif
            <div class="mt-4 flex items-center gap-2">
                <a href="{{ route('projects.edit',$p) }}" class="nt-btn-secondary nt-btn-sm flex-1">Ubah</a>
                <form method="POST" action="{{ route('projects.destroy',$p) }}" onsubmit="return confirm('Hapus proyek ini?')">
                    @csrf @method('DELETE')
                    <button class="nt-btn-danger nt-btn-sm">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <div class="sm:col-span-2 xl:col-span-3 nt-card nt-empty">
            <div class="nt-empty-icon">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z"/></svg>
            </div>
            <h4 class="font-semibold text-ink">Belum ada proyek</h4>
            <p class="mt-1 text-[13px] text-ink-muted">Buat proyek pertama untuk mulai menilai kandidat.</p>
            <a href="{{ route('projects.create') }}" class="nt-btn-primary nt-btn-sm mt-4">Buat Proyek</a>
        </div>
    @endforelse
</div>

@if($projects->hasPages())
    <div class="mt-6">{{ $projects->links() }}</div>
@endif
@endsection

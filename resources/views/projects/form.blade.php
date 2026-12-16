@extends('layouts.app')
@section('header', $project->exists ? 'Ubah Proyek' : 'Proyek Baru')
@section('content')
<div class="max-w-2xl animate-fade-up">
    <a href="{{ route('projects.index') }}" class="nt-btn-ghost nt-btn-sm mb-4 -ml-2">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        Kembali
    </a>

    <div class="nt-card nt-card-pad">
        <h2 class="nt-h1 text-xl">{{ $project->exists ? 'Ubah' : 'Buat' }} Proyek</h2>
        <p class="nt-muted text-sm mt-1">Proyek menampung penilaian kandidat dan perhitungan TOPSIS.</p>

        <form method="POST" action="{{ $project->exists ? route('projects.update',$project) : route('projects.store') }}" class="mt-5 space-y-4">
            @csrf
            @if($project->exists) @method('PUT') @endif

            <div>
                <label class="nt-label" for="name">Nama Proyek</label>
                <input id="name" class="nt-input" name="name" value="{{ old('name',$project->name) }}" required autofocus>
            </div>
            <div>
                <label class="nt-label" for="description">Deskripsi</label>
                <textarea id="description" class="nt-input" name="description" rows="4">{{ old('description',$project->description) }}</textarea>
            </div>
            <div class="sm:w-48">
                <label class="nt-label" for="status">Status</label>
                <select id="status" class="nt-input" name="status">
                    @foreach(['draft','active','closed'] as $st)
                        <option value="{{ $st }}" @selected(old('status',$project->status)===$st)>{{ ucfirst($st) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button class="nt-btn-primary">Simpan</button>
                <a href="{{ route('projects.index') }}" class="nt-btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

@extends('layouts.app')
@section('header', $candidate->exists ? 'Ubah Kandidat' : 'Tambah Kandidat')
@section('content')
<div class="max-w-2xl animate-fade-up">
    <a href="{{ route('candidates.index') }}" class="nt-btn-ghost nt-btn-sm mb-4 -ml-2">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="m15 18-6-6 6-6"/></svg>
        Kembali
    </a>

    <div class="nt-card nt-card-pad">
        <h2 class="nt-h1 text-xl">{{ $candidate->exists ? 'Ubah' : 'Tambah' }} Kandidat</h2>
        <p class="nt-muted text-sm mt-1">Lengkapi data kandidat mahasiswa.</p>

        <form method="POST" action="{{ $candidate->exists ? route('candidates.update',$candidate) : route('candidates.store') }}" class="mt-5 space-y-4">
            @csrf
            @if($candidate->exists) @method('PUT') @endif

            <div>
                <label class="nt-label" for="name">Nama Lengkap</label>
                <input id="name" class="nt-input" name="name" value="{{ old('name',$candidate->name) }}" required autofocus>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="nt-label" for="identifier">NIM / Kode</label>
                    <input id="identifier" class="nt-input" name="identifier" value="{{ old('identifier',$candidate->identifier) }}">
                </div>
                <div>
                    <label class="nt-label" for="email">Email</label>
                    <input id="email" type="email" class="nt-input" name="email" value="{{ old('email',$candidate->email) }}">
                </div>
            </div>
            <div>
                <label class="nt-label" for="profile_notes">Catatan Profil / Kompetensi</label>
                <textarea id="profile_notes" class="nt-input" name="profile_notes" rows="4">{{ old('profile_notes',$candidate->profile_notes) }}</textarea>
            </div>

            <div class="flex items-center gap-2">
                <input type="hidden" name="is_active" value="0">
                <input id="is_active" type="checkbox" value="1" name="is_active" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" @checked(old('is_active', $candidate->exists ? $candidate->is_active : true))>
                <label class="nt-label mb-0" for="is_active">Kandidat aktif (ikut dinilai &amp; dipilih untuk tim)</label>
            </div>

            <div class="flex items-center gap-2 pt-2">
                <button class="nt-btn-primary">Simpan</button>
                <a href="{{ route('candidates.index') }}" class="nt-btn-ghost">Batal</a>
            </div>
        </form>
    </div>
</div>
@endsection

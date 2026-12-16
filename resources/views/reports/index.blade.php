@extends('layouts.app')
@section('header','Laporan')
@section('content')
@php
    $canWrite = in_array(auth()->user()->role ?? 'user', ['admin','dosen'], true);
    $importResult = session('import_result');
@endphp

<div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between animate-fade-up">
    <div>
        <p class="nt-eyebrow">Laporan &amp; Data</p>
        <h2 class="nt-h1 mt-1">Laporan NEXTEAM</h2>
        <p class="nt-muted mt-1 text-sm">Ringkasan proyek, ekspor data, dan impor massal.</p>
    </div>
    @if($projects->count())
        <form method="GET" action="{{ route('reports.index') }}" class="flex items-end gap-2">
            <div>
                <label class="nt-label" for="project">Proyek</label>
                <select id="project" name="project" class="nt-input !w-72" onchange="this.form.submit()">
                    @foreach($projects as $p)
                        <option value="{{ $p->id }}" @selected($project?->id === $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <noscript><button class="nt-btn-secondary nt-btn-sm">Terapkan</button></noscript>
        </form>
    @endif
</div>

@if($importResult)
    @php $errCount = count($importResult['errors'] ?? []); @endphp
    <div class="mt-5 nt-card nt-card-pad animate-fade-up">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h3 class="font-semibold text-ink">{{ $importResult['title'] }} selesai</h3>
                <p class="nt-muted text-sm mt-1">
                    {{ $importResult['total'] }} baris diproses ·
                    <span class="text-emerald-700 font-semibold">{{ $importResult['created'] }} baru</span> ·
                    {{ $importResult['updated'] }} diperbarui ·
                    {{ $importResult['skipped'] }} dilewati ·
                    <span class="{{ $errCount ? 'text-red-700 font-semibold' : '' }}">{{ $errCount }} error</span>
                </p>
            </div>
            <span class="nt-badge {{ $errCount ? 'nt-badge-sim' : 'nt-badge-ok' }}">{{ $errCount ? 'Sebagian' : 'Berhasil' }}</span>
        </div>
        @if($errCount)
            <ul class="mt-3 space-y-1 text-[12.5px] text-red-700 max-h-48 overflow-y-auto">
                @foreach(array_slice($importResult['errors'], 0, 20) as $err)
                    <li>Baris {{ $err['line'] }}: {{ $err['message'] }}</li>
                @endforeach
            </ul>
            @if($errCount > 20)
                <p class="mt-2 text-[12px] nt-muted">…dan {{ $errCount - 20 }} error lain. Perbaiki berkas lalu impor ulang.</p>
            @endif
        @endif
    </div>
@endif

@if(! $project || ! $overview)
    <div class="mt-6 nt-card nt-empty">
        <div class="nt-empty-icon">
            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 17v-6m3 6V7m3 10v-3M5 21h14a2 2 0 0 0 2-2V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2Z"/></svg>
        </div>
        <h4 class="font-semibold text-ink">Belum ada proyek</h4>
        <p class="mt-1 text-[13px] text-ink-muted">Buat proyek terlebih dahulu agar laporan bisa disusun.</p>
        <a href="{{ route('projects.create') }}" class="nt-btn-primary nt-btn-sm mt-4">Buat Proyek</a>
    </div>
@else
    @php
        $run = $overview['latestRun'];
        $ranked = $run ? $run->results->sortBy('rank')->take(8) : collect();
    @endphp

    {{-- Ringkasan --}}
    <div class="mt-5 grid grid-cols-2 xl:grid-cols-4 gap-3.5">
        @foreach([
            ['label'=>'Kandidat dipantau', 'value'=>$overview['candidateCount'], 'sub'=>'aktif + pernah dinilai', 'tone'=>'text-brand-700'],
            ['label'=>'Penilaian tersimpan', 'value'=>$overview['assessmentCount'], 'sub'=>$overview['criteriaCount'].' kriteria aktif', 'tone'=>'text-brand-700'],
            ['label'=>'Penilaian lengkap', 'value'=>$overview['completeCount'], 'sub'=>$overview['incompleteCount'].' belum lengkap', 'tone'=>$overview['incompleteCount'] ? 'text-amber-600' : 'text-emerald-600'],
            ['label'=>'Tim tersusun', 'value'=>$overview['teams']->count(), 'sub'=>'komposisi manual', 'tone'=>'text-brand-700'],
        ] as $stat)
            <article class="nt-card nt-card-pad animate-fade-up">
                <p class="nt-stat-label">{{ $stat['label'] }}</p>
                <p class="nt-stat-value {{ $stat['tone'] }}">{{ $stat['value'] }}</p>
                <p class="text-[11.5px] nt-muted mt-0.5">{{ $stat['sub'] }}</p>
            </article>
        @endforeach
    </div>

    <div class="mt-5 grid grid-cols-1 xl:grid-cols-2 gap-4">
        {{-- Kelengkapan penilaian --}}
        <section class="nt-card nt-card-pad animate-fade-up">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-semibold text-ink">Kelengkapan Penilaian</h3>
                <a href="{{ route('assessments.edit', $project) }}" class="nt-btn-ghost nt-btn-sm">Isi Penilaian</a>
            </div>
            <p class="nt-muted text-[12.5px] mt-1">TOPSIS hanya bisa dijalankan bila setiap kandidat punya nilai untuk semua kriteria.</p>
            <div class="mt-3 nt-scroll-x">
                <table class="nt-table">
                    <thead><tr><th>Kandidat</th><th class="text-center">Terisi</th><th class="text-right">Status</th></tr></thead>
                    <tbody>
                    @forelse($overview['completeness'] as $row)
                        <tr>
                            <td>
                                <div class="font-medium text-ink">{{ $row['name'] }}</div>
                                <div class="text-[11px] nt-muted">{{ $row['identifier'] ?: 'Tanpa kode' }}</div>
                            </td>
                            <td class="text-center nums">{{ $row['filled'] }}/{{ $row['total'] }}</td>
                            <td class="text-right">
                                <span class="nt-badge {{ $row['complete'] ? 'nt-badge-ok' : 'nt-badge-sim' }}">{{ $row['complete'] ? 'Lengkap' : 'Kurang' }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center nt-muted py-6">Belum ada penilaian pada proyek ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- Hasil TOPSIS terakhir --}}
        <section class="nt-card nt-card-pad animate-fade-up">
            <div class="flex items-center justify-between gap-2">
                <h3 class="font-semibold text-ink">Hasil TOPSIS Terakhir</h3>
                @if($run)
                    <a href="{{ route('topsis.show', $run) }}" class="nt-btn-ghost nt-btn-sm">Lihat Detail</a>
                @endif
            </div>
            @if($run)
                <p class="nt-muted text-[12.5px] mt-1">{{ $run->label ?: 'Tanpa label' }} · {{ $run->created_at }}</p>
                <div class="mt-3 nt-scroll-x">
                    <table class="nt-table">
                        <thead><tr><th>#</th><th>Kandidat</th><th class="text-right">D+</th><th class="text-right">D-</th><th class="text-right">Ci</th></tr></thead>
                        <tbody>
                        @foreach($ranked as $r)
                            <tr>
                                <td class="nums">{{ $r->rank }}</td>
                                <td>{{ $r->candidate->name ?? ('#'.$r->candidate_id) }}</td>
                                <td class="text-right nums">{{ number_format((float)$r->d_plus, 4, ',', '.') }}</td>
                                <td class="text-right nums">{{ number_format((float)$r->d_minus, 4, ',', '.') }}</td>
                                <td class="text-right nums font-semibold text-brand-700">{{ number_format((float)$r->ci, 4, ',', '.') }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="mt-3 text-center nt-muted py-8">
                    <p>Belum ada run TOPSIS untuk proyek ini.</p>
                    <a href="{{ route('assessments.edit', $project) }}" class="nt-btn-primary nt-btn-sm mt-3">Jalankan TOPSIS</a>
                </div>
            @endif
        </section>
    </div>

    {{-- Tim --}}
    <section class="mt-4 nt-card nt-card-pad animate-fade-up">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-semibold text-ink">Komposisi Tim Tersimpan</h3>
            <a href="{{ route('teams.index', $project) }}" class="nt-btn-ghost nt-btn-sm">Kelola Tim</a>
        </div>
        <div class="mt-3 nt-scroll-x">
            <table class="nt-table">
                <thead><tr><th>Tim</th><th>Anggota</th><th>Catatan</th></tr></thead>
                <tbody>
                @forelse($overview['teams'] as $team)
                    <tr>
                        <td class="font-medium text-ink">{{ $team->name }}</td>
                        <td>
                            @foreach($team->members as $m)
                                <span class="nt-badge nt-badge-info mr-1 mb-1">{{ $m->candidate->name ?? ('#'.$m->candidate_id) }}</span>
                            @endforeach
                        </td>
                        <td class="text-[12px] nt-muted">{{ $team->notes }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="text-center nt-muted py-6">Belum ada tim yang disimpan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Ekspor --}}
    <section class="mt-4 nt-card nt-card-pad animate-fade-up">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
            <div>
                <h3 class="font-semibold text-ink">Ekspor Data</h3>
                <p class="nt-muted text-[12.5px] mt-1">Excel (.xlsx) atau CSV. CSV memakai pemisah koma + BOM agar rapi dibuka di Excel.</p>
            </div>
        </div>
        <div class="mt-3 nt-scroll-x">
            <table class="nt-table">
                <thead><tr><th>Data</th><th>Isi</th><th class="text-right">Unduh</th></tr></thead>
                <tbody>
                @foreach([
                    ['type'=>'candidates','title'=>'Kandidat','desc'=>'Master kandidat (nama, NIM, email, status, catatan).'],
                    ['type'=>'assessments','title'=>'Penilaian','desc'=>'Skor kandidat × kriteria untuk proyek terpilih.'],
                    ['type'=>'topsis','title'=>'Hasil TOPSIS','desc'=>'Peringkat run terakhir proyek terpilih.'],
                    ['type'=>'teams','title'=>'Komposisi Tim','desc'=>'Tim dan anggotanya pada proyek terpilih.'],
                    ['type'=>'experiments','title'=>'Eksperimen','desc'=>'Ringkasan seluruh eksperimen dan peringkat 1.'],
                ] as $ex)
                    <tr>
                        <td class="font-medium text-ink">{{ $ex['title'] }}</td>
                        <td class="text-[12.5px] nt-muted">{{ $ex['desc'] }}</td>
                        <td class="text-right whitespace-nowrap">
                            <a href="{{ route('reports.export', ['type'=>$ex['type'],'project'=>$project->id,'format'=>'xlsx']) }}" class="nt-btn-secondary nt-btn-sm">Excel</a>
                            <a href="{{ route('reports.export', ['type'=>$ex['type'],'project'=>$project->id,'format'=>'csv']) }}" class="nt-btn-ghost nt-btn-sm">CSV</a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- Impor --}}
    <section class="mt-4">
        <div class="flex items-center gap-2">
            <h3 class="font-semibold text-ink">Impor Data</h3>
            @unless($canWrite)
                <span class="nt-badge nt-badge-sim">Baca saja</span>
            @endunless
        </div>
        <p class="nt-muted text-[12.5px] mt-1">Menerima CSV, TSV, TXT, atau XLSX (maks 4 MB / 2000 baris). Baris yang salah dilewati dan dilaporkan nomor barisnya.</p>

        <div class="mt-3 grid grid-cols-1 xl:grid-cols-2 gap-4">
            <div class="nt-card nt-card-pad animate-fade-up">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h4 class="font-semibold text-ink">Kandidat</h4>
                        <p class="nt-muted text-[12.5px] mt-1">Header: <code>Nama, NIM/Kode, Email, Aktif, Catatan Profil</code>. Kandidat dicocokkan lewat NIM/Kode (atau nama bila NIM kosong) lalu diperbarui.</p>
                    </div>
                    <a href="{{ route('reports.template', 'candidates') }}" class="nt-btn-ghost nt-btn-sm shrink-0">Template</a>
                </div>
                <form method="POST" action="{{ route('reports.import.candidates') }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.txt,.tsv,.xlsx" required class="nt-input" @disabled(! $canWrite)>
                    <button class="nt-btn-primary nt-btn-sm w-full" @disabled(! $canWrite)>Impor Kandidat</button>
                </form>
            </div>

            <div class="nt-card nt-card-pad animate-fade-up">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <h4 class="font-semibold text-ink">Penilaian Proyek</h4>
                        <p class="nt-muted text-[12.5px] mt-1">Header: <code>NIM/Kode, Nama Kandidat, Kode Kriteria, Nilai</code>. Nilai 1–5. Kandidat dicocokkan lewat NIM/Kode, atau nama bila NIM kosong.</p>
                    </div>
                    <a href="{{ route('reports.template', 'assessments') }}" class="nt-btn-ghost nt-btn-sm shrink-0">Template</a>
                </div>
                <form method="POST" action="{{ route('reports.import.assessments', $project) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                    @csrf
                    <input type="file" name="file" accept=".csv,.txt,.tsv,.xlsx" required class="nt-input" @disabled(! $canWrite)>
                    <button class="nt-btn-primary nt-btn-sm w-full" @disabled(! $canWrite)>Impor Penilaian</button>
                </form>
            </div>
        </div>

        @error('file')
            <div class="mt-3 nt-alert-err">{{ $message }}</div>
        @enderror
    </section>
@endif
@endsection

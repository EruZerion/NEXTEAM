<?php

namespace App\Services\Reports;

use App\Models\Assessment;
use App\Models\Candidate;
use App\Models\Criteria;
use App\Models\Project;
use Illuminate\Support\Facades\DB;

/**
 * Impor data dari berkas tabular dengan validasi per baris.
 * Tidak pernah melempar 500 untuk baris yang salah: baris dilewati dan
 * dilaporkan nomor baris + alasannya.
 */
class ImportService
{
    public function candidates(array $headers, array $rows): array
    {
        $map = $this->map($headers, [
            'name' => ['name', 'nama', 'nama_lengkap', 'kandidat'],
            'identifier' => ['identifier', 'nim', 'nim_kode', 'kode', 'kode_kandidat', 'id_kandidat'],
            'email' => ['email', 'e_mail'],
            'is_active' => ['is_active', 'aktif', 'status'],
            'profile_notes' => ['profile_notes', 'catatan', 'catatan_profil', 'kompetensi'],
        ]);

        if (! isset($map['name'])) {
            return $this->result('Import Kandidat', count($rows), 0, 0, 0, [
                ['line' => 1, 'message' => 'Kolom "Nama" tidak ditemukan di header.'],
            ]);
        }

        return DB::transaction(function () use ($rows, $map) {
            $created = $updated = $skipped = 0;
            $errors = [];
            $seenIdentifiers = [];

            foreach ($rows as $i => $row) {
                $line = $i + 2;
                $name = trim((string) ($row[$map['name']] ?? ''));
                if ($name === '') {
                    $skipped++;

                    continue;
                }

                $identifier = isset($map['identifier']) ? trim((string) ($row[$map['identifier']] ?? '')) : '';
                $email = isset($map['email']) ? trim((string) ($row[$map['email']] ?? '')) : '';
                $activeRaw = isset($map['is_active']) ? trim((string) ($row[$map['is_active']] ?? '')) : '';
                $notes = isset($map['profile_notes']) ? trim((string) ($row[$map['profile_notes']] ?? '')) : '';

                if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $errors[] = ['line' => $line, 'message' => 'Email tidak valid: '.$email];

                    continue;
                }

                if ($identifier !== '') {
                    if (isset($seenIdentifiers[$identifier])) {
                        $errors[] = ['line' => $line, 'message' => 'NIM/kode "'.$identifier.'" dobel di berkas.'];

                        continue;
                    }
                    $seenIdentifiers[$identifier] = true;
                }

                $isActive = $this->parseBool($activeRaw, true);
                $attributes = [
                    'name' => $name,
                    'identifier' => $identifier !== '' ? $identifier : null,
                    'email' => $email !== '' ? $email : null,
                    'is_active' => $isActive,
                    'profile_notes' => $notes !== '' ? $notes : null,
                ];

                $candidate = $identifier !== ''
                    ? Candidate::where('identifier', $identifier)->first()
                    : Candidate::where('name', $name)->first();

                if ($candidate) {
                    $candidate->update($attributes);
                    $updated++;
                } else {
                    Candidate::create($attributes);
                    $created++;
                }
            }

            return $this->result('Import Kandidat', count($rows), $created, $updated, $skipped, $errors);
        });
    }

    public function assessments(Project $project, array $headers, array $rows): array
    {
        $map = $this->map($headers, [
            'identifier' => ['identifier', 'nim', 'nim_kode', 'kode', 'kode_kandidat'],
            'name' => ['name', 'nama', 'nama_kandidat', 'kandidat'],
            'criteria' => ['criteria', 'kriteria', 'kode_kriteria', 'criteria_code'],
            'score' => ['score', 'nilai', 'skor'],
        ]);

        $missing = [];
        if (! isset($map['criteria'])) {
            $missing[] = 'Kode Kriteria';
        }
        if (! isset($map['score'])) {
            $missing[] = 'Nilai';
        }
        if (! isset($map['identifier']) && ! isset($map['name'])) {
            $missing[] = 'NIM/Kode atau Nama Kandidat';
        }
        if ($missing !== []) {
            return $this->result('Import Penilaian', count($rows), 0, 0, 0, [
                ['line' => 1, 'message' => 'Kolom wajib tidak ditemukan: '.implode(', ', $missing).'.'],
            ]);
        }

        $criteriaByCode = Criteria::where('is_active', true)->get()
            ->keyBy(fn (Criteria $c) => strtoupper($c->code));

        return DB::transaction(function () use ($rows, $map, $project, $criteriaByCode) {
            $created = $updated = $skipped = 0;
            $errors = [];

            foreach ($rows as $i => $row) {
                $line = $i + 2;
                $scoreRaw = trim((string) ($row[$map['score']] ?? ''));
                $code = strtoupper(trim((string) ($row[$map['criteria']] ?? '')));

                if (! preg_match('/^[1-5]$/', $scoreRaw)) {
                    $errors[] = ['line' => $line, 'message' => 'Nilai harus bilangan bulat 1-5 (ditemukan: "'.$scoreRaw.'").'];

                    continue;
                }
                $criteria = $criteriaByCode[$code] ?? null;
                if (! $criteria) {
                    $errors[] = ['line' => $line, 'message' => 'Kode kriteria "'.$code.'" tidak dikenal/nonaktif.'];

                    continue;
                }

                $candidate = null;
                if (isset($map['identifier'])) {
                    $identifier = trim((string) ($row[$map['identifier']] ?? ''));
                    if ($identifier !== '') {
                        $candidate = Candidate::where('identifier', $identifier)->first();
                    }
                }
                if (! $candidate && isset($map['name'])) {
                    $name = trim((string) ($row[$map['name']] ?? ''));
                    if ($name !== '') {
                        $matches = Candidate::where('name', $name)->get();
                        if ($matches->count() > 1) {
                            $errors[] = ['line' => $line, 'message' => 'Nama "'.$name.'" ambigu ('.$matches->count().' kandidat). Isi NIM/kode.'];

                            continue;
                        }
                        $candidate = $matches->first();
                    }
                }
                if (! $candidate) {
                    $errors[] = ['line' => $line, 'message' => 'Kandidat tidak ditemukan.'];

                    continue;
                }

                $exists = Assessment::where([
                    'project_id' => $project->id,
                    'candidate_id' => $candidate->id,
                    'criteria_id' => $criteria->id,
                ])->exists();

                Assessment::updateOrCreate(
                    ['project_id' => $project->id, 'candidate_id' => $candidate->id, 'criteria_id' => $criteria->id],
                    ['score' => (int) $scoreRaw]
                );
                $exists ? $updated++ : $created++;
            }

            return $this->result('Import Penilaian', count($rows), $created, $updated, $skipped, $errors);
        });
    }

    private function map(array $headers, array $aliases): array
    {
        $map = [];
        foreach ($aliases as $field => $names) {
            foreach ($headers as $index => $header) {
                if (in_array($header, $names, true)) {
                    $map[$field] = $index;
                    break;
                }
            }
        }

        return $map;
    }

    private function parseBool(string $value, bool $default): bool
    {
        $value = strtolower(trim($value));
        if ($value === '') {
            return $default;
        }
        if (in_array($value, ['1', 'true', 'ya', 'yes', 'aktif', 'active'], true)) {
            return true;
        }
        if (in_array($value, ['0', 'false', 'tidak', 'no', 'nonaktif', 'inactive'], true)) {
            return false;
        }

        return $default;
    }

    private function result(string $title, int $total, int $created, int $updated, int $skipped, array $errors): array
    {
        return [
            'title' => $title,
            'total' => $total,
            'created' => $created,
            'updated' => $updated,
            'skipped' => $skipped,
            'errors' => $errors,
        ];
    }
}

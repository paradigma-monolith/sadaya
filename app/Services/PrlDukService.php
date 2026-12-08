<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class PrlDukService
{
    /**
     * Fetch active employees from Simply DUK (data_pegawai), with fallback to active Sadaya users.
     *
     * @return array<int, array{id_data_pegawai: int|null, nama: string, nip: string, id_unit_kerja: int|null, jabatan: string}>
     */
    public function getActiveDukEmployees(): array
    {
        $conn = $this->resolveSimplyConnection();
        if (! $conn) {
            return $this->fallbackUsersAsDuk();
        }

        $cacheKey = 'prl:duk_pegawai:v2:'.$conn;
        $ttl = app()->runningUnitTests() ? 0 : 300;

        $loader = function () use ($conn) {
            try {
                $hasJabatan = Schema::connection($conn)->hasTable('jabatan');
                $query = DB::connection($conn)
                    ->table('data_pegawai as d')
                    ->where('d.status_bekerja', 'Aktif')
                    ->whereNotNull('d.nama')
                    ->where('d.nama', '!=', '')
                    ->orderBy('d.nama');

                if ($hasJabatan) {
                    $query->leftJoin('jabatan as j', 'j.id_jabatan', '=', 'd.id_jabatan');
                    $rows = $query->get(['d.id_data_pegawai', 'd.nama', 'd.nip', 'd.id_unit_kerja', 'j.jabatan']);
                } else {
                    $rows = $query->get(['d.id_data_pegawai', 'd.nama', 'd.nip', 'd.id_unit_kerja']);
                }

                return $rows
                    ->map(fn ($row) => [
                        'id_data_pegawai' => (int) $row->id_data_pegawai,
                        'nama' => trim((string) $row->nama),
                        'nip' => trim((string) ($row->nip ?? '')),
                        'id_unit_kerja' => isset($row->id_unit_kerja) ? (int) $row->id_unit_kerja : null,
                        'jabatan' => trim((string) ($row->jabatan ?? '')),
                    ])
                    ->values()
                    ->all();
            } catch (Throwable) {
                return $this->fallbackUsersAsDuk();
            }
        };

        return $ttl > 0
            ? Cache::remember($cacheKey, $ttl, $loader)
            : $loader();
    }

    /**
     * Group active DUK medical examiners into Dokter and Perawat based on jabatan.
     *
     * @return array{
     *     dokter: array<int, array{nama: string, nip: string, jabatan: string, label: string}>,
     *     perawat: array<int, array{nama: string, nip: string, jabatan: string, label: string}>
     * }
     */
    public function getMedicalStaffOptions(): array
    {
        $employees = $this->getActiveDukEmployees();
        $hasAnyJabatan = collect($employees)->contains(fn ($row) => trim((string) ($row['jabatan'] ?? '')) !== '');

        $dokter = [];
        $perawat = [];

        foreach ($employees as $row) {
            $nama = trim((string) ($row['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $jabatan = trim((string) ($row['jabatan'] ?? ''));
            $jabatanLower = mb_strtolower($jabatan);
            $nip = trim((string) ($row['nip'] ?? ''));

            $isDokter = $hasAnyJabatan
                ? str_contains($jabatanLower, 'dokter')
                : (bool) preg_match('/^(dr\.?|drg\.?)\s/i', $nama);

            $isPerawat = $hasAnyJabatan
                ? str_contains($jabatanLower, 'perawat')
                : (bool) preg_match('/(^ns\.?\s|,?\s*(s\.kep|ners|a\.md\.?\s*kep|amk))/i', $nama);

            $entry = [
                'nama' => $nama,
                'nip' => $nip,
                'jabatan' => $jabatan !== '' ? $jabatan : ($isDokter ? 'Dokter' : 'Perawat'),
                'label' => $jabatan !== '' ? "{$nama} — {$jabatan}" : $nama,
            ];

            if ($isDokter) {
                $dokter[] = $entry;
            } elseif ($isPerawat) {
                $perawat[] = $entry;
            }
        }

        return [
            'dokter' => $dokter,
            'perawat' => $perawat,
        ];
    }

    /**
     * Split multi-inspector strings ONLY on semicolon or pipe (preserving title commas).
     *
     * @return array<int, string>
     */
    public function parseInspectorNames(?string $raw): array
    {
        if (! $raw) {
            return [];
        }

        $parts = preg_split('/[;|]/', $raw) ?: [];
        $names = [];
        foreach ($parts as $part) {
            $trimmed = trim($part);
            if ($trimmed !== '' && ! is_numeric($trimmed)) {
                $names[] = $trimmed;
            }
        }

        return $names;
    }

    /**
     * Normalize inspector selection + individual signatures on incoming validated payload.
     */
    public function normalizeInspectorPayload(array &$validated): void
    {
        $dukByName = collect($this->getActiveDukEmployees())
            ->keyBy(fn ($row) => mb_strtolower($row['nama']));

        $entries = [];
        if (! empty($validated['ttd_pemeriksa']) && is_array($validated['ttd_pemeriksa'])) {
            foreach ($validated['ttd_pemeriksa'] as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $nama = trim((string) ($row['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $dukMatch = $dukByName->get(mb_strtolower($nama));
                $entries[] = [
                    'id_data_pegawai' => isset($row['id_data_pegawai']) && $row['id_data_pegawai'] !== ''
                        ? (int) $row['id_data_pegawai']
                        : ($dukMatch['id_data_pegawai'] ?? null),
                    'nama' => $dukMatch['nama'] ?? $nama,
                    'nip' => trim((string) ($row['nip'] ?? ($dukMatch['nip'] ?? ''))),
                    'ttd' => ! empty($row['ttd']) ? (string) $row['ttd'] : null,
                ];
            }
        } elseif (! empty($validated['nama_pemeriksa'])) {
            foreach ($this->parseInspectorNames((string) $validated['nama_pemeriksa']) as $nama) {
                $dukMatch = $dukByName->get(mb_strtolower($nama));
                $entries[] = [
                    'id_data_pegawai' => $dukMatch['id_data_pegawai'] ?? null,
                    'nama' => $dukMatch['nama'] ?? $nama,
                    'nip' => $dukMatch['nip'] ?? '',
                    'ttd' => null,
                ];
            }
        }

        if (! empty($entries)) {
            $validated['ttd_pemeriksa'] = array_values($entries);
            $validated['nama_pemeriksa'] = collect($entries)->pluck('nama')->implode('; ');
        }
    }

    /**
     * Build ordered separate signature slots for PDF & detail views.
     *
     * @return array<int, array{nama: string, nip: string, ttd: string|null}>
     */
    public function buildPdfInspectors(Model $item): array
    {
        $dukByName = collect($this->getActiveDukEmployees())
            ->keyBy(fn ($row) => mb_strtolower($row['nama']));

        $stored = is_array($item->ttd_pemeriksa ?? null) ? $item->ttd_pemeriksa : [];
        if (! empty($stored)) {
            $list = [];
            foreach ($stored as $row) {
                $nama = trim((string) ($row['nama'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $dukMatch = $dukByName->get(mb_strtolower($nama));
                $list[] = [
                    'nama' => $nama,
                    'nip' => trim((string) ($row['nip'] ?? ($dukMatch['nip'] ?? ''))),
                    'ttd' => ! empty($row['ttd']) ? (string) $row['ttd'] : null,
                ];
            }

            if (! empty($list)) {
                return $list;
            }
        }

        $names = $this->parseInspectorNames((string) ($item->nama_pemeriksa ?? ''));
        if (empty($names)) {
            return [[
                'nama' => 'Petugas Sanitasi BKK Kelas I Bandung',
                'nip' => '',
                'ttd' => null,
            ]];
        }

        return array_map(function (string $nama) use ($dukByName) {
            $dukMatch = $dukByName->get(mb_strtolower($nama));

            return [
                'nama' => $nama,
                'nip' => $dukMatch['nip'] ?? '',
                'ttd' => null,
            ];
        }, $names);
    }

    protected function resolveSimplyConnection(): ?string
    {
        $configuredSimply = config('services.sukma.simply_connection');
        if ($configuredSimply && $this->hasDataPegawaiTable($configuredSimply)) {
            return $configuredSimply;
        }

        if (DB::getDriverName() !== 'mysql') {
            return $this->hasDataPegawaiTable(DB::getDefaultConnection()) ? DB::getDefaultConnection() : null;
        }

        $baseMysql = Config::get('database.connections.mysql');
        if (! is_array($baseMysql) || empty($baseMysql['database'])) {
            return null;
        }

        $simplyDb = env('SIMPLY_DB_DATABASE', 'bkkr3927_simply');
        Config::set('database.connections.simply_duk_live', array_merge($baseMysql, ['database' => $simplyDb]));

        return $this->hasDataPegawaiTable('simply_duk_live') ? 'simply_duk_live' : null;
    }

    protected function hasDataPegawaiTable(string $connection): bool
    {
        try {
            DB::connection($connection)->table('data_pegawai')->limit(1)->value(DB::raw('1'));

            return true;
        } catch (Throwable) {
            return false;
        }
    }

    protected function fallbackUsersAsDuk(): array
    {
        try {
            return User::query()
                ->where(function ($q) {
                    $q->whereNull('status_pegawai_aktif')
                        ->orWhere('status_pegawai_aktif', 'Aktif');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'username', 'simply_user_id'])
                ->map(fn ($user) => [
                    'id_data_pegawai' => $user->simply_user_id ? (int) $user->simply_user_id : null,
                    'nama' => trim((string) $user->name),
                    'nip' => is_numeric($user->username) ? (string) $user->username : '',
                    'id_unit_kerja' => null,
                    'jabatan' => '',
                ])
                ->values()
                ->all();
        } catch (Throwable) {
            return [];
        }
    }
}

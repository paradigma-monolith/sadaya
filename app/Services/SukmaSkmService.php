<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Throwable;

class SukmaSkmService
{
    public const UNSUR_DEFINITIONS = [
        1 => ['code' => 'U1', 'label' => 'Persyaratan', 'question' => 'Apakah persyaratan pelayanan mudah?'],
        2 => ['code' => 'U2', 'label' => 'Sistem, Mekanisme, dan Prosedur', 'question' => 'Apakah prosedur pelayanannya mudah?'],
        3 => ['code' => 'U3', 'label' => 'Waktu Penyelesaian', 'question' => 'Apakah dalam pemberian pelayanan cepat?'],
        4 => ['code' => 'U4', 'label' => 'Biaya / Tarif', 'question' => 'Apakah biaya/tarif pelayanan sesuai PNBP?'],
        5 => ['code' => 'U5', 'label' => 'Produk Spesifikasi Jenis Pelayanan', 'question' => 'Apakah hasil pelayanan sesuai harapan?'],
        6 => ['code' => 'U6', 'label' => 'Kompetensi Pelaksana', 'question' => 'Apakah petugas pemberi pelayanan kompeten?'],
        7 => ['code' => 'U7', 'label' => 'Perilaku Pelaksana', 'question' => 'Apakah petugas sopan dan ramah dalam pemberian pelayanan?'],
        8 => ['code' => 'U8', 'label' => 'Sarana & Prasarana', 'question' => 'Bagaimana kualitas sarana dan prasarana penunjang pelayanan?'],
        9 => ['code' => 'U9', 'label' => 'Penanganan Pengaduan, Saran & Masukan', 'question' => 'Bagaimana pengelolaan penanganan pengaduan?'],
    ];

    public const CONVERSION_SCALE = [
        ['nilai' => 4, 'interval' => '3,5324 - 4,0000', 'konversi' => '88,31 - 100,00', 'mutu' => 'A', 'kinerja' => 'Sangat Baik'],
        ['nilai' => 3, 'interval' => '3,0644 - 3,5320', 'konversi' => '76,61 - 88,30', 'mutu' => 'B', 'kinerja' => 'Baik'],
        ['nilai' => 2, 'interval' => '2,6000 - 3,0640', 'konversi' => '65,00 - 76,60', 'mutu' => 'C', 'kinerja' => 'Kurang Baik'],
        ['nilai' => 1, 'interval' => '1,0000 - 2,5996', 'konversi' => '25,00 - 64,99', 'mutu' => 'D', 'kinerja' => 'Tidak Baik'],
    ];

    public const UNIT_KERJA_MAP = [
        13 => 'Balai Kekarantinaan Kesehatan Kelas I Bandung',
        3 => 'Bandar Udara Husein Sastranegara',
        8 => 'Bandar Udara Jawa Barat Kertajati',
        4 => 'Wilayah Kerja Cirebon',
        5 => 'Wilayah Kerja Indramayu',
        7 => 'Wilayah Kerja Patimban',
        9 => 'Wilayah Kerja Palabuhanratu',
    ];

    /**
     * Build complete SKM dashboard, analytics, respondent pagination, and feedback/officer ratings.
     */
    public function getDashboardData(array $filters = []): array
    {
        $tanggalAwal = $this->normalizeDate($filters['tanggal_awal'] ?? null) ?? '2026-01-01';
        $tanggalAkhir = $this->normalizeDate($filters['tanggal_akhir'] ?? null) ?? now()->toDateString();
        if ($tanggalAwal > $tanggalAkhir) {
            [$tanggalAwal, $tanggalAkhir] = [$tanggalAkhir, $tanggalAwal];
        }

        $unitKerja = !empty($filters['unit_kerja']) ? (int) $filters['unit_kerja'] : null;
        $search = trim((string) ($filters['search'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $maxPerPage = !empty($filters['for_export']) ? 5000 : 50;
        $perPage = min($maxPerPage, max(5, (int) ($filters['per_page'] ?? 15)));

        $normalizedFilters = [
            'tanggal_awal' => $tanggalAwal,
            'tanggal_akhir' => $tanggalAkhir,
            'unit_kerja' => $unitKerja ? (string) $unitKerja : '',
            'search' => $search,
        ];

        $connections = $this->resolveConnections();
        if ($connections === null) {
            return $this->buildFallbackPayload($normalizedFilters, $page, $perPage);
        }

        [$sukmaConn, $simplyConn] = $connections;

        try {
            $unitMap = $this->loadUnitKerjaMap($simplyConn);
            $metrics = $this->computeUnsurMetrics($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja);
            $summary = $this->computeExecutiveSummary($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $metrics);
            $breakdowns = $this->computeBreakdowns($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $unitMap);
            $monthlyTrend = $this->computeMonthlyTrend($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja);
            $respondents = $this->fetchPaginatedRespondents($sukmaConn, $simplyConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $search, $page, $perPage, $unitMap);
            $krisanList = $this->fetchKrisanList($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $search, $unitMap);
            $officerRatings = $this->fetchOfficerRatings($sukmaConn, $simplyConn, $tanggalAwal, $tanggalAkhir, $unitKerja);

            return [
                'source' => 'live',
                'filters' => $normalizedFilters,
                'units' => $this->formatUnitOptions($unitMap),
                'conversion_scale' => self::CONVERSION_SCALE,
                'summary' => $summary,
                'unsur_scores' => $metrics,
                'monthly_trend' => $monthlyTrend,
                'breakdowns' => $breakdowns,
                'respondents' => $respondents,
                'krisan_list' => $krisanList,
                'officer_ratings' => $officerRatings,
            ];
        } catch (Throwable) {
            return $this->buildFallbackPayload($normalizedFilters, $page, $perPage);
        }
    }

    /**
     * Grade a 0-100 IKM conversion index according to PermenpanRB No. 14 Tahun 2017.
     */
    public static function gradeFromConversionIndex(float $index): array
    {
        if ($index >= 88.31 && $index <= 100.0) {
            return ['mutu' => 'A', 'label' => 'Sangat Baik'];
        }
        if ($index >= 76.61 && $index < 88.31) {
            return ['mutu' => 'B', 'label' => 'Baik'];
        }
        if ($index >= 65.00 && $index < 76.61) {
            return ['mutu' => 'C', 'label' => 'Kurang Baik'];
        }
        if ($index >= 25.00 && $index < 65.00) {
            return ['mutu' => 'D', 'label' => 'Tidak Baik'];
        }

        return ['mutu' => '-', 'label' => 'Belum Ada Data'];
    }

    protected function resolveConnections(): ?array
    {
        $configuredSukma = config('services.sukma.connection');
        if ($configuredSukma) {
            $configuredSimply = config('services.sukma.simply_connection') ?: $configuredSukma;
            if ($this->connectionHasTable($configuredSukma, 'tbl_kuisioner_responden')) {
                return [$configuredSukma, $configuredSimply];
            }
            return null;
        }

        if (DB::getDriverName() !== 'mysql') {
            return null;
        }

        $baseMysql = Config::get('database.connections.mysql');
        if (!is_array($baseMysql) || empty($baseMysql['database'])) {
            return null;
        }

        $sukmaDb = env('SUKMA_DB_DATABASE', 'bkkr3927_sisovi-ci');
        $simplyDb = env('SIMPLY_DB_DATABASE', 'bkkr3927_simply');

        Config::set('database.connections.sukma_live', array_merge($baseMysql, ['database' => $sukmaDb]));
        Config::set('database.connections.simply_live', array_merge($baseMysql, ['database' => $simplyDb]));

        if (!$this->connectionHasTable('sukma_live', 'tbl_kuisioner_responden')) {
            return null;
        }

        $simplyConn = $this->connectionHasTable('simply_live', 'unit_kerja') ? 'simply_live' : null;

        return ['sukma_live', $simplyConn];
    }

    protected function connectionHasTable(string $connection, string $table): bool
    {
        try {
            DB::connection($connection)->table($table)->limit(1)->value(DB::raw('1'));
            return true;
        } catch (Throwable) {
            return false;
        }
    }

    protected function loadUnitKerjaMap(?string $simplyConn): array
    {
        $map = self::UNIT_KERJA_MAP;
        if (!$simplyConn) {
            return $map;
        }

        try {
            $rows = DB::connection($simplyConn)
                ->table('unit_kerja')
                ->whereIn('id_unit_kerja', array_keys(self::UNIT_KERJA_MAP))
                ->get(['id_unit_kerja', 'unit_kerja']);

            foreach ($rows as $row) {
                $map[(int) $row->id_unit_kerja] = (string) $row->unit_kerja;
            }
        } catch (Throwable) {
            // Keep static map fallback
        }

        return $map;
    }

    protected function formatUnitOptions(array $unitMap): array
    {
        $orderedIds = [13, 8, 5, 4, 9, 3, 7];
        $options = [];
        foreach ($orderedIds as $id) {
            if (isset($unitMap[$id])) {
                $options[] = ['id' => $id, 'name' => $unitMap[$id]];
            }
        }
        return $options;
    }

    protected function computeUnsurMetrics(string $sukmaConn, string $tanggalAwal, string $tanggalAkhir, ?int $unitKerja): array
    {
        $query = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_jawaban as j')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_tipe', '=', 'j.id_kuisioner_tipe')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'j.id_kuisioner_responden')
            ->leftJoin('tbl_kuisioner_pertanyaan as p', 'p.id_kuisioner_pertanyaan', '=', 'j.id_kuisioner_pertanyaan')
            ->where('t.tipe_kuisioner', 'skm')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->select(['j.id_kuisioner_responden', 'j.nilai', 'p.kode', 'p.kode_pertanyaan']);

        if ($unitKerja) {
            $query->where('r.id_unit_kerja', $unitKerja);
        }

        // Deduplicate per respondent per unsur using MAX(nilai), matching ExportExcel::exportExcelSkm
        $perRespondenUnsur = [];
        foreach ($query->cursor() as $row) {
            $kodeRaw = (string) ($row->kode_pertanyaan ?: $row->kode ?: '');
            if (!preg_match('/(\d+)/', $kodeRaw, $m)) {
                continue;
            }
            $num = (int) $m[1];
            if ($num < 1 || $num > 9) {
                continue;
            }

            $respId = (int) $row->id_kuisioner_responden;
            $nilai = (float) $row->nilai;
            if (!isset($perRespondenUnsur[$respId][$num]) || $nilai > $perRespondenUnsur[$respId][$num]) {
                $perRespondenUnsur[$respId][$num] = $nilai;
            }
        }

        $totals = array_fill(1, 9, 0.0);
        $counts = array_fill(1, 9, 0);
        foreach ($perRespondenUnsur as $unsurs) {
            foreach ($unsurs as $num => $nilai) {
                $totals[$num] += $nilai;
                $counts[$num]++;
            }
        }

        $result = [];
        foreach (self::UNSUR_DEFINITIONS as $num => $def) {
            $count = $counts[$num];
            $total = $totals[$num];
            $nrr = $count > 0 ? $total / $count : 0.0;
            $tertimbang = $nrr * 0.11;
            $indeks = $nrr * 25.0;
            $grade = self::gradeFromConversionIndex($indeks);

            $result[] = [
                'no' => $def['code'],
                'index' => $num,
                'unsur' => $def['label'],
                'question' => $def['question'],
                'total_nilai' => round($total, 2),
                'jumlah_jawaban' => $count,
                'nrr' => round($nrr, 3),
                'nrr_tertimbang' => round($tertimbang, 3),
                'indeks_konversi' => round($indeks, 2),
                'mutu' => $grade['mutu'],
                'kinerja' => $grade['label'],
            ];
        }

        return $result;
    }

    protected function computeExecutiveSummary(string $sukmaConn, string $tanggalAwal, string $tanggalAkhir, ?int $unitKerja, array $unsurScores): array
    {
        $baseSkm = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', 'skm')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir]);

        if ($unitKerja) {
            $baseSkm->where('r.id_unit_kerja', $unitKerja);
        }

        $totalResponden = (clone $baseSkm)->count();

        $totalIpak = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', 'ipak')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->count();

        $krisanCount = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_krisan as k')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_tipe', '=', 'k.id_kuisioner_tipe')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'k.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', 'skm')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('k.kritik')->where('k.kritik', '!=', '')->where('k.kritik', '!=', '-');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('k.saran')->where('k.saran', '!=', '')->where('k.saran', '!=', '-');
                });
            })
            ->count();

        $ratingCount = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_rating_pegawai as rp')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'rp.id_kuisioner_responden')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->count();

        $totalTertimbang = array_sum(array_map(fn ($u) => ($u['nrr'] ?? 0) * 0.11, $unsurScores));
        $ikmScore = round($totalTertimbang * 25.0, 3);
        $grade = self::gradeFromConversionIndex($ikmScore);

        $scoredUnsurs = array_values(array_filter($unsurScores, fn ($u) => ($u['jumlah_jawaban'] ?? 0) > 0));
        usort($scoredUnsurs, fn ($a, $b) => $b['indeks_konversi'] <=> $a['indeks_konversi']);

        return [
            'total_responden' => $totalResponden,
            'total_ipak' => $totalIpak,
            'ikm_score' => $ikmScore,
            'ikm_mutu' => $grade['mutu'],
            'ikm_kategori' => $grade['label'],
            'total_tertimbang' => round($totalTertimbang, 3),
            'krisan_count' => $krisanCount,
            'rating_count' => $ratingCount,
            'highest_unsur' => $scoredUnsurs[0] ?? null,
            'lowest_unsur' => !empty($scoredUnsurs) ? $scoredUnsurs[count($scoredUnsurs) - 1] : null,
        ];
    }

    protected function computeBreakdowns(string $sukmaConn, string $tanggalAwal, string $tanggalAkhir, ?int $unitKerja, array $unitMap, string $tipe = 'skm'): array
    {
        $conn = DB::connection($sukmaConn);

        $scope = function ($query) use ($tanggalAwal, $tanggalAkhir, $unitKerja, $tipe) {
            $query->where('t.tipe_kuisioner', $tipe)
                ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir]);
            if ($unitKerja) {
                $query->where('r.id_unit_kerja', $unitKerja);
            }
            return $query;
        };

        $genderRows = $scope(
            $conn->table('tbl_kuisioner_responden as r')
                ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
                ->leftJoin('tbl_pasien as p', 'p.id_pasien', '=', 'r.id_pasien')
        )
            ->selectRaw("COALESCE(NULLIF(p.jeniskelamin, ''), NULLIF(r.jenis_kelamin, ''), 'Tidak Diisi') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'count' => (int) $r->total])
            ->values()
            ->all();

        $unitRows = $conn->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', $tipe)
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->selectRaw('r.id_unit_kerja as unit_id, COUNT(*) as total')
            ->groupBy('r.id_unit_kerja')
            ->get()
            ->keyBy(fn ($r) => (int) $r->unit_id);

        $tempatPelayanan = [];
        foreach ($unitMap as $id => $name) {
            $tempatPelayanan[] = [
                'id' => $id,
                'label' => $name,
                'count' => (int) ($unitRows[$id]->total ?? 0),
            ];
        }
        usort($tempatPelayanan, fn ($a, $b) => $b['count'] <=> $a['count']);

        $pendidikan = $scope(
            $conn->table('tbl_kuisioner_responden as r')
                ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
                ->leftJoin('tbl_kuisioner_pendidikan as kp', 'kp.id_kuisioner_pendidikan', '=', 'r.id_pendidikan')
        )
            ->selectRaw("COALESCE(NULLIF(kp.pendidikan, ''), 'Lainnya') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'count' => (int) $r->total])
            ->values()
            ->all();

        $pekerjaan = $scope(
            $conn->table('tbl_kuisioner_responden as r')
                ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
                ->leftJoin('tbl_kuisioner_pekerjaan as pk', 'pk.id_kuisioner_pekerjaan', '=', 'r.id_pekerjaan')
        )
            ->selectRaw("COALESCE(NULLIF(pk.pekerjaan, ''), 'Lainnya') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'count' => (int) $r->total])
            ->values()
            ->all();

        $jenisLayanan = $scope(
            $conn->table('tbl_kuisioner_responden as r')
                ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
                ->leftJoin('tbl_kuisioner_jenis_layanan as jl', 'jl.id_kuisioner_jenis_layanan', '=', 'r.id_jenis_layanan')
        )
            ->selectRaw("COALESCE(NULLIF(jl.jenis_layanan, ''), 'Lainnya') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'count' => (int) $r->total])
            ->values()
            ->all();

        $jenisPengguna = $scope(
            $conn->table('tbl_kuisioner_responden as r')
                ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
                ->leftJoin('tbl_kuisioner_jenis_pengguna_layanan as jpl', 'jpl.id_kuisioner_jenis_pengguna_layanan', '=', 'r.id_jenis_pengguna_layanan')
        )
            ->selectRaw("COALESCE(NULLIF(jpl.jenis_pengguna_layanan, ''), 'Lainnya') as label, COUNT(*) as total")
            ->groupBy('label')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($r) => ['label' => (string) $r->label, 'count' => (int) $r->total])
            ->values()
            ->all();

        return [
            'jenis_kelamin' => $genderRows,
            'tempat_pelayanan' => $tempatPelayanan,
            'pendidikan' => $pendidikan,
            'pekerjaan' => $pekerjaan,
            'jenis_layanan' => $jenisLayanan,
            'jenis_pengguna_layanan' => $jenisPengguna,
        ];
    }

    protected function computeMonthlyTrend(string $sukmaConn, string $tanggalAwal, string $tanggalAkhir, ?int $unitKerja, string $tipe = 'skm'): array
    {
        $conn = DB::connection($sukmaConn);
        $driver = $conn->getDriverName();
        $ymExpr = $driver === 'sqlite'
            ? "strftime('%Y-%m', r.tanggal_kuisioner)"
            : "DATE_FORMAT(r.tanggal_kuisioner, '%Y-%m')";

        return $conn->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', $tipe)
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->selectRaw("{$ymExpr} as ym, COUNT(*) as total")
            ->groupBy('ym')
            ->orderBy('ym')
            ->get()
            ->map(fn ($r) => [
                'month' => (string) $r->ym,
                'label' => $this->formatMonthLabel((string) $r->ym),
                'count' => (int) $r->total,
            ])
            ->values()
            ->all();
    }

    protected function fetchPaginatedRespondents(
        string $sukmaConn,
        ?string $simplyConn,
        string $tanggalAwal,
        string $tanggalAkhir,
        ?int $unitKerja,
        string $search,
        int $page,
        int $perPage,
        array $unitMap,
        string $tipe = 'skm'
    ): array {
        $conn = DB::connection($sukmaConn);

        $query = $conn->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->leftJoin('tbl_pasien as p', 'p.id_pasien', '=', 'r.id_pasien')
            ->leftJoin('tbl_kuisioner_pendidikan as kp', 'kp.id_kuisioner_pendidikan', '=', 'r.id_pendidikan')
            ->leftJoin('tbl_kuisioner_pekerjaan as pk', 'pk.id_kuisioner_pekerjaan', '=', 'r.id_pekerjaan')
            ->leftJoin('tbl_kuisioner_jenis_layanan as jl', 'jl.id_kuisioner_jenis_layanan', '=', 'r.id_jenis_layanan')
            ->leftJoin('tbl_kuisioner_jenis_pengguna_layanan as jpl', 'jpl.id_kuisioner_jenis_pengguna_layanan', '=', 'r.id_jenis_pengguna_layanan')
            ->leftJoin('tbl_kuisioner_krisan as k', 'k.id_kuisioner_tipe', '=', 't.id_kuisioner_tipe')
            ->where('t.tipe_kuisioner', $tipe)
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('r.nama_responden', 'like', $like)
                        ->orWhere('p.nama', 'like', $like)
                        ->orWhere('jl.jenis_layanan', 'like', $like)
                        ->orWhere('jpl.jenis_pengguna_layanan', 'like', $like)
                        ->orWhere('k.kritik', 'like', $like)
                        ->orWhere('k.saran', 'like', $like);
                });
            })
            ->select([
                'r.id_kuisioner_responden as id',
                'r.tanggal_kuisioner',
                'r.id_unit_kerja',
                'r.nama_responden',
                'r.no_hp as no_hp_teks',
                'r.email as email_teks',
                'r.jenis_kelamin as jk_responden',
                'r.pendidikan_lainnya',
                'r.pekerjaan_lainnya',
                'r.jenis_layanan_lainnya',
                'r.jenis_pengguna_layanan_lainnya',
                'r.id_petugas_terbaik',
                'r.id_petugas_kurang',
                'p.nama as nama_pasien',
                'p.no_hp as no_hp_pasien',
                'p.email as email_pasien',
                'p.jeniskelamin as jk_pasien',
                'kp.pendidikan',
                'pk.pekerjaan',
                'jl.jenis_layanan',
                'jpl.jenis_pengguna_layanan',
                'k.kritik',
                'k.saran',
            ])
            ->orderByDesc('r.tanggal_kuisioner')
            ->orderByDesc('r.id_kuisioner_responden');

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query->paginate($perPage, ['*'], 'page', $page);
        $items = collect($paginator->items());

        $respIds = $items->pluck('id')->map(fn ($id) => (int) $id)->all();
        $pegawaiIds = $items->pluck('id_petugas_terbaik')
            ->merge($items->pluck('id_petugas_kurang'))
            ->filter(fn ($id) => !empty($id) && (int) $id !== 1000)
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        $answersByResp = $this->fetchRespondentAnswersBatch($sukmaConn, $respIds, $tipe);
        $pegawaiMap = $this->fetchPegawaiMap($simplyConn, $pegawaiIds);

        $data = $items->map(function ($row) use ($unitMap, $answersByResp, $pegawaiMap) {
            $id = (int) $row->id;
            $answers = $answersByResp[$id] ?? [];
            $avgScore = !empty($answers) ? round(array_sum(array_column($answers, 'nilai')) / count($answers), 2) : 0.0;

            return [
                'id' => $id,
                'tanggal' => (string) $row->tanggal_kuisioner,
                'unit_kerja' => $unitMap[(int) $row->id_unit_kerja] ?? '-',
                'nama' => (string) ($row->nama_responden ?: $row->nama_pasien ?: 'Anonim'),
                'no_hp' => (string) ($row->no_hp_teks ?: $row->no_hp_pasien ?: '-'),
                'email' => (string) ($row->email_teks ?: $row->email_pasien ?: '-'),
                'jenis_kelamin' => (string) ($row->jk_pasien ?: $row->jk_responden ?: '-'),
                'pendidikan' => (string) (($row->pendidikan === 'Lainnya' || empty($row->pendidikan)) ? ($row->pendidikan_lainnya ?: 'Lainnya') : $row->pendidikan),
                'pekerjaan' => (string) (($row->pekerjaan === 'Lainnya' || empty($row->pekerjaan)) ? ($row->pekerjaan_lainnya ?: 'Lainnya') : $row->pekerjaan),
                'jenis_layanan' => (string) (($row->jenis_layanan === 'Lainnya' || empty($row->jenis_layanan)) ? ($row->jenis_layanan_lainnya ?: 'Lainnya') : $row->jenis_layanan),
                'jenis_pengguna' => (string) (($row->jenis_pengguna_layanan === 'Lainnya' || empty($row->jenis_pengguna_layanan)) ? ($row->jenis_pengguna_layanan_lainnya ?: 'Lainnya') : $row->jenis_pengguna_layanan),
                'petugas_terbaik' => $row->id_petugas_terbaik ? ($pegawaiMap[(int) $row->id_petugas_terbaik] ?? '-') : '-',
                'petugas_kurang' => (int) ($row->id_petugas_kurang ?? 0) === 1000
                    ? 'Tidak ada'
                    : ($row->id_petugas_kurang ? ($pegawaiMap[(int) $row->id_petugas_kurang] ?? '-') : '-'),
                'kritik' => (string) ($row->kritik ?? ''),
                'saran' => (string) ($row->saran ?? ''),
                'rata_rata' => $avgScore,
                'answers' => $answers,
            ];
        })->values()->all();

        return [
            'data' => $data,
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'per_page' => $paginator->perPage(),
            'total' => $paginator->total(),
            'from' => $paginator->firstItem() ?? 0,
            'to' => $paginator->lastItem() ?? 0,
        ];
    }

    protected function fetchRespondentAnswersBatch(string $sukmaConn, array $respIds, string $tipe = 'skm'): array
    {
        if (empty($respIds)) {
            return [];
        }

        $rows = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_jawaban as j')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_tipe', '=', 'j.id_kuisioner_tipe')
            ->leftJoin('tbl_kuisioner_pertanyaan as p', 'p.id_kuisioner_pertanyaan', '=', 'j.id_kuisioner_pertanyaan')
            ->leftJoin('tbl_kuisioner_opsi_pertanyaan as o', 'o.id_kuisioner_opsi_pertanyaan', '=', 'j.id_kuisioner_opsi_pertanyaan')
            ->where('t.tipe_kuisioner', $tipe)
            ->whereIn('j.id_kuisioner_responden', $respIds)
            ->get(['j.id_kuisioner_responden', 'j.nilai', 'p.kode_pertanyaan', 'p.kode', 'p.pertanyaan', 'o.label']);

        $grouped = [];
        foreach ($rows as $row) {
            $kodeRaw = (string) ($row->kode_pertanyaan ?: $row->kode ?: '');
            $respId = (int) $row->id_kuisioner_responden;
            $nilai = (float) $row->nilai;

            if ($tipe === 'ipak') {
                if ($kodeRaw === '') {
                    continue;
                }
                if (!isset($grouped[$respId][$kodeRaw]) || $nilai > $grouped[$respId][$kodeRaw]['nilai']) {
                    $grouped[$respId][$kodeRaw] = [
                        'kode' => $kodeRaw,
                        'unsur' => (string) ($row->pertanyaan ?: $kodeRaw),
                        'nilai' => $nilai,
                        'label' => (string) ($row->label ?? ''),
                    ];
                }
                continue;
            }

            if (!preg_match('/(\d+)/', $kodeRaw, $m)) {
                continue;
            }
            $num = (int) $m[1];
            if ($num < 1 || $num > 9) {
                continue;
            }

            if (!isset($grouped[$respId][$num]) || $nilai > $grouped[$respId][$num]['nilai']) {
                $grouped[$respId][$num] = [
                    'kode' => 'U' . $num,
                    'unsur' => self::UNSUR_DEFINITIONS[$num]['label'] ?? ('U' . $num),
                    'nilai' => $nilai,
                    'label' => (string) ($row->label ?? ''),
                ];
            }
        }

        foreach ($grouped as $respId => $answers) {
            if ($tipe === 'ipak') {
                uksort($answers, 'strnatcmp');
            } else {
                ksort($answers);
            }
            $grouped[$respId] = array_values($answers);
        }

        return $grouped;
    }

    protected function fetchPegawaiMap(?string $simplyConn, array $pegawaiIds): array
    {
        if (!$simplyConn || empty($pegawaiIds)) {
            return [];
        }

        try {
            return DB::connection($simplyConn)
                ->table('data_pegawai')
                ->whereIn('id_data_pegawai', $pegawaiIds)
                ->pluck('nama', 'id_data_pegawai')
                ->map(fn ($name) => (string) $name)
                ->all();
        } catch (Throwable) {
            return [];
        }
    }

    protected function fetchKrisanList(
        string $sukmaConn,
        string $tanggalAwal,
        string $tanggalAkhir,
        ?int $unitKerja,
        string $search,
        array $unitMap,
        string $tipe = 'skm'
    ): array {
        $rows = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_krisan as k')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_tipe', '=', 'k.id_kuisioner_tipe')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'k.id_kuisioner_responden')
            ->leftJoin('tbl_pasien as p', 'p.id_pasien', '=', 'r.id_pasien')
            ->leftJoin('tbl_kuisioner_jenis_layanan as jl', 'jl.id_kuisioner_jenis_layanan', '=', 'r.id_jenis_layanan')
            ->where('t.tipe_kuisioner', $tipe)
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNotNull('k.kritik')->where('k.kritik', '!=', '')->where('k.kritik', '!=', '-');
                })->orWhere(function ($sub) {
                    $sub->whereNotNull('k.saran')->where('k.saran', '!=', '')->where('k.saran', '!=', '-');
                });
            })
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . $search . '%';
                $q->where(function ($sub) use ($like) {
                    $sub->where('k.kritik', 'like', $like)
                        ->orWhere('k.saran', 'like', $like)
                        ->orWhere('r.nama_responden', 'like', $like)
                        ->orWhere('p.nama', 'like', $like);
                });
            })
            ->orderByDesc('r.tanggal_kuisioner')
            ->orderByDesc('k.id_kuisioner_krisan')
            ->limit(50)
            ->get([
                'k.id_kuisioner_krisan as id',
                'r.tanggal_kuisioner',
                'r.id_unit_kerja',
                'r.nama_responden',
                'p.nama as nama_pasien',
                'jl.jenis_layanan',
                'k.kritik',
                'k.saran',
            ]);

        return $rows->map(fn ($row) => [
            'id' => (int) $row->id,
            'tanggal' => (string) $row->tanggal_kuisioner,
            'unit_kerja' => $unitMap[(int) $row->id_unit_kerja] ?? '-',
            'nama' => (string) ($row->nama_responden ?: $row->nama_pasien ?: 'Anonim'),
            'jenis_layanan' => (string) ($row->jenis_layanan ?: 'Layanan Umum'),
            'kritik' => (string) ($row->kritik ?? ''),
            'saran' => (string) ($row->saran ?? ''),
        ])->values()->all();
    }

    protected function fetchOfficerRatings(
        string $sukmaConn,
        ?string $simplyConn,
        string $tanggalAwal,
        string $tanggalAkhir,
        ?int $unitKerja
    ): array {
        $rows = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_rating_pegawai as rp')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'rp.id_kuisioner_responden')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->selectRaw('
                rp.id_data_pegawai,
                COUNT(*) as jumlah_responden,
                SUM(CASE WHEN rp.rating = 5 THEN 1 ELSE 0 END) as bintang_5,
                SUM(CASE WHEN rp.rating = 4 THEN 1 ELSE 0 END) as bintang_4,
                SUM(CASE WHEN rp.rating = 3 THEN 1 ELSE 0 END) as bintang_3,
                SUM(CASE WHEN rp.rating = 2 THEN 1 ELSE 0 END) as bintang_2,
                SUM(CASE WHEN rp.rating = 1 THEN 1 ELSE 0 END) as bintang_1,
                SUM(rp.rating) as jumlah_nilai
            ')
            ->groupBy('rp.id_data_pegawai')
            ->orderByDesc('jumlah_nilai')
            ->limit(20)
            ->get();

        $pegawaiIds = $rows->pluck('id_data_pegawai')->map(fn ($id) => (int) $id)->unique()->all();
        $pegawaiMap = $this->fetchPegawaiMap($simplyConn, $pegawaiIds);

        return $rows->map(function ($row) use ($pegawaiMap) {
            $count = (int) $row->jumlah_responden;
            $sum = (float) $row->jumlah_nilai;
            return [
                'id_data_pegawai' => (int) $row->id_data_pegawai,
                'nama_pegawai' => $pegawaiMap[(int) $row->id_data_pegawai] ?? ('Petugas #' . $row->id_data_pegawai),
                'jumlah_responden' => $count,
                'bintang_5' => (int) $row->bintang_5,
                'bintang_4' => (int) $row->bintang_4,
                'bintang_3' => (int) $row->bintang_3,
                'bintang_2' => (int) $row->bintang_2,
                'bintang_1' => (int) $row->bintang_1,
                'jumlah_nilai' => (int) $sum,
                'rata_rata' => $count > 0 ? round($sum / $count, 2) : 0.0,
            ];
        })->values()->all();
    }

    protected function normalizeDate(?string $date): ?string
    {
        if (empty($date)) {
            return null;
        }
        try {
            return Carbon::parse($date)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    protected function formatMonthLabel(string $ym): string
    {
        try {
            return Carbon::createFromFormat('Y-m', $ym)->translatedFormat('M Y');
        } catch (Throwable) {
            return $ym;
        }
    }

    /**
     * Fallback payload when external SUKMA MySQL schema is not mounted locally/in isolated test DB.
     */
    protected function buildFallbackPayload(array $filters, int $page, int $perPage): array
    {
        $baselineMeans = [
            1 => [2225, 8124.0, 3.603],
            2 => [2225, 8177.0, 3.626],
            3 => [2225, 8126.0, 3.604],
            4 => [1911, 6965.0, 3.588],
            5 => [1911, 7033.0, 3.623],
            6 => [2225, 8178.0, 3.627],
            7 => [2225, 8257.0, 3.662],
            8 => [2225, 8119.0, 3.600],
            9 => [2225, 8854.0, 3.926],
        ];

        $unsurScores = [];
        $totalTertimbang = 0.0;
        foreach (self::UNSUR_DEFINITIONS as $num => $def) {
            [$count, $total, $nrr] = $baselineMeans[$num];
            $tertimbang = round($nrr * 0.11, 3);
            $indeks = round($nrr * 25.0, 2);
            $totalTertimbang += ($nrr * 0.11);
            $grade = self::gradeFromConversionIndex($indeks);
            $unsurScores[] = [
                'no' => $def['code'],
                'index' => $num,
                'unsur' => $def['label'],
                'question' => $def['question'],
                'total_nilai' => $total,
                'jumlah_jawaban' => $count,
                'nrr' => $nrr,
                'nrr_tertimbang' => $tertimbang,
                'indeks_konversi' => $indeks,
                'mutu' => $grade['mutu'],
                'kinerja' => $grade['label'],
            ];
        }

        $ikmScore = round($totalTertimbang * 25.0, 3);
        $grade = self::gradeFromConversionIndex($ikmScore);

        return [
            'source' => 'snapshot',
            'filters' => $filters,
            'units' => $this->formatUnitOptions(self::UNIT_KERJA_MAP),
            'conversion_scale' => self::CONVERSION_SCALE,
            'summary' => [
                'total_responden' => 2266,
                'total_ipak' => 166,
                'ikm_score' => $ikmScore,
                'ikm_mutu' => $grade['mutu'],
                'ikm_kategori' => $grade['label'],
                'total_tertimbang' => round($totalTertimbang, 3),
                'krisan_count' => 2421,
                'rating_count' => 1749,
                'highest_unsur' => $unsurScores[8],
                'lowest_unsur' => $unsurScores[3],
            ],
            'unsur_scores' => $unsurScores,
            'monthly_trend' => [
                ['month' => '2026-02', 'label' => 'Feb 2026', 'count' => 127],
                ['month' => '2026-03', 'label' => 'Mar 2026', 'count' => 84],
                ['month' => '2026-04', 'label' => 'Apr 2026', 'count' => 103],
                ['month' => '2026-05', 'label' => 'Mei 2026', 'count' => 78],
                ['month' => '2026-06', 'label' => 'Jun 2026', 'count' => 451],
                ['month' => '2026-07', 'label' => 'Jul 2026', 'count' => 180],
                ['month' => '2026-08', 'label' => 'Agu 2026', 'count' => 297],
                ['month' => '2026-09', 'label' => 'Sep 2026', 'count' => 295],
                ['month' => '2026-10', 'label' => 'Okt 2026', 'count' => 248],
                ['month' => '2026-11', 'label' => 'Nov 2026', 'count' => 393],
            ],
            'breakdowns' => [
                'jenis_kelamin' => [
                    ['label' => 'Perempuan', 'count' => 1248],
                    ['label' => 'Laki-Laki', 'count' => 1008],
                ],
                'tempat_pelayanan' => [
                    ['id' => 13, 'label' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung', 'count' => 1021],
                    ['id' => 8, 'label' => 'Bandar Udara Jawa Barat Kertajati', 'count' => 506],
                    ['id' => 5, 'label' => 'Wilayah Kerja Indramayu', 'count' => 256],
                    ['id' => 4, 'label' => 'Wilayah Kerja Cirebon', 'count' => 185],
                    ['id' => 9, 'label' => 'Wilayah Kerja Palabuhanratu', 'count' => 159],
                    ['id' => 3, 'label' => 'Bandar Udara Husein Sastranegara', 'count' => 100],
                    ['id' => 7, 'label' => 'Wilayah Kerja Patimban', 'count' => 29],
                ],
                'pendidikan' => [
                    ['label' => 'D3/S1', 'count' => 1066],
                    ['label' => 'SMA/Sederajat', 'count' => 675],
                    ['label' => 'SD', 'count' => 158],
                    ['label' => 'SMP', 'count' => 147],
                    ['label' => 'S2/S3', 'count' => 140],
                    ['label' => 'D1', 'count' => 42],
                    ['label' => 'Lainnya', 'count' => 28],
                ],
                'pekerjaan' => [
                    ['label' => 'Swasta/Wirausaha', 'count' => 871],
                    ['label' => 'TNI/POLRI/PNS/Guru/Dosen', 'count' => 416],
                    ['label' => 'Lainnya', 'count' => 411],
                    ['label' => 'Pensiunan/Tidak Bekerja/Ibu RT', 'count' => 283],
                    ['label' => 'Mahasiswa/Pelajar', 'count' => 152],
                    ['label' => 'BUMN/BUMD', 'count' => 123],
                ],
                'jenis_layanan' => [
                    ['label' => 'Layanan Vaksinasi', 'count' => 1366],
                    ['label' => 'Layanan Haji (Embarkasi/Debarkasi)', 'count' => 314],
                    ['label' => 'Layanan Cek Kesehatan Gratis (CKG)', 'count' => 292],
                    ['label' => 'Verifikasi dan Pengawasan Klinik Penerbit ICV', 'count' => 206],
                    ['label' => 'Layanan penerbitan dokumen kesehatan (pesawat/kapal)', 'count' => 38],
                    ['label' => 'Screening TB & HIV', 'count' => 20],
                    ['label' => 'Layanan Pelaku Perjalanan Bandara/Kapal', 'count' => 10],
                    ['label' => 'Layanan TPP (tempat pengelolaan pangan)', 'count' => 6],
                ],
                'jenis_pengguna_layanan' => [
                    ['label' => 'Jemaah umroh/haji', 'count' => 1529],
                    ['label' => 'Rumah Sakit', 'count' => 182],
                    ['label' => 'Lainnya', 'count' => 151],
                    ['label' => 'Pelaku perjalanan/penumpang (pesawat/kapal)', 'count' => 92],
                    ['label' => 'Petugas/pegawai bandara/pelabuhan', 'count' => 87],
                    ['label' => 'Nahkoda/ABK', 'count' => 57],
                    ['label' => 'Pelabuhan Perikanan Nusantara', 'count' => 35],
                    ['label' => 'Agen Kapal', 'count' => 29],
                    ['label' => 'Dinas Kesehatan Provinsi/Kab/Kota', 'count' => 28],
                    ['label' => 'Klinik Swasta', 'count' => 19],
                ],
            ],
            'respondents' => [
                'data' => [],
                'current_page' => $page,
                'last_page' => 1,
                'per_page' => $perPage,
                'total' => 0,
                'from' => 0,
                'to' => 0,
            ],
            'krisan_list' => [],
            'officer_ratings' => [],
        ];
    }
}

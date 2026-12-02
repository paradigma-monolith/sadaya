<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Throwable;

class SukmaIpakService extends SukmaSkmService
{
    public const DEFAULT_IPAK_QUESTIONS = [
        ['kode' => 'P1-1', 'group' => 'p1', 'kategori' => 'Persepsi Anti Korupsi', 'short' => 'Bebas Diskriminasi', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan pada unit layanan Balai Karkes Kelas I Bandung ini memberikan layanan tanpa membedakan/diskriminasi dalam bentuk apapun', 'nilai_default' => 2.00],
        ['kode' => 'P1-2', 'group' => 'p1', 'kategori' => 'Persepsi Anti Korupsi', 'short' => 'Bebas Kecurangan Prosedur', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan pada unit layanan Balai Karkes Kelas I Bandung ini memberikan pelayanan sesuai dengan prosedur dan tidak melakukan kecurangan pelayanan', 'nilai_default' => 2.50],
        ['kode' => 'P1-3', 'group' => 'p1', 'kategori' => 'Persepsi Anti Korupsi', 'short' => 'Bebas Imbalan/Gratifikasi', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan pada unit layanan Balai Karkes Kelas I Bandung ini tidak pernah meminta imbalan dalam bentuk uang/barang/fasilitas', 'nilai_default' => 4.00],
        ['kode' => 'P1-4', 'group' => 'p1', 'kategori' => 'Persepsi Anti Korupsi', 'short' => 'Bebas Pungutan Liar', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan pada unit layanan Balai Karkes Kelas I Bandung ini tidak pernah melakukan praktik pungli (pungutan liar)', 'nilai_default' => 5.00],
        ['kode' => 'P1-5', 'group' => 'p1', 'kategori' => 'Persepsi Anti Korupsi', 'short' => 'Bebas Percaloan', 'pertanyaan' => 'Tidak pernah ada praktik percaloan pada unit layanan Balai Karkes Kelas I Bandung ini baik yang dilakukan oknum petugas maupun pihak luar', 'nilai_default' => 4.00],
        ['kode' => 'P2-1', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Ketersediaan Informasi', 'pertanyaan' => 'Informasi pelayanan pada unit layanan Balai Karkes Kelas I Bandung ini tersedia melalui media elektronik maupun non elektronik', 'nilai_default' => 1.50],
        ['kode' => 'P2-2', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Kesesuaian Persyaratan', 'pertanyaan' => 'Persyaratan pelayanan di Balai Karkes Kelas I Bandung yang diinformasikan sesuai dengan persyaratan yang ditetapkan unit layanan', 'nilai_default' => 1.50],
        ['kode' => 'P2-3', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Kemudahan Alur/Prosedur', 'pertanyaan' => 'Prosedur/alur pelayanan yang ditetapkan unit layanan Balai Karkes Kelas I Bandung ini mudah diikuti/dilakukan', 'nilai_default' => 2.50],
        ['kode' => 'P2-4', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Ketepatan Waktu', 'pertanyaan' => 'Jangka waktu penyelesaian pelayanan yang diterima sesuai dengan yang ditetapkan unit layanan', 'nilai_default' => 2.50],
        ['kode' => 'P2-5', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Kesesuaian Biaya/Tarif', 'pertanyaan' => 'Tarif/biaya pelayanan yang dibayarkan pada unit layanan Balai Karkes Kelas I Bandung ini sesuai dengan tarif/biaya yang ditetapkan', 'nilai_default' => 2.00],
        ['kode' => 'P2-6', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Sarana & Sistem Online', 'pertanyaan' => 'Sarana prasarana pendukung pelayanan/sistem pelayanan online yang disediakan unit layanan Balai Karkes Kelas I Bandung ini memberikan kenyamanan dan mudah digunakan', 'nilai_default' => 2.50],
        ['kode' => 'P2-7', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Kecepatan Respon', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan online pada unit layanan Balai Karkes Kelas I Bandung ini merespon kebutuhan/keperluan Anda dengan cepat', 'nilai_default' => 2.50],
        ['kode' => 'P2-8', 'group' => 'p2', 'kategori' => 'Kualitas Pelayanan Publik', 'short' => 'Penanganan Pengaduan', 'pertanyaan' => 'Petugas pelayanan/sistem pelayanan online pada unit layanan Balai Karkes Kelas I Bandung ini merespon/menindaklanjuti keluhan dan aduan Anda dengan baik', 'nilai_default' => 2.50],
    ];

    /**
     * Build complete IPAK & Kualitas Pelayanan Publik dashboard data from SUKMA database.
     */
    public function getIpakDashboardData(array $filters = []): array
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
            return $this->buildIpakFallbackPayload($normalizedFilters, $page, $perPage);
        }

        [$sukmaConn, $simplyConn] = $connections;

        try {
            $unitMap = $this->loadUnitKerjaMap($simplyConn);
            $questions = $this->loadIpakQuestions($sukmaConn);
            $analysis = $this->computeIpakMetrics($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $questions);
            $breakdowns = $this->computeBreakdowns($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $unitMap, 'ipak');
            $monthlyTrend = $this->computeMonthlyTrend($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, 'ipak');
            $respondents = $this->fetchPaginatedRespondents($sukmaConn, $simplyConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $search, $page, $perPage, $unitMap, 'ipak');
            $krisanList = $this->fetchKrisanList($sukmaConn, $tanggalAwal, $tanggalAkhir, $unitKerja, $search, $unitMap, 'ipak');

            $genderCounts = $this->extractGenderCounts($breakdowns['jenis_kelamin']);
            $analysis['summary']['perempuan'] = $genderCounts['perempuan'];
            $analysis['summary']['laki_laki'] = $genderCounts['laki_laki'];
            $analysis['summary']['krisan_count'] = count($krisanList);

            return [
                'source' => 'live',
                'filters' => $normalizedFilters,
                'units' => $this->formatUnitOptions($unitMap),
                'questions' => $questions,
                'summary' => $analysis['summary'],
                'groups' => $analysis['groups'],
                'item_scores' => $analysis['items'],
                'monthly_trend' => $monthlyTrend,
                'breakdowns' => $breakdowns,
                'respondents' => $respondents,
                'krisan_list' => $krisanList,
            ];
        } catch (Throwable) {
            return $this->buildIpakFallbackPayload($normalizedFilters, $page, $perPage);
        }
    }

    /**
     * Load ordered P1/P2 question matrix matching sukma.bkkbandung.net IPAK configuration.
     */
    protected function loadIpakQuestions(string $sukmaConn): array
    {
        $shortMap = [];
        foreach (self::DEFAULT_IPAK_QUESTIONS as $def) {
            $shortMap[$def['kode']] = $def['short'];
        }

        $rows = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_pertanyaan')
            ->where('tipe_kuisioner', 'ipak')
            ->get(['kode_pertanyaan', 'pertanyaan', 'nilai_default', 'keterangan']);

        if ($rows->isEmpty()) {
            return self::DEFAULT_IPAK_QUESTIONS;
        }

        $p1 = [];
        $p2 = [];
        foreach ($rows as $row) {
            $kode = (string) ($row->kode_pertanyaan ?? '');
            $ket = (string) ($row->keterangan ?? '');
            $entry = [
                'kode' => $kode,
                'group' => str_contains($ket, 'Anti Korupsi') || str_starts_with($kode, 'P1') ? 'p1' : 'p2',
                'kategori' => $ket !== '' ? $ket : (str_starts_with($kode, 'P1') ? 'Persepsi Anti Korupsi' : 'Kualitas Pelayanan Publik'),
                'short' => $shortMap[$kode] ?? $kode,
                'pertanyaan' => (string) $row->pertanyaan,
                'nilai_default' => (float) ($row->nilai_default ?? 0),
            ];
            if ($entry['group'] === 'p1') {
                $p1[] = $entry;
            } else {
                $p2[] = $entry;
            }
        }

        usort($p1, fn ($a, $b) => strnatcmp($a['kode'], $b['kode']));
        usort($p2, fn ($a, $b) => strnatcmp($a['kode'], $b['kode']));

        return array_merge($p1, $p2);
    }

    protected function computeIpakMetrics(string $sukmaConn, string $tanggalAwal, string $tanggalAkhir, ?int $unitKerja, array $questions): array
    {
        $respQuery = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_responden as r')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_responden', '=', 'r.id_kuisioner_responden')
            ->where('t.tipe_kuisioner', 'ipak')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja));

        $totalResponden = (clone $respQuery)->count();

        $jawabanRows = DB::connection($sukmaConn)
            ->table('tbl_kuisioner_jawaban as j')
            ->join('tbl_kuisioner_tipe as t', 't.id_kuisioner_tipe', '=', 'j.id_kuisioner_tipe')
            ->join('tbl_kuisioner_responden as r', 'r.id_kuisioner_responden', '=', 'j.id_kuisioner_responden')
            ->leftJoin('tbl_kuisioner_pertanyaan as p', 'p.id_kuisioner_pertanyaan', '=', 'j.id_kuisioner_pertanyaan')
            ->where('t.tipe_kuisioner', 'ipak')
            ->whereBetween('r.tanggal_kuisioner', [$tanggalAwal, $tanggalAkhir])
            ->when($unitKerja, fn ($q) => $q->where('r.id_unit_kerja', $unitKerja))
            ->get(['j.id_kuisioner_responden', 'p.kode_pertanyaan', 'j.nilai']);

        $rawSumByKode = [];
        $countByKode = [];
        $lkeJumlahByKode = [];
        $questionByKode = [];
        foreach ($questions as $q) {
            $questionByKode[$q['kode']] = $q;
            $rawSumByKode[$q['kode']] = 0.0;
            $countByKode[$q['kode']] = 0;
            $lkeJumlahByKode[$q['kode']] = 0.0;
        }

        // Deduplicate per respondent per question kode
        $seen = [];
        foreach ($jawabanRows as $row) {
            $kode = (string) ($row->kode_pertanyaan ?? '');
            $respId = (int) $row->id_kuisioner_responden;
            if ($kode === '' || !isset($questionByKode[$kode])) {
                continue;
            }
            $nilai = (float) $row->nilai;
            if (!isset($seen[$respId][$kode]) || $nilai > $seen[$respId][$kode]) {
                $seen[$respId][$kode] = $nilai;
            }
        }

        $answerRespondentCount = count($seen);
        foreach ($seen as $answers) {
            foreach ($answers as $kode => $nilai) {
                $rawSumByKode[$kode] += $nilai;
                $countByKode[$kode]++;
                if ($nilai > 0) {
                    $lkeJumlahByKode[$kode] += $questionByKode[$kode]['nilai_default'];
                }
            }
        }

        $denom = $answerRespondentCount > 0 ? $answerRespondentCount : $totalResponden;

        $items = [];
        $groupAccum = [
            'p1' => ['default_total' => 0.0, 'lke_jumlah' => 0.0, 'raw_ratios' => []],
            'p2' => ['default_total' => 0.0, 'lke_jumlah' => 0.0, 'raw_ratios' => []],
        ];

        foreach ($questions as $q) {
            $kode = $q['kode'];
            $def = $q['nilai_default'];
            $cnt = $countByKode[$kode];
            $avgRaw = $cnt > 0 ? $rawSumByKode[$kode] / $cnt : 0.0;
            $lkeJumlah = $lkeJumlahByKode[$kode];
            $lkeBobot = $denom > 0 ? $lkeJumlah / $denom : 0.0;
            $lkeNilai = $def > 0 ? ($lkeBobot / $def) * 4.0 : 0.0;
            $lkePersentase = $def > 0 ? ($lkeBobot / $def) * 100.0 : 0.0;

            $items[] = [
                'kode' => $kode,
                'group' => $q['group'],
                'kategori' => $q['kategori'],
                'short' => $q['short'],
                'pertanyaan' => $q['pertanyaan'],
                'nilai_default' => round($def, 2),
                'jumlah_jawaban' => $cnt,
                'lke_jumlah' => round($lkeJumlah, 2),
                'lke_bobot' => round($lkeBobot, 2),
                'lke_nilai' => round($lkeNilai, 2),
                'lke_persentase' => round($lkePersentase, 2),
                'avg_raw' => round($avgRaw, 3),
                'indeks_skala_4' => round($avgRaw * 4.0, 3),
                'indeks_persen' => round($avgRaw * 100.0, 2),
            ];

            $g = $q['group'];
            $groupAccum[$g]['default_total'] += $def;
            $groupAccum[$g]['lke_jumlah'] += $lkeJumlah;
            if ($cnt > 0) {
                $groupAccum[$g]['raw_ratios'][] = $avgRaw;
            }
        }

        $groups = [];
        foreach (['p1' => 'Persepsi Anti Korupsi', 'p2' => 'Kualitas Pelayanan Publik'] as $gKey => $label) {
            $acc = $groupAccum[$gKey];
            $defTot = $acc['default_total'];
            $lkeBobot = $denom > 0 ? $acc['lke_jumlah'] / $denom : 0.0;
            $lkeNilai = $defTot > 0 ? ($lkeBobot / $defTot) * 4.0 : 0.0;
            $lkePersen = $defTot > 0 ? ($lkeBobot / $defTot) * 100.0 : 0.0;
            $meanRaw = !empty($acc['raw_ratios']) ? array_sum($acc['raw_ratios']) / count($acc['raw_ratios']) : 0.0;

            $groups[$gKey] = [
                'key' => $gKey,
                'label' => $label,
                'default_total' => round($defTot, 2),
                'lke_jumlah' => round($acc['lke_jumlah'], 2),
                'lke_bobot' => round($lkeBobot, 2),
                'lke_nilai' => round($lkeNilai, 2),
                'lke_persentase' => round($lkePersen, 2),
                'indeks_skala_4' => round($meanRaw * 4.0, 3),
                'indeks_persen' => round($meanRaw * 100.0, 2),
            ];
        }

        $combinedLke = round(($groups['p1']['lke_nilai'] + $groups['p2']['lke_nilai']) / 2, 2);
        $combinedSkala4 = round(($groups['p1']['indeks_skala_4'] + $groups['p2']['indeks_skala_4']) / 2, 3);
        $combinedPersen = round(($groups['p1']['indeks_persen'] + $groups['p2']['indeks_persen']) / 2, 2);

        $sorted = $items;
        usort($sorted, fn ($a, $b) => $b['avg_raw'] <=> $a['avg_raw']);

        return [
            'items' => $items,
            'groups' => $groups,
            'summary' => [
                'total_responden' => $totalResponden,
                'answered_responden' => $answerRespondentCount,
                'perempuan' => 0,
                'laki_laki' => 0,
                'combined_lke' => $combinedLke,
                'combined_skala_4' => $combinedSkala4,
                'combined_persen' => $combinedPersen,
                'predikat' => $this->resolveIpakPredicate($combinedSkala4),
                'highest_item' => $sorted[0] ?? null,
                'lowest_item' => !empty($sorted) ? $sorted[count($sorted) - 1] : null,
                'krisan_count' => 0,
            ],
        ];
    }

    protected function extractGenderCounts(array $genderRows): array
    {
        $perempuan = 0;
        $laki = 0;
        foreach ($genderRows as $row) {
            $normalized = strtolower(str_replace(['-', ' '], '', trim((string) ($row['label'] ?? ''))));
            if ($normalized === 'perempuan') {
                $perempuan += (int) ($row['count'] ?? 0);
            } elseif ($normalized === 'lakilaki') {
                $laki += (int) ($row['count'] ?? 0);
            }
        }

        return ['perempuan' => $perempuan, 'laki_laki' => $laki];
    }

    protected function resolveIpakPredicate(float $skala4): string
    {
        if ($skala4 >= 3.60) {
            return 'Sangat Bersih & Berkualitas (WBK/WBBM)';
        }
        if ($skala4 >= 3.00) {
            return 'Baik / Memenuhi Standar';
        }
        if ($skala4 >= 2.25) {
            return 'Cukup';
        }

        return 'Perlu Pembinaan';
    }

    protected function buildIpakFallbackPayload(array $filters, int $page, int $perPage): array
    {
        $baselineRaw = [
            'P1-1' => 0.954, 'P1-2' => 0.949, 'P1-3' => 0.954, 'P1-4' => 0.948, 'P1-5' => 0.946,
            'P2-1' => 0.946, 'P2-2' => 0.948, 'P2-3' => 0.946, 'P2-4' => 0.947, 'P2-5' => 0.945,
            'P2-6' => 0.946, 'P2-7' => 0.941, 'P2-8' => 0.946,
        ];

        $totalResponden = 166;
        $items = [];
        $groupAccum = [
            'p1' => ['default_total' => 0.0, 'lke_jumlah' => 0.0, 'raws' => []],
            'p2' => ['default_total' => 0.0, 'lke_jumlah' => 0.0, 'raws' => []],
        ];

        foreach (self::DEFAULT_IPAK_QUESTIONS as $q) {
            $kode = $q['kode'];
            $def = $q['nilai_default'];
            $avgRaw = $baselineRaw[$kode];
            $lkeJumlah = $def * $totalResponden;

            $items[] = [
                'kode' => $kode,
                'group' => $q['group'],
                'kategori' => $q['kategori'],
                'short' => $q['short'],
                'pertanyaan' => $q['pertanyaan'],
                'nilai_default' => round($def, 2),
                'jumlah_jawaban' => $totalResponden,
                'lke_jumlah' => round($lkeJumlah, 2),
                'lke_bobot' => round($def, 2),
                'lke_nilai' => 4.00,
                'lke_persentase' => 100.00,
                'avg_raw' => $avgRaw,
                'indeks_skala_4' => round($avgRaw * 4.0, 3),
                'indeks_persen' => round($avgRaw * 100.0, 2),
            ];

            $groupAccum[$q['group']]['default_total'] += $def;
            $groupAccum[$q['group']]['lke_jumlah'] += $lkeJumlah;
            $groupAccum[$q['group']]['raws'][] = $avgRaw;
        }

        $groups = [];
        foreach (['p1' => 'Persepsi Anti Korupsi', 'p2' => 'Kualitas Pelayanan Publik'] as $gKey => $label) {
            $acc = $groupAccum[$gKey];
            $meanRaw = array_sum($acc['raws']) / count($acc['raws']);
            $groups[$gKey] = [
                'key' => $gKey,
                'label' => $label,
                'default_total' => round($acc['default_total'], 2),
                'lke_jumlah' => round($acc['lke_jumlah'], 2),
                'lke_bobot' => round($acc['default_total'], 2),
                'lke_nilai' => 4.00,
                'lke_persentase' => 100.00,
                'indeks_skala_4' => round($meanRaw * 4.0, 3),
                'indeks_persen' => round($meanRaw * 100.0, 2),
            ];
        }

        $combinedSkala4 = round(($groups['p1']['indeks_skala_4'] + $groups['p2']['indeks_skala_4']) / 2, 3);
        $combinedPersen = round(($groups['p1']['indeks_persen'] + $groups['p2']['indeks_persen']) / 2, 2);

        return [
            'source' => 'snapshot',
            'filters' => $filters,
            'units' => $this->formatUnitOptions(self::UNIT_KERJA_MAP),
            'questions' => self::DEFAULT_IPAK_QUESTIONS,
            'summary' => [
                'total_responden' => $totalResponden,
                'answered_responden' => $totalResponden,
                'perempuan' => 86,
                'laki_laki' => 80,
                'combined_lke' => 4.00,
                'combined_skala_4' => $combinedSkala4,
                'combined_persen' => $combinedPersen,
                'predikat' => $this->resolveIpakPredicate($combinedSkala4),
                'highest_item' => $items[0],
                'lowest_item' => $items[11],
                'krisan_count' => 0,
            ],
            'groups' => $groups,
            'item_scores' => $items,
            'monthly_trend' => [
                ['month' => '2026-10', 'label' => 'Okt 2026', 'count' => 82],
                ['month' => '2026-11', 'label' => 'Nov 2026', 'count' => 84],
            ],
            'breakdowns' => [
                'jenis_kelamin' => [
                    ['label' => 'Perempuan', 'count' => 86],
                    ['label' => 'Laki-Laki', 'count' => 80],
                ],
                'tempat_pelayanan' => [
                    ['id' => 13, 'label' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung', 'count' => 120],
                    ['id' => 4, 'label' => 'Wilayah Kerja Cirebon', 'count' => 36],
                    ['id' => 7, 'label' => 'Wilayah Kerja Patimban', 'count' => 7],
                    ['id' => 8, 'label' => 'Bandar Udara Jawa Barat Kertajati', 'count' => 1],
                    ['id' => 3, 'label' => 'Bandar Udara Husein Sastranegara', 'count' => 1],
                    ['id' => 9, 'label' => 'Wilayah Kerja Palabuhanratu', 'count' => 1],
                ],
                'pendidikan' => [['label' => 'D3/S1', 'count' => 112], ['label' => 'SMA/Sederajat', 'count' => 54]],
                'pekerjaan' => [['label' => 'Swasta/Wirausaha', 'count' => 98], ['label' => 'TNI/POLRI/PNS/Guru/Dosen', 'count' => 68]],
                'jenis_layanan' => [['label' => 'Layanan Vaksinasi', 'count' => 120], ['label' => 'Verifikasi dan Pengawasan Klinik Penerbit ICV', 'count' => 46]],
                'jenis_pengguna_layanan' => [['label' => 'Jemaah umroh/haji', 'count' => 118], ['label' => 'Pelaku perjalanan/penumpang (pesawat/kapal)', 'count' => 48]],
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
        ];
    }
}

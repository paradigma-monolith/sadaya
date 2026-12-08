<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class BerhiasInspection extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'berhias_inspections';

    public const TARGET_PERCENT = 90.0;

    public const FOLLOW_UP_STATUSES = [
        'Belum ditindaklanjuti',
        'Dalam proses',
        'Selesai',
    ];

    public const CRITERIA = [
        1 => [
            'no' => 1,
            'aspek' => 'Lantai dan jalur berjalan',
            'indikator' => 'Lantai bersih dan kering; tidak ada sampah, kabel, atau barang yang menghalangi jalur.',
        ],
        2 => [
            'no' => 2,
            'aspek' => 'Meja dan permukaan kerja',
            'indikator' => 'Meja, loket, dan permukaan bersama bersih; barang tertata dan tidak menumpuk hingga mengganggu pekerjaan.',
        ],
        3 => [
            'no' => 3,
            'aspek' => 'Dokumen dan barang',
            'indikator' => 'Dokumen tersimpan pada tempatnya; informasi kedinasan/pribadi tidak dibiarkan terbuka atau tanpa pengawasan. Barang yang tidak diperlukan hanya dipindah/dibuang dengan persetujuan yang berwenang.',
        ],
        4 => [
            'no' => 4,
            'aspek' => 'Tempat sampah',
            'indikator' => 'Sampah berada di tempatnya; tempat sampah tidak meluap dan area sekitarnya bersih. Sampah khusus ditangani sesuai aturan kantor.',
        ],
        5 => [
            'no' => 5,
            'aspek' => 'Ruang rapat dan area bersama',
            'indikator' => 'Kursi/peralatan dikembalikan setelah digunakan; meja bersih dan tidak ada barang tertinggal.',
        ],
        6 => [
            'no' => 6,
            'aspek' => 'Pantry/area makan',
            'indikator' => 'Permukaan dan wastafel bersih; sisa makanan dibuang; peralatan dicuci/disimpan; tidak ada tumpahan atau bau.',
        ],
        7 => [
            'no' => 7,
            'aspek' => 'Toilet',
            'indikator' => 'Lantai dan perlengkapan bersih; tidak ada sampah berserakan; sabun/kebutuhan dasar tersedia atau kekurangannya dilaporkan.',
        ],
        8 => [
            'no' => 8,
            'aspek' => 'Ventilasi, pencahayaan, dan bau',
            'indikator' => 'Sirkulasi dan pencahayaan memadai; tidak ada bau menyengat yang dibiarkan. Kerusakan dilaporkan.',
        ],
        9 => [
            'no' => 9,
            'aspek' => 'Peralatan dan fasilitas kantor',
            'indikator' => 'Peralatan digunakan/disimpan dengan rapi; kerusakan, kebocoran, atau kebutuhan perbaikan dicatat dan dilaporkan.',
        ],
        10 => [
            'no' => 10,
            'aspek' => 'Keselamatan dan kerapian umum',
            'indikator' => 'Jalur evakuasi, akses APAR, panel listrik, pintu keluar tidak terhalang; kabel/barang tersusun aman; tidak ada kondisi berbahaya yang dibiarkan.',
        ],
    ];

    protected $fillable = [
        'registration_no',
        'nama_instansi',
        'gedung_area',
        'tanggal_pemeriksaan',
        'pukul_pemeriksaan',
        'nama_pemeriksa',
        'jabatan_pemeriksa',
        'periode_triwulan',
        'pemeriksaan_ke',
        'checklist',
        'kriteria_berlaku',
        'skor_diperoleh',
        'skor_maksimum',
        'nilai_persen',
        'target_tercapai',
        'follow_ups',
        'catatan_pemeriksa',
        'dokumentasi_terlampir',
        'temuan_keselamatan',
        'foto_dokumentasi',
        'ttd_pemeriksa_nama',
        'ttd_pemeriksa_tanggal',
        'ttd_pemeriksa_data',
        'nama_koordinator',
        'ttd_koordinator_tanggal',
        'ttd_koordinator_data',
        'nama_atasan',
        'ttd_atasan_tanggal',
        'ttd_atasan_data',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_pemeriksaan' => 'date:Y-m-d',
        'pemeriksaan_ke' => 'integer',
        'checklist' => 'array',
        'kriteria_berlaku' => 'integer',
        'skor_diperoleh' => 'integer',
        'skor_maksimum' => 'integer',
        'nilai_persen' => 'float',
        'target_tercapai' => 'boolean',
        'follow_ups' => 'array',
        'foto_dokumentasi' => 'array',
        'ttd_pemeriksa_tanggal' => 'date:Y-m-d',
        'ttd_koordinator_tanggal' => 'date:Y-m-d',
        'ttd_atasan_tanggal' => 'date:Y-m-d',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $inspection) {
            if (empty($inspection->registration_no)) {
                $inspection->registration_no = 'BRH-'.now()->format('Ymd').'-'.strtoupper(Str::random(4));
            }
        });
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'gedung_area',
                'tanggal_pemeriksaan',
                'periode_triwulan',
                'nilai_persen',
                'target_tercapai',
                'temuan_keselamatan',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! $term) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('registration_no', 'like', "%{$term}%")
                ->orWhere('nama_instansi', 'like', "%{$term}%")
                ->orWhere('gedung_area', 'like', "%{$term}%")
                ->orWhere('nama_pemeriksa', 'like', "%{$term}%")
                ->orWhere('periode_triwulan', 'like', "%{$term}%");
        });
    }

    /**
     * Normalize 10 checklist rows and compute BERHIAS summary metrics.
     *
     * @param  array<int, array<string, mixed>>  $rawChecklist
     * @return array{checklist: array<int, array<string, mixed>>, summary: array<string, mixed>}
     */
    public static function evaluateChecklist(array $rawChecklist): array
    {
        $byNo = collect($rawChecklist)->keyBy(fn ($row) => (int) ($row['no'] ?? 0));
        $normalized = [];
        $applicable = 0;
        $scoreSum = 0;

        foreach (self::CRITERIA as $no => $meta) {
            $row = $byNo->get($no, []);
            $rawScore = strtoupper(trim((string) ($row['skor'] ?? '2')));
            $skor = in_array($rawScore, ['0', '1', '2', 'TB'], true) ? $rawScore : '2';
            $catatan = trim((string) ($row['catatan'] ?? ''));

            if ($skor !== 'TB') {
                $applicable++;
                $scoreSum += (int) $skor;
            }

            $fotos = collect(is_array($row['fotos'] ?? null) ? $row['fotos'] : [])
                ->filter(fn ($p) => is_array($p) && ! empty($p['path']))
                ->values()
                ->all();

            $normalized[] = [
                'no' => $no,
                'aspek' => $meta['aspek'],
                'indikator' => $meta['indikator'],
                'skor' => $skor,
                'catatan' => $catatan,
                'fotos' => $fotos,
            ];
        }

        $maxScore = $applicable * 2;
        $nilaiPersen = $maxScore > 0 ? round(($scoreSum / $maxScore) * 100, 2) : 0.0;

        return [
            'checklist' => $normalized,
            'summary' => [
                'kriteria_berlaku' => $applicable,
                'skor_diperoleh' => $scoreSum,
                'skor_maksimum' => $maxScore,
                'nilai_persen' => $nilaiPersen,
                'target_tercapai' => $applicable > 0 && $nilaiPersen >= self::TARGET_PERCENT,
            ],
        ];
    }
}

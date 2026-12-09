<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class KesehatanOrangRecord extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'kesehatan_orang_records';

    public const KATEGORI_ABK = 'abk';

    public const KATEGORI_BEROBAT_PENUMPANG = 'berobat_penumpang';

    public const KATEGORI_BEROBAT_NON_PENUMPANG = 'berobat_non_penumpang';

    public const KATEGORI_SKS_SKLT_SIAOS = 'sks_sklt_siaos';

    /**
     * Standardized physical examination checklist options for ABK examination.
     */
    public const PEMERIKSAAN_FISIK_OPTIONS = [
        'Kesadaran menurun',
        'Ikterik',
        'Lidah kotor',
        'Kaku kuduk',
        'Pembesaran KGB',
        'Ruam kulit di tangan/kaki',
        'Nyeri otot betis',
    ];

    /**
     * Official vaccine type options matching SINKARKES vaccine catalog.
     */
    public const JENIS_VAKSIN_OPTIONS = [
        'Dengue',
        'Difteria (DT/td)',
        'Hepatitis A',
        'Hepatitis B',
        'Herpes Zoster',
        'Influenza',
        'Japanese Ecephalitis',
        'Kolera Oral',
        'Measles, Mumps, Rubella (MMR)',
        'Meningitis Conjugate',
        'Meningitis Polysakarida',
        'Pneumokokus',
        'Polio Injeksi (IPV)',
        'Rabies (VAR)',
        'Rotavirus',
        'Tetanus',
        'Tifoid',
        'Varisela',
        'Yellow Fever',
    ];

    /**
     * All 13 standardized risk factor definitions matching PELATUK "LIst menu".
     */
    public const FAKTOR_RESIKO_DEFINITIONS = [
        'suhu_gt_37_5' => 'SUHU > 37,5°C',
        'covid_pos' => '(+) COVID-19',
        'sakit_non_suhu' => 'SAKIT NON SUHU',
        'hamil_lt_14' => 'HAMIL < 14 MG',
        'hamil_14_32' => 'HAMIL 14 - 32 MG',
        'hamil_gt_32' => 'HAMIL > 32 MG',
        'hb_lt_8_5' => 'HB < 8.5',
        'pml_potensial_wabah' => 'PML / POTENSIAL WABAH',
        'belum_vaksin_meningitis' => 'BELUM VAKSIN MENINGITIS',
        'belum_vaksin_yellow_fever' => 'BELUM VAKSIN YELLOW FEVER',
        'icv_palsu_expired' => 'ICV PALSU / EXPIRED',
        'hiv_pos' => '(+) HIV',
        'tb_pos' => '(+) TB',
    ];

    /**
     * Authoritative category configuration reflecting PELATUK.xlsx "LIst menu" matrix.
     */
    public const CATEGORY_CONFIGS = [
        self::KATEGORI_ABK => [
            'key' => self::KATEGORI_ABK,
            'slug' => 'abk',
            'prefix' => 'KO-ABK',
            'title' => 'Pemeriksaan Kesehatan ABK',
            'short_title' => 'ABK',
            'subtitle' => 'Pengawasan Faktor Risiko Kesehatan Anak Buah Kapal (Pelabuhan & Pos Laut)',
            'sheet_name' => 'ABK',
            'default_wilker_scope' => 'laut',
            'fields' => [
                'nama_kapal' => true,
                'penumpang_rute' => false,
                'maskapai' => false,
                'jenis_pasien' => false,
                'jenis_pasien_options' => [],
                'sinkarkes_url' => true,
                'pemeriksaan_fisik' => true,
                'icd_10_searchable' => true,
                'risk_factors' => [
                    'suhu_gt_37_5',
                    'covid_pos',
                    'sakit_non_suhu',
                    'pml_potensial_wabah',
                    'belum_vaksin_meningitis',
                    'belum_vaksin_yellow_fever',
                    'icv_palsu_expired',
                    'hiv_pos',
                    'tb_pos',
                ],
                'pengendalian' => [
                    'terapi' => true,
                    'edukasi' => true,
                    'vaksin_yf' => true,
                    'vaksin_mm' => true,
                    'jenis_vaksin' => true,
                    'rujuk' => true,
                    'sks' => false,
                    'sklt' => false,
                    'sktlt' => false,
                    'siaos' => false,
                    'ambulans' => false,
                    'keterangan' => true,
                ],
            ],
        ],
        self::KATEGORI_BEROBAT_PENUMPANG => [
            'key' => self::KATEGORI_BEROBAT_PENUMPANG,
            'slug' => 'berobat-penumpang',
            'prefix' => 'KO-BP',
            'title' => 'Berobat Penumpang',
            'short_title' => 'Berobat Penumpang',
            'subtitle' => 'Pelayanan Pengobatan Klinis Penumpang di Bandara & Pelabuhan',
            'sheet_name' => 'Berobat Penumpang',
            'default_wilker_scope' => 'all',
            'fields' => [
                'nama_kapal' => false,
                'penumpang_rute' => true,
                'maskapai' => false,
                'jenis_pasien' => true,
                'jenis_pasien_options' => ['Penumpang'],
                'sinkarkes_url' => true,
                'pemeriksaan_fisik' => false,
                'icd_10_searchable' => true,
                'risk_factors' => [],
                'pengendalian' => [
                    'terapi' => true,
                    'edukasi' => true,
                    'vaksin_yf' => false,
                    'vaksin_mm' => false,
                    'jenis_vaksin' => false,
                    'rujuk' => true,
                    'sks' => false,
                    'sklt' => false,
                    'sktlt' => false,
                    'siaos' => false,
                    'ambulans' => false,
                    'keterangan' => true,
                ],
            ],
        ],
        self::KATEGORI_BEROBAT_NON_PENUMPANG => [
            'key' => self::KATEGORI_BEROBAT_NON_PENUMPANG,
            'slug' => 'berobat-non-penumpang',
            'prefix' => 'KO-BNP',
            'title' => 'Berobat Non Penumpang',
            'short_title' => 'Berobat Non Penumpang',
            'subtitle' => 'Pelayanan Kesehatan Pegawai Lingkungan Bandara/Pelabuhan, Masyarakat & Umum',
            'sheet_name' => 'Berobat Non Penumpang',
            'default_wilker_scope' => 'all',
            'fields' => [
                'nama_kapal' => false,
                'penumpang_rute' => false,
                'maskapai' => false,
                'jenis_pasien' => true,
                'jenis_pasien_options' => ['Pegawai Bandara/Pelabuhan', 'Umum'],
                'sinkarkes_url' => true,
                'pemeriksaan_fisik' => false,
                'icd_10_searchable' => true,
                'risk_factors' => [],
                'pengendalian' => [
                    'terapi' => true,
                    'edukasi' => true,
                    'vaksin_yf' => false,
                    'vaksin_mm' => false,
                    'jenis_vaksin' => false,
                    'rujuk' => true,
                    'sks' => false,
                    'sklt' => false,
                    'sktlt' => false,
                    'siaos' => false,
                    'ambulans' => false,
                    'keterangan' => true,
                ],
            ],
        ],
        self::KATEGORI_SKS_SKLT_SIAOS => [
            'key' => self::KATEGORI_SKS_SKLT_SIAOS,
            'slug' => 'sks-sklt-siaos',
            'prefix' => 'KO-SKS',
            'title' => 'SKS, SKLT, SKTLT & SIAOS',
            'short_title' => 'SKS SKLT SIAOS',
            'subtitle' => 'Penerbitan Surat Keterangan Sehat, Laik Terbang, Tolak Berangkat & Layanan SIAOS/Ambulans',
            'sheet_name' => 'SKS SKLT SIAOS',
            'default_wilker_scope' => 'udara',
            'fields' => [
                'nama_kapal' => false,
                'penumpang_rute' => true,
                'maskapai' => true,
                'jenis_pasien' => false,
                'jenis_pasien_options' => [],
                'sinkarkes_url' => true,
                'pemeriksaan_fisik' => false,
                'icd_10_searchable' => true,
                'risk_factors' => [
                    'suhu_gt_37_5',
                    'covid_pos',
                    'sakit_non_suhu',
                    'hamil_lt_14',
                    'hamil_14_32',
                    'hamil_gt_32',
                    'hb_lt_8_5',
                    'pml_potensial_wabah',
                    'tb_pos',
                ],
                'pengendalian' => [
                    'terapi' => true,
                    'edukasi' => true,
                    'vaksin_yf' => false,
                    'vaksin_mm' => false,
                    'jenis_vaksin' => false,
                    'rujuk' => true,
                    'sks' => false,
                    'sklt' => true,
                    'sktlt' => true,
                    'siaos' => true,
                    'ambulans' => true,
                    'keterangan' => true,
                ],
            ],
        ],
    ];

    protected $fillable = [
        'registration_no',
        'kategori',
        'wilker',
        'tanggal',
        'nama_kapal',
        'nama',
        'tanggal_lahir',
        'usia',
        'jenis_kelamin',
        'alamat',
        'jenis_pasien',
        'penumpang_rute',
        'maskapai',
        'sinkarkes_url',
        'sinkarkes_dokumen',
        'td',
        'nadi',
        'rr',
        'spo2',
        'suhu',
        'keluhan',
        'diagnosis',
        'icd_10',
        'pemeriksaan_fisik',
        'faktor_resiko',
        'terapi',
        'edukasi',
        'vaksin_yf',
        'vaksin_mm',
        'jenis_vaksin',
        'rujuk',
        'sks',
        'sklt',
        'sktlt',
        'siaos',
        'ambulans',
        'keterangan',
        'dokter',
        'perawat',
        'latitude',
        'longitude',
        'lokasi_geotag',
        'foto_dokumentasi',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'tanggal_lahir' => 'date:Y-m-d',
        'pemeriksaan_fisik' => 'array',
        'faktor_resiko' => 'array',
        'edukasi' => 'boolean',
        'vaksin_yf' => 'boolean',
        'vaksin_mm' => 'boolean',
        'sks' => 'boolean',
        'sklt' => 'boolean',
        'sktlt' => 'boolean',
        'siaos' => 'boolean',
        'ambulans' => 'boolean',
        'latitude' => 'float',
        'longitude' => 'float',
        'sinkarkes_dokumen' => 'array',
        'foto_dokumentasi' => 'array',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'kategori',
                'wilker',
                'tanggal',
                'nama',
                'diagnosis',
                'sks',
                'sklt',
                'sktlt',
                'siaos',
                'ambulans',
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

    public static function getCategoryConfig(string $kategori): array
    {
        if (! isset(self::CATEGORY_CONFIGS[$kategori])) {
            throw new \InvalidArgumentException("Kategori Kesehatan Orang tidak dikenal: {$kategori}");
        }

        return self::CATEGORY_CONFIGS[$kategori];
    }

    public static function slugToKategori(string $slug): ?string
    {
        foreach (self::CATEGORY_CONFIGS as $key => $cfg) {
            if ($cfg['slug'] === $slug || $key === $slug) {
                return $key;
            }
        }

        return null;
    }

    public static function generateRegistrationNo(string $kategori): string
    {
        $cfg = self::getCategoryConfig($kategori);
        $prefix = $cfg['prefix'].'-'.now()->format('Ymd').'-';

        do {
            $candidate = $prefix.strtoupper(Str::random(5));
        } while (self::withTrashed()->where('registration_no', $candidate)->exists());

        return $candidate;
    }

    /**
     * Normalize incoming risk factor flags to an associative array matching allowed category keys.
     */
    public static function normalizeFaktorResiko(string $kategori, mixed $raw): array
    {
        $allowed = self::getCategoryConfig($kategori)['fields']['risk_factors'] ?? [];
        $input = is_array($raw) ? $raw : [];
        $normalized = [];

        foreach ($allowed as $key) {
            $normalized[$key] = self::toBool($input[$key] ?? false);
        }

        return $normalized;
    }

    /**
     * Compute human-readable Indonesian age label from birth date.
     */
    public static function computeUsiaFromBirthDate(?string $birthDate, ?string $referenceDate = null): ?string
    {
        if (! $birthDate) {
            return null;
        }
        try {
            $dob = Carbon::parse($birthDate);
            $ref = $referenceDate ? Carbon::parse($referenceDate) : now();
            if ($dob->greaterThan($ref)) {
                return null;
            }
            $years = (int) $dob->diffInYears($ref);
            if ($years >= 1) {
                return "{$years} Tahun";
            }
            $months = (int) $dob->diffInMonths($ref);
            if ($months >= 1) {
                return "{$months} Bulan";
            }
            $days = max(0, (int) $dob->diffInDays($ref));

            return "{$days} Hari";
        } catch (\Throwable) {
            return null;
        }
    }

    public static function toBool(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }
        if (is_numeric($value)) {
            return (int) $value === 1;
        }
        $str = strtolower(trim((string) $value));

        return in_array($str, ['1', 'true', 'ya', 'yes', 'v', '✓', 'x', 'on'], true);
    }

    /**
     * Normalize gender text to Pria / Wanita when recognizable.
     */
    public static function normalizeGender(?string $value): ?string
    {
        $clean = strtoupper(trim((string) $value));
        if ($clean === '') {
            return null;
        }
        if (in_array($clean, ['L', 'LK', 'LAKI-LAKI', 'LAKI LAKI', 'PRIA', 'M', 'MALE'], true)) {
            return 'Pria';
        }
        if (in_array($clean, ['P', 'PR', 'PEREMPUAN', 'WANITA', 'F', 'FEMALE'], true)) {
            return 'Wanita';
        }

        return trim((string) $value);
    }

    public function scopeSearch(Builder $query, string $term): Builder
    {
        $like = '%'.$term.'%';

        return $query->where(function (Builder $q) use ($like) {
            $q->where('registration_no', 'like', $like)
                ->orWhere('nama', 'like', $like)
                ->orWhere('nama_kapal', 'like', $like)
                ->orWhere('wilker', 'like', $like)
                ->orWhere('penumpang_rute', 'like', $like)
                ->orWhere('maskapai', 'like', $like)
                ->orWhere('keluhan', 'like', $like)
                ->orWhere('diagnosis', 'like', $like)
                ->orWhere('icd_10', 'like', $like)
                ->orWhere('dokter', 'like', $like)
                ->orWhere('perawat', 'like', $like);
        });
    }
}

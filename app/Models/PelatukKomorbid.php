<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PelatukKomorbid extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'pelatuk_komorbids';

    public const SOURCE_INTERNAL = 'internal';
    public const SOURCE_PUBLIC = 'public';
    public const SOURCE_IMPORT = 'import';

    public const STATUS_LAIK = 'LAIK VAKSIN';
    public const STATUS_TUNDA = 'TUNDA VAKSIN';
    public const STATUS_TIDAK_LAIK = 'TIDAK LAIK VAKSIN';
    public const STATUS_MENUNGGU = 'MENUNGGU VERIFIKASI';

    public const STATUS_VAKSIN_OPTIONS = [
        self::STATUS_LAIK,
        self::STATUS_TUNDA,
        self::STATUS_TIDAK_LAIK,
        self::STATUS_MENUNGGU,
    ];

    public const KOMORBID_FLAGS = [
        'suhu_gt_37_5' => 'Suhu > 37,5°C',
        'asma' => 'Asma',
        'ht' => 'Hipertensi (HT)',
        'dm' => 'Diabetes Melitus (DM)',
        'jantung' => 'Penyakit Jantung',
        'autoimun' => 'Autoimun',
        'ginjal' => 'Penyakit Ginjal',
        'tb' => 'Tuberkulosis (TB)',
    ];

    public const JENIS_VAKSIN_SUGGESTIONS = [
        'MENINGITIS',
        'IPV',
        'INFLUENZA',
        'YELLOW FEVER',
        'HEPATITIS A',
        'HEPATITIS B',
        'TIFOID',
        'MMR',
        'VARISELA',
        'PNEUMOKOKUS',
    ];

    public const TUJUAN_NEGARA_SUGGESTIONS = [
        'ARAB SAUDI',
        'NON ARAB SAUDI',
    ];

    public const PEMBERIAN_OBAT_SUGGESTIONS = [
        'AMLODIPIN 5 MG',
        'AMLODIPIN 10 MG',
        'CAPTOPRIL 12,5 MG',
        'CAPTOPRIL 25 MG',
        'AMLODIPIN 10 MG, CAPTOPRIL 25 MG',
        'AMLODIPIN 5 MG, CAPTOPRIL 25 MG',
        'CANDESARTAN 8 MG',
        'CANDESARTAN 16 MG',
        'VIT D3 5000 IU',
    ];

    public const WILKER_CLINIC_MAP = [
        [
            'wilker' => 'Balai Kekarantinaan Kesehatan Kelas I Bandung (Induk)',
            'short' => 'Induk BKK Bandung',
            'clinic' => 'POLIKLINIK INDUK (BKK BANDUNG)',
            'sheet' => 'BALAI KARKES BANDUNG',
        ],
        [
            'wilker' => 'POS Bandara Husen Sastranegara',
            'short' => 'POS Bandara Husen',
            'clinic' => 'BANDARA HUSEIN SASTRANEGARA',
            'sheet' => 'BANDARA HUSEINSASTRANEGARA',
        ],
        [
            'wilker' => 'Wilayah Kerja Cirebon',
            'short' => 'Wilker Cirebon',
            'clinic' => 'POLIKLINIK PELABUHAN CIREBON',
            'sheet' => 'WILKER CIREBON',
        ],
        [
            'wilker' => 'Wilayah Kerja Indramayu',
            'short' => 'Wilker Indramayu',
            'clinic' => 'POLIKLINIK PELABUHAN INDRAMAYU',
            'sheet' => 'WILKER INDRAMAYU',
        ],
        [
            'wilker' => 'Wilayah Kerja Kertajati',
            'short' => 'Wilker Kertajati',
            'clinic' => 'POLIKLINIK WILKER KERTAJATI',
            'sheet' => 'WILKER KERTAJATI',
        ],
        [
            'wilker' => 'Wilayah Kerja Patimban',
            'short' => 'Wilker Patimban',
            'clinic' => 'POLIKLINIK PELABUHAN PATIMBAN',
            'sheet' => 'WILKER PATIMBAN',
        ],
        [
            'wilker' => 'Wilayah Kerja Pelabuharatu',
            'short' => 'Wilker Pelabuharatu',
            'clinic' => 'POLIKLINIK PELABUHAN PELABUHAN RATU',
            'sheet' => 'WILKER PELABUHAN RATU',
        ],
    ];

    protected $fillable = [
        'registration_no',
        'source',
        'wilker',
        'tanggal',
        'bulan',
        'nama',
        'nama_petugas_pendaftar',
        'jenis_kelamin',
        'tanggal_lahir',
        'umur',
        'satuan_umur',
        'jenis_vaksin',
        'tujuan_negara',
        'suhu_gt_37_5',
        'asma',
        'ht',
        'dm',
        'jantung',
        'autoimun',
        'ginjal',
        'tb',
        'riwayat_penyakit_lainnya',
        'terapi_obat_dikonsumsi',
        'sistol',
        'diastol',
        'heart_rate',
        'rr',
        'spo2',
        'gds',
        'pemeriksaan_lainnya',
        'edukasi',
        'pemberian_obat',
        'keterangan_lainnya',
        'rujukan',
        'status_vaksin',
        'dokter_penanggung_jawab',
        'catatan_verifikasi',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
        'tanggal_lahir' => 'date:Y-m-d',
        'umur' => 'float',
        'suhu_gt_37_5' => 'boolean',
        'asma' => 'boolean',
        'ht' => 'boolean',
        'dm' => 'boolean',
        'jantung' => 'boolean',
        'autoimun' => 'boolean',
        'ginjal' => 'boolean',
        'tb' => 'boolean',
        'edukasi' => 'boolean',
        'rujukan' => 'boolean',
        'sistol' => 'integer',
        'diastol' => 'integer',
        'heart_rate' => 'integer',
        'rr' => 'integer',
        'spo2' => 'integer',
    ];

    protected $appends = [
        'komorbid_list',
        'umur_label',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'source',
                'wilker',
                'tanggal',
                'nama',
                'jenis_vaksin',
                'tujuan_negara',
                'status_vaksin',
                'rujukan',
                'dokter_penanggung_jawab',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('pelatuk-komorbid');
    }

    public function getKomorbidListAttribute(): array
    {
        $list = [];
        foreach (self::KOMORBID_FLAGS as $key => $label) {
            if ($this->{$key}) {
                $list[] = $label;
            }
        }

        return $list;
    }

    public function getUmurLabelAttribute(): ?string
    {
        if ($this->umur === null) {
            return null;
        }

        $num = fmod((float) $this->umur, 1.0) === 0.0
            ? (string) (int) $this->umur
            : rtrim(rtrim(number_format((float) $this->umur, 1, '.', ''), '0'), '.');

        return trim($num.' '.($this->satuan_umur ?: 'Tahun'));
    }

    public static function generateRegistrationNo(?string $tanggal = null): string
    {
        $datePart = $tanggal ? Carbon::parse($tanggal)->format('Ymd') : now()->format('Ymd');
        $prefix = "KO-KMB-{$datePart}-";

        return DB::transaction(function () use ($prefix) {
            $last = self::withTrashed()
                ->where('registration_no', 'like', $prefix.'%')
                ->orderByDesc('registration_no')
                ->value('registration_no');

            $nextSeq = 1;
            if ($last && preg_match('/-(\d+)$/', $last, $m)) {
                $nextSeq = ((int) $m[1]) + 1;
            }

            return $prefix.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        });
    }

    public function scopeSearch(Builder $query, string $search): Builder
    {
        $term = '%'.trim($search).'%';

        return $query->where(function (Builder $q) use ($term) {
            $q->where('registration_no', 'like', $term)
                ->orWhere('nama', 'like', $term)
                ->orWhere('wilker', 'like', $term)
                ->orWhere('jenis_vaksin', 'like', $term)
                ->orWhere('tujuan_negara', 'like', $term)
                ->orWhere('riwayat_penyakit_lainnya', 'like', $term)
                ->orWhere('dokter_penanggung_jawab', 'like', $term);
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

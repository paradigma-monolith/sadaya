<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class SkriningTerintegrasi extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'skrining_terintegrasis';

    public const KESIMPULAN_FIT = 'FIT';
    public const KESIMPULAN_FIT_WITH_NOTE = 'FIT WITH NOTE';
    public const KESIMPULAN_UNFIT = 'UNFIT';

    public const KESIMPULAN_OPTIONS = [
        self::KESIMPULAN_FIT,
        self::KESIMPULAN_FIT_WITH_NOTE,
        self::KESIMPULAN_UNFIT,
    ];

    public const PENJAMAH_MAKANAN_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah anda mencuci tangan dengan sabun sebelum mengolah makanan ?'],
        ['key' => 'q2', 'no' => 2, 'text' => 'Apakah sesudah keluar dari kamar mandi/WC anda mencuci tangan menggunakan sabun ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah saat mengelola makanan menggunakan alat bantu sarung tangan, penjepit makanan ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Apakah saat bekerja anda menggunakan celemek ?'],
        ['key' => 'q5', 'no' => 5, 'text' => 'Apakah saat bekerja anda menggunakan tutup kepala ?'],
        ['key' => 'q6', 'no' => 6, 'text' => 'Apakah saat bekerja anda memakai sepatu dapur ?'],
        ['key' => 'q7', 'no' => 7, 'text' => 'Apakah saat bekerja anda sambil merokok ?'],
        ['key' => 'q8', 'no' => 8, 'text' => 'Apakah saat bekerja anda menggunakan perhiasan (cincin,gelang) ?'],
        ['key' => 'q9', 'no' => 9, 'text' => 'Apakah saat bekerja anda menggunakan pakaian yang bersih ?'],
        ['key' => 'q10', 'no' => 10, 'text' => 'Apakah anda memiliki sertifikat kesehatan ?'],
    ];

    public const PTM_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah anda Merokok aktif < 1 tahun terakhir', 'has_smoking_detail' => true],
        ['key' => 'q2', 'no' => 2, 'text' => 'Apakah anda perokok pasif ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah anda pernah merokok sebelumnya ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Sudah berapa lama anda berhenti merokok ?', 'ket_placeholder' => 'Berapa lama (Thn)'],
        ['key' => 'q5', 'no' => 5, 'text' => 'Apakah anda melakukan olahraga lebih dari 150 menit/minggu ?'],
        ['key' => 'q6', 'no' => 6, 'text' => 'Apakah anda melakukan aktivitas fisik berat di tempat kerja >20kg ?'],
        ['key' => 'q7', 'no' => 7, 'text' => 'Apakah anda setiap hari konsumsi sayur dan buah ?'],
        ['key' => 'q8', 'no' => 8, 'text' => 'Apakah tidur anda kurang dari 7 jam/hari ?'],
        ['key' => 'q9', 'no' => 9, 'text' => 'Apakah anda Konsumsi alkohol (pernah, rutin) ?'],
    ];

    public const TB_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah anda pernah batuk berdahak > 2 minggu ?'],
        ['key' => 'q2', 'no' => 2, 'text' => 'Apakah anda pernah batuk darah ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah anda pernah berkeringat malam tanpa aktivitas ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Apakah anda pernah mengalami penurunan BB tanpa penyebab yang jelas ?'],
        ['key' => 'q5', 'no' => 5, 'text' => 'Apakah anda pernah sesak nafas dan nyeri dada ?'],
        ['key' => 'q6', 'no' => 6, 'text' => 'Apakah anda pernah minum Obat Anti Tuberkulosis sebelumnya ?'],
        ['key' => 'q7', 'no' => 7, 'text' => 'Apakah keluarga / rekan kerja yang pernah sakit TB atau pengobatan paru lama ?'],
    ];

    public const HIV_UTAMA_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah sudah pernah meminum obat HIV (ARV) ?'],
        ['key' => 'q2', 'no' => 2, 'text' => 'Apakah pernah berganti-ganti pasangan dalam 2 tahun terakhir ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah pernah hubungan seks anal (dubur) ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Apakah pernah menggunakan peralatan suntik (narkoba) ?'],
        ['key' => 'q5', 'no' => 5, 'text' => 'Apakah pernah melakukan hubungan sesama jenis ?'],
    ];

    public const HIV_LANJUTAN_QUESTIONS = [
        ['key' => 'l1', 'no' => 1, 'text' => 'Apakah terdapat sariawan lebih dari 1 titik ?'],
        ['key' => 'l2', 'no' => 2, 'text' => 'Apakah terdapat ruam / lenting / lepuh di badan ?'],
        ['key' => 'l3', 'no' => 3, 'text' => 'Apakah pernah merasa nyeri saat buang air kencing ?'],
        ['key' => 'l4', 'no' => 4, 'text' => 'Apakah pernah keputihan berbau dan banyak ?'],
        ['key' => 'l5', 'no' => 5, 'text' => 'Apakah pernah keluar cairan nanah dari penis ?'],
        ['key' => 'l6', 'no' => 6, 'text' => 'Apakah pernah diare tak kunjung sembuh ?'],
    ];

    public const JIWA_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah pernah merasa tidak bersemangat dalam sehari hari ?'],
        ['key' => 'q2', 'no' => 2, 'text' => 'Apakah pernah merasa gugup, cemas, atau gelisah ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah pernah merasa murung, tertekan, atau putus asa ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Apakah pernah merasa tidak mampu mengendalikan rasa khawatir ?'],
    ];

    public const HATI_QUESTIONS = [
        ['key' => 'q1', 'no' => 1, 'text' => 'Apakah pernah melakukan tes hepatitis B ?'],
        ['key' => 'q2', 'no' => 2, 'text' => 'Keluarga/rekan kerja yang pernah menderita hepatitis B ?'],
        ['key' => 'q3', 'no' => 3, 'text' => 'Apakah pernah menerima transfusi darah ?'],
        ['key' => 'q4', 'no' => 4, 'text' => 'Apakah pernah menjalani pencucian darah (Hemodialisa) ?'],
        ['key' => 'q5', 'no' => 5, 'text' => 'Apakah pernah mendapatkan pengobatan hepatitis C dan tidak sembuh ?'],
        ['key' => 'q6', 'no' => 6, 'text' => 'Apakah pernah di diagnosa kolesterol ?'],
    ];

    public const PERSONAL_HYGIENE_FIELDS = [
        ['key' => 'kulit_kepala_rambut', 'label' => 'Kulit Kepala dan Rambut (kutu, ketombe)', 'default_normal' => 'Bersih / Tidak ada kutu & ketombe'],
        ['key' => 'mulut', 'label' => 'Mulut (bau mulut, sariawan)', 'default_normal' => 'Bersih / Tidak ada sariawan'],
        ['key' => 'gigi', 'label' => 'Gigi (Karang)', 'default_normal' => 'Bersih / Tidak ada karang gigi'],
        ['key' => 'kuku_tangan', 'label' => 'Kuku tangan (kotoran, jamur, panjang)', 'default_normal' => 'Pendek & bersih'],
        ['key' => 'kulit', 'label' => 'Kulit (Panu, Kudis, Kadas, Kutu air)', 'default_normal' => 'Bersih / Tidak ada kelainan'],
    ];

    public const PEMERIKSAAN_FISIK_DETAIL_FIELDS = [
        ['key' => 'kelenjar_getah_bening', 'label' => 'Kelenjar getah bening', 'default_normal' => 'Tidak ada pembesaran'],
        ['key' => 'dada', 'label' => 'Dada (retraksi, suara nafas)', 'default_normal' => 'Simetris, vesikuler normal, tidak ada retraksi'],
        ['key' => 'perut', 'label' => 'Perut (pembesaran organ, bising usus)', 'default_normal' => 'Supel, bising usus normal, tidak ada organomegali'],
        ['key' => 'genital', 'label' => 'Genital (keputihan, kutil kelamin, abnormal discharge)', 'default_normal' => 'Tidak ada kelainan / Tidak diperiksa'],
        ['key' => 'ekstremitas', 'label' => 'Ekstremitas (luka)', 'default_normal' => 'Tidak ada luka / Edema (-)'],
    ];

    protected $fillable = [
        'registration_no',
        'wilker',
        'tempat',
        'tanggal_periksa',
        'no_ktp',
        'nama_lengkap',
        'tanggal_lahir',
        'usia',
        'jenis_kelamin',
        'pekerjaan',
        'is_penjamah_makanan',
        'pendidikan',
        'alamat',
        'status_pernikahan',
        'no_telepon',
        'riwayat_kesehatan_sekarang',
        'riwayat_kesehatan_dahulu',
        'riwayat_penyakit_keluarga',
        'obat_rutin',
        'penjamah_makanan',
        'faktor_risiko_ptm',
        'skrining_tb',
        'skrining_hiv',
        'skrining_jiwa',
        'faktor_resiko_hati',
        'tekanan_darah',
        'suhu',
        'tinggi_badan',
        'berat_badan',
        'lingkar_perut',
        'gula_darah',
        'asam_urat',
        'kolesterol',
        'rapid_hiv',
        'personal_hygiene',
        'pemeriksaan_fisik_detail',
        'icd_10',
        'diagnosa_medis',
        'kesimpulan',
        'rujukan_status',
        'rujukan_keterangan',
        'resep_obat',
        'dokter_pemeriksa',
        'ttd_dokter',
        'ttd_yang_diperiksa',
        'latitude',
        'longitude',
        'lokasi_geotag',
        'foto_dokumentasi',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_periksa' => 'date:Y-m-d',
        'tanggal_lahir' => 'date:Y-m-d',
        'is_penjamah_makanan' => 'boolean',
        'penjamah_makanan' => 'array',
        'faktor_risiko_ptm' => 'array',
        'skrining_tb' => 'array',
        'skrining_hiv' => 'array',
        'skrining_jiwa' => 'array',
        'faktor_resiko_hati' => 'array',
        'personal_hygiene' => 'array',
        'pemeriksaan_fisik_detail' => 'array',
        'resep_obat' => 'array',
        'foto_dokumentasi' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'wilker',
                'tempat',
                'tanggal_periksa',
                'nama_lengkap',
                'no_ktp',
                'kesimpulan',
                'icd_10',
                'diagnosa_medis',
                'dokter_pemeriksa',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('skrining-terintegrasi');
    }

    public static function formSchema(): array
    {
        return [
            'penjamah_makanan' => self::PENJAMAH_MAKANAN_QUESTIONS,
            'faktor_risiko_ptm' => self::PTM_QUESTIONS,
            'skrining_tb' => self::TB_QUESTIONS,
            'skrining_hiv_utama' => self::HIV_UTAMA_QUESTIONS,
            'skrining_hiv_lanjutan' => self::HIV_LANJUTAN_QUESTIONS,
            'skrining_jiwa' => self::JIWA_QUESTIONS,
            'faktor_resiko_hati' => self::HATI_QUESTIONS,
            'personal_hygiene' => self::PERSONAL_HYGIENE_FIELDS,
            'pemeriksaan_fisik_detail' => self::PEMERIKSAAN_FISIK_DETAIL_FIELDS,
            'kesimpulan_options' => self::KESIMPULAN_OPTIONS,
        ];
    }

    public static function generateRegistrationNo(?string $tanggal = null): string
    {
        $datePart = $tanggal ? Carbon::parse($tanggal)->format('Ymd') : now()->format('Ymd');
        $prefix = "KO-SKR-{$datePart}-";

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

    public static function computeAgeLabel(?string $birthDate, ?string $refDate = null): ?string
    {
        if (! $birthDate) {
            return null;
        }
        try {
            $dob = Carbon::parse($birthDate)->startOfDay();
            $ref = $refDate ? Carbon::parse($refDate)->startOfDay() : now()->startOfDay();
            if ($dob->gt($ref)) {
                return null;
            }
            $diff = $dob->diff($ref);
            if ($diff->y >= 1) {
                return $diff->y.' Tahun';
            }
            if ($diff->m >= 1) {
                return $diff->m.' Bulan';
            }

            return max(0, $diff->d).' Hari';
        } catch (\Throwable) {
            return null;
        }
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

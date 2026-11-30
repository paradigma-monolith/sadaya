<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class ShipBoardingInspection extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $table = 'ship_boarding_inspections';

    public const FORM_TYPES = [
        'dokumen_kesehatan' => 'Supervisi Dokumen Kesehatan Kapal',
        'hygiene_sanitasi' => 'Pengamatan Hygiene Sanitasi Kapal',
        'obat_p3k' => 'Pemeriksaan Obat P3K & Kesehatan ABK',
        'kutu_busuk' => 'Survey Visual Kutu Busuk (Bed Bug)',
        'izin_jenazah' => 'Checklist Persyaratan Izin Angkut Jenazah',
    ];

    public const FORM_PREFIXES = [
        'dokumen_kesehatan' => 'TKP-DOK',
        'hygiene_sanitasi' => 'TKP-HSK',
        'obat_p3k' => 'TKP-P3K',
        'kutu_busuk' => 'TKP-KTB',
        'izin_jenazah' => 'TKP-JNZ',
    ];

    public const JENAZAH_JENIS_MUATAN_LABELS = [
        'jenazah' => 'Jenazah',
        'abu_jenazah' => 'Abu Jenazah',
        'kerangka_jenazah' => 'Kerangka Jenazah',
    ];

    public const JENAZAH_DOCUMENT_ITEMS = [
        'surat_kematian_rs' => 'Surat Keterangan Penyebab Kematian Dari RS',
        'surat_formalin' => 'Surat Keterangan Pengawetan Jenazah Dengan Formalin',
        'surat_krematorium' => 'Surat Keterangan Dari Krematorium Untuk Abu Jenazah',
        'surat_pemindahan_kerangka' => 'Surat Keterangan Pemindahan Untuk Kerangka Jenazah',
        'surat_kepolisian' => 'Surat Keterangan Kepolisian',
    ];

    protected $fillable = [
        'ship_health_surveillance_id',
        'registration_no',
        'form_type',
        'nama_kapal',
        'bendera',
        'besar_kapal_grt',
        'tanda_pendaftaran_imo',
        'pemilik_kapal',
        'agen_kapal',
        'nama_kapten',
        'pelabuhan_asal',
        'pelabuhan_tujuan',
        'pelabuhan_pemeriksaan',
        'tanggal_tiba',
        'tanggal_tujuan',
        'tanggal_diperiksa',
        'jam_diperiksa',
        'abk_asing',
        'abk_ri',
        'penumpang_asing',
        'penumpang_ri',
        'payload',
        'hasil_ringkas',
        'kota_pemeriksaan',
        'nama_pemeriksa',
        'nip_pemeriksa',
        'ttd_pemeriksa',
        'ttd_nahkoda',
        'latitude',
        'longitude',
        'lokasi_geotag',
        'foto_dokumentasi',
        'created_by',
    ];

    protected $casts = [
        'besar_kapal_grt' => 'integer',
        'abk_asing' => 'integer',
        'abk_ri' => 'integer',
        'penumpang_asing' => 'integer',
        'penumpang_ri' => 'integer',
        'tanggal_tiba' => 'date:Y-m-d',
        'tanggal_tujuan' => 'date:Y-m-d',
        'tanggal_diperiksa' => 'date:Y-m-d',
        'payload' => 'array',
        'foto_dokumentasi' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'form_type',
                'nama_kapal',
                'pelabuhan_pemeriksaan',
                'tanggal_diperiksa',
                'hasil_ringkas',
                'nama_pemeriksa',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Pemeriksaan Kapal TANGKAP ({$this->registration_no}) {$eventName}");
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function (self $inspection) {
            if (empty($inspection->registration_no)) {
                $prefix = self::FORM_PREFIXES[$inspection->form_type] ?? 'TKP-INS';
                $dateCode = now()->format('Ymd');
                $randomCode = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $inspection->registration_no = "{$prefix}-{$dateCode}-{$randomCode}";
            }
        });
    }

    public function surveillance(): BelongsTo
    {
        return $this->belongsTo(ShipHealthSurveillance::class, 'ship_health_surveillance_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getFormTypeLabelAttribute(): string
    {
        return self::FORM_TYPES[$this->form_type] ?? $this->form_type;
    }

    public function scopeSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('registration_no', 'like', "%{$search}%")
                ->orWhere('nama_kapal', 'like', "%{$search}%")
                ->orWhere('nama_kapten', 'like', "%{$search}%")
                ->orWhere('tanda_pendaftaran_imo', 'like', "%{$search}%")
                ->orWhere('pelabuhan_asal', 'like', "%{$search}%")
                ->orWhere('pelabuhan_pemeriksaan', 'like', "%{$search}%")
                ->orWhere('nama_pemeriksa', 'like', "%{$search}%");
        });
    }

    public function scopeFilterFormType($query, ?string $formType)
    {
        if (! empty($formType) && array_key_exists($formType, self::FORM_TYPES)) {
            return $query->where('form_type', $formType);
        }

        return $query;
    }

    public function scopeFilterPelabuhan($query, ?string $pelabuhan)
    {
        if (! empty($pelabuhan)) {
            return $query->where('pelabuhan_pemeriksaan', 'like', "%{$pelabuhan}%");
        }

        return $query;
    }
}

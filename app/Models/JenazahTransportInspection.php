<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class JenazahTransportInspection extends Model
{
    use HasFactory, SoftDeletes, LogsActivity;

    protected $table = 'jenazah_transport_inspections';

    public const JENIS_MUATAN_LABELS = [
        'jenazah' => 'Jenazah',
        'abu_jenazah' => 'Abu Jenazah',
        'kerangka_jenazah' => 'Kerangka Jenazah',
    ];

    public const DOCUMENT_ITEMS = [
        'surat_kematian_rs' => 'Surat Keterangan Penyebab Kematian Dari RS',
        'surat_formalin' => 'Surat Keterangan Pengawetan Jenazah Dengan Formalin',
        'surat_krematorium' => 'Surat Keterangan Dari Krematorium Untuk Abu Jenazah',
        'surat_pemindahan_kerangka' => 'Surat Keterangan Pemindahan Untuk Kerangka Jenazah',
        'surat_kepolisian' => 'Surat Keterangan Kepolisian',
    ];

    protected $fillable = [
        'registration_no',
        'jenis_muatan',
        'wilker',
        'nama',
        'nik',
        'tanggal_lahir',
        'jenis_kelamin',
        'sebab_kematian',
        'sebab_kematian_keterangan',
        'kebangsaan',
        'alamat_terakhir',
        'tempat_meninggal',
        'berangkat_dari',
        'tujuan_ke',
        'kelengkapan_dokumen',
        'pemetian_memenuhi_syarat',
        'kota_pemeriksaan',
        'tanggal_pemeriksaan',
        'petugas_pemeriksa_nama',
        'petugas_pemeriksa_nip',
        'petugas_pemeriksa_ttd',
        'latitude',
        'longitude',
        'lokasi_geotag',
        'foto_dokumentasi',
        'status',
        'catatan_rekomendasi',
        'verified_by',
        'verified_at',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date:Y-m-d',
        'tanggal_pemeriksaan' => 'date:Y-m-d',
        'kelengkapan_dokumen' => 'array',
        'foto_dokumentasi' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'verified_at' => 'datetime',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'jenis_muatan',
                'nama',
                'nik',
                'sebab_kematian',
                'berangkat_dari',
                'tujuan_ke',
                'pemetian_memenuhi_syarat',
                'tanggal_pemeriksaan',
                'petugas_pemeriksa_nama',
                'status',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->setDescriptionForEvent(fn (string $eventName) => "Izin Angkut Jenazah ({$this->registration_no}) {$eventName}");
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($inspection) {
            if (empty($inspection->registration_no)) {
                $dateCode = now()->format('Ymd');
                $randomCode = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
                $inspection->registration_no = "BKK-JNZ-{$dateCode}-{$randomCode}";
            }
        });
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function getJenisMuatanLabelAttribute(): string
    {
        return self::JENIS_MUATAN_LABELS[$this->jenis_muatan] ?? 'Jenazah';
    }

    public function scopeSearch($query, ?string $search)
    {
        if (empty($search)) {
            return $query;
        }

        return $query->where(function ($q) use ($search) {
            $q->where('registration_no', 'like', "%{$search}%")
                ->orWhere('nama', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('berangkat_dari', 'like', "%{$search}%")
                ->orWhere('tujuan_ke', 'like', "%{$search}%")
                ->orWhere('petugas_pemeriksa_nama', 'like', "%{$search}%");
        });
    }

    public function scopeFilterPemetian($query, ?string $pemetian)
    {
        if (!empty($pemetian) && in_array($pemetian, ['ya', 'tidak'], true)) {
            return $query->where('pemetian_memenuhi_syarat', $pemetian);
        }

        return $query;
    }

    public function scopeFilterJenisMuatan($query, ?string $jenis)
    {
        if (!empty($jenis) && array_key_exists($jenis, self::JENIS_MUATAN_LABELS)) {
            return $query->where('jenis_muatan', $jenis);
        }

        return $query;
    }

    public function scopeFilterStatus($query, ?string $status)
    {
        if (!empty($status) && in_array($status, ['submitted', 'verified', 'approved', 'rejected'], true)) {
            return $query->where('status', $status);
        }

        return $query;
    }
}

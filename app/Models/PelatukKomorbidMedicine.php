<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PelatukKomorbidMedicine extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pelatuk_komorbid_medicines';

    public const KATEGORI_OPTIONS = [
        'Antihipertensi',
        'Kombinasi Antihipertensi',
        'Vitamin / Suplemen',
        'Antihistamin / Alergi',
        'Analgesik / Antipiretik',
        'Antidiabetes',
        'Bronkodilator / Asma',
        'Kardiovaskular',
        'Penatalaksanaan Umum',
    ];

    public const DEFAULT_MEDICINES = [
        ['nama' => 'AMLODIPIN 10 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 10],
        ['nama' => 'AMLODIPIN 5 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 20],
        ['nama' => 'CAPTOPRIL 25 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 30],
        ['nama' => 'CAPTOPRIL 12,5 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 40],
        ['nama' => 'AMLODIPIN 10 MG, CAPTOPRIL 25 MG', 'kategori' => 'Kombinasi Antihipertensi', 'sort_order' => 50],
        ['nama' => 'AMLODIPIN 5 MG, CAPTOPRIL 25 MG', 'kategori' => 'Kombinasi Antihipertensi', 'sort_order' => 60],
        ['nama' => 'AMLODIPIN 5 MG, CAPTOPRIL 12,5 MG', 'kategori' => 'Kombinasi Antihipertensi', 'sort_order' => 70],
        ['nama' => 'CANDESARTAN 8 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 80],
        ['nama' => 'CANDESARTAN 16 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 90],
        ['nama' => 'VALSARTAN 80 MG', 'kategori' => 'Antihipertensi', 'sort_order' => 100],
        ['nama' => 'BISOPROLOL 2,5 MG', 'kategori' => 'Kardiovaskular', 'sort_order' => 110],
        ['nama' => 'VIT D3 5000 IU', 'kategori' => 'Vitamin / Suplemen', 'sort_order' => 120],
        ['nama' => 'CETIRIZINE 10 MG', 'kategori' => 'Antihistamin / Alergi', 'sort_order' => 130],
        ['nama' => 'PARACETAMOL 500 MG', 'kategori' => 'Analgesik / Antipiretik', 'sort_order' => 140],
        ['nama' => 'METFORMIN 500 MG', 'kategori' => 'Antidiabetes', 'sort_order' => 150],
        ['nama' => 'GLIMEPIRID 2 MG', 'kategori' => 'Antidiabetes', 'sort_order' => 160],
        ['nama' => 'SALBUTAMOL 2 MG', 'kategori' => 'Bronkodilator / Asma', 'sort_order' => 170],
        ['nama' => 'ISTIRAHAT 30 - 60 MENIT & OBSERVASI TENSI ULANG', 'kategori' => 'Penatalaksanaan Umum', 'sort_order' => 180],
    ];

    protected $fillable = [
        'nama',
        'kategori',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(['nama', 'kategori', 'is_active', 'sort_order'])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('pelatuk-komorbid-medicine');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('nama');
    }
}

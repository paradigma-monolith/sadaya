<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PelatukRujukan extends Model
{
    use HasFactory, LogsActivity, SoftDeletes;

    protected $table = 'pelatuk_rujukans';

    public const JENIS_RUJUKAN = 'rujukan';
    public const JENIS_PENOLAKAN = 'penolakan';

    public const DEFAULT_KODE_FASKES = '32731200001';

    public const HUBUNGAN_OPTIONS = [
        'diri saya sendiri',
        'suami',
        'istri',
        'anak',
        'wali',
    ];

    protected $fillable = [
        'registration_no',
        'jenis_formulir',
        'kesehatan_orang_record_id',
        'wilker',
        'kode_faskes',
        'nomor_surat',
        'tempat_surat',
        'tanggal_surat',
        'faskes_tujuan',
        'nama_pasien',
        'nik',
        'tanggal_lahir',
        'usia',
        'jenis_kelamin',
        'pekerjaan',
        'alamat',
        'no_hp',
        'hasil_pemeriksaan',
        'permintaan_bantuan',
        'icd_10',
        'diagnosa_kerja',
        'terapi_diberikan',
        'hubungan_pernyataan',
        'nama_penandatangan',
        'ttd_pembuat_pernyataan',
        'dokter_pemeriksa',
        'nip_dokter',
        'ttd_dokter',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'tanggal_surat' => 'date:Y-m-d',
        'tanggal_lahir' => 'date:Y-m-d',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'registration_no',
                'jenis_formulir',
                'nomor_surat',
                'wilker',
                'nama_pasien',
                'faskes_tujuan',
                'diagnosa_kerja',
                'dokter_pemeriksa',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('pelatuk-rujukan');
    }

    public static function generateRegistrationNo(string $jenisFormulir, ?string $tanggal = null): string
    {
        $datePart = $tanggal ? Carbon::parse($tanggal)->format('Ymd') : now()->format('Ymd');
        $prefix = $jenisFormulir === self::JENIS_PENOLAKAN
            ? "KO-MRJ-{$datePart}-"
            : "KO-RJ-{$datePart}-";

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

    public function pelatukRecord(): BelongsTo
    {
        return $this->belongsTo(KesehatanOrangRecord::class, 'kesehatan_orang_record_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}

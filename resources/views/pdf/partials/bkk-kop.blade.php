@php
    $kopPath = null;
    foreach ([
        public_path('images/Kop_BKK_bandung.png'),
        public_path('dist/img/Kop_BKK_bandung.png'),
        public_path('storage/images/Kop_BKK_bandung.png'),
        storage_path('app/public/images/Kop_BKK_bandung.png'),
    ] as $kp) {
        if (file_exists($kp)) { $kopPath = $kp; break; }
    }
    $kopBase64 = ($kopPath && file_exists($kopPath))
        ? 'data:image/png;base64,' . base64_encode(file_get_contents($kopPath))
        : null;
@endphp
@if($kopBase64)
    <div style="width:100%; text-align:center; margin-bottom:8px;">
        <img src="{{ $kopBase64 }}" style="width:100%; height:auto; display:block; margin:0 auto;" alt="Kop BKK Kelas I Bandung">
    </div>
@else
    <div style="text-align:center; border-bottom:2px solid #0f172a; padding-bottom:6px; margin-bottom:8px;">
        <div style="font-size:11px; font-weight:bold;">KEMENTERIAN KESEHATAN REPUBLIK INDONESIA</div>
        <div style="font-size:13px; font-weight:bold;">BALAI KEKARANTINAAN KESEHATAN KELAS I BANDUNG</div>
    </div>
@endif
<div style="text-align:right; font-family:monospace; font-size:8.5px; color:#0369a1; font-weight:bold; margin-bottom:5px;">
    No. Reg: {{ $inspection->registration_no }}
    @if($inspection->surveillance)
        &bull; Ref MDH: {{ $inspection->surveillance->registration_no }}
    @endif
</div>

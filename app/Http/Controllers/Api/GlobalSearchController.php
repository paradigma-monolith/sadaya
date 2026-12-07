<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GlobalSearchController extends Controller
{
    /**
     * Perform global full-text search across models using Laravel Scout.
     */
    public function index(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json([
                'query' => $query,
                'results' => [
                    'users' => [],
                    'navigation' => [],
                ],
            ]);
        }

        // Scout full-text search on User model
        $users = User::search($query)
            ->take(5)
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'title' => $user->name,
                'subtitle' => $user->email,
                'category' => 'Pengguna',
                'url' => '/dashboard',
            ]);

        // Built-in navigation suggestions (mapped strictly to active Sadaya routes)
        $navItems = collect([
            ['title' => 'Dashboard Utama', 'subtitle' => 'Command Center BKK Kelas I Bandung & 6 Wilker', 'category' => 'Navigasi', 'url' => '/dashboard'],
            ['title' => 'TANGKAP — Pesawat', 'subtitle' => 'Pesawat, Kapal (SSCC/SSCEC), Alkes & Obat P3K', 'category' => 'Alat Angkut & Barang', 'url' => '/travel-consent'],
            ['title' => 'TANGKAP — Kapal', 'subtitle' => 'Assessment karantina kedatangan, 4 form boarding & zona merah', 'category' => 'Alat Angkut & Barang', 'url' => '/ship-surveillance'],
            ['title' => 'TANGKAP — Barang (Izin Angkut Jenazah)', 'subtitle' => 'Checklist dokumen persyaratan izin angkut jenazah, abu & kerangka', 'category' => 'Alat Angkut & Barang', 'url' => '/barang'],
            ['title' => 'Formulir Laporan SINKARKES', 'subtitle' => 'Input & ekspor laporan bulanan terpadu', 'category' => 'Alat Angkut & Barang', 'url' => '/sinkarkes'],
            ['title' => 'Sanitasi Lingkungan (TPP / SAB / HSBU)', 'subtitle' => 'Inspeksi tempat pengelolaan pangan, air & bangunan', 'category' => 'Kesehatan Lingkungan', 'url' => '/sanitasi-lingkungan'],
            ['title' => 'SIVERA (Vektor & Reservoar)', 'subtitle' => 'Surveilans jentik, lalat, kecoa, tikus & pinjal', 'category' => 'Kesehatan Lingkungan', 'url' => '/sivera'],
            ['title' => 'Survei Kepuasan Masyarakat (SKM)', 'subtitle' => 'Indeks kepuasan masyarakat U1-U9, mutu pelayanan, kritik & saran SUKMA', 'category' => 'Layanan Publik & ZI', 'url' => '/layanan-publik/skm'],
            ['title' => 'Survei IPAK & Kualitas Pelayanan', 'subtitle' => 'Indeks persepsi anti korupsi (P1-1..P1-5) & kualitas pelayanan (P2-1..P2-8)', 'category' => 'Layanan Publik & ZI', 'url' => '/layanan-publik/ipak'],
            ['title' => 'Pemeriksaan BERHIAS (Kebersihan & Kerapian Kantor)', 'subtitle' => 'Checklist 10 kriteria BERHIAS, target >= 90%, dokumentasi foto, PDF & tindak lanjut', 'category' => 'Alat Angkut & Barang', 'url' => '/layanan-publik/berhias'],
            ['title' => 'Audit Trail Logs', 'subtitle' => 'Riwayat audit trail aktivitas sistem', 'category' => 'Tata Kelola', 'url' => '/audit-logs'],
            ['title' => 'Pusat Import Database', 'subtitle' => 'Migrasi & sinkronisasi database Simply', 'category' => 'Tata Kelola', 'url' => '/database-import'],
            ['title' => 'Dokumentasi API', 'subtitle' => 'OpenAPI Scramble Explorer', 'category' => 'Developer', 'url' => '/docs/api'],
        ])->filter(function ($item) use ($query) {
            return str_contains(strtolower($item['title']), strtolower($query))
                || str_contains(strtolower($item['subtitle']), strtolower($query));
        })->values();

        return response()->json([
            'query' => $query,
            'results' => [
                'users' => $users,
                'navigation' => $navItems,
            ],
        ]);
    }
}

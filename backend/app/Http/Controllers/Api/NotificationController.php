<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BeritaAcara;
use App\Models\Certificate;
use App\Models\Payment;
use App\Models\Sample;
use App\Models\User;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * Angka notifikasi sidebar: jumlah item yang sedang menunggu aksi
     * sesuai role/permission user. Superadmin dapat mengirim `role` untuk
     * mengikuti role aktif di frontend.
     */
    public function sidebarCounts(Request $request)
    {
        $user = auth()->user();
        $role = $user->role;

        if ($user->role === 'superadmin' && $request->filled('role')) {
            $requested = (string) $request->query('role');
            if (in_array($requested, ['admin', 'penyelia', 'manager_teknis', 'analyst', 'user'], true)) {
                $role = $requested;
            }
        }

        $counts = [
            'berita_acara' => 0,
            'pembayaran' => 0,
            'hasil_pengujian' => 0,
            'diskon' => 0,
            'pengguna' => 0,
            'sertifikat' => 0,
        ];

        switch ($role) {
            case 'penyelia':
                $counts['berita_acara'] = BeritaAcara::where('status', 'admin_verified')
                    ->when(
                        !$user->hasPermission('berita_acara_riwayat_semua'),
                        fn ($q) => $q->whereHas('penyelias', fn ($p) => $p->where('users.id', $user->id))
                    )
                    ->count();
                break;

            case 'manager_teknis':
                $counts['berita_acara'] = BeritaAcara::where('status', 'rekap_ready')
                    ->when(
                        !$user->hasPermission('berita_acara_riwayat_semua'),
                        fn ($q) => $q->whereHas('managerTeknis', fn ($p) => $p->where('users.id', $user->id))
                    )
                    ->count();
                break;

            case 'analyst':
                $counts['berita_acara'] = BeritaAcara::where('status', 'penyelia_verified')
                    ->whereHas('analysts', fn ($p) => $p->where('users.id', $user->id))
                    ->count();
                $counts['hasil_pengujian'] = $counts['berita_acara'];
                break;

            case 'user':
                $counts['berita_acara'] = BeritaAcara::where('user_id', $user->id)
                    ->where('status', 'revision')
                    ->count();
                $counts['pembayaran'] = Payment::whereHas('beritaAcara', fn ($q) => $q->where('user_id', $user->id))
                    ->where('status', 'pending')
                    ->count();
                $counts['hasil_pengujian'] = Sample::whereHas('beritaAcara', fn ($q) => $q->where('user_id', $user->id))
                    ->where('status', 'ready')
                    ->count();
                $counts['sertifikat'] = Certificate::whereHas('beritaAcara', fn ($q) => $q->where('user_id', $user->id))
                    ->whereNull('downloaded_at')
                    ->count();
                break;

            default: // admin / superadmin
                $counts['berita_acara'] = BeritaAcara::whereIn('status', ['pending', 'admin_revisi', 'revision'])->count();
                $counts['hasil_pengujian'] = Sample::where('status', 'ready')->count();
                $counts['sertifikat'] = BeritaAcara::where('status', 'completed')
                    ->whereHas('payment', fn ($q) => $q->where('status', 'approved'))
                    ->whereDoesntHave('certificate')
                    ->count();
                break;
        }

        if ($user->hasPermission('payment_confirm') || $user->role === 'superadmin') {
            $counts['pembayaran'] = Payment::where('status', 'pending')
                ->whereNotNull('payment_proof')
                ->count();
        }

        if ($user->hasPermission('discount_verifikasi') || $user->role === 'superadmin') {
            $counts['diskon'] = Payment::where('discount_status', 'pending')->count();
        }

        if ($user->hasPermission('user_verify') || $user->role === 'superadmin') {
            $counts['pengguna'] = User::where('is_verified', false)->count();
        }

        return response()->json($counts);
    }
}

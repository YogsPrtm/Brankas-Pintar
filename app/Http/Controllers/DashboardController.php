<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;
use App\Models\Perangkat;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;

class DashboardController extends Controller
{
    private const ID_PERANGKAT_UTAMA = 1;
    private const ONLINE_THRESHOLD_SECONDS = 45;
    private const REFRESH_INTERVAL_SECONDS = 5;

    public function index(): Response
    {
        $perangkat = Perangkat::find(self::ID_PERANGKAT_UTAMA);
        $online = false;
        $riwayat = collect();

        if ($perangkat) {
            $online = $perangkat->last_seen
                && $perangkat->last_seen->gt(now()->subSeconds(self::ONLINE_THRESHOLD_SECONDS));

            $riwayat = LogAktivitas::where('id_perangkat', $perangkat->id_perangkat)
                ->latest()
                ->take(10)
                ->get();
        }

        return response()
            ->view('dashboard.index', compact('perangkat', 'online', 'riwayat'))
            ->header('Refresh', (string) self::REFRESH_INTERVAL_SECONDS);
    }

    public function resetAlarm(): RedirectResponse
    {
        $perangkat = Perangkat::find(self::ID_PERANGKAT_UTAMA);

        if (! $perangkat) {
            return redirect()
                ->route('dashboard.index')
                ->with('error', 'Perangkat tidak ditemukan.');
        }

        if ($perangkat->status_alarm === 'bahaya') {
            $perangkat->resetAlarm('Dashboard Web');
        }

        return redirect()
            ->route('dashboard.index')
            ->with('success', 'Perintah matikan alarm terkirim ke brankas.');
    }
}

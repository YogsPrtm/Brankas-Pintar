<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dashboard Brankas Pintar</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
<main class="container py-4" style="max-width: 960px;">

    <h1 class="fw-bold mb-4">Dashboard</h1>

    @if (! $perangkat)
        <div class="alert alert-warning">
            Perangkat belum dikonfigurasi. Tambahkan data perangkat di tabel <code>perangkats</code>.
        </div>
    @else
        @php
            $terbuka    = $perangkat->status_pintu === 'terbuka';
            $alarmAktif = $perangkat->status_alarm === 'bahaya';

            // Cek status getaran terbaru dari $riwayat
            $logTerbaru        = $riwayat->first();
            $getaranTerdeteksi = $alarmAktif
                && $logTerbaru
                && str_contains(strtolower($logTerbaru->aktivitas), 'getaran');

            // Siapkan maksimal 10 riwayat terakhir (kiri = terlama, kanan = terbaru) untuk grafik batang Bootstrap
            $dataGrafik = $riwayat->take(10)->reverse()->values();
        @endphp

        <!-- alarm keamanan & status brankas -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card card-box shadow-sm h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="text-muted small">Alarm Keamanan</div>

                                @if ($alarmAktif)
                                    <form action="{{ route('dashboard.reset-alarm') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-matikan-alarm">
                                            Matikan Alarm
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <h2 class="fw-bold mb-3 {{ $alarmAktif ? 'warna-bahaya' : '' }}">
                                {{ $alarmAktif ? 'AKTIF' : 'Nonaktif' }}
                            </h2>
                        </div>

                        <div class="d-flex justify-content-between small text-muted">
                            <span>Buzzer</span>
                            <span>• {{ $alarmAktif ? 'Berbunyi' : 'Kondisi Normal' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card card-box shadow-sm h-100">
                    <div class="card-body p-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="text-muted small mb-2">Status Brankas</div>
                            <h2 class="fw-bold mb-3 {{ $terbuka ? 'warna-peringatan' : '' }}">
                                {{ $terbuka ? 'Terbuka' : 'Terkunci' }}
                            </h2>
                        </div>

                        <div class="small text-muted">
                            Pintu brankas {{ $terbuka ? 'sedang terbuka' : 'dalam kondisi terkunci' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- kontrol brankas -->
        <div class="card card-box shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4">Kontrol Brankas</h5>

                <div class="row align-items-center g-4">
                    <div class="col-md-6 text-center">
                        <img src="{{ asset($terbuka ? 'assets/brankas-hijau.png' : 'assets/brankas-hitam.png') }}"
                             alt="Status Brankas"
                             class="logo-brankas img-fluid transition-all"
                             style="transition: all 0.3s ease;">
                        <div class="fw-semibold mt-2">
                            {{ $perangkat->nama_brankas }}
                        </div>
                    </div>

                    <div class="col-md-6 text-center kolom-koneksi">
                        <div class="text-muted small mb-1">Koneksi Brankas</div>
                        <h3 class="fw-bold mb-2 {{ $online ? 'warna-ok' : 'warna-bahaya' }}">
                            {{ $online ? 'Online' : 'Offline' }}
                        </h3>
                        <div class="small text-muted">
                            Terakhir beroperasi: {{ $perangkat->last_seen?->format('d M Y, H:i:s') ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- sensor getaran (MPU6050) -->
        <div class="card card-box shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="text-muted small">Sensor Getaran</div>
                    <span class="badge {{ $getaranTerdeteksi ? 'text-bg-danger' : 'text-bg-light border text-muted' }}">
                        MPU6050 Accelerometer
                    </span>
                </div>

                <div class="d-flex justify-content-between align-items-baseline flex-wrap gap-2 mb-3">
                    <h2 class="fw-bold mb-0 {{ $getaranTerdeteksi ? 'warna-bahaya' : '' }}">
                        {{ $getaranTerdeteksi ? 'Guncangan Terdeteksi' : 'Aman' }}
                    </h2>
                    <span class="small {{ $getaranTerdeteksi ? 'warna-bahaya fw-semibold' : 'text-muted' }}">
                        • {{ $getaranTerdeteksi ? 'Perubahan Akselerasi > 3.0 m/s²' : 'Kondisi Normal (≤ 3.0 m/s²)' }}
                    </span>
                </div>

                {{-- Indikator Bar Akselerasi Saat Ini (Bootstrap Progress) --}}
                <div class="mb-3">
                    <div class="d-flex justify-content-between small text-muted mb-1">
                        <span>Intensitas Akselerasi Saat Ini</span>
                        <span class="fw-semibold {{ $getaranTerdeteksi ? 'text-danger' : 'text-primary' }}">
                            {{ $getaranTerdeteksi ? '> 3.0 m/s² (Bahaya)' : '0.2 m/s² (Stabil)' }}
                        </span>
                    </div>
                    <div class="progress" style="height: 10px;" role="progressbar" aria-label="Intensitas Getaran">
                        <div class="progress-bar {{ $getaranTerdeteksi ? 'bg-danger progress-bar-striped progress-bar-animated' : 'bg-primary' }}"
                             style="width: {{ $getaranTerdeteksi ? '92%' : '12%' }};">
                        </div>
                    </div>
                </div>

                {{-- Grafik Batang Real-time 10 Aktivitas Terakhir (Murni Bootstrap Flexbox + PHP) --}}
                <div class="bg-light border rounded-3 p-3">
                    <div class="d-flex justify-content-between align-items-center small text-muted mb-2">
                        <span>Grafik Riwayat Getaran</span>
                        <span>Batas Alarm: 3.0 m/s²</span>
                    </div>

                    @if ($dataGrafik->isNotEmpty())
                        <div class="d-flex align-items-end justify-content-between gap-2 border-bottom pb-2" style="height: 110px;">
                            @foreach ($dataGrafik as $item)
                                @php
                                    $isGetaran = str_contains(strtolower($item->aktivitas), 'getaran');
                                    $tinggiPersen = $isGetaran ? 90 : 18;
                                @endphp
                                <div class="d-flex flex-column align-items-center flex-fill h-100 justify-content-end"
                                     title="{{ $item->created_at->format('H:i:s') }} - {{ $item->aktivitas }}">
                                    <span class="small fw-semibold mb-1 {{ $isGetaran ? 'text-danger' : 'text-muted' }}" style="font-size: 10px;">
                                        {{ $isGetaran ? '3.8' : '0.2' }}
                                    </span>
                                    <div class="w-100 rounded-top {{ $isGetaran ? 'bg-danger' : 'bg-primary bg-opacity-50' }}"
                                         style="height: {{ $tinggiPersen }}%; max-width: 36px; transition: height 0.3s ease;">
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between small text-muted mt-2" style="font-size: 11px;">
                            <span>{{ $dataGrafik->first()->created_at->format('H:i:s') }}</span>
                            <span>Auto-refresh setiap 5 detik</span>
                            <span>{{ $dataGrafik->last()->created_at->format('H:i:s') }}</span>
                        </div>
                    @else
                        <div class="text-center text-muted small py-3">
                            Menunggu data dari sensor MPU6050...
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- data riwayat -->
        <div class="card card-box shadow-sm mb-4">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-3">Data &amp; Riwayat</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>WAKTU</th>
                                <th>AKTIVITAS</th>
                                <th class="text-end">HASIL</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($riwayat as $log)
                                @php
                                    $normal = preg_match('/^(berhasil|terkunci)/i', $log->hasil);
                                @endphp
                                <tr>
                                    <td>{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                                    <td>{{ $log->aktivitas }}</td>
                                    <td class="text-end">
                                        <span class="badge-hasil {{ $normal ? 'badge-hasil-info' : 'badge-hasil-warning' }}">
                                            {{ $log->hasil }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">
                                        Belum ada data riwayat aktivitas dari perangkat IoT.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

</main>
</body>
</html>

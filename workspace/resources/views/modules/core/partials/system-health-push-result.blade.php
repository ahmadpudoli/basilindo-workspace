@php
    $testMessage = match ($testResult['reason'] ?? $testResult['status']) {
        'recipient_not_found' => 'Akun tujuan admin@basilindo.co.id tidak ditemukan.',
        'missing_vapid_configuration' => 'Tes tidak dikirim karena konfigurasi Web Push belum tersedia.',
        'no_active_subscriptions' => 'Tes tidak dikirim karena akun tujuan belum memiliki perangkat Web Push aktif.',
        'accepted' => 'Layanan Push menerima notifikasi uji untuk '.($testResult['accepted'] ?? 0).' perangkat admin@basilindo.co.id.',
        default => 'Pengiriman notifikasi uji gagal. Periksa konfigurasi Web Push dan log harian.',
    };
    $testAlertClass = ($testResult['status'] ?? '') === 'accepted' ? 'alert-success' : (($testResult['status'] ?? '') === 'skipped' ? 'alert-warning' : 'alert-danger');
@endphp
<div class="alert {{ $testAlertClass }} workspace-system-health-result" role="status">
    {{ $testMessage }}
    @if(($testResult['status'] ?? '') === 'accepted')
        <span class="d-block small mt-1">Status diterima oleh layanan push tidak memastikan notifikasi sudah tampil di perangkat.</span>
    @endif
</div>

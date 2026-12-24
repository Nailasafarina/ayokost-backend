@extends('admin.layout')

@section('title', 'Dashboard')
@section('page_title', 'Dashboard Ringkasan AyoKost')

@section('content')
<div class="overview-panel">
    <div class="overview-title">Overview</div>
    <div class="row">
        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
            <a href="{{ route('admin.kosts') }}" class="kpi-box">
                <div class="kpi-icon mint"><i class="fas fa-building"></i></div>
                <div>
                    <div class="kpi-value">{{ $totalKosts }}</div>
                    <div class="kpi-label">Total Properti Kost</div>
                </div>
            </a>
        </div>
        <div class="col-lg-3 col-sm-6 mb-3 mb-lg-0">
            <a href="{{ route('admin.bookings') }}" class="kpi-box">
                <div class="kpi-icon blue"><i class="fas fa-users"></i></div>
                <div>
                    <div class="kpi-value">{{ $activeBookings }}</div>
                    <div class="kpi-label">Penyewa Aktif</div>
                </div>
            </a>
        </div>
        <div class="col-lg-3 col-sm-6 mb-3 mb-sm-0">
            <a href="{{ route('admin.transactions') }}" class="kpi-box">
                <div class="kpi-icon mint"><i class="fas fa-wallet"></i></div>
                <div>
                    <div class="kpi-value">Rp {{ number_format($totalRevenue, 0, ',', '.') }}</div>
                    <div class="kpi-label">Pembayaran Lunas</div>
                </div>
            </a>
        </div>
        <div class="col-lg-3 col-sm-6">
            <a href="{{ route('admin.shipping') }}" class="kpi-box kpi-peach">
                <div class="kpi-icon peach"><i class="fas fa-truck"></i></div>
                <div>
                    <div class="kpi-value">{{ $totalShippings }}</div>
                    <div class="kpi-label">Order Ekspedisi</div>
                </div>
            </a>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Penyewa Terbaru</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Kamar / Kost</th>
                            <th>Periode</th>
                            <th>Total Harga</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latestBookings as $booking)
                            @php
                                $tipeSewa = $booking->tipe_sewa ?? 'bulanan';
                                $durasi = $booking->durasi ?? $booking->durasi_bulan ?? 1;
                                $satuan = match ($tipeSewa) {
                                    'harian' => 'hari',
                                    'mingguan' => 'minggu',
                                    default => 'bulan',
                                };
                            @endphp
                            <tr>
                                <td>{{ $booking->tenant_name }}</td>
                                <td>{{ $booking->room_number }} &bull; {{ $booking->kost?->name }}</td>
                                <td>
                                    {{ $booking->start_date?->format('d M Y') }} - {{ $booking->end_date?->format('d M Y') }}<br>
                                    <small class="text-muted">{{ ucfirst($tipeSewa) }} &bull; {{ $durasi }} {{ $satuan }}</small>
                                </td>
                                <td>Rp {{ number_format($booking->total_harga ?: $booking->monthly_price, 0, ',', '.') }}</td>
                                <td><span class="badge badge-{{ in_array($booking->status, ['lunas', 'active']) ? 'success' : ($booking->status === 'menunggu_bayar' ? 'warning' : 'secondary') }}">{{ strtoupper($booking->status) }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted">Belum ada data penyewa.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card">
            <div class="card-header">
                <h3 class="card-title font-weight-bold">Transaksi Terbaru</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Order ID</th>
                            <th>Penyewa</th>
                            <th>Nominal</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latestTransactions as $trx)
                            <tr>
                                <td><code>{{ $trx->order_id }}</code></td>
                                <td>{{ $trx->booking?->tenant_name ?? '-' }}</td>
                                <td>Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge badge-{{ $trx->status === 'paid' ? 'success' : ($trx->status === 'pending' ? 'warning' : 'danger') }}">
                                        {{ strtoupper($trx->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted">Belum ada transaksi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@extends('admin.layout')

@section('title', 'Pembayaran Otomatis')
@section('page_title', 'Transaksi & Pembayaran Otomatis (Midtrans)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Riwayat Transaksi Pembayaran</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order ID</th>
                    <th>Penyewa & Kost</th>
                    <th>Nominal</th>
                    <th>Metode</th>
                    <th>Status</th>
                    <th>Waktu Bayar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transactions as $trx)
                    <tr>
                        <td><code>{{ $trx->order_id }}</code></td>
                        <td>{{ $trx->booking?->tenant_name }} ({{ $trx->booking?->kost?->name }})</td>
                        <td>Rp {{ number_format($trx->amount, 0, ',', '.') }}</td>
                        <td>{{ $trx->payment_method }}</td>
                        <td>
                            <span class="badge badge-{{ $trx->status === 'paid' ? 'success' : ($trx->status === 'pending' ? 'warning' : 'danger') }}">
                                {{ strtoupper($trx->status) }}
                            </span>
                        </td>
                        <td>{{ $trx->paid_at ? $trx->paid_at->format('d M Y H:i') : '-' }}</td>
                        <td>
                            @if ($trx->status !== 'paid')
                                <form action="{{ route('admin.transactions.pay', $trx) }}" method="POST">
                                    @csrf
                                    <button class="btn btn-xs btn-success"><i class="fas fa-check mr-1"></i> Tandai Lunas</button>
                                </form>
                            @else
                                <span class="text-success"><i class="fas fa-check-double"></i> Selesai</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

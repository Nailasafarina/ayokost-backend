@extends('admin.layout')

@section('title', 'Data Penyewa')
@section('page_title', 'Manajemen Data Penyewa & Booking')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Tambah Data Penyewa</h3>
    </div>
    <form action="{{ route('admin.bookings.store') }}" method="POST">
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Pilih Kost</label>
                    <select name="kost_id" class="form-control" required>
                        @foreach ($kosts as $kost)
                            <option value="{{ $kost->id }}">{{ $kost->name }} (Rp {{ number_format($kost->price_per_month, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Nama Penyewa</label>
                    <input type="text" name="tenant_name" class="form-control" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Nomor Kamar</label>
                    <input type="text" name="room_number" class="form-control" placeholder="Kamar 1" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Tanggal Masuk</label>
                    <input type="date" name="start_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Tanggal Berakhir</label>
                    <input type="date" name="end_date" class="form-control" value="{{ now()->addMonth()->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Harga Bulanan</label>
                    <input type="number" name="monthly_price" class="form-control" value="1000000" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="active">Active</option>
                        <option value="pending">Pending</option>
                        <option value="completed">Completed</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-teal"><i class="fas fa-plus mr-1"></i> Simpan Penyewa</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Daftar Penyewa</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Penyewa</th>
                    <th>Kost & Kamar</th>
                    <th>Periode Sewa</th>
                    <th>Total Harga</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->id }}</td>
                        <td>
                            <strong>{{ $booking->tenant_name }}</strong><br>
                            <small class="text-muted">{{ $booking->tenant_email }} {{ $booking->tenant_phone }}</small>
                        </td>
                        <td>{{ $booking->room_number }} &bull; {{ $booking->kost?->name }}</td>
                        <td>
                            @php
                                $tipeSewa = $booking->tipe_sewa ?? 'bulanan';
                                $durasi = $booking->durasi ?? $booking->durasi_bulan ?? 1;
                                $satuan = match ($tipeSewa) {
                                    'harian' => 'hari',
                                    'mingguan' => 'minggu',
                                    default => 'bulan',
                                };
                            @endphp
                            {{ $booking->start_date?->format('d M Y') }} – {{ $booking->end_date?->format('d M Y') }}<br>
                            <small class="badge badge-light border">{{ ucfirst($tipeSewa) }} &bull; {{ $durasi }} {{ $satuan }}</small>
                        </td>
                        <td>Rp {{ number_format($booking->total_harga ?: $booking->monthly_price, 0, ',', '.') }}</td>
                        <td><span class="badge badge-info">{{ strtoupper($booking->status) }}</span></td>
                        <td>
                            <form action="{{ route('admin.bookings.destroy', $booking) }}" method="POST" onsubmit="return confirm('Hapus penyewa ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

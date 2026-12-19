@extends('admin.layout')

@section('title', 'Ekspedisi')
@section('page_title', 'Pengiriman Ekspedisi (RajaOngkir)')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Buat Pengiriman Kunci / Dokumen / Paket Pindahan</h3>
    </div>
    <form action="{{ route('admin.shipping.store') }}" method="POST">
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-md-3 form-group">
                    <label>Pengirim</label>
                    <input type="text" name="sender_name" class="form-control" value="Hakim (Pemilik)" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Penerima</label>
                    <input type="text" name="recipient_name" class="form-control" placeholder="Nama Penyewa" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Deskripsi Barang</label>
                    <input type="text" name="item_description" class="form-control" value="Kunci Cadangan & Kontrak Sewa" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Kota Asal</label>
                    <input type="text" name="origin_city" class="form-control" value="Pekanbaru" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Kota Tujuan</label>
                    <input type="text" name="destination_city" class="form-control" value="Jakarta Pusat" required>
                </div>
                <div class="col-md-3 form-group">
                    <label>Kurir</label>
                    <select name="courier" class="form-control">
                        <option value="jne">JNE</option>
                        <option value="pos">POS Indonesia</option>
                        <option value="tiki">TIKI</option>
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <label>Berat (gram)</label>
                    <input type="number" name="weight_gram" class="form-control" value="1000" required>
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-teal"><i class="fas fa-truck mr-1"></i> Hitung & Buat Pengiriman</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Riwayat Pengiriman Ekspedisi</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>No. Resi</th>
                    <th>Pengirim &rarr; Penerima</th>
                    <th>Barang</th>
                    <th>Rute</th>
                    <th>Kurir / Ongkir</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td><code>{{ $order->tracking_number }}</code></td>
                        <td>{{ $order->sender_name }} &rarr; {{ $order->recipient_name }}</td>
                        <td>{{ $order->item_description }}</td>
                        <td>{{ $order->origin_city }} &rarr; {{ $order->destination_city }}</td>
                        <td>{{ strtoupper($order->courier) }} {{ $order->service }} &bull; Rp {{ number_format($order->cost, 0, ',', '.') }}</td>
                        <td><span class="badge badge-primary">{{ strtoupper($order->status) }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

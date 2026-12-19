@extends('admin.layout')

@section('title', 'Data Kost')
@section('page_title', 'Manajemen Data Kost & Lokasi Google Maps')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Tambah Kost Baru</h3>
    </div>
    <form action="{{ route('admin.kosts.store') }}" method="POST">
        @csrf
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Pemilik</label>
                    <select name="user_id" class="form-control" required>
                        @foreach ($owners as $owner)
                            <option value="{{ $owner->id }}">{{ $owner->name }} ({{ $owner->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4 form-group">
                    <label>Nama Kost</label>
                    <input type="text" name="name" class="form-control" placeholder="Contoh: Kost Cendana" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Kota</label>
                    <input type="text" name="city" class="form-control" value="Pekanbaru" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Alamat Lengkap</label>
                    <input type="text" name="address" class="form-control" placeholder="Jl. ..." required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Harga / Bulan</label>
                    <input type="number" name="price_per_month" class="form-control" value="1000000" required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Total Kamar</label>
                    <input type="number" name="total_rooms" class="form-control" value="10" required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Kamar Kosong</label>
                    <input type="number" name="available_rooms" class="form-control" value="5" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Fasilitas</label>
                    <input type="text" name="facilities" class="form-control" placeholder="AC, WiFi, Parkir">
                </div>
                <div class="col-md-3 form-group">
                    <label>Latitude (Google Maps)</label>
                    <input type="text" name="latitude" class="form-control" value="0.5071">
                </div>
                <div class="col-md-3 form-group">
                    <label>Longitude (Google Maps)</label>
                    <input type="text" name="longitude" class="form-control" value="101.4478">
                </div>
            </div>
        </div>
        <div class="card-footer">
            <button type="submit" class="btn btn-teal"><i class="fas fa-plus mr-1"></i> Simpan Kost</button>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Daftar Kost di Database MySQL</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kost</th>
                    <th>Pemilik</th>
                    <th>Harga/Bulan</th>
                    <th>Kamar (Tersedia/Total)</th>
                    <th>Google Maps</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($kosts as $kost)
                    <tr>
                        <td>{{ $kost->id }}</td>
                        <td>
                            <strong>{{ $kost->name }}</strong><br>
                            <small class="text-muted">{{ $kost->address }}, {{ $kost->city }}</small>
                        </td>
                        <td>{{ $kost->owner?->name }}</td>
                        <td>Rp {{ number_format($kost->price_per_month, 0, ',', '.') }}</td>
                        <td>{{ $kost->available_rooms }} / {{ $kost->total_rooms }}</td>
                        <td>
                            @if ($kost->latitude && $kost->longitude)
                                <a href="https://www.google.com/maps?q={{ $kost->latitude }},{{ $kost->longitude }}" target="_blank" class="btn btn-xs btn-outline-primary">
                                    <i class="fas fa-map-marker-alt"></i> Buka Maps
                                </a>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                        <td>
                            <form action="{{ route('admin.kosts.destroy', $kost) }}" method="POST" onsubmit="return confirm('Hapus kost ini?')">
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

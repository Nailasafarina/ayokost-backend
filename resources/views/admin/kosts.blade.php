@extends('admin.layout')

@section('title', 'Data Kost')
@section('page_title', 'Manajemen Data Kost & Lokasi Google Maps')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Tambah Kost Baru</h3>
    </div>
    <form action="{{ route('admin.kosts.store') }}" method="POST" enctype="multipart/form-data">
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
                    <input type="text" name="city" class="form-control" value="Lhokseumawe" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Alamat Lengkap</label>
                    <input type="text" name="address" class="form-control" placeholder="Jl. ... Kec. Muara Satu, Lhokseumawe" required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Harga / Bulan</label>
                    <input type="number" name="price_per_month" class="form-control" value="700000" required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Total Kamar</label>
                    <input type="number" name="total_rooms" class="form-control" value="10" required>
                </div>
                <div class="col-md-2 form-group">
                    <label>Kamar Kosong</label>
                    <input type="number" name="available_rooms" class="form-control" value="5" required>
                </div>
                <div class="col-md-4 form-group">
                    <label>Fasilitas</label>
                    <input type="text" name="facilities" class="form-control" placeholder="AC, WiFi, Parkir">
                </div>
                <div class="col-md-2 form-group">
                    <label>Latitude (Google Maps)</label>
                    <input type="text" name="latitude" class="form-control" value="5.2007" placeholder="5.2007">
                </div>
                <div class="col-md-2 form-group">
                    <label>Longitude (Google Maps)</label>
                    <input type="text" name="longitude" class="form-control" value="97.0642" placeholder="97.0642">
                </div>
                <div class="col-md-4 form-group">
                    <label>Foto Kost (Opsional)</label>
                    <input type="file" name="image" class="form-control-file" accept="image/*">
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
                    <th>Foto</th>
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
                            @if ($kost->image_url)
                                <img src="{{ $kost->image_url }}" alt="{{ $kost->name }}" style="width: 56px; height: 42px; object-fit: cover; border-radius: 4px;">
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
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
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-xs btn-warning mr-1" data-toggle="modal" data-target="#editKostModal{{ $kost->id }}">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <form action="{{ route('admin.kosts.destroy', $kost) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus kost ini?')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-xs btn-danger"><i class="fas fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>

                    <div class="modal fade" id="editKostModal{{ $kost->id }}" tabindex="-1" role="dialog" aria-labelledby="editKostLabel{{ $kost->id }}" aria-hidden="true">
                        <div class="modal-dialog modal-lg" role="document">
                            <div class="modal-content">
                                <form action="{{ route('admin.kosts.update', $kost) }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    @method('PUT')
                                    <div class="modal-header">
                                        <h5 class="modal-title font-weight-bold" id="editKostLabel{{ $kost->id }}">Edit Kost: {{ $kost->name }}</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <div class="col-md-6 form-group">
                                                <label>Nama Kost</label>
                                                <input type="text" name="name" class="form-control" value="{{ $kost->name }}" required>
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label>Tipe</label>
                                                <input type="text" name="type" class="form-control" value="{{ $kost->type }}" placeholder="Putra / Putri / Campur">
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label>Kota</label>
                                                <input type="text" name="city" class="form-control" value="{{ $kost->city }}" required>
                                            </div>
                                            <div class="col-md-12 form-group">
                                                <label>Alamat Lengkap</label>
                                                <input type="text" name="address" class="form-control" value="{{ $kost->address }}" required>
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label>Harga / Bulan</label>
                                                <input type="number" name="price_per_month" class="form-control" value="{{ $kost->price_per_month }}" required>
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label>Total Kamar</label>
                                                <input type="number" name="total_rooms" class="form-control" value="{{ $kost->total_rooms }}" required>
                                            </div>
                                            <div class="col-md-4 form-group">
                                                <label>Kamar Kosong</label>
                                                <input type="number" name="available_rooms" class="form-control" value="{{ $kost->available_rooms }}" required>
                                            </div>
                                            <div class="col-md-6 form-group">
                                                <label>Fasilitas</label>
                                                <input type="text" name="facilities" class="form-control" value="{{ $kost->facilities }}">
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label>Latitude</label>
                                                <input type="text" name="latitude" class="form-control" value="{{ $kost->latitude }}">
                                            </div>
                                            <div class="col-md-3 form-group">
                                                <label>Longitude</label>
                                                <input type="text" name="longitude" class="form-control" value="{{ $kost->longitude }}">
                                            </div>
                                            <div class="col-md-12 form-group mb-0">
                                                <label>Ganti Foto Kost (Opsional)</label>
                                                <input type="file" name="image" class="form-control-file" accept="image/*">
                                                @if ($kost->image_url)
                                                    <div class="mt-2">
                                                        <img src="{{ $kost->image_url }}" alt="{{ $kost->name }}" style="height: 80px; border-radius: 4px; object-fit: cover;">
                                                    </div>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-teal"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

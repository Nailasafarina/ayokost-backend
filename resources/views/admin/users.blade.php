@extends('admin.layout')

@section('title', 'Users')
@section('page_title', 'Daftar Pengguna & Status Firebase')

@section('content')
<div class="card">
    <div class="card-header">
        <h3 class="card-title font-weight-bold">Users Terdaftar</h3>
    </div>
    <div class="card-body table-responsive p-0">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Firebase UID</th>
                    <th>FCM Push Token</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->id }}</td>
                        <td><strong>{{ $user->name }}</strong></td>
                        <td>{{ $user->email }}</td>
                        <td><span class="badge badge-info">{{ strtoupper($user->role) }}</span></td>
                        <td><code>{{ $user->firebase_uid ?? 'Belum sinkron' }}</code></td>
                        <td>
                            @if ($user->fcm_token)
                                <span class="badge badge-success">Terhubung</span>
                            @else
                                <span class="badge badge-secondary">Belum ada</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

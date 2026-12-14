@extends('layouts.app')

@section('title', 'Manajemen Akun Bendahara')
@section('page_title', 'Manajemen Akun Bendahara')
@section('page_subtitle', 'Akses Portal Keuangan dikhususkan bagi Bendahara Universitas Muhammadiyah Teluk Bintuni')

@section('content')
<div class="grid-sidebar-form">
    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Tambah Akun Bendahara</h2>
                <div class="card-subtitle">Setiap akun baru otomatis memiliki peran Bendahara</div>
            </div>
        </div>
        <div class="card-body">
            <form action="{{ route('users.store') }}" method="POST">
                @csrf
                <div class="form-group">
                    <label for="name" class="form-label">Nama Lengkap</label>
                    <input type="text" id="name" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>

                <div class="form-group">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi</label>
                    <input type="password" id="password" name="password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label for="jabatan" class="form-label">Jabatan</label>
                    <input type="text" id="jabatan" name="jabatan" class="form-control" placeholder="Contoh: Bendahara Pengeluaran" value="{{ old('jabatan', 'Bendahara Universitas') }}">
                </div>

                <div class="form-group" style="display: flex; align-items: center; gap: 8px;">
                    <input type="checkbox" id="is_active" name="is_active" value="1" checked>
                    <label for="is_active" style="font-size: 13px;">Aktifkan akun Bendahara</label>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%;">Simpan Akun Bendahara</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div>
                <h2 class="card-title">Daftar Akun Bendahara</h2>
                <div class="card-subtitle">Total {{ $users->count() }} akun Bendahara terdaftar</div>
            </div>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Nama &amp; Email</th>
                        <th>Peran</th>
                        <th>Jabatan</th>
                        <th>Status</th>
                        <th>Perbarui Status</th>
                        <th>Hapus</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $item)
                        <tr>
                            <td>
                                <strong>{{ $item->name }}</strong>
                                <div style="font-size: 12px; color: var(--ink-muted);">{{ $item->email }}</div>
                            </td>
                            <td>
                                <span class="badge badge-kredit">{{ $item->roleLabel() }}</span>
                            </td>
                            <td>{{ $item->jabatan ?: '-' }}</td>
                            <td>
                                <span class="badge {{ $item->is_active ? 'badge-cocok' : 'badge-selisih' }}">
                                    {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td>
                                <form action="{{ route('users.update', $item) }}" method="POST" style="display: flex; gap: 8px; align-items: center; flex-wrap: wrap;">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="name" value="{{ $item->name }}">
                                    <input type="hidden" name="email" value="{{ $item->email }}">
                                    <input type="hidden" name="jabatan" value="{{ $item->jabatan }}">
                                    <label style="font-size: 12px; display: flex; align-items: center; gap: 4px;">
                                        <input type="checkbox" name="is_active" value="1" {{ $item->is_active ? 'checked' : '' }} {{ $item->id === auth()->id() ? 'disabled' : '' }}>
                                        Aktif
                                    </label>
                                    @if($item->id !== auth()->id())
                                        <button type="submit" class="btn btn-outline btn-sm">Simpan</button>
                                    @else
                                        <span style="font-size: 12px; color: var(--ink-muted);">Sesi aktif</span>
                                    @endif
                                </form>
                            </td>
                            <td>
                                @if($item->id !== auth()->id())
                                    <form action="{{ route('users.destroy', $item) }}" method="POST" data-confirm="Hapus atau nonaktifkan akun Bendahara {{ $item->name }}?">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-debet btn-sm">Hapus</button>
                                    </form>
                                @else
                                    <span style="font-size: 12px; color: var(--ink-muted);">Akun aktif</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

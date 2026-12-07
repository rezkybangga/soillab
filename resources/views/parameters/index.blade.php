@extends('layouts.app')

@section('title', 'Parameter & Tarif Uji')
@section('header_title', 'Master Parameter & Tarif Analisis Tanah')
@section('header_subtitle', 'Daftar parameter uji laboratorium beserta metode dan tarif resmi Program Studi')

@section('content')
@php $user = auth()->user(); @endphp

@if($user?->isStaff())
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-plus-circle text-success me-2"></i>Tambah Parameter Analisis Baru</div>
    <div class="card-body">
        <form method="POST" action="{{ route('parameters.store') }}" class="row g-2 align-items-end">
            @csrf
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Kode</label>
                <input type="text" name="code" class="form-control form-control-sm" placeholder="SL-EC" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Nama Parameter</label>
                <input type="text" name="name" class="form-control form-control-sm" placeholder="Daya Hantar Listrik (DHL)" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Metode Uji</label>
                <input type="text" name="method" class="form-control form-control-sm" placeholder="EC Meter 1:5" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold">Satuan</label>
                <input type="text" name="unit" class="form-control form-control-sm" placeholder="dS/m" required>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-semibold">Tarif (Rp)</label>
                <input type="number" name="price" class="form-control form-control-sm" value="40000" required>
            </div>
            <div class="col-md-1">
                <label class="form-label small fw-semibold">Hari</label>
                <input type="number" name="estimated_days" class="form-control form-control-sm" value="2" required>
            </div>
            <div class="col-12 d-flex justify-content-end mt-2">
                <button type="submit" class="btn btn-sm btn-soil fw-bold">Simpan Parameter</button>
            </div>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Parameter Uji</th>
                    <th>Metode Analisis</th>
                    <th>Satuan</th>
                    <th>Tarif / Sampel</th>
                    <th>Estimasi</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($parameters as $param)
                    <tr>
                        <td class="font-mono fw-bold text-success">{{ $param->code }}</td>
                        <td class="fw-semibold">{{ $param->name }}</td>
                        <td>{{ $param->method }}</td>
                        <td>{{ $param->unit }}</td>
                        <td class="font-mono fw-bold">Rp {{ number_format((float)$param->price, 0, ',', '.') }}</td>
                        <td>{{ $param->estimated_days }} hari</td>
                        <td><span class="badge {{ $param->is_active ? 'bg-success' : 'bg-secondary' }}">{{ $param->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@extends('layouts.app')

@section('title', 'Tambah Bahan Kimia')
@section('header_title', 'Tambah Bahan Kimia Baru')
@section('header_subtitle', 'Input stok awal, satuan, dan harga per satuan bahan kimia')

@section('content')
<div class="card" style="max-width: 820px;">
    <div class="card-header"><i class="bi bi-eyedropper text-success me-2"></i>Data Bahan Kimia</div>
    <div class="card-body">
        <form method="POST" action="{{ route('chemicals.store') }}">
            @csrf
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kode Bahan</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', 'CHM-' . str_pad((string)(\App\Models\Chemical::count() + 1), 3, '0', STR_PAD_LEFT)) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Nama Bahan Kimia</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Rumus Kimia</label>
                    <input type="text" name="formula" class="form-control" value="{{ old('formula') }}" placeholder="Contoh: H2SO4">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <input type="text" name="category" class="form-control" value="{{ old('category', 'Pereaksi Analitik') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Stok Awal</label>
                    <input type="number" step="0.01" name="stock_qty" class="form-control" value="{{ old('stock_qty', 0) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Stok Min.</label>
                    <input type="number" step="0.01" name="min_stock" class="form-control" value="{{ old('min_stock', 500) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Satuan</label>
                    <select name="unit" class="form-select" required>
                        <option value="mL">mL</option>
                        <option value="Liter">Liter</option>
                        <option value="gram">gram</option>
                        <option value="kg">kg</option>
                        <option value="botol">botol</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Harga/Satuan</label>
                    <input type="number" step="1" name="unit_price" class="form-control" value="{{ old('unit_price', 0) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Lokasi Penyimpanan</label>
                    <input type="text" name="storage_location" class="form-control" value="{{ old('storage_location') }}" placeholder="Lemari Asam / Rak">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tanggal Kadaluarsa</label>
                    <input type="date" name="expired_at" class="form-control" value="{{ old('expired_at') }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Supplier</label>
                    <input type="text" name="supplier" class="form-control" value="{{ old('supplier') }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes') }}</textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('chemicals.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-soil fw-bold">Simpan Bahan Kimia</button>
            </div>
        </form>
    </div>
</div>
@endsection

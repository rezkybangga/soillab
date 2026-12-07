@extends('layouts.app')

@section('title', 'Edit Bahan Kimia')
@section('header_title', 'Edit Bahan Kimia: ' . $chemical->name)
@section('header_subtitle', 'Perbarui satuan, harga per satuan, batas stok minimum, atau lokasi penyimpanan')

@section('content')
<div class="card" style="max-width: 820px;">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-pencil-square text-primary me-2"></i>{{ $chemical->code }} — {{ $chemical->name }}</span>
        @if(auth()->user()?->canApprovePlp())
            <form method="POST" action="{{ route('chemicals.destroy', $chemical) }}" onsubmit="return confirm('Hapus bahan kimia ini?')">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
            </form>
        @endif
    </div>
    <div class="card-body">
        <form method="POST" action="{{ route('chemicals.update', $chemical) }}">
            @csrf @method('PUT')
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Kode Bahan</label>
                    <input type="text" name="code" class="form-control" value="{{ old('code', $chemical->code) }}" required>
                </div>
                <div class="col-md-5">
                    <label class="form-label small fw-semibold">Nama Bahan Kimia</label>
                    <input type="text" name="name" class="form-control" value="{{ old('name', $chemical->name) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Rumus Kimia</label>
                    <input type="text" name="formula" class="form-control" value="{{ old('formula', $chemical->formula) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <input type="text" name="category" class="form-control" value="{{ old('category', $chemical->category) }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label small fw-semibold">Stok Min.</label>
                    <input type="number" step="0.01" name="min_stock" class="form-control" value="{{ old('min_stock', $chemical->min_stock) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Satuan</label>
                    <input type="text" name="unit" class="form-control" value="{{ old('unit', $chemical->unit) }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold">Harga / Satuan (Rp)</label>
                    <input type="number" step="1" name="unit_price" class="form-control" value="{{ old('unit_price', $chemical->unit_price) }}" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Lokasi Penyimpanan</label>
                    <input type="text" name="storage_location" class="form-control" value="{{ old('storage_location', $chemical->storage_location) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Tanggal Kadaluarsa</label>
                    <input type="date" name="expired_at" class="form-control" value="{{ old('expired_at', optional($chemical->expired_at)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Supplier</label>
                    <input type="text" name="supplier" class="form-control" value="{{ old('supplier', $chemical->supplier) }}">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="notes" rows="2" class="form-control">{{ old('notes', $chemical->notes) }}</textarea>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('chemicals.index') }}" class="btn btn-light border">Batal</a>
                <button type="submit" class="btn btn-primary fw-bold">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
@endsection

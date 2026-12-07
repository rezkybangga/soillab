@extends('layouts.app')

@section('title', 'Riwayat Mutasi Bahan Kimia')
@section('header_title', 'Riwayat Mutasi Stok Bahan Kimia')
@section('header_subtitle', 'Log keluar-masuk bahan kimia laboratorium secara kronologis')

@section('content')
<div class="mb-3">
    <a href="{{ route('chemicals.index') }}" class="btn btn-sm btn-light border"><i class="bi bi-arrow-left me-1"></i> Kembali ke Stok Bahan</a>
</div>

<div class="card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Bahan Kimia</th>
                    <th>Tipe</th>
                    <th>Jumlah</th>
                    <th>Stok Sebelum &rarr; Sesudah</th>
                    <th>Referensi &amp; Catatan</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr>
                        <td>{{ $log->created_at?->format('d/m/Y H:i') }}</td>
                        <td>
                            <div class="fw-semibold">{{ $log->chemical?->name }}</div>
                            <small class="text-muted">{{ $log->chemical?->code }}</small>
                        </td>
                        <td>
                            <span class="badge {{ $log->type === 'in' ? 'bg-success' : 'bg-warning text-dark' }}">
                                {{ $log->type === 'in' ? 'Masuk (+)' : 'Keluar (-)' }}
                            </span>
                        </td>
                        <td class="font-mono fw-bold">{{ $log->quantity }} {{ $log->chemical?->unit }}</td>
                        <td class="font-mono">{{ $log->stock_before }} &rarr; {{ $log->stock_after }}</td>
                        <td>
                            <div class="fw-semibold">{{ $log->reference }}</div>
                            <small class="text-muted">{{ $log->notes }}</small>
                        </td>
                        <td>{{ $log->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada mutasi stok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($logs->hasPages())
        <div class="card-footer bg-white">{{ $logs->links() }}</div>
    @endif
</div>
@endsection

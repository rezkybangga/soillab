@extends('layouts.app')

@section('title', 'Daftar Masuk Lab Tanah')
@section('header_title', 'Pendaftaran Masuk Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Tahap 1: Pengajuan izin penggunaan laboratorium untuk mahasiswa Universitas Jember maupun universitas/instansi lain')

@section('content')
@php
    $userUniv = auth()->user()->university ?? 'Universitas Jember';
    $defaultInstType = old('institution_type', $userUniv === 'Universitas Jember' ? 'unej' : 'other');
    $defaultOtherUniv = old('university_other', $userUniv !== 'Universitas Jember' ? $userUniv : '');
@endphp
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-journal-plus text-success me-2"></i>Formulir Pendaftaran Mahasiswa / Peneliti</div>
            <div class="card-body">
                <form method="POST" action="{{ route('registrations.store') }}">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Nama Mahasiswa / Peneliti</label>
                            <input type="text" name="student_name" class="form-control" value="{{ old('student_name', auth()->user()->name) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">NIM / ID</label>
                            <input type="text" name="student_nim" class="form-control" value="{{ old('student_nim', auth()->user()->nim_nip) }}" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">No. HP / WA</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', auth()->user()->phone) }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Asal Universitas / Instansi</label>
                            <select name="institution_type" id="labInstitutionType" class="form-select" required>
                                <option value="unej" {{ $defaultInstType === 'unej' ? 'selected' : '' }}>Universitas Jember</option>
                                <option value="other" {{ $defaultInstType === 'other' ? 'selected' : '' }}>Universitas / Instansi Lain (Luar UNEJ)</option>
                            </select>
                        </div>
                        <div class="col-md-6 {{ $defaultInstType === 'other' ? '' : 'd-none' }}" id="labOtherUnivBox">
                            <label class="form-label small fw-semibold">Nama Universitas / Instansi Asal</label>
                            <input type="text" name="university_other" id="labUniversityOther" class="form-control" value="{{ $defaultOtherUniv }}" placeholder="Contoh: Universitas Brawijaya / UGM / Instansi">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Program Studi / Jurusan</label>
                            <input type="text" name="prodi" class="form-control" value="{{ old('prodi', auth()->user()->prodi ?? 'Ilmu Tanah') }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Dosen Pembimbing / Penanggung Jawab</label>
                            <input type="text" name="supervisor_name" class="form-control" value="{{ old('supervisor_name') }}" placeholder="Nama dosen pembimbing" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Judul Penelitian / Pengujian</label>
                            <input type="text" name="research_title" class="form-control" value="{{ old('research_title') }}" placeholder="Contoh: Analisis Kesuburan Tanah Ultisol..." required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Jenis Sampel Tanah</label>
                            <input type="text" name="sample_type" class="form-control" value="{{ old('sample_type', 'Tanah Terganggu Komposit') }}" required>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label small fw-semibold">Asal / Lokasi Pengambilan Sampel</label>
                            <input type="text" name="sample_origin" class="form-control" value="{{ old('sample_origin') }}" placeholder="Kecamatan / Kabupaten" required>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Jml Sampel</label>
                            <input type="number" name="sample_count" min="1" class="form-control" value="{{ old('sample_count', 5) }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-semibold">Pilih Ruang Laboratorium</label>
                            <select name="lab_room_id" class="form-select" required>
                                <option value="">-- Pilih Ruang Lab (3 Ruang Tersedia) --</option>
                                @foreach($rooms as $room)
                                    <option value="{{ $room->id }}" {{ old('lab_room_id') == $room->id ? 'selected' : '' }}>
                                        [{{ $room->code }}] {{ $room->name }} — Kapasitas {{ $room->capacity }} orang{{ $room->location ? ' (' . $room->location . ')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Pilih ruang praktikum/pengujian yang sesuai dengan jenis analisis Anda.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Rencana Tanggal Masuk Lab</label>
                            <input type="date" name="planned_start_date" class="form-control" value="{{ old('planned_start_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Rencana Tanggal Selesai</label>
                            <input type="date" name="planned_end_date" class="form-control" value="{{ old('planned_end_date', date('Y-m-d', strtotime('+14 days'))) }}" required>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-2 mt-4">
                        <a href="{{ route('registrations.index') }}" class="btn btn-light border">Batal</a>
                        <button type="submit" class="btn btn-soil fw-bold">
                            <i class="bi bi-send-check me-1"></i> Kirim Pendaftaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-info-circle text-primary me-2"></i>Daftar Tarif Uji Referensi</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush small">
                    @foreach($parameters as $param)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold">{{ $param->name }}</div>
                                <small class="text-muted">{{ $param->method }}</small>
                            </div>
                            <span class="badge bg-success bg-opacity-10 text-success">Rp {{ number_format((float)$param->price, 0, ',', '.') }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const select = document.getElementById('labInstitutionType');
        const box = document.getElementById('labOtherUnivBox');
        const input = document.getElementById('labUniversityOther');
        if (!select || !box || !input) return;
        function sync() {
            const isOther = select.value === 'other';
            box.classList.toggle('d-none', !isOther);
            input.required = isOther;
        }
        select.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush

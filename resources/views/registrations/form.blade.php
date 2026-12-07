@extends('layouts.app')

@section('title', 'Isi FORM Analisis')
@section('header_title', 'FORM Analisis Sampel Tanah')
@section('header_subtitle', 'Pilih parameter uji dan hitung biaya otomatis untuk Invoice Prodi')

@section('content')
    <div class="mb-3">
        <a href="{{ route('registrations.show', $registration) }}" class="btn btn-sm btn-light border">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail {{ $registration->registration_code }}
        </a>
    </div>

    @livewire('analysis-form-builder', ['registration' => $registration])
@endsection

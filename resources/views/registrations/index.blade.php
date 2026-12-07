@extends('layouts.app')

@section('title', 'Pendaftaran & Analisa Lab Tanah')
@section('header_title', 'Pendaftaran & Alur Laboratorium Ilmu Tanah')
@section('header_subtitle', 'Daftar Mahasiswa, Persetujuan PLP/Ka.Lab & KPS, FORM Analisis, Logbook, Invoice, Laporan Alat & Bebas Tanggungan')

@section('content')
    @livewire('registration-table')
@endsection

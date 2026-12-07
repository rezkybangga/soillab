@extends('layouts.app')

@section('title', 'Stok Bahan Kimia')
@section('header_title', 'Stok Bahan Kimia, Satuan & Harga')
@section('header_subtitle', 'Inventaris reagen Laboratorium Ilmu Tanah beserta mutasi stok masuk dan keluar')

@section('content')
    @livewire('chemical-inventory-table')
@endsection

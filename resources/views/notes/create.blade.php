@extends('layouts.app')

@section('title', 'Tambah Note PKL')
@section('page-title', 'Tambah Catatan PKL')

@php
    $backUrl = route('notes.index', ($defaultVisibility ?? \App\Models\Note::VISIBILITY_SHARED) === \App\Models\Note::VISIBILITY_PRIVATE ? ['tab' => \App\Models\Note::VISIBILITY_PRIVATE] : []);
@endphp

@section('content')
    <div class="max-w-3xl mx-auto">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-nexora-primary hover:text-nexora-primary-hover mb-3">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Notes PKL</span>
        </a>

        <div class="nx-card p-6">
            <h2 class="text-base font-bold text-nexora-text mb-5">Buat Catatan Baru</h2>

            <form action="{{ route('notes.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @include('notes._form')

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-nexora-border">
                    <a href="{{ $backUrl }}" class="nx-btn-secondary">Batal</a>
                    <button type="submit" class="nx-btn-primary">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan Catatan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

@extends('layouts.app')

@section('title', 'Tambah Kegiatan')
@section('page-title', 'Tambah Kegiatan Logbook')

@section('content')
    <div class="max-w-3xl mx-auto">
        <a href="{{ route('logbooks.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-nexora-primary hover:text-nexora-primary-hover mb-3">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Logbook</span>
        </a>

        <div class="nx-card p-6">
            <h2 class="text-base font-bold text-nexora-text mb-5">Tambah Kegiatan Baru</h2>

            <form action="{{ route('logbooks.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @include('logbooks._form')

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-nexora-border">
                    <a href="{{ route('logbooks.index') }}" class="nx-btn-secondary">Batal</a>
                    <button type="submit" class="nx-btn-primary">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan Kegiatan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

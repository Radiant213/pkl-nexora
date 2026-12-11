@extends('layouts.app')

@section('title', 'Edit Kegiatan')
@section('page-title', 'Edit Kegiatan Logbook')

@section('content')
    <div class="max-w-3xl mx-auto">
        <a href="{{ route('logbooks.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-nexora-primary hover:text-nexora-primary-hover mb-3">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Logbook</span>
        </a>

        <div class="nx-card p-6">
            <h2 class="text-base font-bold text-nexora-text mb-5">Ubah Kegiatan</h2>

            <form action="{{ route('logbooks.update', $logbook) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                @include('logbooks._form', ['logbook' => $logbook])

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-nexora-border">
                    <a href="{{ route('logbooks.index') }}" class="nx-btn-secondary">Batal</a>
                    <button type="submit" class="nx-btn-primary">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

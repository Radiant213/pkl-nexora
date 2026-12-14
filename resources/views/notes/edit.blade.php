@extends('layouts.app')

@section('title', 'Edit Note PKL')
@section('page-title', 'Edit Catatan PKL')

@php
    $backUrl = route('notes.index', $note->isPrivate() ? ['tab' => \App\Models\Note::VISIBILITY_PRIVATE] : []);
@endphp

@section('content')
    <div class="max-w-3xl mx-auto">
        <a href="{{ $backUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-nexora-primary hover:text-nexora-primary-hover mb-3">
            <x-icon name="arrow-left" class="w-3.5 h-3.5" />
            <span>Kembali ke Notes PKL</span>
        </a>

        <div class="nx-card p-6">
            <h2 class="text-base font-bold text-nexora-text">Ubah Catatan PKL</h2>
            <p class="text-xs text-nexora-muted mt-0.5 mb-5">
                Dibuat oleh {{ $note->user->name }} · {{ $note->created_at->translatedFormat('d F Y H:i') }} WIB
            </p>

            <form action="{{ route('notes.update', $note) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                @include('notes._form', ['note' => $note])

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-nexora-border">
                    <a href="{{ $backUrl }}" class="nx-btn-secondary">Batal</a>
                    <button type="submit" class="nx-btn-primary">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
@endsection

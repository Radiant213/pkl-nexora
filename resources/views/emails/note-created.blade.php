@extends('emails.layouts.base')

@section('email-title', 'Catatan Baru: ' . $note->judul)
@section('email-header', 'Catatan Baru di Notes PKL')

@section('email-body')
    <p style="margin:0 0 12px;">Halo tim PKL,</p>
    <p style="margin:0 0 16px;">
        <strong>{{ $note->user?->name ?? 'Anggota PKL' }}</strong> baru saja menambahkan catatan baru:
    </p>

    <div style="background-color:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #1D5D9B;border-radius:10px;padding:14px 16px;margin-bottom:18px;">
        @if ($note->kategori)
            <div style="margin-bottom:6px;">
                <span style="display:inline-block;background-color:#E0F2FE;color:#075985;font-size:11px;font-weight:700;padding:3px 9px;border-radius:999px;">
                    {{ $note->kategori }}
                </span>
            </div>
        @endif
        <div style="font-size:16px;font-weight:700;color:#0F2C59;margin-bottom:6px;">
            {{ $note->judul }}
        </div>
        <div style="font-size:14px;color:#334155;white-space:pre-line;">{{ $potonganIsi }}</div>
    </div>

    <div style="text-align:center;margin:20px 0 6px;">
        <a href="{{ $notesUrl }}" style="display:inline-block;background-color:#0F2C59;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 22px;border-radius:8px;">
            Buka Notes PKL
        </a>
    </div>
@endsection

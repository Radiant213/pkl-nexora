@extends('emails.layouts.base')

@section('email-title', 'Info Presensi: ' . $presence->status->value)
@section('email-header', 'Info Presensi Anggota PKL')

@section('email-body')
    @php
        $isSakit = $presence->status === \App\StatusPresensi::Sakit;
    @endphp

    <p style="margin:0 0 12px;">Halo tim PKL,</p>
    <p style="margin:0 0 16px;">
        <strong>{{ $presence->user?->name ?? 'Anggota PKL' }}</strong> baru saja mencatat ketidakhadiran pada presensi bersama:
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:18px;">
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;width:110px;">Nama</td>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:14px;font-weight:600;color:#0F2C59;">{{ $presence->user?->name ?? '—' }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Tanggal</td>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:14px;color:#243042;">{{ $presence->tanggal->translatedFormat('l, d F Y') }}</td>
        </tr>
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:13px;color:#64748b;">Status</td>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;">
                <span style="display:inline-block;background-color:{{ $isSakit ? '#F3E8FF' : '#E0F2FE' }};color:{{ $isSakit ? '#6b21a8' : '#075985' }};font-size:12px;font-weight:700;padding:3px 10px;border-radius:999px;">
                    {{ $presence->status->value }}
                </span>
            </td>
        </tr>
        <tr>
            <td style="padding:10px 14px;font-size:13px;color:#64748b;vertical-align:top;">Keterangan</td>
            <td style="padding:10px 14px;font-size:14px;color:#334155;">{{ $presence->keterangan ?: '—' }}</td>
        </tr>
    </table>

    <div style="text-align:center;margin:20px 0 6px;">
        <a href="{{ $presensiUrl }}" style="display:inline-block;background-color:#0F2C59;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 22px;border-radius:8px;">
            Lihat Presensi Bersama
        </a>
    </div>
@endsection

@extends('emails.layouts.base')

@section('email-title', 'Pengingat Check-out & Logbook PKL')
@section('email-header', 'Pengingat Pulang & Logbook')

@section('email-body')
    <p style="margin:0 0 12px;">Halo <strong>{{ $user->name }}</strong>,</p>
    <p style="margin:0 0 16px;">
        Berikut ringkasan kelengkapan harian Anda untuk hari ini (<strong>{{ $tanggalLabel }}</strong>):
    </p>

    <table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;margin-bottom:18px;">
        <tr>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;font-size:14px;">Presensi Check-out</td>
            <td style="padding:10px 14px;border-bottom:1px solid #e2e8f0;text-align:right;">
                @if ($belumCheckOut)
                    <span style="display:inline-block;background-color:#FEE2E2;color:#991b1b;font-size:12px;font-weight:700;padding:3px 9px;border-radius:999px;">Belum Check-out</span>
                @else
                    <span style="display:inline-block;background-color:#DDF5E6;color:#166534;font-size:12px;font-weight:700;padding:3px 9px;border-radius:999px;">Sudah Selesai</span>
                @endif
            </td>
        </tr>
        <tr>
            <td style="padding:10px 14px;font-size:14px;">Logbook Kegiatan</td>
            <td style="padding:10px 14px;text-align:right;">
                @if ($belumIsiLogbook)
                    <span style="display:inline-block;background-color:#FFF4CC;color:#854d0e;font-size:12px;font-weight:700;padding:3px 9px;border-radius:999px;">Belum Mengisi</span>
                @else
                    <span style="display:inline-block;background-color:#DDF5E6;color:#166534;font-size:12px;font-weight:700;padding:3px 9px;border-radius:999px;">Sudah Mengisi</span>
                @endif
            </td>
        </tr>
    </table>

    <div style="text-align:center;margin:20px 0 6px;">
        @if ($belumCheckOut)
            <a href="{{ $presensiUrl }}" style="display:inline-block;background-color:#0F2C59;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 18px;border-radius:8px;margin:4px;">
                Check-out Presensi
            </a>
        @endif
        @if ($belumIsiLogbook)
            <a href="{{ $logbookUrl }}" style="display:inline-block;background-color:#1D5D9B;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 18px;border-radius:8px;margin:4px;">
                Isi Logbook Hari Ini
            </a>
        @endif
    </div>
@endsection

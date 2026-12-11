@extends('emails.layouts.base')

@section('email-title', 'Pengingat Presensi Masuk PKL')
@section('email-header', 'Pengingat Presensi Masuk')

@section('email-body')
    <p style="margin:0 0 12px;">Halo <strong>{{ $user->name }}</strong>,</p>
    <p style="margin:0 0 16px;">
        Anda tercatat belum melakukan presensi untuk hari kerja <strong>{{ $tanggalLabel }}</strong>.
    </p>

    <div style="background-color:#FFF4CC;border:1px solid #fde68a;border-radius:10px;padding:12px 15px;margin-bottom:18px;font-size:13px;color:#854d0e;">
        Jam masuk berlaku pukul <strong>{{ $jamMasuk }} WIB</strong>. Jangan lupa lakukan check-in atau catat izin/sakit jika berhalangan hadir.
    </div>

    <div style="text-align:center;margin:20px 0 6px;">
        <a href="{{ $presensiUrl }}" style="display:inline-block;background-color:#0F2C59;color:#ffffff;text-decoration:none;font-weight:600;font-size:14px;padding:11px 22px;border-radius:8px;">
            Presensi Sekarang
        </a>
    </div>
@endsection

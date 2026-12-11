<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Laporan Logbook PKL — Diskominfo Banyumas</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; color: #1e293b; background: #f8fafc; }
        .paper { max-width: 960px; margin: 1.5rem auto; background: #fff; padding: 2rem 2.25rem; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
        .kop { border-bottom: 3px double #0F2C59; padding-bottom: .9rem; margin-bottom: 1.25rem; }
        table th { background: #0F2C59 !important; color: #fff !important; font-weight: 600; font-size: .88rem; }
        table td { font-size: .88rem; vertical-align: top; }
        .logbook-row,
        .foto-dokumentasi-wrap {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .foto-dokumentasi {
            display: block;
            margin-top: .5rem;
            max-height: 150px;
            max-width: 240px;
            width: auto;
            height: auto;
            object-fit: contain;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 2px;
            background: #fff;
        }
        @media print {
            body { background: #fff; }
            .paper { box-shadow: none; margin: 0; padding: 0; max-width: 100%; }
            .no-print { display: none !important; }
            table th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    @php
        $queryFotoOn = array_merge(request()->query(), ['tampilkan_foto' => 1]);
        $queryFotoOff = array_merge(request()->query(), ['tampilkan_foto' => 0]);
    @endphp

    <div class="container py-3 no-print d-flex flex-wrap justify-content-between align-items-center gap-2" style="max-width:960px">
        <div class="btn-group btn-group-sm" role="group" aria-label="Pengaturan Foto Cetak">
            <a href="{{ route('logbooks.cetak', $queryFotoOn) }}"
               class="btn {{ $tampilkanFoto ? 'btn-dark' : 'btn-outline-secondary bg-white' }}">
                <i class="bi bi-image me-1"></i> Tampilkan Foto
            </a>
            <a href="{{ route('logbooks.cetak', $queryFotoOff) }}"
               class="btn {{ ! $tampilkanFoto ? 'btn-dark' : 'btn-outline-secondary bg-white' }}">
                <i class="bi bi-eye-slash me-1"></i> Tanpa Foto
            </a>
        </div>

        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm" style="background:#0F2C59;border:0" onclick="window.print()">
                <i class="bi bi-printer me-1"></i> Cetak / Simpan PDF
            </button>
            <button type="button" class="btn btn-light border btn-sm" onclick="window.close()">Tutup</button>
        </div>
    </div>

    <div class="paper">
        <div class="kop text-center">
            <div class="fw-bold text-uppercase" style="letter-spacing:.4px;color:#0F2C59">
                {{ config('pkl.instansi') }}
            </div>
            <h5 class="fw-bold mt-2 mb-0">LAPORAN LOGBOOK KEGIATAN PKL</h5>
        </div>

        <table class="table table-borderless table-sm mb-3" style="max-width:600px">
            <tr>
                <td style="width:165px" class="text-muted">Anggota</td>
                <td style="width:12px">:</td>
                <td class="fw-semibold">{{ $anggota ? $anggota->name : 'Seluruh Anggota PKL' }}</td>
            </tr>
            <tr>
                <td class="text-muted">Bidang Penempatan</td>
                <td>:</td>
                <td>{{ $bidang ? $bidang->nama_bidang : 'Bidang Aplikasi Informatika' }}</td>
            </tr>
            <tr>
                <td class="text-muted">Tanggal Cetak</td>
                <td>:</td>
                <td>{{ now()->translatedFormat('d F Y, H:i') }} WIB</td>
            </tr>
        </table>

        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th class="text-center" style="width:45px">No</th>
                    <th style="width:125px">Tanggal</th>
                    @if (! $anggota)
                        <th style="width:155px">Nama Anggota</th>
                    @endif
                    <th style="width:170px">Bidang</th>
                    <th>Judul &amp; Deskripsi Kegiatan</th>
                    <th class="text-center" style="width:85px">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logbooks as $item)
                    <tr class="logbook-row">
                        <td class="text-center">{{ $loop->iteration }}</td>
                        <td>{{ $item->tanggal->translatedFormat('d F Y') }}</td>
                        @if (! $anggota)
                            <td>{{ $item->user?->name ?? 'Data lama' }}</td>
                        @endif
                        <td>{{ $item->bidang?->nama_bidang ?? 'Bidang Aplikasi Informatika' }}</td>
                        <td>
                            <div class="fw-semibold">{{ $item->judul_kegiatan }}</div>
                            <div class="text-muted" style="white-space:pre-line">{{ $item->deskripsi_kegiatan }}</div>
                            @if ($tampilkanFoto && $item->foto)
                                <div class="foto-dokumentasi-wrap">
                                    <img src="{{ $item->fotoUrl() }}" alt="Dokumentasi {{ $item->judul_kegiatan }}" class="foto-dokumentasi">
                                </div>
                            @endif
                        </td>
                        <td class="text-center">{{ $item->status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ $anggota ? 5 : 6 }}" class="text-center text-muted py-4">Tidak ada data kegiatan.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</body>
</html>

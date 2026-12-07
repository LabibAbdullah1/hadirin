<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji {{ $slipGaji->periode->kode_periode }} - {{ $slipGaji->karyawan->nik_karyawan }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #3c3c3c; margin: 24px; }
        .header { border-bottom: 2px solid #58cc02; padding-bottom: 12px; margin-bottom: 16px; }
        .title { font-size: 18px; font-weight: bold; margin: 0; }
        .subtitle { font-size: 11px; color: #777777; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .meta td { padding: 4px 0; }
        .items th, .items td { border-bottom: 1px solid #e5e5e5; padding: 7px 6px; text-align: left; }
        .items th { background: #f7f7f7; font-size: 11px; color: #525252; }
        .right { text-align: right !important; }
        .mono { font-family: DejaVu Sans Mono, monospace; }
        .total-box { background: #f0fdf4; border: 2px solid #58cc02; padding: 12px; text-align: right; margin-bottom: 14px; }
        .total-label { font-size: 11px; color: #245200; font-weight: bold; }
        .total-value { font-size: 18px; font-weight: bold; color: #1f3b00; margin-top: 4px; }
        .note { background: #f7f7f7; border: 1px solid #e5e5e5; padding: 10px; font-size: 11px; color: #525252; }
    </style>
</head>
<body>
    <div class="header">
        <p class="title">Hadirin HRIS — Slip Gaji Bulanan</p>
        <p class="subtitle">Periode {{ $slipGaji->periode->kode_periode }} · Status: {{ $slipGaji->periode->status_periode }}</p>
    </div>

    <table class="meta">
        <tr>
            <td style="width: 22%; color: #777777;">NIK / Nama</td>
            <td style="width: 38%; font-weight: bold;">{{ $slipGaji->karyawan->nik_karyawan }} · {{ $slipGaji->karyawan->nama_lengkap }}</td>
            <td style="width: 18%; color: #777777;">PTKP</td>
            <td style="width: 22%;">{{ $slipGaji->karyawan->kode_ptkp }}</td>
        </tr>
        <tr>
            <td style="color: #777777;">Unit / Jabatan</td>
            <td>{{ $slipGaji->karyawan->unit->nama_unit }} · {{ $slipGaji->karyawan->jabatan->nama_jabatan }}</td>
            <td style="color: #777777;">No. Rekening</td>
            <td class="mono">{{ $slipGaji->karyawan->no_rekening }}</td>
        </tr>
        <tr>
            <td style="color: #777777;">Kehadiran</td>
            <td colspan="3">Hadir {{ $slipGaji->hari_hadir }} hr · Terlambat {{ $slipGaji->hari_terlambat }} hr · Cuti {{ $slipGaji->hari_cuti }} hr · Alpha {{ $slipGaji->hari_alpha }} hr</td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Komponen Gaji</th>
                <th>Jenis</th>
                <th>Keterangan</th>
                <th class="right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($slipGaji->details as $d)
                <tr>
                    <td>{{ $d->komponen->nama_komponen }}</td>
                    <td>{{ $d->komponen->jenis }}</td>
                    <td style="color: #777777;">{{ $d->keterangan }}</td>
                    <td class="right mono" style="font-weight: bold; color: {{ $d->komponen->jenis === 'POTONGAN' ? '#b91c1c' : '#245200' }};">
                        {{ $d->komponen->jenis === 'POTONGAN' ? '-' : '+' }} Rp {{ number_format((float) $d->nominal, 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-box">
        <div class="total-label">GAJI BERSIH DITERIMA</div>
        <div class="total-value mono">Rp {{ number_format((float) $slipGaji->gaji_bersih, 0, ',', '.') }}</div>
    </div>

    <div class="note">
        <strong>Catatan Pembayaran:</strong> Gaji dikirim melalui transfer bank ke nomor rekening terdaftar ({{ $slipGaji->karyawan->no_rekening }}), kecuali bonus khusus di luar catatan gaji.
    </div>
</body>
</html>

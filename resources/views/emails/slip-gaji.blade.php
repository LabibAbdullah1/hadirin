<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Slip Gaji {{ $slipGaji->periode->kode_periode }}</title>
</head>
<body style="margin:0;padding:24px;background:#f7f7f7;font-family:Arial,Helvetica,sans-serif;color:#3c3c3c;">
    <div style="max-width:600px;margin:0 auto;background:#ffffff;border:2px solid #e5e5e5;border-radius:12px;padding:24px;">
        <h2 style="margin:0 0 4px;font-size:18px;color:#3c3c3c;">Slip Gaji Bulanan — Hadirin HRIS</h2>
        <p style="margin:0 0 16px;font-size:13px;color:#777777;">
            Periode {{ $slipGaji->periode->kode_periode }} ({{ $slipGaji->periode->status_periode }})
        </p>

        <table style="width:100%;border-collapse:collapse;margin-bottom:16px;font-size:13px;">
            <tr>
                <td style="padding:4px 0;color:#777777;">NIK / Nama</td>
                <td style="padding:4px 0;text-align:right;font-weight:bold;">{{ $slipGaji->karyawan->nik_karyawan }} · {{ $slipGaji->karyawan->nama_lengkap }}</td>
            </tr>
            <tr>
                <td style="padding:4px 0;color:#777777;">Unit / Jabatan</td>
                <td style="padding:4px 0;text-align:right;">{{ $slipGaji->karyawan->unit->nama_unit }} · {{ $slipGaji->karyawan->jabatan->nama_jabatan }}</td>
            </tr>
            <tr>
                <td style="padding:4px 0;color:#777777;">Rekening Transfer Bank</td>
                <td style="padding:4px 0;text-align:right;font-family:monospace;font-weight:bold;">{{ $slipGaji->karyawan->no_rekening }}</td>
            </tr>
        </table>

        <div style="border:2px solid #e5e5e5;border-radius:10px;padding:12px;margin-bottom:16px;">
            <p style="margin:0 0 8px;font-size:13px;font-weight:bold;">Rincian Komponen Gaji</p>
            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                @foreach ($slipGaji->details as $d)
                    <tr>
                        <td style="padding:6px 0;border-top:1px solid #e5e5e5;">{{ $d->komponen->nama_komponen }}</td>
                        <td style="padding:6px 0;border-top:1px solid #e5e5e5;text-align:right;font-family:monospace;font-weight:bold;color:{{ $d->komponen->jenis === 'POTONGAN' ? '#b91c1c' : '#245200' }};">
                            {{ $d->komponen->jenis === 'POTONGAN' ? '-' : '+' }} Rp {{ number_format((float) $d->nominal, 0, ',', '.') }}
                        </td>
                    </tr>
                @endforeach
            </table>
        </div>

        <div style="background:#58cc02;border-radius:10px;padding:14px;text-align:right;color:#1f3b00;margin-bottom:16px;">
            <span style="display:block;font-size:12px;font-weight:bold;">Gaji Bersih Ditransfer</span>
            <span style="font-size:20px;font-weight:bold;font-family:monospace;">Rp {{ number_format((float) $slipGaji->gaji_bersih, 0, ',', '.') }}</span>
        </div>

        <p style="margin:0;font-size:12px;color:#525252;line-height:1.5;background:#f7f7f7;border:1px solid #e5e5e5;border-radius:8px;padding:10px;">
            Catatan pembayaran: Gaji dikirim melalui transfer bank ke nomor rekening terdaftar ({{ $slipGaji->karyawan->no_rekening }}), kecuali bonus khusus di luar catatan gaji.
        </p>
    </div>
</body>
</html>

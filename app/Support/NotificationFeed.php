<?php

namespace App\Support;

use App\Models\JadwalShift;
use App\Models\LogAktivitasHris;
use App\Models\PengajuanCuti;
use App\Models\PenggunaSistem;
use App\Models\PeriodeGaji;
use App\Models\SaldoCuti;
use App\Models\SlipGaji;
use Illuminate\Support\Facades\Cache;

class NotificationFeed
{
    public static function forUser(?PenggunaSistem $user): array
    {
        if (! $user) {
            return ['count' => 0, 'unread_count' => 0, 'signature' => '', 'items' => []];
        }

        $items = [];

        if ($user->isHrAdmin()) {
            $pendingCuti = PengajuanCuti::where('status_pengajuan', 'MENUNGGU')->count();
            if ($pendingCuti > 0) {
                $items[] = [
                    'title' => "{$pendingCuti} pengajuan cuti menunggu persetujuan",
                    'desc' => 'Tinjau permohonan cuti karyawan agar jadwal shift otomatis diperbarui.',
                    'url' => route('cuti.index', ['status' => 'MENUNGGU']),
                    'variant' => 'yellow',
                ];
            }

            $draftPeriode = PeriodeGaji::where('status_periode', 'DRAFT')->orderByDesc('kode_periode')->first();
            if ($draftPeriode) {
                $items[] = [
                    'title' => "Periode gaji {$draftPeriode->kode_periode} masih DRAFT",
                    'desc' => 'Periksa estimasi gaji realtime lalu lakukan finalisasi payroll.',
                    'url' => route('payroll.index', ['periode' => $draftPeriode->kode_periode]),
                    'variant' => 'blue',
                ];
            }

            $alphaHariIni = JadwalShift::whereDate('tanggal_kerja', today())->where('status_kehadiran', 'ALPHA')->count();
            if ($alphaHariIni > 0) {
                $items[] = [
                    'title' => "{$alphaHariIni} karyawan berstatus ALPHA hari ini",
                    'desc' => 'Cek terminal absensi atau rekap kehadiran unit.',
                    'url' => route('laporan.persentase-kehadiran'),
                    'variant' => 'red',
                ];
            }

            $recentAudit = LogAktivitasHris::orderByDesc('waktu_log')->first();
            if ($recentAudit) {
                $items[] = [
                    'title' => "Aktivitas terbaru: {$recentAudit->aksi} ({$recentAudit->nama_tabel})",
                    'desc' => $recentAudit->keterangan,
                    'url' => route('audit.index'),
                    'variant' => 'green',
                ];
            }
        } else {
            $karyawanId = $user->karyawan_id;
            if ($karyawanId) {
                $jadwalHariIni = JadwalShift::with('shift')
                    ->where('karyawan_id', $karyawanId)
                    ->whereDate('tanggal_kerja', today())
                    ->first();

                if ($jadwalHariIni && $jadwalHariIni->status_kehadiran === 'TERJADWAL') {
                    $items[] = [
                        'title' => 'Anda terjadwal bekerja hari ini (' . ($jadwalHariIni->shift?->kode_shift ?? 'Shift') . ')',
                        'desc' => 'Jangan lupa melakukan scan masuk pada Kiosk QR atau terminal absensi.',
                        'url' => route('absensi.index'),
                        'variant' => 'yellow',
                    ];
                }

                $cutiDiputus = PengajuanCuti::with('jenisCuti')
                    ->where('karyawan_id', $karyawanId)
                    ->whereIn('status_pengajuan', ['DISETUJUI', 'DITOLAK'])
                    ->orderByDesc('waktu_persetujuan')
                    ->first();

                if ($cutiDiputus) {
                    $items[] = [
                        'title' => "Pengajuan {$cutiDiputus->jenisCuti?->nama_cuti} {$cutiDiputus->status_pengajuan}",
                        'desc' => $cutiDiputus->tanggal_mulai->format('d M') . ' – ' . $cutiDiputus->tanggal_selesai->format('d M Y'),
                        'url' => route('cuti.index'),
                        'variant' => $cutiDiputus->status_pengajuan === 'DISETUJUI' ? 'green' : 'red',
                    ];
                }

                $slipFinal = SlipGaji::with('periode')
                    ->where('karyawan_id', $karyawanId)
                    ->whereHas('periode', fn ($q) => $q->where('status_periode', 'FINAL'))
                    ->orderByDesc('slip_id')
                    ->first();

                if ($slipFinal) {
                    $items[] = [
                        'title' => "Slip gaji periode {$slipFinal->periode->kode_periode} sudah terbit",
                        'desc' => 'Gaji bersih Rp ' . number_format((float) $slipFinal->gaji_bersih, 0, ',', '.'),
                        'url' => route('payroll.slip', $slipFinal),
                        'variant' => 'blue',
                    ];
                }

                $saldo = SaldoCuti::where('karyawan_id', $karyawanId)->orderByDesc('tahun')->first();
                if ($saldo && $saldo->sisa_kuota <= 3) {
                    $items[] = [
                        'title' => "Sisa kuota cuti Anda tinggal {$saldo->sisa_kuota} hari",
                        'desc' => "Periode tahun {$saldo->tahun}.",
                        'url' => route('cuti.index'),
                        'variant' => 'yellow',
                    ];
                }
            }
        }

        $signature = md5(json_encode($items));
        $seenSignature = Cache::get("notif-seen:{$user->user_id}");
        $unreadCount = ($seenSignature === $signature) ? 0 : count($items);

        return [
            'count' => count($items),
            'unread_count' => $unreadCount,
            'signature' => $signature,
            'items' => $items,
        ];
    }
}

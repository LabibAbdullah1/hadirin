<?php

namespace App\Mail;

use App\Models\SlipGaji;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SlipGajiMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public SlipGaji $slipGaji)
    {
        $this->slipGaji->loadMissing(['periode', 'karyawan.unit', 'karyawan.jabatan', 'details.komponen']);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "Slip Gaji Periode {$this->slipGaji->periode->kode_periode} - {$this->slipGaji->karyawan->nama_lengkap}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.slip-gaji',
        );
    }

    /**
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $slipGaji = $this->slipGaji->loadMissing(['periode', 'karyawan.unit', 'karyawan.jabatan', 'details.komponen']);
        $filename = "slip-gaji-{$slipGaji->periode->kode_periode}-{$slipGaji->karyawan->nik_karyawan}.pdf";

        return [
            Attachment::fromData(
                fn () => Pdf::loadView('operasional.payroll.slip-pdf', compact('slipGaji'))->output(),
                $filename
            )->withMime('application/pdf'),
        ];
    }
}

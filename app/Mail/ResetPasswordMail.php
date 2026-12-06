<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * E-mel tetapan semula kata laluan — teks Melayu, jenama AI Bijan.
 *
 * Dihantar segerak (tiada ShouldQueue): pengeluaran guna MAIL_MAILER=log
 * tanpa pekerja baris gilir, jadi e-mel mesti dihantar dalam permintaan ini.
 */
class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $token,
        public string $emailAddress,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tetapkan semula kata laluan AI Bijan',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.reset-password',
            with: [
                'resetUrl' => $this->resetUrl(),
                'expireMinutes' => (int) config('auth.passwords.users.expire', 60),
                'namaSyarikat' => config('app.name', 'AI Bijan'),
            ],
        );
    }

    public function resetUrl(): string
    {
        return url('/reset-password/'.$this->token.'?email='.urlencode($this->emailAddress));
    }
}

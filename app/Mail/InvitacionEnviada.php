<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Correo de invitación de cuenta.
 *
 * Se envía al usuario invitado con un enlace individual para establecer
 * su propia contraseña y activar su cuenta.
 *
 * El envío es síncrono (sin ShouldQueue) para que el controlador sepa
 * inmediatamente si el transporte de correo aceptó el mensaje. Si el envío
 * falla, se lanza una excepción y la invitación queda en estado pendiente
 * para poder reintentar, sin marcarse falsamente como enviada.
 */
class InvitacionEnviada extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $nombreDestinatario,
        public string $email,
        public string $urlActivacion,
        public \DateTimeInterface $expiraEn
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SIGO-NEXO - Invitación para activar su cuenta',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.invitacion',
            with: [
                'nombreDestinatario' => $this->nombreDestinatario,
                'email' => $this->email,
                'urlActivacion' => $this->urlActivacion,
                'expiraEn' => $this->expiraEn,
            ],
        );
    }
}

<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Correo de recuperación de contraseña.
 *
 * Se envía al usuario que solicitó restablecer su contraseña, con un enlace
 * individual para establecer una nueva contraseña.
 *
 * El envío es síncrono (sin ShouldQueue) para consistencia con la decisión
 * adoptada en la Etapa 2A.1: el controlador sabe inmediatamente si el
 * transporte aceptó el mensaje.
 */
class CodigoRecuperacion extends Mailable
{
    use Queueable;

    public function __construct(
        public string $nombreDestinatario,
        public string $email,
        public string $urlRecuperacion,
        public \DateTimeInterface $expiraEn
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'SIGO-NEXO - Recuperación de contraseña',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.recuperacion',
            with: [
                'nombreDestinatario' => $this->nombreDestinatario,
                'urlRecuperacion' => $this->urlRecuperacion,
                'expiraEn' => $this->expiraEn,
            ],
        );
    }
}

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIGO-NEXO - Invitación para activar su cuenta</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            line-height: 1.6;
            color: #334155;
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
        }
        .container {
            max-width: 600px;
            margin: 40px auto;
            padding: 20px;
            background-color: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
            text-decoration: none;
        }
        .logo span {
            color: #3b82f6;
        }
        h1 {
            color: #1e293b;
            font-size: 24px;
            margin-bottom: 20px;
        }
        p {
            color: #64748b;
            font-size: 16px;
            margin-bottom: 20px;
        }
        .button {
            display: inline-block;
            background-color: #3b82f6;
            color: #ffffff !important;
            text-decoration: none;
            padding: 14px 28px;
            border-radius: 8px;
            font-weight: 600;
            font-size: 16px;
            text-align: center;
        }
        .button:hover {
            background-color: #2563eb;
        }
        .details {
            background-color: #f1f5f9;
            border-radius: 8px;
            padding: 20px;
            margin: 30px 0;
        }
        .details p {
            margin: 5px 0;
            font-size: 14px;
            color: #64748b;
        }
        .details strong {
            color: #1e293b;
        }
        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e2e8f0;
            color: #94a3b8;
            font-size: 12px;
        }
        .warning {
            color: #dc2626;
            font-size: 14px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <a href="{{ config('app.url', '#') }}" class="logo">SIGO-<span style="color:#3b82f6;">NEXO</span></a>
        </div>

        <h1>Bienvenido a SIGO-NEXO</h1>

        <p>Hola <strong>{{ $nombreDestinatario }}</strong>,</p>

        <p>Un administrador le ha creado una cuenta en <strong>SIGO-NEXO - Auditoría de Tickets</strong>. Para comenzar a usar el sistema, debe establecer su propia contraseña.</p>

        <div class="details">
            <p><strong>Usuario:</strong> {{ $email }}</strong></p>
            <p><strong>Vencimiento de la invitación:</strong> {{ $expiraEn->format('d/m/Y H:i') }}</p>
            <p class="warning">Este enlace es personal y no debe compartirse. Solo puede usarse una vez.</p>
        </div>

        <p style="text-align: center;">
            <a href="{{ $urlActivacion }}" class="button">Establecer mi contraseña</a>
        </p>

        <p>Si no esperaba esta invitación, puede ignorar este mensaje. La invitación expirará el {{ $expiraEn->format('d/m/Y') }} y no podrá usarse después de esa fecha.</p>

        <div class="footer">
            <p>SIGO-NEXO - Sistema de auditoría de tickets y cuadrilla técnica<br>
            Esta es una notificación automática, no responda a este mensaje.</p>
        </div>
    </div>
</body>
</html>

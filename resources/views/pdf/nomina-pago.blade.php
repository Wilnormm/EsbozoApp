<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Comprobante de pago #{{ $payment->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1f2937;
            font-size: 12px;
            margin: 0;
            padding: 32px;
        }
        .header {
            width: 100%;
            display: table;
            margin-bottom: 28px;
        }
        .header .brand {
            display: table-cell;
            vertical-align: middle;
        }
        .header .brand .box {
            display: inline-block;
            width: 34px;
            height: 34px;
            vertical-align: middle;
        }
        .header .brand .wordmark {
            font-size: 18px;
            font-weight: bold;
            letter-spacing: 2px;
            margin-left: 10px;
            vertical-align: middle;
        }
        .header .meta {
            display: table-cell;
            text-align: right;
            vertical-align: middle;
        }
        .header .meta .code {
            font-size: 20px;
            font-weight: bold;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #9ca3af;
            margin-bottom: 6px;
        }
        .cols {
            width: 100%;
            display: table;
            margin-bottom: 24px;
        }
        .cols .col {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            padding-right: 16px;
        }
        .cols .col p {
            margin: 2px 0;
        }
        .total-row {
            width: 100%;
            display: table;
            margin-top: 24px;
            border-top: 1px solid #e5e7eb;
            padding-top: 16px;
        }
        .total-row .spacer {
            display: table-cell;
            width: 65%;
        }
        .total-row .amount {
            display: table-cell;
            width: 35%;
            text-align: right;
        }
        .total-row .amount .label {
            font-size: 10px;
            text-transform: uppercase;
            color: #9ca3af;
        }
        .total-row .amount .value {
            font-size: 24px;
            font-weight: bold;
            color: #FD4F3F;
        }
        .footer {
            margin-top: 40px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">
            <img class="box" src="{{ public_path('images/logo-icon.svg') }}" alt="Esbozo">
            <span class="wordmark">ESBOZO</span>
        </div>
        <div class="meta">
            <div class="code">Comprobante #{{ $payment->id }}</div>
        </div>
    </div>

    <div class="cols">
        <div class="col">
            <p class="section-title">Empleado</p>
            {{-- $payment->user puede ser null si el empleado fue eliminado (SoftDeletes en
                 App\Models\User) — el historial de pago se conserva igual. --}}
            <p><strong>{{ $payment->user?->name ?? 'Empleado eliminado' }}</strong></p>
            @if ($payment->user?->email)
                <p>{{ $payment->user->email }}</p>
            @endif
        </div>
        <div class="col">
            <p class="section-title">Detalles del pago</p>
            <p>Concepto: {{ $payment->concept }}</p>
            <p>Fecha de pago: {{ $payment->payment_date->format('d/m/Y') }}</p>
        </div>
    </div>

    @if ($payment->notes)
        <p class="section-title">Notas</p>
        <p>{{ $payment->notes }}</p>
    @endif

    <div class="total-row">
        <div class="spacer"></div>
        <div class="amount">
            <div class="label">Monto pagado</div>
            <div class="value">${{ number_format((float) $payment->amount, 2) }}</div>
        </div>
    </div>

    <div class="footer">
        Esbozo — Agencia de diseño &middot; Comprobante generado automáticamente, no requiere firma.
    </div>
</body>
</html>

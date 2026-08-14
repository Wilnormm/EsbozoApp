<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Cotización{{ $cliente ? ' - '.$cliente->name : '' }}</title>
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
        .header .brand .company-info {
            margin-top: 6px;
            font-size: 10px;
            line-height: 1.5;
            color: #6b7280;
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
        table.items {
            width: 100%;
            border-collapse: collapse;
            margin-top: 8px;
        }
        table.items thead th {
            text-align: left;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #9ca3af;
            border-bottom: 1px solid #e5e7eb;
            padding: 8px 6px;
        }
        table.items tbody td {
            padding: 8px 6px;
            border-bottom: 1px solid #f3f4f6;
        }
        table.items td.num, table.items th.num {
            text-align: right;
        }
        .total-row {
            width: 100%;
            display: table;
            margin-top: 16px;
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
            font-size: 20px;
            font-weight: bold;
            color: #FD4F3F;
        }
        .footer {
            margin-top: 40px;
            font-size: 10px;
            color: #9ca3af;
            text-align: center;
        }
        .validez {
            margin-top: 8px;
            font-size: 10px;
            color: #9ca3af;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="brand">
            <img class="box" src="{{ public_path('images/logo-icon.svg') }}" alt="Esbozo">
            <span class="wordmark">ESBOZO</span>
            <div class="company-info">
                RUT 901729079<br>
                Calle 9 #80F – 14<br>
                Bogotá – Colombia<br>
                +57 322 8240828
            </div>
        </div>
        <div class="meta">
            <div class="code">Cotización</div>
            <div>{{ now()->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</div>
        </div>
    </div>

    @if ($cliente)
        <div class="cols">
            <div class="col">
                <p class="section-title">Cotización para</p>
                <p><strong>{{ $cliente->name }}</strong></p>
                @if ($cliente->email)
                    <p>{{ $cliente->email }}</p>
                @endif
                @if ($cliente->phone)
                    <p>{{ $cliente->phone }}</p>
                @endif
            </div>
        </div>
    @endif

    <p class="section-title">Servicios cotizados</p>
    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="num">Cantidad</th>
                <th class="num">Precio</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($items as $item)
                <tr>
                    <td>{{ $item['description'] !== '' ? $item['description'] : 'Servicio' }}</td>
                    <td class="num">{{ number_format((float) $item['cantidad'], 2) }} {{ $item['unidad'] === 'dias' ? 'días' : 'horas' }}</td>
                    <td class="num">${{ number_format((float) $item['precio'], 2) }} {{ $currency }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-row">
        <div class="spacer"></div>
        <div class="amount">
            <div class="label">Total ({{ $currency }})</div>
            <div class="value">${{ number_format($total, 2) }}</div>
        </div>
    </div>

    <p class="validez">Esta cotización es una estimación y no representa una factura — los precios pueden variar según el alcance final del proyecto.</p>

    <div class="footer">
        Esbozo — Agencia de diseño
    </div>
</body>
</html>

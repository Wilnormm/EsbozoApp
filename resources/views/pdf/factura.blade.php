<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Factura {{ $invoice->code }}</title>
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
        .status-badge {
            display: inline-block;
            margin-top: 4px;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            background-color: #f3f4f6;
            color: #4b5563;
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
            <div class="code">#{{ $invoice->code }}</div>
            <span class="status-badge">{{ ucfirst(str_replace('_', ' ', $invoice->status)) }}</span>
        </div>
    </div>

    <div class="cols">
        <div class="col">
            <p class="section-title">Datos del cliente</p>
            <p><strong>{{ $invoice->client_name }}</strong></p>
            <p>{{ $invoice->client_tax_id }}</p>
            @if ($invoice->client_address)
                <p>{{ $invoice->client_address }}</p>
            @endif
            @if ($invoice->client_city || $invoice->client_country)
                <p>{{ $invoice->client_city }}{{ $invoice->client_city && $invoice->client_country ? ', ' : '' }}{{ $invoice->client_country }}</p>
            @endif
            <p>{{ $invoice->client_phone }}</p>
            <p>{{ $invoice->client_email }}</p>
        </div>
        <div class="col">
            <p class="section-title">Detalles de facturación</p>
            <p>Fecha de emisión: {{ $invoice->issue_date->format('d/m/Y') }}</p>
            <p>Fecha de vencimiento: {{ $invoice->due_date?->format('d/m/Y') ?? 'N/A' }}</p>
            <p>Método de pago: {{ \App\Models\Invoice::metodosPagoLabels()[$invoice->payment_method] ?? ucfirst($invoice->payment_method) }}</p>
            <p>Moneda: {{ $invoice->currency }}</p>
        </div>
    </div>

    <p class="section-title">Servicio facturado</p>
    <table class="items">
        <thead>
            <tr>
                <th>Descripción</th>
                <th class="num">Cantidad</th>
                <th class="num">Valor unitario</th>
                <th class="num">Valor total</th>
            </tr>
        </thead>
        <tbody>
            {{-- unit_price/line_total se guardan siempre en USD (ver
                 Invoice::total) — se muestran convertidos a la divisa de la
                 factura con la tasa más reciente disponible (mismo criterio
                 que App\Livewire\Facturas\Index::formatearMonto()). --}}
            @foreach ($invoice->items as $item)
                <tr>
                    <td>
                        {{ $item->description }}
                        @if ($item->notes)
                            <br><span style="font-size: 10px; color: #6b7280;">{{ $item->notes }}</span>
                        @endif
                    </td>
                    <td class="num">{{ number_format((float) $item->quantity, 2) }}</td>
                    <td class="num">${{ number_format(\App\Models\ExchangeRate::convertFromUsd((float) $item->unit_price, $invoice->currency), 2) }}</td>
                    <td class="num">${{ number_format(\App\Models\ExchangeRate::convertFromUsd((float) $item->line_total, $invoice->currency), 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="total-row">
        <div class="spacer"></div>
        <div class="amount">
            <div class="label">Total ({{ $invoice->currency }})</div>
            <div class="value">${{ number_format(\App\Models\ExchangeRate::convertFromUsd((float) $invoice->total, $invoice->currency), 2) }}</div>
        </div>
    </div>

    <div class="footer">
        Esbozo — Agencia de diseño
    </div>
</body>
</html>

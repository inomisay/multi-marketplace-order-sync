@php
    $rawData = $order->raw_data ?? [];
    $shipmentAddress = $rawData['shipmentAddress'] ?? null;
    $invoiceAddress = $rawData['invoiceAddress'] ?? null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.order_detail_title', ['number' => $order->platform_order_number]) }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(120deg, #e0c3fc 0%, #8ec5fc 100%);
            min-height: 100vh;
            margin: 0;
            padding: 40px 20px;
            color: #2d3436;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            position: relative;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.25);
            padding: 10px 20px;
            border-radius: 25px;
            backdrop-filter: blur(10px);
            transition: all 0.3s;
        }
        .back-link:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: scale(1.05);
        }
        .card {
            background: rgba(255, 255, 255, 0.85);
            border-radius: 20px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
            backdrop-filter: blur(10px);
        }
        .card h2 {
            margin-top: 0;
            color: #6c5ce7;
            font-size: 1.8rem;
            border-bottom: 2px solid #6c5ce7;
            padding-bottom: 10px;
        }
        .card h3 {
            color: #6c5ce7;
            font-size: 1.3rem;
            margin-top: 25px;
            margin-bottom: 15px;
        }
        .two-column-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .detail-row {
            display: grid;
            grid-template-columns: 180px 1fr;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .detail-label {
            font-weight: 600;
            color: #636e72;
        }
        .detail-value {
            color: #2d3436;
        }
        .badge {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .badge-platform {
            background: #FF9E9E;
            color: white;
        }
        .badge-status {
            background: #ffeaa7;
            color: #2d3436;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        .items-table th {
            background: rgba(108, 92, 231, 0.1);
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #6c5ce7;
        }
        .items-table td {
            padding: 12px;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        .address-box {
            background: rgba(108, 92, 231, 0.05);
            padding: 15px;
            border-radius: 10px;
            margin-top: 10px;
        }
        .lang-switcher {
            position: absolute;
            right: 0;
            top: 10px;
            display: flex;
            gap: 10px;
        }
        .lang-link {
            text-decoration: none;
            font-size: 1.2rem;
            transition: transform 0.2s;
            opacity: 0.7;
            color: #6c5ce7;
            font-weight: 400;
        }
        .lang-link:hover,
        .lang-link.active {
            opacity: 1;
            transform: scale(1.15);
            color: #2d3436;
        }
        @media (max-width: 768px) {
            .two-column-grid {
                grid-template-columns: 1fr;
            }
            .detail-row {
                grid-template-columns: 1fr;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="lang-switcher">
            <a href="/language/en" class="lang-link {{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
            <a href="/language/tr" class="lang-link {{ app()->getLocale() === 'tr' ? 'active' : '' }}">TR</a>
        </div>
        <a href="/orders" class="back-link">← {{ __('messages.back_to_orders') }}</a>

        <!-- Order Summary -->
        <div class="card">
            <h2>{{ __('messages.order_summary') }}</h2>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.table_order') }}:</div>
                <div class="detail-value">#{{ $order->platform_order_number }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.platform_label') }}:</div>
                <div class="detail-value"><span class="badge badge-platform">{{ strtoupper($order->platform) }}</span></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.status_label') }}:</div>
                <div class="detail-value"><span class="badge badge-status">{{ $order->platform_status }}</span></div>
            </div>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.order_date_label') }}:</div>
                <div class="detail-value">{{ $order->order_date->format('F d, Y H:i:s') }}</div>
            </div>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.integration_label') }}:</div>
                <div class="detail-value">{{ $order->integration->name ?? __('messages.unknown') }}</div>
            </div>
            @if(isset($rawData['deliveryType']))
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.delivery_type') }}:</div>
                <div class="detail-value">{{ ucfirst($rawData['deliveryType']) }}</div>
            </div>
            @endif
            @if(isset($rawData['fastDelivery']) && $rawData['fastDelivery'])
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.fast_delivery') }}:</div>
                <div class="detail-value">✓ {{ __('messages.yes') }}</div>
            </div>
            @endif
        </div>

        <!-- Customer & Addresses -->
        <div class="card">
            <h2>{{ __('messages.customer_information') }}</h2>
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.customer_name') }}:</div>
                <div class="detail-value"><strong>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</strong></div>
            </div>
            @if(isset($rawData['customerEmail']))
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.email') }}:</div>
                <div class="detail-value">{{ $rawData['customerEmail'] }}</div>
            </div>
            @endif

            @if($shipmentAddress)
            <h3>{{ __('messages.shipment_address') }}</h3>
            <div class="address-box">
                <strong>{{ $shipmentAddress['fullName'] ?? ($shipmentAddress['firstName'] . ' ' . $shipmentAddress['lastName']) }}</strong><br>
                {{ $shipmentAddress['fullAddress'] ?? $shipmentAddress['address1'] }}<br>
                @if(isset($shipmentAddress['address2']) && $shipmentAddress['address2'])
                {{ $shipmentAddress['address2'] }}<br>
                @endif
                {{ $shipmentAddress['neighborhood'] ?? '' }} {{ $shipmentAddress['district'] ?? '' }}/{{ $shipmentAddress['city'] ?? '' }}<br>
                @if(isset($shipmentAddress['postalCode']))
                {{ __('messages.postal_code') }}: {{ $shipmentAddress['postalCode'] }}<br>
                @endif
                {{ __('messages.phone') }}: {{ $shipmentAddress['phone'] ?? __('messages.not_available') }}<br>
                @if(isset($shipmentAddress['email']))
                {{ __('messages.email') }}: {{ $shipmentAddress['email'] }}
                @endif
            </div>
            @endif

            @if($invoiceAddress && $invoiceAddress != $shipmentAddress)
            <h3>{{ __('messages.invoice_address') }}</h3>
            <div class="address-box">
                <strong>{{ $invoiceAddress['fullName'] ?? ($invoiceAddress['firstName'] . ' ' . $invoiceAddress['lastName']) }}</strong><br>
                {{ $invoiceAddress['fullAddress'] ?? $invoiceAddress['address1'] }}<br>
                @if(isset($invoiceAddress['address2']) && $invoiceAddress['address2'])
                {{ $invoiceAddress['address2'] }}<br>
                @endif
                {{ $invoiceAddress['neighborhood'] ?? '' }} {{ $invoiceAddress['district'] ?? '' }}/{{ $invoiceAddress['city'] ?? '' }}<br>
                @if(isset($invoiceAddress['postalCode']))
                {{ __('messages.postal_code') }}: {{ $invoiceAddress['postalCode'] }}<br>
                @endif
                @if(isset($invoiceAddress['invoiceTaxNumber']) && $invoiceAddress['invoiceTaxNumber'])
                {{ __('messages.tax_number') }}: {{ $invoiceAddress['invoiceTaxNumber'] }}<br>
                {{ __('messages.tax_office') }}: {{ $invoiceAddress['invoiceTaxOffice'] ?? __('messages.not_available') }}<br>
                @endif
            </div>
            @endif
        </div>

        <!-- Order Items with Details -->
        <div class="card">
            <h2>{{ __('messages.order_items') }}</h2>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>{{ __('messages.product') }}</th>
                        <th>{{ __('messages.sku') }}</th>
                        <th>{{ __('messages.quantity') }}</th>
                        <th>{{ __('messages.unit_price') }}</th>
                        <th>{{ __('messages.discount') }}</th>
                        <th>{{ __('messages.vat') }}</th>
                        <th>{{ __('messages.total') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->items as $item)
                    @php
                        $lineData = null;
                        if (isset($rawData['lines'])) {
                            foreach ($rawData['lines'] as $line) {
                                if ($line['sku'] == $item->sku) {
                                    $lineData = $line;
                                    break;
                                }
                            }
                        }
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $item->product_name }}</strong>
                            @if($lineData && isset($lineData['barcode']))
                            <br><small style="color: #636e72;">{{ __('messages.barcode') }}: {{ $lineData['barcode'] }}</small>
                            @endif
                        </td>
                        <td>{{ $item->sku ?? __('messages.not_available') }}</td>
                        <td>{{ $item->quantity }}</td>
                        <td>{{ number_format($item->unit_price, 2) }} {{ $item->currency }}</td>
                        <td>
                            @if($lineData && isset($lineData['discount']) && $lineData['discount'] > 0)
                                {{ number_format($lineData['discount'], 2) }} {{ $item->currency }}
                            @else
                                -
                            @endif
                        </td>
                        <td>
                            @if($lineData && isset($lineData['vatRate']))
                                %{{ $lineData['vatRate'] }}
                                @if(isset($lineData['vatBaseAmount']))
                                <br><small>({{ number_format($lineData['vatBaseAmount'], 2) }} {{ $item->currency }})</small>
                                @endif
                            @else
                                -
                            @endif
                        </td>
                        <td><strong>{{ number_format($item->unit_price * $item->quantity, 2) }} {{ $item->currency }}</strong></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Price Summary -->
        <div class="card">
            <h2>{{ __('messages.price_summary') }}</h2>
            @if(isset($rawData['grossAmount']))
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.gross_amount') }}:</div>
                <div class="detail-value">{{ number_format($rawData['grossAmount'], 2) }} {{ $order->currency }}</div>
            </div>
            @endif
            @if(isset($rawData['totalDiscount']) && $rawData['totalDiscount'] > 0)
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.total_discount') }}:</div>
                <div class="detail-value" style="color: #e74c3c;">-{{ number_format($rawData['totalDiscount'], 2) }} {{ $order->currency }}</div>
            </div>
            @endif
            @if(isset($rawData['totalTyDiscount']) && $rawData['totalTyDiscount'] > 0)
            <div class="detail-row">
                <div class="detail-label">{{ __('messages.platform_discount') }}:</div>
                <div class="detail-value" style="color: #e74c3c;">-{{ number_format($rawData['totalTyDiscount'], 2) }} {{ $order->currency }}</div>
            </div>
            @endif
            <div class="detail-row" style="border-top: 2px solid #6c5ce7; padding-top: 15px; margin-top: 10px;">
                <div class="detail-label">{{ __('messages.total_price') }}:</div>
                <div class="detail-value"><strong style="font-size: 1.5rem; color: #6c5ce7;">{{ number_format($order->total_price, 2) }} {{ $order->currency }}</strong></div>
            </div>
        </div>

        <!-- Package History -->
        @if(isset($rawData['packageHistories']) && count($rawData['packageHistories']) > 0)
        <div class="card">
            <h2>{{ __('messages.package_history') }}</h2>
            <table class="items-table">
                <thead>
                    <tr>
                        <th>{{ __('messages.date') }}</th>
                        <th>{{ __('messages.status_label') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($rawData['packageHistories'] as $history)
                    <tr>
                        <td>{{ isset($history['createdDate']) ? date('F d, Y H:i:s', $history['createdDate'] / 1000) : __('messages.not_available') }}</td>
                        <td><span class="badge badge-status">{{ $history['status'] ?? __('messages.unknown') }}</span></td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</body>
</html>

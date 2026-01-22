<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.dashboard_title') }} - Dashboard</title>
    <!-- Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #FFB7B2 0%, #FF9E9E 100%);
            --background-gradient: linear-gradient(120deg, #e0c3fc 0%, #8ec5fc 100%);
            --glass-bg: rgba(255, 255, 255, 0.75);
            --glass-border: 1px solid rgba(255, 255, 255, 0.5);
            --text-color: #636e72;
            --heading-color: #2d3436;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background-gradient);
            min-height: 100vh;
            margin: 0;
            padding: 40px;
            color: var(--text-color);
            display: flex;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 1100px;
            position: relative;
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
            color: white;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        .home-link {
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            text-decoration: none;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.2);
            padding: 8px 15px;
            border-radius: 20px;
            backdrop-filter: blur(5px);
            transition: all 0.3s;
        }

        .home-link:hover {
            background: rgba(255, 255, 255, 0.4);
            transform: translateY(-50%) scale(1.05);
        }

        .header h1 {
            font-weight: 600;
            font-size: 2.5rem;
            margin: 0;
        }

        .header p {
            font-weight: 300;
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Language Switcher */
        .lang-switcher {
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            display: flex;
            gap: 10px;
        }

        .lang-link {
            text-decoration: none;
            font-size: 1.2rem;
            transition: transform 0.2s;
            opacity: 0.7;
        }

        .lang-link:hover,
        .lang-link.active {
            opacity: 1;
            transform: scale(1.2);
        }

        /* Control Bar */
        .control-bar {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: var(--glass-border);
            border-radius: 50px;
            padding: 10px 20px;
            margin-bottom: 30px;
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
        }

        .search-input {
            flex-grow: 1;
            border: none;
            background: transparent;
            padding: 10px;
            font-family: inherit;
            font-size: 1rem;
            color: var(--heading-color);
            outline: none;
            min-width: 200px;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .filter-select,
        .date-input {
            padding: 8px 15px;
            border-radius: 20px;
            border: 1px solid rgba(0, 0, 0, 0.1);
            background: rgba(255, 255, 255, 0.6);
            font-family: inherit;
            color: var(--text-color);
            outline: none;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background 0.2s;
        }

        .filter-select:hover,
        .date-input:hover {
            background: rgba(255, 255, 255, 0.9);
        }

        .filter-btn {
            border: none;
            background: #FF9E9E;
            color: white;
            padding: 10px 25px;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
        }

        .filter-btn:hover {
            transform: scale(1.05);
        }

        /* Table Styles */
        .table-container {
            background: var(--glass-bg);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: var(--glass-border);
            border-radius: 20px;
            padding: 25px;
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.07);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }

        th {
            text-align: left;
            padding: 15px;
            color: var(--heading-color);
            font-weight: 600;
            border-bottom: 2px solid rgba(0, 0, 0, 0.05);
        }

        td {
            padding: 15px;
            border-bottom: 1px solid rgba(0, 0, 0, 0.03);
            vertical-align: middle;
        }

        tr:last-child td {
            border-bottom: none;
        }

        tr:hover td {
            background: rgba(255, 255, 255, 0.3);
        }

        .platform-badge {
            background: #FF9E9E;
            color: white;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
            text-transform: uppercase;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-created {
            background: #ffeaa7;
            color: #fdcb6e;
        }

        .status-shipped {
            background: #81ecec;
            color: #00cec9;
        }

        .status-delivered {
            background: #74b9ff;
            color: #0984e3;
        }

        .status-cancelled {
            background: #ff7675;
            color: white;
        }

        .price-tag {
            font-weight: 700;
            color: #2d3436;
        }

        .pagination {
            margin-top: 20px;
            display: flex;
            justify-content: center;
        }

        .pagination nav {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .pagination nav ul {
            display: flex;
            align-items: center;
            gap: 10px;
            list-style: none;
            margin: 0;
            padding: 0;
        }

        .pagination nav li {
            list-style: none;
        }

        .pagination nav a,
        .pagination nav span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 8px 14px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.85);
            color: #6c5ce7;
            font-weight: 600;
            border: 1px solid rgba(108, 92, 231, 0.15);
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(108, 92, 231, 0.12);
            transition: transform 0.15s, box-shadow 0.15s, background 0.15s;
        }

        .pagination nav a:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 18px rgba(108, 92, 231, 0.18);
            background: rgba(255, 255, 255, 0.98);
        }

        .pagination nav span[aria-disabled="true"] {
            opacity: 0.4;
            cursor: not-allowed;
            box-shadow: none;
        }

        .empty-state {
            text-align: center;
            padding: 40px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <a href="/" class="home-link">← {{ __('messages.home') }}</a>

            <div class="lang-switcher">
                <a href="/language/en" class="lang-link {{ app()->getLocale() == 'en' ? 'active' : '' }}">EN</a>
                <a href="/language/tr" class="lang-link {{ app()->getLocale() == 'tr' ? 'active' : '' }}">TR</a>
            </div>

            <h1>🌸 {{ __('messages.dashboard_title') }} 🌸</h1>
            <p>{{ __('messages.dashboard_subtitle') }}</p>
        </div>

        <form action="{{ url('/dashboard') }}" method="GET" class="control-bar">
            <!-- Search -->
            <input type="text" name="search" class="search-input" placeholder="{{ __('messages.search_placeholder') }}"
                value="{{ request('search') }}">

            <!-- Filters -->
            <div class="filter-group">
                <select name="status" class="filter-select">
                    <option value="">{{ __('messages.filter_status_all') }}</option>
                    <option value="Created" {{ request('status') == 'Created' ? 'selected' : '' }}>Created</option>
                    <option value="Shipped" {{ request('status') == 'Shipped' ? 'selected' : '' }}>Shipped</option>
                    <option value="Delivered" {{ request('status') == 'Delivered' ? 'selected' : '' }}>Delivered</option>
                    <option value="Cancelled" {{ request('status') == 'Cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>

                <input type="date" name="date" class="date-input" value="{{ request('date') }}">
            </div>

            <button type="submit" class="filter-btn">{{ __('messages.filter_btn') }}</button>
        </form>

        <div class="table-container">
            @if($orders->count() > 0)
                <table>
                    <thead>
                        <tr>
                            <th>{{ __('messages.table_order') }}</th>
                            <th>{{ __('messages.table_platform') }}</th>
                            <th>{{ __('messages.table_customer') }}</th>
                            <th>{{ __('messages.table_status') }}</th>
                            <th>{{ __('messages.table_date') }}</th>
                            <th>{{ __('messages.table_total') }}</th>
                            <th>{{ __('messages.table_items') }}</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($orders as $order)
                            <tr>
                                <td><strong>#{{ $order->platform_order_number }}</strong></td>
                                <td><span class="platform-badge">{{ $order->platform }}</span></td>
                                <td>{{ $order->customer_first_name }} {{ $order->customer_last_name }}</td>
                                <td>
                                    <span class="status-badge status-{{ strtolower($order->platform_status) }}">
                                        {{ ucfirst($order->platform_status) }}
                                    </span>
                                </td>
                                <td>{{ $order->order_date->format('M d, Y') }}<br><small>{{ $order->order_date->format('H:i') }}</small>
                                </td>
                                <td><span class="price-tag">{{ number_format($order->total_price, 2) }}
                                        {{ $order->currency }}</span></td>
                                <td style="font-size: 0.9em; color: #666;">
                                    @foreach($order->items as $item)
                                        <div>{{ $item->quantity }}x {{ $item->product_name }}</div>
                                    @endforeach
                                </td>
                                <td style="text-align: center;">
                                    <a href="{{ route('orders.show', $order->id) }}" style="font-size: 1.3rem; text-decoration: none; color: #6c5ce7; transition: transform 0.2s;"
                                       onmouseover="this.style.transform='scale(1.2)'" 
                                       onmouseout="this.style.transform='scale(1)'" 
                                       title="View full details">👁️</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                <div class="pagination">
                    {{ $orders->links('pagination::simple-default') }}
                </div>
            @else
                <div class="empty-state">
                    <h2>{{ __('messages.empty_title') }} ✨</h2>
                    <p>{{ __('messages.empty_text') }}</p>
                </div>
            @endif
        </div>
    </div>
</body>

</html>
@use('App\Support\Money')
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bookshop Inventory Report</title>
    <style>
        @page { margin: 24px 26px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111827; line-height: 1.35; }
        .header { background: #1a56db; color: #fff; padding: 16px 18px; border-radius: 8px; margin-bottom: 14px; }
        .header-brand { font-size: 9px; text-transform: uppercase; letter-spacing: 1.2px; opacity: 0.85; margin-bottom: 4px; }
        .header h1 { margin: 0; font-size: 18px; font-weight: bold; }
        .header-sub { margin-top: 5px; font-size: 9.5px; opacity: 0.92; }
        .header-meta { margin-top: 8px; padding-top: 8px; border-top: 1px solid rgba(255,255,255,0.25); font-size: 8.5px; opacity: 0.88; }
        .cards { width: 100%; border-collapse: separate; border-spacing: 8px 0; margin: 0 -8px 14px; }
        .cards td { width: 25%; vertical-align: top; border: 1px solid #e5e9f2; border-radius: 8px; padding: 10px 11px; background: #fff; }
        .card-label { font-size: 7.5px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.4px; color: #6b7280; margin-bottom: 5px; }
        .card-value { font-size: 13px; font-weight: bold; color: #111827; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
        table.data th { background: #1a56db; color: #fff; text-align: left; font-size: 8px; text-transform: uppercase; letter-spacing: 0.4px; padding: 7px 6px; }
        table.data th.num, table.data td.num { text-align: right; white-space: nowrap; }
        table.data td { padding: 6px; border-bottom: 1px solid #e5e9f2; font-size: 9px; }
        table.data tr:nth-child(even) td { background: #f8fafc; }
        table.data tfoot td { font-weight: bold; background: #e8f0fe; border-top: 1.5px solid #1a56db; padding: 8px 6px; }
        .out { color: #e02424; font-weight: bold; }
        .foot { margin-top: 20px; padding-top: 10px; border-top: 1px solid #e5e9f2; font-size: 8px; color: #9ca3af; text-align: center; }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-brand">Bookshop</div>
        <h1>Inventory Report</h1>
        <div class="header-sub">
            {{ $category_label }}
            @if ($q !== '') · Search: {{ $q }} @endif
            @if ($filter === 'low') · Out of stock @endif
            @if ($filter === 'inactive') · Inactive @endif
        </div>
        <div class="header-meta">Generated on {{ $generated_at->format('l, d F Y · h:i A') }}</div>
    </div>

    <table class="cards">
        <tr>
            <td>
                <div class="card-label">Items</div>
                <div class="card-value">{{ $item_count }}</div>
            </td>
            <td>
                <div class="card-label">Quantity</div>
                <div class="card-value">{{ $stock_count }} pcs</div>
            </td>
            <td>
                <div class="card-label">Out of stock</div>
                <div class="card-value">{{ $out_of_stock }}</div>
            </td>
            <td>
                <div class="card-label">Stock value</div>
                <div class="card-value">{{ Money::format($stock_value) }}</div>
            </td>
        </tr>
    </table>

    <table class="data">
        <thead>
            <tr>
                <th style="width:28px">#</th>
                <th>Item</th>
                <th>Category</th>
                <th>Details</th>
                <th class="num">Qty</th>
                <th class="num">Cost</th>
                <th class="num">Sale</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $i => $item)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td><strong>{{ $item->name }}</strong></td>
                    <td>{{ $item->category->label() }}</td>
                    <td>{{ $item->specSummary() ?: '—' }}</td>
                    <td class="num {{ $item->isOutOfStock() ? 'out' : '' }}">{{ $item->quantity }}</td>
                    <td class="num">{{ $item->cost_price !== null ? Money::format($item->cost_price) : '—' }}</td>
                    <td class="num">{{ $item->sale_price !== null ? Money::format($item->sale_price) : '—' }}</td>
                    <td>{{ $item->is_active ? ($item->isOutOfStock() ? 'Out of stock' : 'In stock') : 'Inactive' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align:center;color:#6b7280;padding:16px">No inventory items found.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($item_count)
            <tfoot>
                <tr>
                    <td colspan="4">Totals · {{ $item_count }} items</td>
                    <td class="num">{{ $stock_count }}</td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        @endif
    </table>

    <div class="foot">Bookshop Inventory Report · Generated automatically</div>
</body>
</html>

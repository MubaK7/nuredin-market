<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipt #{{ $sale->invoice_number }} - Nuredin Mini Market</title>
    <style>
        @page {
            margin: 0;
            size: auto;
        }
        body {
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            line-height: 1.35;
            color: #000;
            background: #fff;
            margin: 0;
            padding: 10px;
        }
        .receipt-container {
            width: 80mm;
            max-width: 100%;
            margin: 0 auto;
        }
        .receipt-58mm {
            width: 58mm !important;
            font-size: 11px;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .text-left { text-align: left; }
        .fw-bold { font-weight: bold; }
        .fs-lg { font-size: 14px; }
        .divider {
            border-top: 1px dashed #000;
            margin: 6px 0;
        }
        .double-divider {
            border-top: 2px solid #000;
            margin: 6px 0;
        }
        .row-item {
            display: flex;
            justify-content: space-between;
        }
        .no-print {
            background-color: #f1f5f9;
            padding: 12px;
            margin-bottom: 15px;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn {
            padding: 6px 14px;
            font-size: 13px;
            font-family: sans-serif;
            font-weight: 600;
            cursor: pointer;
            border-radius: 4px;
            border: 1px solid #ccc;
            background: #fff;
        }
        .btn-primary {
            background-color: #0c2333;
            color: #fff;
            border-color: #0c2333;
        }
        .void-watermark {
            border: 2px solid #b91c1c;
            color: #b91c1c;
            font-weight: bold;
            font-size: 16px;
            padding: 6px;
            margin: 8px 0;
            text-align: center;
            text-transform: uppercase;
        }
        @media print {
            .no-print { display: none !important; }
            body { padding: 0; }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <div>
            <label style="font-family: sans-serif; font-size: 12px; font-weight: bold; margin-right: 8px;">Printer Width:</label>
            <select id="widthSelector" onchange="changeWidth(this.value)" style="padding: 4px 8px; font-family: sans-serif;">
                <option value="80mm" selected>80mm Standard</option>
                <option value="58mm">58mm Compact</option>
            </select>
        </div>
        <div>
            <button class="btn btn-primary" onclick="window.print()">Print Receipt</button>
            <button class="btn" onclick="window.close()">Close</button>
        </div>
    </div>

    <div class="receipt-container" id="receiptBox">
        @if($sale->status === 'voided')
            <div class="void-watermark">*** VOIDED TRANSACTION ***</div>
        @endif

        <div class="text-center">
            <div class="fw-bold fs-lg">NUREDIN MINI MARKET</div>
            <div>Addis Ababa, Ethiopia</div>
            <div>Tel: +251 91 123 4567</div>
            <div class="divider"></div>
            <div class="fw-bold">SALES RECEIPT</div>
            <div class="row-item">
                <span>Inv: {{ $sale->invoice_number }}</span>
                <span>{{ $sale->created_at->format('d/m/y H:i') }}</span>
            </div>
            <div class="row-item">
                <span>Cashier: {{ $sale->user->name ?? 'Cashier' }}</span>
                <span>Cust: {{ Str::limit($sale->customer->name ?? 'Walk-in', 12) }}</span>
            </div>
            <div class="divider"></div>
        </div>

        <div style="margin-bottom: 4px;">
            <div class="row-item fw-bold">
                <span style="flex: 2;">Item</span>
                <span style="flex: 1; text-align: center;">Qty</span>
                <span style="flex: 1; text-align: right;">Total</span>
            </div>
        </div>

        @foreach($sale->items as $item)
        <div style="margin-bottom: 3px;">
            <div class="row-item">
                <span style="flex: 2;">{{ $item->product_name }}</span>
                <span style="flex: 1; text-align: center;">{{ rtrim(rtrim(number_format($item->quantity, 2), '0'), '.') }}</span>
                <span style="flex: 1; text-align: right;">{{ number_format($item->total, 2) }}</span>
            </div>
            <div style="font-size: 10px; color: #333;">@ ETB {{ number_format($item->unit_price, 2) }}</div>
        </div>
        @endforeach

        <div class="divider"></div>

        <div class="row-item">
            <span>Subtotal:</span>
            <span>ETB {{ number_format($sale->subtotal, 2) }}</span>
        </div>

        @if($sale->discount_amount > 0)
        <div class="row-item">
            <span>Discount:</span>
            <span>- ETB {{ number_format($sale->discount_amount, 2) }}</span>
        </div>
        @endif

        <div class="double-divider"></div>

        <div class="row-item fw-bold fs-lg">
            <span>TOTAL:</span>
            <span>ETB {{ number_format($sale->grand_total, 2) }}</span>
        </div>

        <div class="double-divider"></div>

        <div class="row-item">
            <span>Payment Method:</span>
            <span style="text-transform: uppercase;">{{ $sale->payment_method }}</span>
        </div>
        <div class="row-item">
            <span>Amount Paid:</span>
            <span>ETB {{ number_format($sale->paid_amount, 2) }}</span>
        </div>
        @if($sale->change_amount > 0)
        <div class="row-item">
            <span>Change Returned:</span>
            <span>ETB {{ number_format($sale->change_amount, 2) }}</span>
        </div>
        @endif

        @if($sale->payments->count() > 1)
        <div class="divider"></div>
        <div class="fw-bold" style="font-size: 10px;">Payment Breakdown:</div>
        @foreach($sale->payments as $p)
        <div class="row-item" style="font-size: 11px;">
            <span style="text-transform: uppercase;">{{ $p->payment_method }}:</span>
            <span>ETB {{ number_format($p->amount, 2) }}</span>
        </div>
        @endforeach
        @endif

        <div class="divider"></div>

        <div class="text-center" style="margin-top: 8px;">
            <div>Thank you for shopping at Nuredin Mini Market!</div>
            <div>Goods once sold are not returnable without receipt.</div>
            <div>Addis Ababa, Ethiopia</div>
        </div>
    </div>

    <script>
        function changeWidth(width) {
            const box = document.getElementById('receiptBox');
            if (width === '58mm') {
                box.classList.add('receipt-58mm');
            } else {
                box.classList.remove('receipt-58mm');
            }
        }

        // Auto print if ?autoprint=1
        if (new URLSearchParams(window.location.search).get('autoprint') === '1') {
            window.print();
        }
    </script>
</body>
</html>

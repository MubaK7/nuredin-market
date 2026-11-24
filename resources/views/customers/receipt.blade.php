<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Repayment Voucher - {{ $payment->reference_number }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f1f5f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #0f172a;
        }

        .receipt-container {
            max-width: 480px;
            margin: 30px auto;
            background: #ffffff;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border-radius: 8px;
        }

        .receipt-header {
            text-align: center;
            border-bottom: 2px dashed #cbd5e1;
            padding-bottom: 16px;
            margin-bottom: 16px;
        }

        .shop-name {
            font-size: 1.25rem;
            font-weight: 800;
            letter-spacing: -0.5px;
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .voucher-title {
            font-size: 0.9rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: #1e293b;
            margin-top: 6px;
            padding: 4px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }

        .meta-row {
            display: flex;
            justify-content: space-between;
            font-size: 0.85rem;
            margin-bottom: 6px;
        }

        .amount-box {
            background: #f0fdf4;
            border: 1.5px solid #86efac;
            border-radius: 6px;
            padding: 12px;
            text-align: center;
            margin: 16px 0;
        }

        .amount-received {
            font-size: 1.6rem;
            font-weight: 800;
            color: #15803d;
        }

        .receipt-footer {
            border-top: 2px dashed #cbd5e1;
            padding-top: 14px;
            margin-top: 18px;
            font-size: 0.8rem;
            text-align: center;
            color: #64748b;
        }

        .signature-area {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            padding-top: 8px;
        }

        .signature-line {
            width: 45%;
            border-top: 1px solid #94a3b8;
            text-align: center;
            font-size: 0.75rem;
            color: #64748b;
            padding-top: 4px;
        }

        @media print {
            body {
                background: none;
                padding: 0;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .receipt-container {
                box-shadow: none;
                margin: 0 auto;
                padding: 10px;
                max-width: 100%;
                width: 80mm;
            }
        }
    </style>
</head>
<body>

<div class="no-print text-center my-3">
    <div class="d-inline-flex gap-2">
        <button onclick="window.print()" class="btn btn-primary btn-sm">
            <i class="bi bi-printer me-1"></i> Print Voucher
        </button>
        <a href="{{ route('customers.show', $payment->customer_id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Return to Statement
        </a>
    </div>
</div>

<div class="receipt-container">
    <div class="receipt-header">
        <div class="shop-name">Nuredin Mini Market</div>
        <div class="text-secondary small">Addis Ababa, Ethiopia</div>
        <div class="text-secondary small">Tel: +251 91 123 4567</div>
        <div class="voucher-title">Debt Repayment Voucher / የዕዳ ክፍያ ደረሰኝ</div>
    </div>

    <div class="meta-row">
        <span class="text-secondary">Voucher No:</span>
        <span class="fw-bold font-monospace">{{ $payment->reference_number }}</span>
    </div>
    <div class="meta-row">
        <span class="text-secondary">Date & Time:</span>
        <span class="fw-bold">{{ $payment->payment_date->format('M d, Y') }} {{ $payment->created_at->format('h:i A') }}</span>
    </div>
    <div class="meta-row">
        <span class="text-secondary">Customer:</span>
        <span class="fw-bold text-dark">{{ $payment->customer->name }}</span>
    </div>
    @if($payment->customer->phone)
    <div class="meta-row">
        <span class="text-secondary">Phone:</span>
        <span class="font-monospace">{{ $payment->customer->phone }}</span>
    </div>
    @endif
    <div class="meta-row">
        <span class="text-secondary">Payment Method:</span>
        <span class="fw-bold text-uppercase">{{ $payment->payment_method }}</span>
    </div>

    <!-- Amount Received Highlight -->
    <div class="amount-box">
        <div class="text-secondary small text-uppercase fw-semibold mb-1">Amount Received</div>
        <div class="amount-received">ETB {{ number_format($payment->amount, 2) }}</div>
    </div>

    <div class="meta-row pt-2 border-top">
        <span class="text-secondary">Remaining Balance Owed:</span>
        <span class="fw-bold {{ $payment->customer->current_debt > 0 ? 'text-danger' : 'text-success' }}">
            ETB {{ number_format($payment->customer->current_debt, 2) }}
        </span>
    </div>

    @if($payment->notes)
    <div class="meta-row">
        <span class="text-secondary">Remarks:</span>
        <span class="text-muted">{{ $payment->notes }}</span>
    </div>
    @endif

    <div class="signature-area">
        <div class="signature-line">
            Customer Signature
        </div>
        <div class="signature-line">
            Received By: {{ $payment->receivedByUser->name ?? 'Cashier' }}
        </div>
    </div>

    <div class="receipt-footer">
        <p class="mb-0">Thank you for your trusted patronage!</p>
        <p class="mb-0 text-muted" style="font-size: 0.7rem;">Nuredin Mini Market • System Generated Voucher</p>
    </div>
</div>

<script>
    // Auto-trigger print prompt if requested via ?print=1
    if (window.location.search.includes('print=1')) {
        window.addEventListener('load', () => window.print());
    }
</script>

</body>
</html>

@extends('layouts.app')

@section('title', __('app.nav.pos'))

@section('content')
<div class="row g-3">
    <!-- Left Column: Product Search & Quick Grid -->
    <div class="col-12 col-lg-7 col-xl-8">
        <div class="content-card mb-3">
            <div class="content-card-body p-3">
                <div class="row g-2">
                    <div class="col-12 col-md-7">
                        <div class="input-group input-group-lg">
                            <span class="input-group-text"><i class="bi bi-search text-warning fs-5"></i></span>
                            <input type="text" id="posProductSearch" class="form-control" placeholder="{{ __('app.pos.search_placeholder') }}" autofocus autocomplete="off">
                            <button class="btn btn-outline-secondary d-none" type="button" id="clearSearchBtn"><i class="bi bi-x-lg"></i></button>
                        </div>
                    </div>
                    <div class="col-12 col-md-5">
                        <select id="posCategoryFilter" class="form-select form-select-lg">
                            <option value="">{{ __('app.pos.all_categories') }}</option>
                            @foreach($categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <!-- Product Cards Grid / Search Results -->
        <div class="row g-2" id="posProductGrid">
            @forelse($recentProducts as $prod)
            <div class="col-6 col-md-4 col-xl-3 product-item-col" data-category="{{ $prod->category_id }}">
                <div class="card h-100 border shadow-sm product-card p-3 d-flex flex-column justify-content-between" 
                     style="cursor: pointer; transition: all 0.15s ease;"
                     onclick="addToCart({{ $prod->id }}, '{{ addslashes($prod->name) }}', {{ $prod->selling_price }}, {{ $prod->stock_quantity }}, '{{ $prod->unit->symbol ?? 'pcs' }}', {{ $prod->unit->allow_decimals ? 'true' : 'false' }})">
                    <div>
                        <span class="badge bg-light text-dark border small mb-1">{{ $prod->category->name ?? 'General' }}</span>
                        <h6 class="fw-bold text-dark mb-1 text-truncate" title="{{ $prod->name }}">{{ $prod->name }}</h6>
                    </div>
                    <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-baseline">
                        <span class="fs-6 fw-bold text-primary">ETB {{ number_format($prod->selling_price, 2) }}</span>
                        <small class="badge {{ $prod->stock_quantity <= 0 ? 'bg-danger' : ($prod->isLowStock() ? 'bg-warning text-dark' : 'bg-light text-muted border') }}">
                            {{ rtrim(rtrim(number_format($prod->stock_quantity, 2), '0'), '.') }} {{ $prod->unit->symbol ?? '' }}
                        </small>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-12 text-center py-5 text-muted">
                No products found.
            </div>
            @endforelse
        </div>
    </div>

    <!-- Right Column: Cart, Customer & Checkout -->
    <div class="col-12 col-lg-5 col-xl-4">
        <div class="content-card mb-0 shadow-sm" style="position: sticky; top: 75px;">
            <div class="content-card-header bg-dark text-white py-2 px-3">
                <h6 class="mb-0 fw-bold d-flex align-items-center gap-2">
                    <i class="bi bi-cart4 text-warning"></i>
                    <span>{{ __('app.pos.counter_register') }}</span>
                </h6>
                <div class="d-flex align-items-center gap-2">
                    <span id="offlineQueueBadge" class="badge bg-warning text-dark d-none py-1 px-2" style="cursor: pointer;" onclick="syncOfflineSales()" title="{{ __('app.pos.sync_sales') }}">
                        <i class="bi bi-cloud-arrow-up me-1"></i> <span id="offlineQueueCount">0</span> {{ __('app.pos.offline_queued') }}
                    </span>
                    <button class="btn btn-sm btn-outline-light py-0 px-2 small" onclick="clearCart()">{{ __('app.pos.clear') }}</button>
                </div>
            </div>

            <!-- Customer Selector -->
            <div class="p-2 border-bottom bg-light">
                <div class="input-group input-group-sm">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <select class="form-select" id="cartCustomer" onchange="onCustomerChange()">
                        <option value="" data-debt="0" data-limit="0">{{ __('app.pos.walk_in_customer') }}</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}" data-debt="{{ $c->current_debt }}" data-limit="{{ $c->credit_limit }}">
                                {{ $c->name }} (Debt: ETB {{ number_format($c->current_debt, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="customerCreditNotice" class="small text-danger mt-1 d-none px-1"></div>
            </div>

            <!-- Cart Items Scrollable List -->
            <div class="cart-items-container p-2" id="cartItemsList" style="max-height: 260px; min-height: 180px; overflow-y: auto;">
                <div class="text-center text-muted py-5" id="emptyCartMessage">
                    <i class="bi bi-bag-plus fs-1 text-secondary opacity-50 d-block mb-1"></i>
                    <span class="small">{{ __('app.pos.empty_cart') }}</span>
                </div>
            </div>

            <!-- Cart Calculations & Checkout -->
            <div class="p-3 border-top bg-light">
                <div class="d-flex justify-content-between text-secondary small mb-1">
                    <span>{{ __('app.pos.subtotal') }}</span>
                    <span class="fw-semibold text-dark" id="cartSubtotal">ETB 0.00</span>
                </div>
                
                <!-- Discount Row -->
                <div class="d-flex justify-content-between align-items-center text-secondary small mb-2">
                    <span class="d-flex align-items-center gap-1">
                        <span>{{ __('app.pos.discount') }}</span>
                        <input type="number" step="0.01" min="0" id="cartDiscountInput" class="form-control form-control-sm text-end" style="width: 80px;" value="0" oninput="calculateTotals()">
                    </span>
                    <span id="cartDiscountTotal" class="text-danger fw-semibold">- ETB 0.00</span>
                </div>

                <div class="d-flex justify-content-between align-items-baseline border-top pt-2 mb-3">
                    <span class="fw-bold fs-6">{{ __('app.pos.grand_total') }}</span>
                    <span class="fw-bold fs-3 text-primary" id="cartGrandTotal">ETB 0.00</span>
                </div>

                <!-- Payment Method Radio Buttons -->
                <div class="mb-3">
                    <label class="form-label small fw-bold text-secondary text-uppercase mb-1">{{ __('app.pos.payment_method') }}</label>
                    <div class="btn-group w-100" role="group">
                        <input type="radio" class="btn-check" name="payment_method" id="pay_cash" value="cash" checked onchange="onPaymentMethodChange()">
                        <label class="btn btn-outline-success btn-sm fw-bold" for="pay_cash"><i class="bi bi-cash me-1"></i>{{ __('app.pos.cash') }}</label>

                        <input type="radio" class="btn-check" name="payment_method" id="pay_telebirr" value="telebirr" onchange="onPaymentMethodChange()">
                        <label class="btn btn-outline-info btn-sm fw-bold" for="pay_telebirr"><i class="bi bi-phone me-1"></i>{{ __('app.pos.telebirr') }}</label>

                        <input type="radio" class="btn-check" name="payment_method" id="pay_bank" value="bank_transfer" onchange="onPaymentMethodChange()">
                        <label class="btn btn-outline-primary btn-sm fw-bold" for="pay_bank"><i class="bi bi-bank me-1"></i>{{ __('app.pos.bank') }}</label>

                        <input type="radio" class="btn-check" name="payment_method" id="pay_credit" value="credit" onchange="onPaymentMethodChange()">
                        <label class="btn btn-outline-danger btn-sm fw-bold" for="pay_credit"><i class="bi bi-clock me-1"></i>{{ __('app.pos.credit') }}</label>
                    </div>
                </div>

                <!-- Dynamic Cash Drawer Calculation (when Cash is selected) -->
                <div id="cashDetailsBox" class="mb-3 p-2 border rounded-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <small class="fw-semibold text-secondary">{{ __('app.pos.amount_tendered') }}:</small>
                        <div class="input-group input-group-sm" style="width: 140px;">
                            <span class="input-group-text">ETB</span>
                            <input type="number" step="0.01" min="0" id="cashTenderedInput" class="form-control text-end fw-bold" oninput="calculateChange()">
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center pt-1 border-top">
                        <small class="fw-semibold text-secondary">{{ __('app.pos.change_due') }}:</small>
                        <span class="fw-bold text-success" id="changeAmountDisplay">ETB 0.00</span>
                    </div>
                </div>

                <!-- Optional Reference for Telebirr / Bank -->
                <div id="refCodeBox" class="mb-3 d-none">
                    <input type="text" id="paymentReferenceInput" class="form-control form-control-sm" placeholder="Telebirr SMS code or Bank transfer slip #">
                </div>

                <!-- Error Alert Box -->
                <div id="posErrorMessage" class="alert alert-danger py-2 small d-none mb-2"></div>

                <!-- Checkout Button -->
                <button class="btn btn-warning w-100 py-3 fw-bold fs-6 shadow d-flex align-items-center justify-content-center gap-2" id="btnCompleteSale" onclick="submitSale()">
                    <i class="bi bi-printer-fill fs-5"></i>
                    <span>{{ __('app.pos.complete_sale') }}</span>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Sale Success & Receipt Print Modal -->
<div class="modal fade" id="saleSuccessModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content text-center p-4">
            <div class="mb-3 text-success">
                <i class="bi bi-check-circle-fill" style="font-size: 3.5rem;"></i>
            </div>
            <h4 class="fw-bold mb-1">Sale Completed!</h4>
            <p class="text-secondary small mb-3">Invoice <strong id="successInvoiceNo" class="font-monospace text-dark"></strong></p>

            <div class="p-3 bg-light rounded-3 border mb-4 text-start">
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary small">Total Sale:</span>
                    <strong class="text-primary" id="successTotal">ETB 0.00</strong>
                </div>
                <div class="d-flex justify-content-between mb-1">
                    <span class="text-secondary small">Amount Paid:</span>
                    <span id="successPaid">ETB 0.00</span>
                </div>
                <div class="d-flex justify-content-between border-top pt-1">
                    <span class="text-secondary small fw-bold">Change Returned:</span>
                    <strong class="text-success fs-6" id="successChange">ETB 0.00</strong>
                </div>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn-light border flex-grow-1" data-bs-dismiss="modal">Next Customer</button>
                <a href="#" id="printReceiptBtn" target="_blank" class="btn btn-warning fw-bold flex-grow-1">
                    <i class="bi bi-printer-fill me-1"></i> Print Receipt
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let cart = [];
    const allowNegativeStock = {{ $allowNegativeStock ? 'true' : 'false' }};
    const maxCashierDiscount = {{ $maxCashierDiscount }};
    const isOwner = {{ auth()->user()->isOwner() ? 'true' : 'false' }};
    let currentClientUuid = crypto.randomUUID();

    // Debounced search
    let searchTimeout = null;
    const searchInput = document.getElementById('posProductSearch');
    const categoryFilter = document.getElementById('posCategoryFilter');

    searchInput.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => performSearch(), 200);
    });

    categoryFilter.addEventListener('change', function() {
        performSearch();
    });

    function performSearch() {
        const query = searchInput.value.trim();
        const catId = categoryFilter.value;

        fetch(`{{ route('pos.search') }}?q=${encodeURIComponent(query)}&category_id=${encodeURIComponent(catId)}`)
            .then(res => res.json())
            .then(products => {
                const grid = document.getElementById('posProductGrid');
                if (products.length === 0) {
                    grid.innerHTML = '<div class="col-12 text-center py-5 text-muted">No matching products found.</div>';
                    return;
                }

                let html = '';
                products.forEach(p => {
                    const badgeClass = p.stock <= 0 ? 'bg-danger' : (p.is_low_stock ? 'bg-warning text-dark' : 'bg-light text-muted border');
                    html += `
                        <div class="col-6 col-md-4 col-xl-3 product-item-col">
                            <div class="card h-100 border shadow-sm product-card p-3 d-flex flex-column justify-content-between"
                                 style="cursor: pointer; transition: all 0.15s ease;"
                                 onclick="addToCart(${p.id}, '${p.name.replace(/'/g, "\\'")}', ${p.price}, ${p.stock}, '${p.unit}', ${p.allow_decimals})">
                                <div>
                                    <span class="badge bg-light text-dark border small mb-1">${p.category}</span>
                                    <h6 class="fw-bold text-dark mb-1 text-truncate" title="${p.name}">${p.name}</h6>
                                </div>
                                <div class="mt-2 pt-2 border-top d-flex justify-content-between align-items-baseline">
                                    <span class="fs-6 fw-bold text-primary">ETB ${p.price.toFixed(2)}</span>
                                    <small class="badge ${badgeClass}">${p.stock} ${p.unit}</small>
                                </div>
                            </div>
                        </div>
                    `;
                });
                grid.innerHTML = html;
            });
    }

    function addToCart(id, name, price, stock, unit, allowDecimals) {
        let existing = cart.find(item => item.id === id);
        if (existing) {
            if (!allowNegativeStock && (existing.qty + 1) > stock) {
                showError(`Cannot add more. Only ${stock} ${unit} available in stock.`);
                return;
            }
            existing.qty += 1;
        } else {
            if (!allowNegativeStock && stock <= 0) {
                showError(`Product '${name}' is out of stock.`);
                return;
            }
            cart.push({ id, name, price, qty: 1, stock, unit, allowDecimals });
        }
        hideError();
        renderCart();
    }

    function changeQty(id, delta) {
        let item = cart.find(i => i.id === id);
        if (!item) return;

        let newQty = item.qty + delta;
        if (!allowNegativeStock && newQty > item.stock) {
            showError(`Cannot increase. Only ${item.stock} ${item.unit} available.`);
            return;
        }

        if (newQty <= 0) {
            cart = cart.filter(i => i.id !== id);
        } else {
            item.qty = item.allowDecimals ? parseFloat(newQty.toFixed(3)) : Math.round(newQty);
        }
        hideError();
        renderCart();
    }

    function setDirectQty(id, val) {
        let item = cart.find(i => i.id === id);
        if (!item) return;

        let num = parseFloat(val);
        if (isNaN(num) || num <= 0) {
            cart = cart.filter(i => i.id !== id);
        } else {
            if (!allowNegativeStock && num > item.stock) {
                showError(`Only ${item.stock} ${item.unit} available in stock.`);
                num = item.stock;
            }
            item.qty = item.allowDecimals ? parseFloat(num.toFixed(3)) : Math.round(num);
        }
        renderCart();
    }

    function removeCartItem(id) {
        cart = cart.filter(i => i.id !== id);
        renderCart();
    }

    function clearCart() {
        cart = [];
        document.getElementById('cartDiscountInput').value = 0;
        currentClientUuid = crypto.randomUUID();
        hideError();
        renderCart();
    }

    function renderCart() {
        const container = document.getElementById('cartItemsList');
        if (cart.length === 0) {
            container.innerHTML = `
                <div class="text-center text-muted py-5" id="emptyCartMessage">
                    <i class="bi bi-bag-plus fs-1 text-secondary opacity-50 d-block mb-1"></i>
                    <span class="small">Cart is empty. Click a product to add.</span>
                </div>
            `;
            calculateTotals();
            return;
        }

        let html = '';
        cart.forEach(item => {
            const lineTotal = item.price * item.qty;
            html += `
                <div class="p-2 border-bottom d-flex justify-content-between align-items-center">
                    <div style="max-width: 50%;">
                        <div class="fw-bold small text-truncate" title="${item.name}">${item.name}</div>
                        <div class="small text-muted">ETB ${item.price.toFixed(2)} / ${item.unit}</div>
                    </div>
                    <div class="d-flex align-items-center gap-1">
                        <button class="btn btn-sm btn-light border py-0 px-2" onclick="changeQty(${item.id}, -1)">-</button>
                        <input type="number" step="${item.allowDecimals ? '0.001' : '1'}" min="0.001" 
                               class="form-control form-control-sm text-center fw-bold px-1" style="width: 55px;" 
                               value="${item.qty}" onchange="setDirectQty(${item.id}, this.value)">
                        <button class="btn btn-sm btn-light border py-0 px-2" onclick="changeQty(${item.id}, 1)">+</button>
                        <button class="btn btn-sm btn-outline-danger border-0 py-0 px-1" onclick="removeCartItem(${item.id})">
                            <i class="bi bi-x-circle"></i>
                        </button>
                    </div>
                    <div class="text-end fw-bold small">
                        ETB ${lineTotal.toFixed(2)}
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
        calculateTotals();
    }

    function calculateTotals() {
        let subtotal = 0;
        cart.forEach(item => {
            subtotal += (item.price * item.qty);
        });

        const discountInput = parseFloat(document.getElementById('cartDiscountInput').value) || 0;
        const discountTotal = Math.min(discountInput, subtotal);
        const grandTotal = Math.max(0, subtotal - discountTotal);

        document.getElementById('cartSubtotal').textContent = 'ETB ' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2 });
        document.getElementById('cartDiscountTotal').textContent = '- ETB ' + discountTotal.toLocaleString('en-US', { minimumFractionDigits: 2 });
        document.getElementById('cartGrandTotal').textContent = 'ETB ' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2 });

        const tenderedInput = document.getElementById('cashTenderedInput');
        if (!tenderedInput.value || parseFloat(tenderedInput.value) < grandTotal) {
            tenderedInput.value = grandTotal > 0 ? grandTotal.toFixed(2) : '';
        }

        calculateChange();
    }

    function calculateChange() {
        const grandTotalStr = document.getElementById('cartGrandTotal').textContent.replace('ETB ', '').replace(/,/g, '');
        const grandTotal = parseFloat(grandTotalStr) || 0;
        const tendered = parseFloat(document.getElementById('cashTenderedInput').value) || 0;
        const change = Math.max(0, tendered - grandTotal);

        document.getElementById('changeAmountDisplay').textContent = 'ETB ' + change.toLocaleString('en-US', { minimumFractionDigits: 2 });
    }

    function onPaymentMethodChange() {
        const method = document.querySelector('input[name="payment_method"]:checked').value;
        const cashBox = document.getElementById('cashDetailsBox');
        const refBox = document.getElementById('refCodeBox');
        const refInput = document.getElementById('paymentReferenceInput');

        if (method === 'cash') {
            cashBox.classList.remove('d-none');
            refBox.classList.add('d-none');
        } else if (method === 'telebirr' || method === 'bank_transfer') {
            cashBox.classList.add('d-none');
            refBox.classList.remove('d-none');
            refInput.placeholder = method === 'telebirr' ? 'Telebirr transaction confirmation code' : 'Bank transfer transaction slip #';
        } else if (method === 'credit') {
            cashBox.classList.add('d-none');
            refBox.classList.add('d-none');
            checkCustomerCredit();
        }
    }

    function onCustomerChange() {
        checkCustomerCredit();
    }

    function checkCustomerCredit() {
        const customerSelect = document.getElementById('cartCustomer');
        const selectedOption = customerSelect.options[customerSelect.selectedIndex];
        const noticeEl = document.getElementById('customerCreditNotice');
        const method = document.querySelector('input[name="payment_method"]:checked').value;

        if (method === 'credit') {
            if (!customerSelect.value) {
                noticeEl.textContent = 'Credit sales require selecting a registered customer.';
                noticeEl.classList.remove('d-none');
            } else {
                const debt = parseFloat(selectedOption.getAttribute('data-debt')) || 0;
                const limit = parseFloat(selectedOption.getAttribute('data-limit')) || 0;
                noticeEl.textContent = `Current Debt: ETB ${debt.toFixed(2)} | Limit: ETB ${limit.toFixed(2)}`;
                noticeEl.className = 'small text-primary mt-1 px-1';
                noticeEl.classList.remove('d-none');
            }
        } else {
            noticeEl.classList.add('d-none');
        }
    }

    function showError(msg) {
        const errBox = document.getElementById('posErrorMessage');
        errBox.textContent = msg;
        errBox.classList.remove('d-none');
    }

    function hideError() {
        document.getElementById('posErrorMessage').classList.add('d-none');
    }

    function submitSale() {
        if (cart.length === 0) {
            showError('Please add at least one product to the cart before checkout.');
            return;
        }

        const method = document.querySelector('input[name="payment_method"]:checked').value;
        const customerId = document.getElementById('cartCustomer').value || null;

        if (method === 'credit' && !customerId) {
            showError('Credit sales require selecting an approved customer account.');
            return;
        }

        const discountAmount = parseFloat(document.getElementById('cartDiscountInput').value) || 0;
        const grandTotalStr = document.getElementById('cartGrandTotal').textContent.replace('ETB ', '').replace(/,/g, '');
        const grandTotal = parseFloat(grandTotalStr) || 0;
        const tendered = parseFloat(document.getElementById('cashTenderedInput').value) || grandTotal;
        const reference = document.getElementById('paymentReferenceInput').value;

        const payload = {
            items: cart.map(item => ({
                product_id: item.id,
                quantity: item.qty,
                discount: 0,
            })),
            customer_id: customerId,
            payment_method: method,
            discount_amount: discountAmount,
            paid_amount: method === 'cash' ? tendered : (method === 'credit' ? 0 : grandTotal),
            payment_reference: reference,
            client_uuid: currentClientUuid,
            _token: document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        };

        const btn = document.getElementById('btnCompleteSale');
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span> Processing Sale...';
        hideError();

        // If explicitly offline, queue immediately without attempting fetch
        if (!navigator.onLine) {
            queueOfflineSale(payload);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-printer-fill fs-5"></i><span>Complete Sale & Print</span>';
            return;
        }

        fetch("{{ route('pos.store') }}", {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': payload._token
            },
            body: JSON.stringify(payload)
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                throw new Error(data.message || 'Error processing transaction.');
            }
            return data;
        })
        .then(data => {
            // Show Success Modal
            document.getElementById('successInvoiceNo').textContent = data.invoice_number;
            document.getElementById('successTotal').textContent = 'ETB ' + parseFloat(data.grand_total).toFixed(2);
            document.getElementById('successPaid').textContent = 'ETB ' + parseFloat(data.paid_amount).toFixed(2);
            document.getElementById('successChange').textContent = 'ETB ' + parseFloat(data.change_amount).toFixed(2);
            document.getElementById('printReceiptBtn').href = data.receipt_url + '?autoprint=1';

            const modal = new bootstrap.Modal(document.getElementById('saleSuccessModal'));
            modal.show();

            // Clear and reset cart
            clearCart();
        })
        .catch(err => {
            // If network failure or disconnected, fall back to offline queue
            if (!navigator.onLine || err.name === 'TypeError' || (err.message && err.message.includes('fetch'))) {
                queueOfflineSale(payload);
            } else {
                showError(err.message);
            }
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-printer-fill fs-5"></i><span>Complete Sale & Print</span>';
        });
    }

    // --- Offline Sales Queue & Automatic Synchronization ---
    function getOfflineQueue() {
        try {
            return JSON.parse(localStorage.getItem('nuredin_pos_offline_queue')) || [];
        } catch (e) {
            return [];
        }
    }

    function saveOfflineQueue(queue) {
        localStorage.setItem('nuredin_pos_offline_queue', JSON.stringify(queue));
        updateOfflineQueueBadge();
    }

    function updateOfflineQueueBadge() {
        const queue = getOfflineQueue();
        const badge = document.getElementById('offlineQueueBadge');
        const count = document.getElementById('offlineQueueCount');
        if (queue.length > 0) {
            count.textContent = queue.length;
            badge.classList.remove('d-none');
        } else {
            badge.classList.add('d-none');
        }
    }

    function queueOfflineSale(payload) {
        const queue = getOfflineQueue();
        payload.queued_at = new Date().toISOString();
        queue.push(payload);
        saveOfflineQueue(queue);

        alert('⚠️ Internet Connection Unavailable!\n\nThis sale was saved to the offline local queue with idempotency token ' + payload.client_uuid.substring(0, 8) + '...\nIt will automatically sync to the server when connection is restored.');
        clearCart();
    }

    async function syncOfflineSales() {
        const queue = getOfflineQueue();
        if (queue.length === 0 || !navigator.onLine) {
            return;
        }

        const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
        const remainingQueue = [];
        let syncedCount = 0;

        for (const salePayload of queue) {
            salePayload._token = token;
            try {
                const res = await fetch("{{ route('pos.store') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(salePayload)
                });

                if (res.ok) {
                    syncedCount++;
                } else {
                    const errData = await res.json();
                    // If already processed via idempotency, consider synced
                    if (errData.message && errData.message.includes('Duplicate')) {
                        syncedCount++;
                    } else {
                        remainingQueue.push(salePayload);
                    }
                }
            } catch (err) {
                remainingQueue.push(salePayload);
            }
        }

        saveOfflineQueue(remainingQueue);

        if (syncedCount > 0) {
            alert(`✅ Synchronized ${syncedCount} offline sale(s) to the server database.`);
        }
    }

    // Auto-sync when internet comes back online & on page load
    window.addEventListener('online', syncOfflineSales);
    window.addEventListener('DOMContentLoaded', () => {
        updateOfflineQueueBadge();
        if (navigator.onLine) {
            syncOfflineSales();
        }
    });
    }
</script>
@endpush

<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\SalePayment;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\SystemSetting;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        // 1. System Settings
        $settings = [
            ['key' => 'shop_name', 'value' => 'Nuredin Mini Market', 'type' => 'string', 'group' => 'general', 'description' => 'Business Name'],
            ['key' => 'shop_location', 'value' => 'Addis Ababa, Ethiopia', 'type' => 'string', 'group' => 'general', 'description' => 'Store Location'],
            ['key' => 'shop_phone', 'value' => '+251 91 123 4567', 'type' => 'string', 'group' => 'general', 'description' => 'Contact Phone'],
            ['key' => 'currency_code', 'value' => 'ETB', 'type' => 'string', 'group' => 'general', 'description' => 'Currency Code'],
            ['key' => 'currency_symbol', 'value' => 'ETB', 'type' => 'string', 'group' => 'general', 'description' => 'Currency Symbol'],
            ['key' => 'receipt_width', 'value' => '80mm', 'type' => 'string', 'group' => 'receipt', 'description' => 'Default receipt printer paper width (58mm or 80mm)'],
            ['key' => 'receipt_header', 'value' => "Nuredin Mini Market\nAddis Ababa, Ethiopia\nTel: +251 91 123 4567", 'type' => 'string', 'group' => 'receipt', 'description' => 'Printed receipt top header'],
            ['key' => 'receipt_footer', 'value' => "Thank you for shopping at Nuredin Mini Market!\nGoods once sold are not returnable without receipt.", 'type' => 'string', 'group' => 'receipt', 'description' => 'Printed receipt footer note'],
            ['key' => 'allow_negative_stock', 'value' => 'false', 'type' => 'boolean', 'group' => 'pos', 'description' => 'Allow selling products when stock is 0 or less'],
            ['key' => 'max_cashier_discount', 'value' => '5.0', 'type' => 'decimal', 'group' => 'pos', 'description' => 'Maximum percentage discount cashier can grant without owner'],
            ['key' => 'tax_enabled', 'value' => 'false', 'type' => 'boolean', 'group' => 'financial', 'description' => 'Enable VAT/Tax calculation'],
            ['key' => 'tax_rate', 'value' => '0.0', 'type' => 'decimal', 'group' => 'financial', 'description' => 'VAT percentage'],
        ];

        foreach ($settings as $s) {
            SystemSetting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 2. Users (Owner & Cashier)
        $owner = User::updateOrCreate(
            ['username' => 'owner'],
            [
                'name' => 'Nuredin Kemal (Owner)',
                'email' => 'owner@nuredinmarket.com',
                'phone' => '+251911234567',
                'role' => 'owner',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        $cashier = User::updateOrCreate(
            ['username' => 'cashier'],
            [
                'name' => 'Tigist Abebe (Cashier)',
                'email' => 'cashier@nuredinmarket.com',
                'phone' => '+251922345678',
                'role' => 'cashier',
                'is_active' => true,
                'password' => Hash::make('password123'),
            ]
        );

        // 3. Units
        $unitsData = [
            ['name' => 'piece', 'symbol' => 'pcs', 'allow_decimals' => false],
            ['name' => 'packet', 'symbol' => 'pkt', 'allow_decimals' => false],
            ['name' => 'box', 'symbol' => 'box', 'allow_decimals' => false],
            ['name' => 'bottle', 'symbol' => 'btl', 'allow_decimals' => false],
            ['name' => 'kilogram', 'symbol' => 'kg', 'allow_decimals' => true],
            ['name' => 'liter', 'symbol' => 'L', 'allow_decimals' => true],
        ];

        $units = [];
        foreach ($unitsData as $u) {
            $units[$u['name']] = Unit::firstOrCreate(['name' => $u['name']], $u);
        }

        // 4. Categories
        $categoriesData = [
            ['name' => 'Beverages', 'slug' => 'beverages', 'description' => 'Soft drinks, bottled water, juices, and tea'],
            ['name' => 'Food & Groceries', 'slug' => 'food-groceries', 'description' => 'Edible oil, pasta, rice, flour, and essentials'],
            ['name' => 'Dairy & Breakfast', 'slug' => 'dairy-breakfast', 'description' => 'Milk, butter, yogurt, and bread spreads'],
            ['name' => 'Spices & Grains', 'slug' => 'spices-grains', 'description' => 'Teff, berbere, shiro, lentils, and salt'],
            ['name' => 'Cleaning & Household', 'slug' => 'cleaning-household', 'description' => 'Washing soaps, powders, detergents, and tissues'],
            ['name' => 'Personal Care', 'slug' => 'personal-care', 'description' => 'Toothpaste, bath soap, and toiletries'],
            ['name' => 'Snacks & Sweets', 'slug' => 'snacks-sweets', 'description' => 'Biscuits, candy, and confectionery'],
        ];

        $categories = [];
        foreach ($categoriesData as $c) {
            $categories[$c['name']] = Category::firstOrCreate(['name' => $c['name']], $c);
        }

        // 5. Suppliers
        $supMerkato = Supplier::firstOrCreate(['name' => 'Addis Wholesalers (Merkato)'], [
            'contact_person' => 'Ato Kemal',
            'phone' => '+251911445566',
            'address' => 'Merkato, Military Tera',
            'current_debt' => 0.00,
            'notes' => 'Primary dry goods and cooking oil wholesaler',
        ]);

        $supBottling = Supplier::firstOrCreate(['name' => 'East Africa Bottling SC'], [
            'contact_person' => 'Sales Dept',
            'phone' => '+251112778899',
            'address' => 'Addis Ababa distribution center',
            'current_debt' => 0.00,
        ]);

        // 6. Customers
        $walkInCustomer = Customer::firstOrCreate(['name' => 'Walk-in Customer'], [
            'phone' => null,
            'credit_limit' => 0.00,
            'current_debt' => 0.00,
            'is_active' => true,
            'notes' => 'Default customer for cash sales',
        ]);

        $custBekele = Customer::firstOrCreate(['name' => 'Ato Bekele Tadesse'], [
            'phone' => '+251911889900',
            'address' => 'Neighborhood resident, House 204',
            'credit_limit' => 5000.00,
            'current_debt' => 1250.00,
            'is_active' => true,
            'notes' => 'Trusted monthly neighbor; pays on payday',
        ]);

        $custAlmaz = Customer::firstOrCreate(['name' => 'W/ro Almaz Haile'], [
            'phone' => '+251922556677',
            'address' => 'Near St. Michael Church',
            'credit_limit' => 3000.00,
            'current_debt' => 450.00,
            'is_active' => true,
            'notes' => 'Family account',
        ]);

        // 7. Products (Real Addis Ababa Mini Market Products)
        $productsData = [
            [
                'name' => 'Chef Cooking Oil 5 Liter',
                'category' => 'Food & Groceries',
                'unit' => 'bottle',
                'purchase_price' => 1100.00,
                'selling_price' => 1250.00,
                'stock_quantity' => 35.000,
                'min_stock' => 10.000,
                'description' => 'Pure sunflower cooking oil 5L bottle',
            ],
            [
                'name' => 'Magna White Teff 25kg',
                'category' => 'Spices & Grains',
                'unit' => 'piece',
                'purchase_price' => 2600.00,
                'selling_price' => 2850.00,
                'stock_quantity' => 18.000,
                'min_stock' => 5.000,
                'description' => 'Cleaned Grade-A Magna white teff sack',
            ],
            [
                'name' => 'Coca-Cola 300ml Glass',
                'category' => 'Beverages',
                'unit' => 'bottle',
                'purchase_price' => 26.00,
                'selling_price' => 35.00,
                'stock_quantity' => 96.000,
                'min_stock' => 24.000,
                'description' => 'Coke 300ml returnable glass bottle',
            ],
            [
                'name' => 'Ambo Mineral Water 500ml',
                'category' => 'Beverages',
                'unit' => 'bottle',
                'purchase_price' => 22.00,
                'selling_price' => 30.00,
                'stock_quantity' => 120.000,
                'min_stock' => 24.000,
                'description' => 'Sparkling natural mineral water',
            ],
            [
                'name' => 'Sugar White 1kg',
                'category' => 'Food & Groceries',
                'unit' => 'kilogram',
                'purchase_price' => 120.00,
                'selling_price' => 140.00,
                'stock_quantity' => 150.000,
                'min_stock' => 30.000,
                'description' => 'Refined white cane sugar',
            ],
            [
                'name' => 'Sunlight Washing Powder 500g',
                'category' => 'Cleaning & Household',
                'unit' => 'packet',
                'purchase_price' => 95.00,
                'selling_price' => 120.00,
                'stock_quantity' => 45.000,
                'min_stock' => 15.000,
                'description' => 'Detergent powder with lemon fragrance',
            ],
            [
                'name' => 'B-29 Laundry Bar Soap',
                'category' => 'Cleaning & Household',
                'unit' => 'piece',
                'purchase_price' => 35.00,
                'selling_price' => 45.00,
                'stock_quantity' => 80.000,
                'min_stock' => 20.000,
                'description' => 'Multi-purpose brown laundry bar soap',
            ],
            [
                'name' => 'Special Berbere Powder 1kg',
                'category' => 'Spices & Grains',
                'unit' => 'kilogram',
                'purchase_price' => 290.00,
                'selling_price' => 360.00,
                'stock_quantity' => 22.000,
                'min_stock' => 8.000,
                'description' => 'Addis traditional spiced red pepper blend',
            ],
            [
                'name' => 'Traditional Shiro Powder 1kg',
                'category' => 'Spices & Grains',
                'unit' => 'kilogram',
                'purchase_price' => 180.00,
                'selling_price' => 230.00,
                'stock_quantity' => 30.000,
                'min_stock' => 10.000,
                'description' => 'Ground chickpea spicy stew blend',
            ],
            [
                'name' => 'Mama Whole Milk 500ml',
                'category' => 'Dairy & Breakfast',
                'unit' => 'packet',
                'purchase_price' => 52.00,
                'selling_price' => 65.00,
                'stock_quantity' => 35.000,
                'min_stock' => 10.000,
                'description' => 'Pasteurized fresh cow milk pouch',
            ],
            [
                'name' => 'Lipton Yellow Label Tea 100s',
                'category' => 'Beverages',
                'unit' => 'box',
                'purchase_price' => 215.00,
                'selling_price' => 260.00,
                'stock_quantity' => 16.000,
                'min_stock' => 5.000,
                'description' => 'Original black tea bags box of 100',
            ],
            [
                'name' => 'Iodized Table Salt 1kg',
                'category' => 'Food & Groceries',
                'unit' => 'packet',
                'purchase_price' => 22.00,
                'selling_price' => 30.00,
                'stock_quantity' => 3.000, // Trigger LOW STOCK alert!
                'min_stock' => 15.000,
                'description' => 'Fine iodized kitchen table salt',
            ],
        ];

        $createdProducts = [];
        foreach ($productsData as $p) {
            $cat = $categories[$p['category']];
            $un = $units[$p['unit']];

            $product = Product::updateOrCreate(
                ['normalized_name' => Product::normalizeName($p['name'])],
                [
                    'name' => $p['name'],
                    'category_id' => $cat->id,
                    'unit_id' => $un->id,
                    'purchase_price' => $p['purchase_price'],
                    'selling_price' => $p['selling_price'],
                    'stock_quantity' => $p['stock_quantity'],
                    'min_stock' => $p['min_stock'],
                    'description' => $p['description'],
                    'is_active' => true,
                ]
            );

            // Record initial stock movement
            StockMovement::firstOrCreate(
                [
                    'product_id' => $product->id,
                    'type' => 'initial_stock',
                ],
                [
                    'quantity' => $p['stock_quantity'],
                    'stock_before' => 0.000,
                    'stock_after' => $p['stock_quantity'],
                    'reason' => 'Initial inventory digitization from notebooks',
                    'user_id' => $owner->id,
                ]
            );

            $createdProducts[] = $product;
        }

        // 8. Expense Categories
        $expCatRent = ExpenseCategory::firstOrCreate(['name' => 'Shop Rent'], ['description' => 'Monthly counter and storage rent']);
        $expCatUtil = ExpenseCategory::firstOrCreate(['name' => 'Utilities (Electric & Water)'], ['description' => 'Monthly electricity and tap water']);
        $expCatPack = ExpenseCategory::firstOrCreate(['name' => 'Plastic Bags & Packaging'], ['description' => 'Festal bags and wrapping']);
        $expCatMisc = ExpenseCategory::firstOrCreate(['name' => 'Miscellaneous & Cleaning Supplies'], ['description' => 'Daily broom, mops, soap']);

        // 9. Initial Sample Expense (Today)
        Expense::firstOrCreate(
            ['description' => 'Purchased 2 bundles of plastic festal bags for counter sales'],
            [
                'expense_category_id' => $expCatPack->id,
                'amount' => 150.00,
                'date' => Carbon::today('Africa/Addis_Ababa'),
                'payment_method' => 'cash',
                'user_id' => $owner->id,
                'receipt_reference' => 'RCP-BAGS-01',
            ]
        );

        // 10. Initial Completed Sales (to produce realistic today's dashboard figures)
        $today = Carbon::today('Africa/Addis_Ababa');
        
        // Sale 1: Cash sale
        $sale1 = Sale::firstOrCreate(
            ['invoice_number' => 'INV-' . $today->format('Ymd') . '-0001'],
            [
                'user_id' => $cashier->id,
                'customer_id' => $walkInCustomer->id,
                'subtotal' => 295.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 295.00,
                'paid_amount' => 300.00,
                'change_amount' => 5.00,
                'payment_method' => 'cash',
                'payment_status' => 'paid',
                'status' => 'completed',
                'client_uuid' => (string) Str::uuid(),
                'notes' => 'Counter sale',
                'created_at' => $today->copy()->setTime(9, 15),
            ]
        );

        SaleItem::firstOrCreate(
            ['sale_id' => $sale1->id, 'product_name' => 'Coca-Cola 300ml Glass'],
            [
                'product_id' => $createdProducts[2]->id,
                'unit_price' => 35.00,
                'unit_cost' => 26.00,
                'quantity' => 1.000,
                'subtotal' => 35.00,
                'discount' => 0.00,
                'total' => 35.00,
            ]
        );

        SaleItem::firstOrCreate(
            ['sale_id' => $sale1->id, 'product_name' => 'Lipton Yellow Label Tea 100s'],
            [
                'product_id' => $createdProducts[10]->id,
                'unit_price' => 260.00,
                'unit_cost' => 215.00,
                'quantity' => 1.000,
                'subtotal' => 260.00,
                'discount' => 0.00,
                'total' => 260.00,
            ]
        );

        SalePayment::firstOrCreate(
            ['sale_id' => $sale1->id],
            [
                'payment_method' => 'cash',
                'amount' => 295.00,
                'user_id' => $cashier->id,
            ]
        );

        // Sale 2: Telebirr sale
        $sale2 = Sale::firstOrCreate(
            ['invoice_number' => 'INV-' . $today->format('Ymd') . '-0002'],
            [
                'user_id' => $cashier->id,
                'customer_id' => $walkInCustomer->id,
                'subtotal' => 1250.00,
                'discount_amount' => 0.00,
                'tax_amount' => 0.00,
                'grand_total' => 1250.00,
                'paid_amount' => 1250.00,
                'change_amount' => 0.00,
                'payment_method' => 'telebirr',
                'payment_status' => 'paid',
                'status' => 'completed',
                'client_uuid' => (string) Str::uuid(),
                'notes' => 'Telebirr counter payment',
                'created_at' => $today->copy()->setTime(10, 42),
            ]
        );

        SaleItem::firstOrCreate(
            ['sale_id' => $sale2->id, 'product_name' => 'Chef Cooking Oil 5 Liter'],
            [
                'product_id' => $createdProducts[0]->id,
                'unit_price' => 1250.00,
                'unit_cost' => 1100.00,
                'quantity' => 1.000,
                'subtotal' => 1250.00,
                'discount' => 0.00,
                'total' => 1250.00,
            ]
        );

        SalePayment::firstOrCreate(
            ['sale_id' => $sale2->id],
            [
                'payment_method' => 'telebirr',
                'amount' => 1250.00,
                'reference_number' => 'TB982183921',
                'user_id' => $cashier->id,
            ]
        );

        // Initial Purchase record
        Purchase::firstOrCreate(
            ['reference_number' => 'PUR-' . $today->format('Ymd') . '-001'],
            [
                'supplier_id' => $supMerkato->id,
                'user_id' => $owner->id,
                'total_amount' => 22000.00,
                'paid_amount' => 22000.00,
                'due_amount' => 0.00,
                'payment_status' => 'paid',
                'status' => 'received',
                'purchase_date' => $today->copy()->subDays(2),
                'notes' => 'Cooking oil batch restocking from Merkato',
            ]
        );

        // Audit Log Entry
        AuditLog::log('system_seed', 'System database initialized with core configurations, roles, and initial catalog.');
    }
}

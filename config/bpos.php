<?php

/*
 * T-243: B-POS stays its own product (own domain, session, database). AI Bijan
 * only launches it — a signed one-time token hands the signed-in person over,
 * so nobody types a second password. See app/Services/BposSso.php.
 */
return [
    'url' => rtrim((string) env('BPOS_URL', 'https://bpos.bijan.my'), '/'),
    'sso_secret' => (string) env('BPOS_SSO_SECRET', ''),

    // The B-POS pages the hub offers. Paths are checked against B-POS's own route
    // table when the hub is built (tests/Feature/BposHubTest.php holds the list).
    'areas' => [
        'Kaunter & Jualan' => [
            ['Kasir', '/dashboard/transactions'],
            ['Sejarah Jualan', '/dashboard/transactions/history'],
            ['Pulangan Jualan', '/dashboard/sales-returns'],
            ['Syif Juruwang', '/dashboard/cashier-shifts'],
            ['Pesanan Meja', '/dashboard/dine-orders'],
            ['Dapur (KDS)', '/dashboard/kitchen'],
            ['Tempahan Meja', '/dashboard/table-reservations'],
            ['Harga & Diskaun', '/dashboard/pricing-rules'],
            ['Kelulusan Diskaun', '/dashboard/discount-approvals'],
        ],
        'Produk & Stok' => [
            ['Produk', '/dashboard/products'],
            ['Kategori', '/dashboard/categories'],
            ['Pilihan Produk', '/dashboard/modifiers'],
            ['Stok Masuk/Keluar', '/dashboard/stock-mutations'],
            ['Pindah Stok', '/dashboard/stock-transfers'],
            ['Kiraan Stok', '/dashboard/stock-opnames'],
            ['Pesanan Belian', '/dashboard/purchase-orders'],
            ['Terimaan Barang', '/dashboard/goods-receivings'],
            ['Pembekal', '/dashboard/suppliers'],
            ['Pulangan Pembekal', '/dashboard/supplier-returns'],
        ],
        'Pelanggan & CRM' => [
            ['Pelanggan', '/dashboard/customers'],
            ['Ahli', '/dashboard/members'],
            ['Segmen Pelanggan', '/dashboard/customer-segments'],
            ['Baucar Pelanggan', '/dashboard/customer-vouchers'],
            ['Kad Hadiah', '/dashboard/gift-cards'],
            ['Kempen CRM', '/dashboard/crm-campaigns'],
            ['Peringatan CRM', '/dashboard/crm-reminders'],
        ],
        'Wang Masuk & Keluar' => [
            ['Piutang', '/dashboard/receivables'],
            ['Hutang', '/dashboard/payables'],
            ['Umur Piutang', '/dashboard/aging'],
            ['Bil Cawangan', '/dashboard/settings/billing'],
            ['Akaun Bank', '/dashboard/settings/bank-accounts'],
        ],
        'Laporan' => [
            ['Laporan Jualan', '/dashboard/reports/sales'],
            ['Laporan Untung', '/dashboard/reports/profits'],
            ['Laporan Perakaunan', '/dashboard/reports/accounting'],
            ['Laporan Z', '/dashboard/reports/z'],
            ['e-Invois', '/dashboard/reports/einvoice'],
            ['Insights Jualan', '/dashboard/reports/insights'],
            ['TNG Soundbox', '/dashboard/tng-soundbox'],
        ],
        'Tetapan' => [
            ['Kedai & Cawangan', '/dashboard/settings/store'],
            ['Cawangan', '/dashboard/settings/outlets'],
            ['Gudang', '/dashboard/settings/warehouses'],
            ['Unit', '/dashboard/settings/units'],
            ['Senarai Harga', '/dashboard/settings/price-lists'],
            ['Jenis Bayaran', '/dashboard/settings/payment-types'],
            ['Pembayaran', '/dashboard/settings/payments'],
            ['Kedai Dalam Talian', '/dashboard/settings/online-store'],
            ['Printer', '/dashboard/settings/printer'],
            ['WhatsApp', '/dashboard/settings/whatsapp'],
            ['Peranan', '/dashboard/roles'],
            ['Kakitangan', '/dashboard/users'],
            ['Log Audit', '/dashboard/audit-logs'],
        ],
    ],
];

# Toko Aries - POS web app

Stack: Laravel 13, PHP 8.3, MySQL, Livewire 3 + Volt (Breeze), Tailwind, Alpine.
Package: spatie/laravel-permission (role: admin, kasir), barryvdh/laravel-dompdf, maatwebsite/excel.

## Struktur database
categories(name), products(category_id, name, sku, price, stock, min_stock, image, is_active),
transactions(invoice_no, user_id, subtotal, discount, tax, total, payment_method, paid, change),
transaction_items(transaction_id, product_id, product_name, price, qty, subtotal),
stock_movements(product_id, user_id, type, quantity, note).

## Aturan kode
- Model memakai atribut #[Fillable], relasi dengan return type.
- Enum di app/Enums (PaymentMethod, StockMovementType).
- Logika bisnis (checkout, laporan) di app/Services, bukan di komponen Livewire.
- Checkout wajib memakai DB::transaction dan mengurangi stok + mencatat stock_movements.
- Timezone Asia/Jakarta. Jalankan vendor\bin\pint setelah selesai.
- Role admin: akses semua. Role kasir: hanya halaman kasir dan riwayat transaksi sendiri.
- Jangan pernah mengubah atau meng-commit file .env.
- Satu fitur satu branch. Jangan commit langsung ke main.
- Jangan membuat commit; aku yang akan meninjau lalu commit sendiri.
- Jangan memasang package baru tanpa izin.
- Jangan mengubah AGENTS.md, CLAUDE.md, composer.json, atau composer.lock kecuali diminta.
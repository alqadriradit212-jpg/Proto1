# Sougen Creative Management — Full-Stack Modular v6 (Integrasi Pihak Ketiga & Pengujian)

Proyek PBL Praktikum Desain dan Pemrograman Web dengan struktur folder terpisah per bahasa pemrograman, integrasi pihak ketiga (OAuth 2.0, Payment Gateway, Camera QR, WhatsApp), *error handling* menyeluruh, dan skrip pengujian otomatis.

## Struktur Folder
```text
sougen-creative-per-bahasa/
├── index.html              # HTML + SEO Meta Tags & Schema.org JSON-LD
├── css/
│   └── style.css           # CSS (Tema Biru Muda, Responsif, Timer, Error Banner)
├── js/
│   └── app.js              # JavaScript (SPA, OAuth, Payment Timer, Camera QR, Error Handling)
├── php/
│   ├── config.php          # PHP (PDO MySQL, Google OAuth & Payment Gateway Config, Global JSON Error Handler)
│   ├── payment_gateway.php # PHP (Adapter Payment Gateway: Duitku / Midtrans / Sandbox + Webhook)
│   ├── index.php           # PHP (REST API Auth, Google OAuth, Reset Password, Payment, CRUD)
│   └── test_api.php        # PHP (Pengujian Integrasi Backend + MySQL)
├── sql/
│   └── sougen_db.sql       # SQL (7 Tabel Relasional MySQL + Seed Data)
├── tests/
│   └── system_test.html    # Pengujian Otomatis Frontend & BlackBox di Browser
└── README.md
```

## Cara Menjalankan di XAMPP
1. Salin isi folder ini ke `C:\xampp\htdocs\sougen-creative`.
2. Aktifkan **Apache** & **MySQL** di XAMPP, lalu impor `sql/sougen_db.sql` via phpMyAdmin.
3. Buka website utama: `http://localhost/sougen-creative/`
4. Jalankan pengujian otomatis frontend: `http://localhost/sougen-creative/tests/system_test.html`
5. Jalankan pengujian integrasi backend: `http://localhost/sougen-creative/php/test_api.php`

<?php
declare(strict_types=1);

/**
 * Pengujian Integrasi Backend PHP + MySQL & Integrasi Pihak Ketiga
 * Jalankan di browser XAMPP: http://localhost/sougen-creative/php/test_api.php
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/payment_gateway.php';

$results = [];

function runTest(string $name, callable $fn, array &$results): void {
    try {
        $detail = $fn();
        $results[] = ['name' => $name, 'status' => 'PASS', 'detail' => $detail];
    } catch (Throwable $e) {
        $results[] = ['name' => $name, 'status' => 'FAIL', 'detail' => $e->getMessage()];
    }
}

runTest('1. Koneksi PDO MySQL (sougen_db)', function () {
    $pdo = getPDO();
    $ver = $pdo->query('SELECT VERSION()')->fetchColumn();
    return "Terhubung ke MySQL/MariaDB versi {$ver} (DB: " . DB_NAME . ")";
}, $results);

runTest('2. Verifikasi 7 Tabel Relasional MySQL', function () {
    $pdo = getPDO();
    $required = ['users', 'auth_tokens', 'events', 'booth_slots', 'tickets', 'gallery_items', 'partners'];
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $missing = array_diff($required, $tables);
    if ($missing) {
        throw new RuntimeException('Tabel belum ada: ' . implode(', ', $missing));
    }
    return 'Seluruh 7 tabel utama ditemukan lengkap.';
}, $results);

runTest('3. Verifikasi Password Bcrypt Akun Admin & User', function () {
    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT email, password_hash FROM users WHERE email IN ('admin@sougen.com', 'user@gmail.com')");
    $stmt->execute();
    $rows = $stmt->fetchAll();
    if (count($rows) < 2) {
        throw new RuntimeException('Akun seed admin/user tidak lengkap.');
    }
    foreach ($rows as $r) {
        if (!str_starts_with($r['password_hash'], '$2y$')) {
            throw new RuntimeException("Password {$r['email']} belum di-hash bcrypt.");
        }
    }
    return 'Hash bcrypt ($2y$) aktif untuk akun demo.';
}, $results);

runTest('4. Payment Gateway Adapter (Create Invoice & Webhook)', function () {
    $inv = createGatewayInvoice([
        'invoiceId' => 'INV-TEST-999',
        'amount' => 35000,
        'method' => 'QRIS',
        'holder' => 'Tester PBL',
        'email' => 'user@gmail.com',
        'eventTitle' => 'Matsuri Sougen Vol. 4'
    ]);
    if (($inv['status'] ?? '') !== 'PENDING' || ($inv['amount'] ?? 0) !== 35000) {
        throw new RuntimeException('Struktur invoice Payment Gateway tidak valid.');
    }
    $okHook = verifyGatewayWebhook(['invoiceId' => $inv['invoiceId'], 'code' => 'SG-TEST']);
    if (!$okHook) {
        throw new RuntimeException('Verifikasi webhook gagal.');
    }
    return "Provider aktif: {$inv['provider']} · Invoice {$inv['invoiceId']} (PENDING) & Webhook terverifikasi.";
}, $results);

runTest('5. Validasi Kolom Isolasi User & Foto Gallery', function () {
    $pdo = getPDO();
    $c1 = $pdo->query("SHOW COLUMNS FROM tickets LIKE 'owner_email'")->fetch();
    $c2 = $pdo->query("SHOW COLUMNS FROM gallery_items LIKE 'image'")->fetch();
    if (!$c1 || !$c2) {
        throw new RuntimeException('Kolom owner_email atau image belum tersedia. Buka website sekali agar migrasi otomatis berjalan.');
    }
    return 'Kolom tickets.owner_email dan gallery_items.image aktif.';
}, $results);

$passed = count(array_filter($results, fn($r) => $r['status'] === 'PASS'));
jsonResponse([
    'ok' => $passed === count($results),
    'summary' => [
        'total' => count($results),
        'passed' => $passed,
        'failed' => count($results) - $passed
    ],
    'tests' => $results
]);

<?php
declare(strict_types=1);

/**
 * Adapter Integrasi Pihak Ketiga: Payment Gateway (Duitku / Midtrans / Sandbox)
 * Sougen Creative Management — PBL Pemrograman Web
 */

function createGatewayInvoice(array $order): array {
    $invoiceId = cleanStr($order['invoiceId'] ?? ('INV-SOUGEN-' . random_int(100000, 999999)), 64);
    $amount    = max(0, (int)($order['amount'] ?? 0));
    $method    = cleanStr($order['method'] ?? 'QRIS', 60);
    $holder    = cleanStr($order['holder'] ?? 'Pengunjung Sougen', 140);
    $email     = cleanStr($order['email'] ?? 'user@gmail.com', 160);
    $title     = cleanStr($order['eventTitle'] ?? 'Tiket Sougen Creative', 180);
    $expiresAt = date('c', time() + 900); // 15 menit batas pembayaran

    // Mode 1: Duitku Sandbox/Produksi (aktif bila kredensial diisi di config.php)
    if (PAYMENT_PROVIDER === 'duitku' && DUITKU_MERCHANT_CODE !== '' && DUITKU_API_KEY !== '' && function_exists('curl_init')) {
        $endpoint = DUITKU_SANDBOX
            ? 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry'
            : 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry';
        $signature = md5(DUITKU_MERCHANT_CODE . $invoiceId . $amount . DUITKU_API_KEY);
        $payload = [
            'merchantCode'    => DUITKU_MERCHANT_CODE,
            'paymentAmount'   => $amount,
            'paymentMethod'   => $method === 'QRIS' ? 'SP' : 'BC',
            'merchantOrderId' => $invoiceId,
            'productDetails'  => $title,
            'customerVaName'  => $holder,
            'email'           => $email,
            'signature'       => $signature,
            'expiryPeriod'    => 15
        ];
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload)
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw && $httpCode >= 200 && $httpCode < 300) {
            $resp = json_decode($raw, true);
            if (is_array($resp) && !empty($resp['paymentUrl'])) {
                return [
                    'provider'   => 'duitku',
                    'invoiceId'  => $invoiceId,
                    'status'     => 'PENDING',
                    'amount'     => $amount,
                    'method'     => $method,
                    'paymentUrl' => $resp['paymentUrl'],
                    'vaNumber'   => $resp['vaNumber'] ?? null,
                    'qrString'   => $resp['qrString'] ?? null,
                    'expiresAt'  => $expiresAt
                ];
            }
        }
    }

    // Mode 2: Midtrans Snap Sandbox/Produksi (aktif bila server key diisi di config.php)
    if (PAYMENT_PROVIDER === 'midtrans' && MIDTRANS_SERVER_KEY !== '' && function_exists('curl_init')) {
        $endpoint = MIDTRANS_IS_PRODUCTION
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
        $payload = [
            'transaction_details' => ['order_id' => $invoiceId, 'gross_amount' => $amount],
            'customer_details'    => ['first_name' => $holder, 'email' => $email],
            'expiry'              => ['unit' => 'minutes', 'duration' => 15]
        ];
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload)
        ]);
        $raw = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw && $httpCode >= 200 && $httpCode < 300) {
            $resp = json_decode($raw, true);
            if (is_array($resp) && !empty($resp['redirect_url'])) {
                return [
                    'provider'   => 'midtrans',
                    'invoiceId'  => $invoiceId,
                    'status'     => 'PENDING',
                    'amount'     => $amount,
                    'method'     => $method,
                    'snapToken'  => $resp['token'] ?? null,
                    'paymentUrl' => $resp['redirect_url'],
                    'expiresAt'  => $expiresAt
                ];
            }
        }
    }

    // Mode Default: Interactive Sandbox (PBL)
    return [
        'provider'  => 'sandbox',
        'invoiceId' => $invoiceId,
        'status'    => 'PENDING',
        'amount'    => $amount,
        'method'    => $method,
        'qrString'  => "00020101021226580014ID.SOUGEN.QRIS0215{$invoiceId}5406{$amount}5802ID",
        'expiresAt' => $expiresAt
    ];
}

function verifyGatewayWebhook(array $body): bool {
    $provider = PAYMENT_PROVIDER;
    if ($provider === 'duitku' && DUITKU_MERCHANT_CODE !== '' && DUITKU_API_KEY !== '') {
        $expected = md5(
            DUITKU_MERCHANT_CODE .
            (string)($body['amount'] ?? '') .
            (string)($body['merchantOrderId'] ?? '') .
            DUITKU_API_KEY
        );
        return hash_equals($expected, (string)($body['signature'] ?? ''));
    }
    if ($provider === 'midtrans' && MIDTRANS_SERVER_KEY !== '') {
        $expected = hash('sha512',
            (string)($body['order_id'] ?? '') .
            (string)($body['status_code'] ?? '') .
            (string)($body['gross_amount'] ?? '') .
            MIDTRANS_SERVER_KEY
        );
        return hash_equals($expected, (string)($body['signature_key'] ?? ''));
    }
    // Mode sandbox menerima webhook dengan kode invoice valid
    return !empty($body['invoiceId']) || !empty($body['code']);
}

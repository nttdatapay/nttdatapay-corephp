<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/PaymentProcessor.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
$body = json_decode($rawBody, true) ?? [];
$amount = isset($body['amount']) ? floatval($body['amount']) : (isset($_POST['amount']) ? floatval($_POST['amount']) : 100.00);

if ($amount <= 0) {
    http_response_code(422);
    echo json_encode(['error' => 'Amount must be greater than zero']);
    exit;
}

try {
    $processor = new PaymentProcessor();
    $result = $processor->initiatePayment($amount);
} catch (Throwable $e) {
    error_log('AtomPay order creation failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Unable to initiate the payment request. Please try again later.']);
    exit;
}

if (isset($result['error'])) {
    http_response_code(422);
}

echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

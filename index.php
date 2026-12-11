<?php

require_once __DIR__ . '/config.php';

$merchId = $_ENV['MERCH_ID'];
$product = $_ENV['PRODUCT'];
$custEmail = $_ENV['CUSTOMER_EMAIL'];
$custMobile = $_ENV['CUSTOMER_MOBILE'];
$returnUrl = $_ENV['RETURN_URL'];
$checkoutJsUrl = $_ENV['CHECKOUT_JS_URL'] ?? 'https://pgtest.atomtech.in/staticdata/ots/js/atomcheckout.js';
$defaultAmount = '100.00';

?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NTTDATA Payment Gateway</title>
    <style>
        :root {
            --primary: #0b5fff;
            --primary-dark: #0a4fd1;
            --text: #1f2430;
            --muted: #6b7280;
            --bg: #f3f5f9;
            --card-bg: #ffffff;
            --border: #e2e5eb;
            --danger: #d93025;
            --danger-bg: #fbe9e7;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--bg);
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: var(--text);
            padding: 24px;
        }

        .card {
            width: 100%;
            max-width: 400px;
            background: var(--card-bg);
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.08);
            padding: 36px 32px;
        }

        .brand {
            display: block;
            max-width: 154px;
            height: auto;
            margin: 0 auto 20px;
        }

        h1 {
            text-align: center;
            font-size: 20px;
            margin: 0 0 4px;
        }

        .subtitle {
            text-align: center;
            color: var(--muted);
            font-size: 13px;
            margin: 0 0 28px;
        }

        .summary {
            border: 1.5px solid var(--border);
            border-radius: 10px;
            background: #fafbfc;
            padding: 16px 18px;
            margin-bottom: 24px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            padding: 6px 0;
        }

        .summary-row:not(:last-child) {
            border-bottom: 1px solid var(--border);
        }

        .summary-row .label {
            color: var(--muted);
        }

        .summary-row .value {
            font-weight: 600;
        }

        .error-box {
            display: none;
            background: var(--danger-bg);
            color: var(--danger);
            font-size: 13px;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 16px;
        }

        button#payBtn {
            width: 100%;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            color: #fff;
            background: var(--primary);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            transition: background 0.15s ease, transform 0.05s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        button#payBtn:hover:not(:disabled) {
            background: var(--primary-dark);
        }

        button#payBtn:active:not(:disabled) {
            transform: translateY(1px);
        }

        button#payBtn:disabled {
            opacity: 0.7;
            cursor: not-allowed;
        }

        .spinner {
            display: none;
            width: 16px;
            height: 16px;
            border: 2px solid rgba(255, 255, 255, 0.5);
            border-top-color: #fff;
            border-radius: 50%;
            animation: spin 0.7s linear infinite;
        }

        button#payBtn.loading .spinner {
            display: inline-block;
        }

        @keyframes spin {
            to {
                transform: rotate(360deg);
            }
        }

        .secure-note {
            text-align: center;
            font-size: 12px;
            color: var(--muted);
            margin-top: 20px;
        }

    </style>
</head>

<body>
    <div class="card">
        <img class="brand" src="https://in.nttdatapay.com/docs/adaptis-light-theme.webp" alt="NTT DATA Payment Services">
        <h1>NTTDATA Payment Gateway</h1>
        <p class="subtitle">Review your order and proceed to secure checkout</p>

        <div id="errorBox" class="error-box"></div>

        <div class="summary">
            <div class="summary-row">
                <span class="label">Merchant Id</span>
                <span class="value"><?= htmlspecialchars($merchId) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Product</span>
                <span class="value"><?= htmlspecialchars($product) ?></span>
            </div>
            <div class="summary-row">
                <span class="label">Amount (INR)</span>
                <span class="value" id="amountInput" data-amount="<?= htmlspecialchars($defaultAmount) ?>"><?= htmlspecialchars($defaultAmount) ?></span>
            </div>
        </div>

        <button id="payBtn" onclick="payNow()">
            <span class="spinner"></span>
            <span class="btn-label">Pay Now</span>
        </button>

        <p class="secure-note">&#128274; You will be redirected to a secure payment page</p>
    </div>

    <script src="<?= htmlspecialchars($checkoutJsUrl) ?>"></script>

    <script>
        const merchId = <?= json_encode($merchId) ?>;
        const custEmail = <?= json_encode($custEmail) ?>;
        const custMobile = <?= json_encode($custMobile) ?>;
        const returnUrl = <?= json_encode($returnUrl) ?>;

        window.addEventListener('message', function (event) {
            const data = event.data;

            if (data === "cancelTransaction") {
                showError("Payment cancelled");
                resetButton();
            }

            if (data === "sessionTimeout") {
                showError("Session expired. Please try again.");
                resetButton();
            }
        });

        function showError(message) {
            const box = document.getElementById("errorBox");
            box.textContent = message;
            box.style.display = "block";
        }

        function hideError() {
            const box = document.getElementById("errorBox");
            box.style.display = "none";
        }

        function setLoading(isLoading) {
            const btn = document.getElementById("payBtn");
            const label = btn.querySelector(".btn-label");
            btn.disabled = isLoading;
            btn.classList.toggle("loading", isLoading);
            label.textContent = isLoading ? "Processing..." : "Pay Now";
        }

        function resetButton() {
            setLoading(false);
        }

        async function payNow() {
            hideError();
            setLoading(true);

            const amount = document.getElementById("amountInput").dataset.amount;

            try {
                const response = await fetch("create-order.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ amount: amount })
                });

                const result = await response.json();

                if (!response.ok || result.error) {
                    showError(result.error || "Unable to initiate the payment request. Please try again later.");
                    resetButton();
                    return;
                }

                const options = {
                    atomTokenId: result.atomTokenId,
                    merchId: merchId,
                    custEmail: custEmail,
                    custMobile: custMobile,
                    returnUrl: returnUrl
                };

                new AtomPaynetz(options, 'uat');
                resetButton();
            } catch (err) {
                showError("Unable to initiate the payment request. Please try again later.");
                resetButton();
            }
        }
    </script>
</body>

</html>

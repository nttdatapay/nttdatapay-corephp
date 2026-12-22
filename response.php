<?php
require_once 'config.php';
require_once 'AtomAES.php';

class ResponseHandler {
    private $atomenc;
    private $config;

    public function __construct() {
        $this->atomenc = new AtomAES();
        $this->loadConfig();
    }

    private function loadConfig() {
        $this->config = [
            'respEncKey' => $_ENV['RESPONSE_ENCRYPTION_KEY']
        ];
    }

    public function processResponse($encData) {
        if (empty($encData)) {
            return ['error' => 'No encrypted data received'];
        }

        try {
            $decrypted = $this->atomenc->decrypt($encData, $this->config['respEncKey']);

            if (empty($decrypted)) {
                return ['error' => 'Failed to decrypt response data'];
            }

            $jsonData = json_decode($decrypted, true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                return ['error' => 'Failed to parse JSON response: ' . json_last_error_msg()];
            }

            return [
                'success' => true,
                'data' => $jsonData,
                'raw' => $decrypted
            ];
        } catch (Exception $e) {
            return ['error' => 'Exception during response processing: ' . $e->getMessage()];
        }
    }

    public function getTransactionDetails($data) {
        if (!isset($data['payInstrument'])) {
            return null;
        }

        $instrument = $data['payInstrument'];

        return [
            'transactionResult' => $this->getValue($instrument, ['responseDetails', 'message']),
            'merchantTxnId' => $this->getValue($instrument, ['merchDetails', 'merchTxnId']),
            'transactionDate' => $this->getValue($instrument, ['merchDetails', 'merchTxnDate']),
            'bankTxnId' => $this->getValue($instrument, ['payModeSpecificData', 'bankDetails', 'bankTxnId']),
            'statusCode' => $this->getFirstValue($instrument, [
                ['responseDetails', 'statusCode'],
                ['responseDetails', 'txnStatusCode'],
            ]),
            'amount' => $this->getValue($instrument, ['payDetails', 'amount'])
        ];
    }

    private function getValue($array, $keys) {
        $current = $array;
        foreach ($keys as $key) {
            if (!isset($current[$key])) {
                return 'N/A';
            }
            $current = $current[$key];
        }
        return $current;
    }

    private function getFirstValue($array, $keyPaths) {
        foreach ($keyPaths as $keys) {
            $value = $this->getValue($array, $keys);
            if ($value !== 'N/A') {
                return $value;
            }
        }
        return 'N/A';
    }
}

// Process the response
$responseHandler = new ResponseHandler();
$processedResponse = null;
$transactionDetails = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['encData'])) {
    $processedResponse = $responseHandler->processResponse($_POST['encData']);
    if (isset($processedResponse['success']) && $processedResponse['success']) {
        $transactionDetails = $responseHandler->getTransactionDetails($processedResponse['data']);
    }
}

$isSuccess = $transactionDetails !== null
    && isset($transactionDetails['statusCode'])
    && $transactionDetails['statusCode'] === 'OTS0000';
$responseJson = $processedResponse['raw'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Response</title>
    <style>
        :root {
            --primary: #0b5fff;
            --primary-dark: #0a4fd1;
            --text: #1f2430;
            --muted: #6b7280;
            --bg: #f3f5f9;
            --card-bg: #ffffff;
            --border: #e2e5eb;
            --success: #1a8f4c;
            --success-bg: #e6f6ec;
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
            margin: 0 0 20px;
        }

        .status-pill {
            display: block;
            width: fit-content;
            margin: 0 auto 24px;
            padding: 6px 16px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        .status-pill.success {
            color: var(--success);
            background: var(--success-bg);
        }

        .status-pill.failure {
            color: var(--danger);
            background: var(--danger-bg);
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

        .btn-link {
            display: block;
            width: 100%;
            text-align: center;
            padding: 14px;
            font-size: 16px;
            font-weight: 600;
            color: #fff;
            background: var(--primary);
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            transition: background 0.15s ease, transform 0.05s ease;
        }

        .btn-link:hover {
            background: var(--primary-dark);
            color: #fff;
        }

        .btn-link:active {
            transform: translateY(1px);
        }

        .toggle-json {
            display: block;
            width: 100%;
            margin-top: 14px;
            margin-bottom: 14px;
            padding: 10px;
            font-size: 13px;
            font-weight: 600;
            color: var(--primary);
            background: transparent;
            border: 1.5px solid var(--border);
            border-radius: 10px;
            cursor: pointer;
        }

        .toggle-json:hover {
            border-color: var(--primary);
        }

        #responseJson {
            display: none;
            margin: 0 0 14px;
            max-height: 260px;
            overflow: auto;
            background: #11161f;
            color: #d7dde5;
            font-family: 'Cascadia Code', Consolas, monospace;
            font-size: 12px;
            line-height: 1.5;
            padding: 14px;
            border-radius: 10px;
            white-space: pre-wrap;
            word-break: break-word;
        }

        .alert-box {
            background: var(--danger-bg);
            color: var(--danger);
            font-size: 13px;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 24px;
        }
    </style>
</head>

<body>
    <div class="card">
        <img class="brand" src="https://in.nttdatapay.com/docs/adaptis-light-theme.webp" alt="NTT DATA Payment Services">
        <h1>Payment Response</h1>
        <p class="subtitle">Here are the details of your transaction</p>

        <?php if ($processedResponse === null): ?>
            <div class="alert-box">No payment response data has been received yet.</div>
        <?php elseif (isset($processedResponse['error'])): ?>
            <div class="alert-box"><?= htmlspecialchars($processedResponse['error']) ?></div>
        <?php else: ?>
            <span class="status-pill <?= $isSuccess ? 'success' : 'failure' ?>">
                <?= $isSuccess ? 'Transaction Successful' : 'Transaction Failed' ?>
            </span>

            <div class="summary">
                <div class="summary-row">
                    <span class="label">Status Code</span>
                    <span class="value"><?= htmlspecialchars((string) ($transactionDetails['statusCode'] ?? 'N/A')) ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Transaction Id</span>
                    <span class="value"><?= htmlspecialchars((string) ($transactionDetails['merchantTxnId'] ?? 'N/A')) ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Transaction Date</span>
                    <span class="value"><?= htmlspecialchars((string) ($transactionDetails['transactionDate'] ?? 'N/A')) ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Bank Transaction Id</span>
                    <span class="value"><?= htmlspecialchars((string) ($transactionDetails['bankTxnId'] ?? 'N/A')) ?></span>
                </div>
                <div class="summary-row">
                    <span class="label">Amount</span>
                    <span class="value">&#8377;<?= htmlspecialchars((string) ($transactionDetails['amount'] ?? 'N/A')) ?></span>
                </div>
            </div>

            <button id="toggleJsonBtn" class="toggle-json" onclick="toggleJson()">Show JSON Response</button>
            <pre id="responseJson"><?= htmlspecialchars($responseJson ?? '') ?></pre>
        <?php endif; ?>

        <a href="index.php" class="btn-link">New Payment</a>
    </div>

    <script>
        function toggleJson() {
            const pre = document.getElementById("responseJson");
            const btn = document.getElementById("toggleJsonBtn");
            const isHidden = pre.style.display !== "block";
            pre.style.display = isHidden ? "block" : "none";
            btn.textContent = isHidden ? "Hide JSON Response" : "Show JSON Response";
        }
    </script>
</body>

</html>

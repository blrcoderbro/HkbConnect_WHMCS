<?php

use WHMCS\Database\Capsule;

require_once '../../../init.php';
require_once '../../../includes/gatewayfunctions.php';
require_once '../../../includes/invoicefunctions.php';

// Get the Gateway Module Name
$gatewayModuleName = 'hkbconnect';

// Fetch Gateway Configuration Parameters
$gatewayParams = getGatewayVariables($gatewayModuleName);

if (!$gatewayParams['type']) {
    die("Module Not Activated");
}

// Retrieve Callback Parameters
$status = $_GET['status'] ?? null;
$orderId = $_GET['order_id'] ?? null;
$receivedHash = $_GET['hash'] ?? null;

// Redirect URL for Client Area
$redirectUrl = $gatewayParams['systemurl'] . "clientarea.php?action=invoices";

// Extract Invoice ID from Order ID (format: invoiceId_timestamp)
$invoiceIdParts = explode('_', $orderId);
$invoiceId = $invoiceIdParts[0];

// Validate Required Parameters
if (!$status || !$orderId) {
    logTransaction($gatewayParams['name'], $_GET, "Invalid Callback: Missing Parameters");
    header("Location: {$redirectUrl}&paymentfailed=true&error=missing_params");
    exit;
}

// If status is not success, redirect immediately
if ($status != 'success') {
    logTransaction($gatewayParams['name'], $_GET, "Payment Failed - Status: " . $status);
    header("Location: {$redirectUrl}&paymentfailed=true&error=payment_failed");
    exit;
}

// Verify Order Status via HKBConnect API
$apiUrl = rtrim($gatewayParams['gateway_url_hbconnect'], '/') . '/api/check-order-status';
$apiKey = $gatewayParams['user_token'];

$data = array('user_token' => $apiKey, 'order_id' => $orderId);
$options = array(
    'http' => array(
        'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
        'method'  => 'POST',
        'content' => http_build_query($data),
        'timeout' => 30
    )
);

$context = stream_context_create($options);
$response = @file_get_contents($apiUrl, false, $context);

if ($response === false) {
    logTransaction($gatewayParams['name'], ['order_id' => $orderId], "API Error: Unable to Verify Order Status");
    header("Location: {$redirectUrl}&paymentfailed=true&error=api_error");
    exit;
}

$responseData = json_decode($response, true);
logTransaction($gatewayParams['name'], $responseData, "API Response for verification");

// Check for successful API response
// Handle different response formats from the API
$txnStatus = null;

// Format 1: {"status":"COMPLETED","result":{"txnStatus":"SUCCESS",...}}
if (isset($responseData['status']) && $responseData['status'] === 'COMPLETED') {
    $txnStatus = $responseData['result']['txnStatus'] ?? null;
    $transactionId = $responseData['result']['upiTxnId'] ?? $responseData['result']['upi_txn_id'] ?? 'TXN_' . time();
    $paymentAmount = $responseData['result']['amount'] ?? null;
}
// Format 2: {"status":"success","txn_status":"COMPLETED",...}
elseif (isset($responseData['status']) && $responseData['status'] === 'success') {
    $txnStatus = $responseData['txn_status'] ?? null;
    $transactionId = $responseData['data']['upi_txn_id'] ?? 'TXN_' . time();
    $paymentAmount = $responseData['data']['amount'] ?? null;
}

// Check if transaction was successful
if ($txnStatus === 'SUCCESS' || $txnStatus === 'COMPLETED') {
    try {
        // Validate invoice existence
        $invoice = Capsule::table('tblinvoices')->where('id', $invoiceId)->first();

        if (!$invoice) {
            logTransaction($gatewayParams['name'], ['invoice_id' => $invoiceId], "Invalid Invoice ID: Invoice Not Found");
            header("Location: {$redirectUrl}&paymentfailed=true&error=invalid_invoice");
            exit;
        }

        // Check if payment already recorded
        $existingPayment = Capsule::table('tblaccounts')
            ->where('invoiceid', $invoiceId)
            ->where('transid', $transactionId)
            ->first();

        if ($existingPayment) {
            logTransaction($gatewayParams['name'], ['txn_id' => $transactionId], "Payment already recorded");
            header("Location: {$redirectUrl}&paymentsuccess=true");
            exit;
        }

        // Add invoice payment
        $paymentAmountToUse = $paymentAmount ?? $invoice->total;
        addInvoicePayment($invoiceId, $transactionId, $paymentAmountToUse, 0, $gatewayModuleName);

        logTransaction($gatewayParams['name'], [
            'invoice_id' => $invoiceId,
            'transaction_id' => $transactionId,
            'amount' => $paymentAmountToUse,
            'status' => 'Success'
        ], "Payment Successful");

        // Redirect to client area with success message
        header("Location: {$redirectUrl}&paymentsuccess=true");
        exit;
    } catch (Exception $e) {
        logTransaction($gatewayParams['name'], ['error' => $e->getMessage()], "Database Error");
        header("Location: {$redirectUrl}&paymentfailed=true&error=database_error");
        exit;
    }
} else {
    // Transaction not successful
    logTransaction($gatewayParams['name'], $responseData, "Transaction Not Successful - Status: " . ($txnStatus ?? 'Unknown'));
    header("Location: {$redirectUrl}&paymentfailed=true&error=txn_failed");
    exit;
}

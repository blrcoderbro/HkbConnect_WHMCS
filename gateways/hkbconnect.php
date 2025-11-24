<?php

/**
 * HKBCONNECT PAYMENT MODULE FOR WHMCS
 * @author HKBConnect
 * @Website https://hbconnect.co.in/
 * @license GPL V.1 
 */
if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

function hkbconnect_MetaData()
{
    return array(
        'DisplayName' => 'HkbConnect Gateway',
        'APIVersion' => '1.1',
        'DisableLocalCreditCardInput' => true,
        'TokenisedStorage' => false,
    );
}

function hkbconnect_config()
{
    global $CONFIG;
    $webhookUrl = $CONFIG['SystemURL'] . '/modules/gateways/callback/hkb_callback.php';

    $configarray = array(
        "FriendlyName" => array("Type" => "System", "Value" => "HkbConnect"),
        "Description" => array("Type" => "System", "Value" => "HkbConnect Payment Gateway for WHMCS"),
        "Version" => array("Type" => "System", "Value" => "1.1"),
        "user_token" => array("FriendlyName" => "HkbConnect API Key", "Type" => "text", "Size" => "99", "Placeholder" => "YOUR_API_KEY"),
        "gateway_url_hbconnect" => array("FriendlyName" => "HkbConnect Gateway URL", "Type" => "text", "Size" => "999", "Placeholder" => "https://new.qr-generater.co.in/"),
    );
    return $configarray;
}


function hkbconnect_link($params)
{
    $uniqueId = 'hkb_' . uniqid();

    // Use standard WHMCS button and minimal modal styling
    $code = '
    <div style="text-align: center; margin: 30px 0;">
        <button id="' . $uniqueId . '_btn" class="btn btn-primary">
            Pay with HkbConnect
        </button>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    (function() {
        var timeLeft = 180;
        var statusChecked = false;
        var countdownInterval = null;
        var statusInterval = null;
        document.getElementById("' . $uniqueId . '_btn").addEventListener("click", function() {
            Swal.fire({
                title: "Processing...",
                html: "Please wait while we generate your payment QR code",
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            var formData = new FormData();
            formData.append("generate_order", "1");
            fetch(window.location.href, { method: "POST", body: formData })
            .then(res => res.text())
            .then(html => {
                try {
                    var apiResponse = JSON.parse(html);
                    if (apiResponse.result && apiResponse.result.payment_url) {
                        fetch(apiResponse.result.payment_url)
                        .then(r => r.json())
                        .then(paymentData => {
                            if (paymentData.qrimage && paymentData.orderUnicID) {
                                showPaymentModal(paymentData, apiResponse.result.orderId);
                            } else {
                                throw new Error("QR code not received");
                            }
                        });
                    } else {
                        throw new Error("Failed to create order");
                    }
                } catch(e) {
                    Swal.fire({
                        icon: "error",
                        title: "Error",
                        text: e.message || "Failed to generate payment link"
                    });
                }
            })
            .catch(err => {
                Swal.fire({
                    icon: "error",
                    title: "Connection Error",
                    text: "Please try again"
                });
            });
        });
        function showPaymentModal(paymentData, orderId) {
            timeLeft = 180;
            statusChecked = false;
            Swal.fire({
                title: "Scan to Pay",
                html: `
                    <div style=\"text-align:center;\">
                        <img src=\"${paymentData.qrimage}\" alt=\"Payment QR Code\" style=\"max-width:220px;border:1px solid #eee;padding:8px;background:#fff;\">
                        <div style=\"margin:10px 0;font-size:16px;\"><strong>Order ID:</strong> ${paymentData.orderUnicID}</div>
                        <div style=\"margin:10px 0;font-size:16px;\"><strong>Amount:</strong> ₹' . $params['amount'] . '</div>
                        <div id=\"hkb_timer_${paymentData.orderUnicID}\" style=\"margin:10px 0;font-size:15px;\">QR expires in 3:00</div>
                        <div style=\"margin:10px 0;font-size:13px;color:#666;\">Open your UPI app and scan the QR code to pay. Your invoice will update automatically after payment.</div>
                    </div>
                `,
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => {
                    startCountdown(paymentData.orderUnicID);
                    startStatusPolling(paymentData.orderUnicID, paymentData.payment_url, orderId);
                },
                willClose: () => {
                    if (countdownInterval) clearInterval(countdownInterval);
                    if (statusInterval) clearInterval(statusInterval);
                }
            });
        }
        function startCountdown(orderUnicID) {
            var timerEl = document.getElementById("hkb_timer_" + orderUnicID);
            if (!timerEl) return;
            countdownInterval = setInterval(function() {
                timeLeft--;
                var min = Math.floor(timeLeft / 60);
                var sec = timeLeft % 60;
                timerEl.textContent = "QR expires in " + min + ":" + (sec < 10 ? "0" + sec : sec);
                if (timeLeft <= 0) {
                    clearInterval(countdownInterval);
                    clearInterval(statusInterval);
                    Swal.fire({
                        icon: "warning",
                        title: "QR Code Expired",
                        text: "Please generate a new QR code",
                        confirmButtonText: "OK"
                    }).then(() => {
                        window.location.reload();
                    });
                }
            }, 1000);
        }
        function startStatusPolling(orderUnicID, callbackUrl, orderId) {
            var gatewayStatusUrl = "' . rtrim($params['gateway_url_hbconnect'], '/') . '/api2/payment-statuspopup";
            statusInterval = setInterval(function() {
                if (statusChecked) return;
                fetch(gatewayStatusUrl, {
                    method: "POST",
                    headers: { "Content-Type": "application/x-www-form-urlencoded" },
                    body: "byte_order_status=" + encodeURIComponent(orderUnicID)
                })
                .then(res => res.text())
                .then(status => {
                    if (status === "success") {
                        statusChecked = true;
                        clearInterval(countdownInterval);
                        clearInterval(statusInterval);
                        Swal.fire({
                            icon: "success",
                            title: "Payment Successful!",
                            text: "Redirecting to your invoice...",
                            timer: 2000,
                            showConfirmButton: false,
                            allowOutsideClick: false
                        });
                        setTimeout(function() {
                            window.location.href = callbackUrl + "?status=success&order_id=" + encodeURIComponent(orderId);
                        }, 2000);
                    } else if (status === "FAILURE") {
                        statusChecked = true;
                        clearInterval(countdownInterval);
                        clearInterval(statusInterval);
                        Swal.fire({
                            icon: "error",
                            title: "Payment Failed",
                            text: "Please try again",
                            confirmButtonText: "OK"
                        }).then(() => {
                            window.location.reload();
                        });
                    }
                })
                .catch(err => console.error("Status check error:", err));
            }, 5000);
        }
    })();
    </script>
    ';

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_order'])) {
        $api_url = rtrim($params['gateway_url_hbconnect'], '/') . '/api2/create-orderpopup';
        $api_key = $params['user_token'];
        $order_id = $params['invoiceid'] . '_' . time();
        $amount = $params['amount'];
        $client_phone = (isset($params['clientdetails']['phonenumber']) && strlen($params['clientdetails']['phonenumber']) == 10)
            ? $params['clientdetails']['phonenumber'] : '9999999999';

        $callback_url = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[SCRIPT_NAME]";
        $callback_url = str_replace(['cart.php', 'viewinvoice.php'], 'modules/gateways/callback/hkb_callback.php', $callback_url);

        $data = array(
            'order_id' => $order_id,
            'amount' => $amount,
            'customer_mobile' => $client_phone,
            'redirect_url' => $callback_url,
            'user_token' => $api_key
        );

        $options = array(
            'http' => array(
                'header'  => "Content-type: application/x-www-form-urlencoded\r\n",
                'method'  => 'POST',
                'content' => http_build_query($data),
                'timeout' => 30
            )
        );

        $context = stream_context_create($options);
        $response = @file_get_contents($api_url, false, $context);

        if ($response !== false) {
            echo $response;
        } else {
            echo json_encode(['status' => false, 'message' => 'API connection failed']);
        }
        exit;
    }

    return $code;
}

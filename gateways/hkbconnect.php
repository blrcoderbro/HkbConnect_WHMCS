<?php

/**
 * HKBCONNECT PAYMENT MODULE FOR WHMCS
 * @author HKBConnect
 * @Website https://hkbconnect.com/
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
        "SignUp" => array(
            "FriendlyName" => "Important",
            "Type" => "comment",
            "Description" => "First <a href='https://hkbconnect.com/register' target='_blank'>Signup</a> for a HkbConnect account OR <a href='https://hkbconnect.com/login' target='_blank'>Login</a> if you have an existing account."
        ),
        'enableWebhook' => array(
            'FriendlyName' => 'Enable Webhook',
            'Type' => 'yesno',
            'Default' => false,
            'Description' => 'Enable HkbConnect Webhook <a href="https://hkbconnect.com/dashboard/webhooks">here</a> with the URL listed below. <br/><br><span>' . htmlspecialchars($webhookUrl) . '</span><br/>',
        ),
        "user_token" => array("FriendlyName" => "HkbConnect API Key", "Type" => "password", "Size" => "99", "Placeholder" => "YOUR_API_KEY"),
        "gateway_url_hbconnect" => array("FriendlyName" => "HkbConnect Gateway URL", "Type" => "text", "Size" => "999", "Placeholder" => "https://new.qr-generater.co.in/"),
    );
    return $configarray;
}


function hkbconnect_link($params)
{
    $uniqueId = 'hkb_' . uniqid();

    // Include SweetAlert2
    $code = '
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        .hkb-pay-button {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 40px;
            border: none;
            border-radius: 50px;
            cursor: pointer;
            font-size: 18px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .hkb-pay-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.6);
        }
        .hkb-pay-button:active {
            transform: translateY(0);
        }
        .hkb-pay-icon {
            font-size: 24px;
        }
        .swal2-popup {
            border-radius: 15px !important;
        }
        .swal2-title {
            font-size: 24px !important;
            font-weight: 700 !important;
        }
        .hkb-qr-container {
            background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
            padding: 20px;
            border-radius: 15px;
            margin: 20px 0;
        }
        .hkb-qr-image {
            max-width: 280px;
            border: 4px solid white;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .hkb-timer {
            font-size: 20px;
            font-weight: bold;
            color: #667eea;
            margin: 15px 0;
        }
        .hkb-timer.expiring {
            color: #e74c3c;
            animation: pulse 1s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }
        .hkb-info-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
            border-left: 4px solid #667eea;
        }
        .hkb-info-row {
            display: flex;
            justify-content: space-between;
            margin: 8px 0;
            font-size: 14px;
        }
        .hkb-info-label {
            color: #666;
            font-weight: 500;
        }
        .hkb-info-value {
            color: #333;
            font-weight: 600;
        }
        .hkb-instructions {
            text-align: left;
            margin: 20px 0;
            padding: 15px;
            background: #e8f4f8;
            border-radius: 10px;
        }
        .hkb-instruction-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 10px 0;
            font-size: 14px;
        }
        .hkb-instruction-icon {
            font-size: 20px;
        }
    </style>
    
    <div style="text-align: center; margin: 30px 0;">
        <button id="' . $uniqueId . '_btn" class="hkb-pay-button">
            <span class="hkb-pay-icon">💳</span>
            <span>Pay Now with HkbConnect</span>
        </button>
    </div>
    
    <script>
    (function() {
        var timeLeft = 180;
        var statusChecked = false;
        var countdownInterval = null;
        var statusInterval = null;
        
        document.getElementById("' . $uniqueId . '_btn").addEventListener("click", function() {
            // Show loading
            Swal.fire({
                title: "Processing...",
                html: "Please wait while we generate your payment QR code",
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            
            // Create order
            var formData = new FormData();
            formData.append("generate_order", "1");
            
            fetch(window.location.href, { method: "POST", body: formData })
            .then(res => res.text())
            .then(html => {
                try {
                    var apiResponse = JSON.parse(html);
                    if (apiResponse.result && apiResponse.result.payment_url) {
                        // Fetch QR code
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
                    <div class="hkb-qr-container">
                        <img src="${paymentData.qrimage}" class="hkb-qr-image" alt="Payment QR Code">
                    </div>
                    <div class="hkb-info-box">
                        <div class="hkb-info-row">
                            <span class="hkb-info-label">Order ID:</span>
                            <span class="hkb-info-value">${paymentData.orderUnicID}</span>
                        </div>
                        <div class="hkb-info-row">
                            <span class="hkb-info-label">Amount:</span>
                            <span class="hkb-info-value">₹' . $params['amount'] . '</span>
                        </div>
                    </div>
                    <div id="hkb_timer_${paymentData.orderUnicID}" class="hkb-timer">⏱ QR expires in 3:00</div>
                    <div class="hkb-instructions">
                        <div class="hkb-instruction-item">
                            <span class="hkb-instruction-icon">📱</span>
                            <span>Open any UPI app (Google Pay, PhonePe, Paytm, etc.)</span>
                        </div>
                        <div class="hkb-instruction-item">
                            <span class="hkb-instruction-icon">📸</span>
                            <span>Scan this QR code</span>
                        </div>
                        <div class="hkb-instruction-item">
                            <span class="hkb-instruction-icon">💰</span>
                            <span>Complete the payment</span>
                        </div>
                        <div class="hkb-instruction-item">
                            <span class="hkb-instruction-icon">✅</span>
                            <span>Your invoice will update automatically</span>
                        </div>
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
                timerEl.textContent = "⏱ QR expires in " + min + ":" + (sec < 10 ? "0" + sec : sec);
                
                if (timeLeft < 30) {
                    timerEl.classList.add("expiring");
                }
                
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

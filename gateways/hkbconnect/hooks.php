<?php
use WHMCS\Database\Capsule;

if (!defined("WHMCS")) {
    die("This hook cannot be run directly");
}

// Auto-register when admin accesses the system
// This ensures the gateway appears in Payment Gateways list automatically
add_hook('AdminAreaPage', 1, function ($vars) {
    // Only run on payment gateway pages to minimize overhead
    if (isset($_GET['module']) && $_GET['module'] === 'gateways') {
        // Insert minimal settings to register the gateway
        $settings = [
            ['gateway' => 'hkbconnect', 'setting' => 'name', 'value' => 'HkbConnect', 'order' => 0],
            ['gateway' => 'hkbconnect', 'setting' => 'type', 'value' => 'Invoices', 'order' => 0],
            ['gateway' => 'hkbconnect', 'setting' => 'visible', 'value' => 'on', 'order' => 0],
        ];

        Capsule::table('tblpaymentgateways')->insert($settings);
        logActivity("HkbConnect payment gateway activated successfully.");
    }
    // Also run once per session to ensure availability
    if (!isset($_SESSION['hkbconnect_registered'])) {
        registerHkbConnectGateway();
        $_SESSION['hkbconnect_registered'] = true;
    }
});

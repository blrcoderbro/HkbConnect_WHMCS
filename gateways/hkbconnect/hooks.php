<?php

/**
 * HkbConnect Payment Gateway - Hooks
 * 
 * This hook automatically registers the gateway in WHMCS when an admin
 * accesses the Payment Gateways configuration page.
 */

if (!defined("WHMCS")) {
    die("This hook cannot be run directly");
}

use WHMCS\Database\Capsule;

/**
 * Auto-register HkbConnect gateway in database when accessing admin pages
 */
function registerHkbConnectGateway()
{
    try {
        // Check if gateway is already registered
        $exists = Capsule::table('tblpaymentgateways')
            ->where('gateway', 'hkbconnect')
            ->where('setting', 'name')
            ->exists();

        if (!$exists) {
            // Insert minimal settings to register the gateway
            $settings = [
                ['gateway' => 'hkbconnect', 'setting' => 'name', 'value' => 'HkbConnect', 'order' => 0],
                ['gateway' => 'hkbconnect', 'setting' => 'type', 'value' => 'Invoices', 'order' => 0],
                ['gateway' => 'hkbconnect', 'setting' => 'visible', 'value' => 'on', 'order' => 0],
            ];

            Capsule::table('tblpaymentgateways')->insert($settings);
            logActivity("HkbConnect payment gateway auto-registered successfully.");
        }
    } catch (Exception $e) {
        logActivity("HkbConnect gateway registration error: " . $e->getMessage());
    }
}

// Auto-register when admin accesses the system
// This ensures the gateway appears in Payment Gateways list automatically
add_hook('AdminAreaPage', 1, function ($vars) {
    // Only run on payment gateway pages to minimize overhead
    if (isset($_GET['module']) && $_GET['module'] === 'gateways') {
        registerHkbConnectGateway();
    }
    // Also run once per session to ensure availability
    if (!isset($_SESSION['hkbconnect_registered'])) {
        registerHkbConnectGateway();
        $_SESSION['hkbconnect_registered'] = true;
    }
});

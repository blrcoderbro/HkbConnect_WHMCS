<?php
if (!defined("WHMCS")) {
    die("This hook cannot be run directly");
}

use WHMCS\Database\Capsule;

add_hook('AfterModuleCreate', 1, function($vars) {
    // Ensure this hook only applies to your specific payment gateway module
    if ($vars['serviceid'] && $vars['module'] == 'hkbconnect') {
        // Check if the settings already exist
        $existingSettings = Capsule::table('tblpaymentgateways')
            ->where('gateway', 'hkbconnect')
            ->pluck('setting');

        $settingsToInsert = [
            ['gateway' => 'hkbconnect', 'setting' => 'name', 'value' => 'HkbConnect', 'order' => 1],
            ['gateway' => 'hkbconnect', 'setting' => 'type', 'value' => 'Payments', 'order' => 0],
            ['gateway' => 'hkbconnect', 'setting' => 'visible', 'value' => 'on', 'order' => 0],
            ['gateway' => 'hkbconnect', 'setting' => 'user_token', 'value' => '', 'order' => 0],
            ['gateway' => 'hkbconnect', 'setting' => 'gateway_url_hbconnect', 'value' => '', 'order' => 0],         
            ['gateway' => 'hkbconnect', 'setting' => 'convertto', 'value' => '', 'order' => 0],
        ];

        // Filter out settings that already exist
        $settingsToInsert = array_filter($settingsToInsert, function($setting) use ($existingSettings) {
            return !in_array($setting['setting'], $existingSettings);
        });

        // Insert new settings
        if (!empty($settingsToInsert)) {
            Capsule::table('tblpaymentgateways')->insert($settingsToInsert);
            logActivity("Payment gateway 'hkbconnect' settings updated automatically."); // Log for debugging
        } else {
            logActivity("Payment gateway 'hkbconnect' settings already exist. No update needed."); // Log for debugging
        }
    }
});
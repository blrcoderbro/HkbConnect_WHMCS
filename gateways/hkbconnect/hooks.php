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

add_hook('AfterShoppingCartCheckout', 1, function($vars) {
	$ServiceIDs = $vars['ServiceIDs'];
	foreach($ServiceIDs as $ServiceID)
	{
		 $GData = Capsule::table('tblhosting')
            ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
            ->join('tblorders', 'tblhosting.orderid', '=', 'tblorders.id')
            ->where('tblhosting.id',$ServiceID)
            ->select('tblproducts.autosetup as productAutosetup','tblorders.id as orderid','tblhosting.firstpaymentamount as productAmount','tblhosting.id as serviceId')
            ->get();

            $isinvoicedata = Capsule::table('tblorders')->where('id',$GData[0]->orderid)->get();
            if($isinvoicedata)
            {
				$isinvoice = $isinvoicedata[0]->invoiceid;
				if($isinvoice)
					{
						if($GData[0]->productAutosetup == "payment")
						{
							$InvoiceStatus = Capsule::table('tblorders')
							->join('tblinvoices', 'tblorders.invoiceid', '=', 'tblinvoices.id')
							->where('tblorders.id',$GData[0]->orderid)
							->select('tblinvoices.status')
							->get();
							if($GData[0]->productAmount != "0.00")
							{
								if($InvoiceStatus[0]->status == 'Paid')
									{
									MakeAcceptOrder($GData[0]->orderid,$GData[0]->serviceId);
									}
							}

						}
					}
				else
				{
					if($GData[0]->productAutosetup == "order")
					{
						MakeAcceptOrder($GData[0]->orderid,$GData[0]->serviceId);
					}

					if($GData[0]->productAutosetup == "payment")
					{
						$InvoiceStatus = Capsule::table('tblorders')
						->join('tblinvoices', 'tblorders.invoiceid', '=', 'tblinvoices.id')
						->where('tblorders.id',$GData[0]->orderid)
						->select('tblinvoices.status')
						->get();
						if($GData[0]->productAmount != "0.00")
						{
							if($InvoiceStatus[0]->status == 'Paid')
								{
								MakeAcceptOrder($GData[0]->orderid,$GData[0]->serviceId);
								}
						}

					}
				}
            }
          

            
	}
	
});


add_hook('InvoicePaid', 1, function($vars) {
	$InvoiceID = $vars['invoiceid'];
	$GData = Capsule::table('tblorders')
	        ->join('tblhosting', 'tblorders.id', '=', 'tblhosting.orderid')
	        ->join('tblproducts', 'tblhosting.packageid', '=', 'tblproducts.id')
	        ->where('tblorders.invoiceid',$InvoiceID)
	        ->select('tblproducts.autosetup as productAutosetup','tblorders.id as orderid','tblhosting.firstpaymentamount as productAmount','tblhosting.id as serviceId')
	        ->get();
    
			if($GData[0]->productAutosetup == "order")
            {
            	MakeAcceptOrder($GData[0]->orderid,$GData[0]->serviceId);
            }

            if($GData[0]->productAutosetup == "payment")
            {
	            MakeAcceptOrder($GData[0]->orderid,$GData[0]->serviceId);
            }        
    // Perform hook code here...
});

function MakeAcceptOrder($OrderID = "",$ServiceID = "")
{
	$command = 'AcceptOrder';
	$postData = array(
	    'orderid' => $OrderID,
	    'autosetup' => '1',
	    'sendemail' => '1',
	);
	 $admin = Capsule::table('tbladmins')
	            ->where('roleid', '=', 1)
	            ->get();
	    $adminUsername = $admin[0]->username;

	$results = localAPI($command, $postData, $adminUsername);
	
}
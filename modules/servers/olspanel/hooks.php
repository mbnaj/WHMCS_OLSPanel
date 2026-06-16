<?php
use WHMCS\Database\Capsule;
use OLSP\API;
require_once __DIR__ . '/lib/ApiClient.php';
/**
 * WHMCS SDK Sample Provisioning Module Hooks File
 *
 * Hooks allow you to tie into events that occur within the WHMCS application.
 *
 * This allows you to execute your own code in addition to, or sometimes even
 * instead of that which WHMCS executes by default.
 *
 * WHMCS recommends as good practice that all named hook functions are prefixed
 * with the keyword "hook", followed by your module name, followed by the action
 * of the hook function. This helps prevent naming conflicts with other addons
 * and modules.
 *
 * For every hook function you create, you must also register it with WHMCS.
 * There are two ways of registering hooks, both are demonstrated below.
 *
 * @see https://developers.whmcs.com/hooks/
 *
 * @copyright Copyright (c) WHMCS Limited 2017
 * @license https://www.whmcs.com/license/ WHMCS Eula
 */

// Require any libraries needed for the module to function.
// require_once __DIR__ . '/path/to/library/loader.php';
//
// Also, perform any initialization required by the service's library.

/**
 * Client edit sample hook function.
 *
 * This sample demonstrates making a service call whenever a change is made to a
 * client profile within WHMCS.
 *
 * @param array $params Parameters dependant upon hook function
 *
 * @return mixed Return dependant upon hook function
 */

//die("Hook file is being loaded!"); 





function hook_olspanel_clientedit(array $params)
{
    try {
        // Call the service's function, using the values provided by WHMCS in
        // `$params`.
    } catch (Exception $e) {
        // Consider logging or reporting the error.
    }
}

/**
 * Register a hook with WHMCS.
 *
 * add_hook(string $hookPointName, int $priority, string|array|Closure $function)
 */
add_hook('ClientEdit', 1, 'hook_olspanel_clientedit');

/**
 * Insert a service item to the client area navigation bar.
 *
 * Demonstrates adding an additional link to the Services navbar menu that
 * provides a shortcut to a filtered products/services list showing only the
 * products/services assigned to the module.
 *
 * @param \WHMCS\View\Menu\Item $menu
 */
add_hook('ClientAreaPrimaryNavbar', 1, function ($menu) {
    // Check whether the services menu exists.
    if (!is_null($menu->getChild('Services'))) {
        // Add a link to the module filter.
        $menu->getChild('Services')
            ->addChild(
                'Provisioning Module Products',
                array(
                    'uri' => 'clientarea.php?action=services&module=olspanel',
                    'order' => 15,
                )
            );
    }
});

/**
 * Render a custom sidebar panel in the secondary sidebar.
 *
 * Demonstrates the creation of an additional sidebar panel on any page where
 * the My Services Actions default panel appears and populates it with a title,
 * icon, body and footer html output and a child link.  Also sets it to be in
 * front of any other panels defined up to this point.
 *
 * @param \WHMCS\View\Menu\Item $secondarySidebar
 */
add_hook('ClientAreaSecondarySidebar', 1, function ($secondarySidebar) {
    // determine if we are on a page containing My Services Actions
    if (!is_null($secondarySidebar->getChild('My Services Actions'))) {

        // define new sidebar panel
        $customPanel = $secondarySidebar->addChild('Provisioning Module Sample Panel');

        // set panel attributes
        $customPanel->moveToFront()
            ->setIcon('fa-user')
            ->setBodyHtml(
                'Your HTML output goes here...'
            )
            ->setFooterHtml(
                'Footer HTML can go here...'
            );

        // define link
        $customPanel->addChild(
            'Sample Link Menu Item',
            array(
                'uri' => 'clientarea.php?action=services&module=olspanel',
                'icon' => 'fa-list-alt',
                'order' => 2,
            )
        );

    }
});


add_hook('ClientAreaPageProductDetails', 1, function ($vars) {
    // This is a simple test to see if the hook runs and can return a variable.
    return [
        'pkgname' => 'HOOK IS WORKING!'
    ];
});


function getServerPlainPassword2($encryptedPassword)
{
    // If the password is empty or not a string, don't bother calling the API.
    if (empty($encryptedPassword) || !is_string($encryptedPassword)) {
        return null;
    }


    // Define the command and post data for the WHMCS local API.
    $command = 'DecryptPassword';
    $postData = [
        'password2' => $encryptedPassword,
    ];

    // Specify an admin username. This is required for the API call to succeed.
    // It's best practice to use a specific, known admin username.
    // $admin_user = Capsule::table('tbladmins')->where('id', 1)->first();
    $adminUsername = getAutomationAdminUsername2(); // Make sure an admin with this username exists.

    // Call the local API.
    $results = localAPI($command, $postData, $adminUsername);

    // **This is the crucial change.**
    // Check if the API call was successful and the 'password' key exists.
    if (isset($results['result']) && $results['result'] === 'success' && isset($results['password'])) {
        // Return only the decrypted password string.
        return $results['password'];
    }

    // If decryption fails, log the error and return null.
    // It's important to handle failure gracefully.
    logModuleCall(
        'olspanel', // Your module name
        __FUNCTION__, // The function name
        $postData['password2'], // The data sent (don't log the password itself in production)
        $results // The response received
    );

    return null; // Return null to indicate failure.
}

function getAutomationAdminUsername2()
{
    try {
        // Find the first active admin belonging to the 'Full Administrator' role group.
        $admin = Capsule::table('tbladmins')
            ->join('tbladminroles', 'tbladminroles.id', '=', 'tbladmins.roleid')
            // --- THIS IS THE CORRECTED LINE ---
            ->where('tbladminroles.name', 'Full Administrator') // Use 'name', not 'role'
            // ---
            ->where('tbladmins.disabled', 0) // Ensure the admin account is not disabled
            ->orderBy('tbladmins.id', 'asc') // Get the first one created
            ->first(); // Retrieve the first matching record as an object

        if ($admin) {
            // The query returns a stdClass object, so we access the username property.
            return $admin->username;
        }

        // If no suitable admin is found, log it and return null.
        logModuleCall('olspanel', __FUNCTION__, 'No "Full Administrator" found.', '', '');
        return null;

    } catch (\Exception $e) {
        // Log the error if the database query fails for some reason.
        logModuleCall(
            'olspanel',
            __FUNCTION__,
            '',
            $e->getMessage(),
            ''
        );
        return null;
    }
}

add_hook('AdminAreaPage', 1, function ($vars) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'save_ols_package') {

        $serviceid = (int) ($_POST['serviceid'] ?? 0);
        $package = $_POST['package'] ?? '';

        if ($serviceid && $package) {
            try {
                $result = olspanel_SavePackage($serviceid, $package);

                if ($result['status'] === 'success') {
                    exit('Saved package: ' . $package);
                } else {
                    exit('Error saving package: ' . ($result['message'] ?? 'Unknown error'));
                }

            } catch (\Exception $e) {
                exit('Exception: ' . $e->getMessage());
            }
        }

        exit('Invalid data: service ID or package missing');
    }
});

function db_import()
{
    // The name of your custom table
    $tableName = 'olspanel_host';

    try {
        // Check if the table already exists to prevent errors on re-activation
        if (Capsule::schema()->hasTable($tableName)) {
            return [
                'status' => 'info',
                'description' => 'Table ' . $tableName . ' already exists. No action taken.',
            ];
        }

        // Create the table using the WHMCS Schema Builder
        Capsule::schema()->create($tableName, function ($table) {
            /** @var \Illuminate\Database\Schema\Blueprint $table */

            // `id` INT(11) NOT NULL AUTO_INCREMENT, PRIMARY KEY (`id`)
            $table->increments('id');

            // `serviceid` INT(11) NOT NULL, UNIQUE KEY (`serviceid`)
            $table->integer('serviceid')->unique();

            // `var1` TEXT,
            $table->text('package')->nullable();

            // `var2` TEXT,
            $table->text('var1')->nullable();

            // `var3` TEXT,
            $table->text('var2')->nullable();

            // `var4` TEXT,
            $table->text('var3')->nullable();
        });

        return [
            'status' => 'success',
            'description' => 'Successfully created ' . $tableName . ' table for the OLS Panel module.',
        ];

    } catch (\Exception $e) {
        return [
            'status' => 'error',
            'description' => 'Unable to create ' . $tableName . ' table: ' . $e->getMessage(),
        ];
    }
}

function olspanel_SavePackage($serviceid, $package)
{
    // Ensure table exists
    db_import();

    try {
        // Check if the service already has a row
        $existing = Capsule::table('olspanel_host')->where('serviceid', $serviceid)->first();

        if ($existing) {
            Capsule::table('olspanel_host')
                ->where('serviceid', $serviceid)
                ->update(['package' => $package]);
        } else {
            Capsule::table('olspanel_host')
                ->insert([
                    'serviceid' => $serviceid,
                    'package' => $package,
                ]);
        }

        // Return saved package and db_import result
        return [
            'status' => 'success',

            'saved_package' => $package
        ];

    } catch (\Exception $e) {
        return [
            'status' => 'error',

            'message' => 'Failed to save package: ' . $e->getMessage()
        ];
    }
}



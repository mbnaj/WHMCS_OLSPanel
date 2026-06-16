<?php
if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}
use WHMCS\Database\Capsule;
use OLSP\API;



/**
 * OLSPanel WHMCS Server Module
 * Maps WHMCS actions to your panel endpoints:
 * - CreateAccount -> /admin_api/add_user/
 * - SuspendAccount/UnsuspendAccount/Delete -> /admin_api/suspend_user/
 * - ChangePassword -> /admin_api/update_user/
 * - ChangePackage -> /admin_api/update_user/ (pkg_id)
 * - ClientArea: domain list
 * - Custom Buttons: Add Domain, Issue SSL
 */

require_once __DIR__ . '/lib/ApiClient.php';

function olspanel_MetaData()
{
    return array(
        'DisplayName' => 'OLSPanel',
        'APIVersion' => '1.1', // Use API Version 1.1
        'RequiresServer' => true, // Set true if module requires a server to work
        'DefaultNonSSLPort' => '0000', // Default Non-SSL Connection Port
        'DefaultSSLPort' => '0000', // Default SSL Connection Port
        'ServiceSingleSignOnLabel' => 'Login to Panel as User',

    );
}

function olspanel_ConfigOptions()
{


    return [
        'Admin Username' => [
            'Type' => 'text',
            'Size' => '32',
        ],
        'Admin Password' => [
            'Type' => 'password',
            'Size' => '64',
            'Description' => 'Admin password',
        ],

        'Default PHP Version' => [
            'Type' => 'text',
            'Size' => '10',
            'Default' => '8.2',
        ],
        'Package ID Field' => [
            'Type' => 'text',
            'Size' => '10',
            'Default' => '1',
            'Description' => 'Default pkg_id',
        ],


    ];
}




function olspanel_TestConnection(array $params)
{
    try {
        $api = new \OLSP\API($params);
        // Simple ping via home (needs username posted). We’ll use the admin here.
        $resp = $api->post('/admin_api/', ['username' => $params['serverusername']]);
        if (isset($resp['error'])) {
            return ['success' => false, 'error' => $resp['error']];
        }
        return ['success' => true];
    } catch (\Exception $e) {
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

/**
 * CREATE ACCOUNT
 * Expects WHMCS Product Custom Fields:
 * - domain
 * - php_version (optional -> falls back to module setting)
 * - pkg_id (optional -> falls back to module setting)
 */
function olspanel_CreateAccount(array $params)
{
    try {
        $api = new \OLSP\API($params); // Uses header auth with username/password

        // WHMCS standard fields
        $username = $params['username'];
        $password = $params['password'];
        $firstName = $params['clientsdetails']['firstname'] ?? 'User';
        $lastName = $params['clientsdetails']['lastname'] ?? 'User';
        $email = $params['clientsdetails']['email'] ?? 'user@example.com';

        $pkgId = olspanel_GetSavedPackage($params['serviceid'], true);
        if (!$pkgId) {
            return 'Please slect a olspanel package.';
        }

        $domain = $params['customfields']['domain'] ?? $params['domain'] ?? '';

        // Determine PHP version robustly
        if (!empty($params['customfields']['php_version'])) {
            $phpVersion = $params['customfields']['php_version'];
        } elseif (!empty($params['configoption5'])) {
            $phpVersion = $params['configoption5'];
        } elseif (!empty($params['configoption3'])) {
            $phpVersion = $params['configoption3'];
        } elseif (!empty($params['Default PHP Version'])) {
            $phpVersion = $params['Default PHP Version'];
        } else {
            $phpVersion = '8.2'; // fallback
        }




        if (!$domain) {
            return 'Domain is required (set as product custom field "domain" or assign a domain to the service).';
        }

        // Build POST data
        $body = [
            "username" => $username,
            "first_name" => $firstName,
            "last_name" => $lastName,
            "email" => $email,
            "password" => $password,
            "pkg_id" => (int) $pkgId,
            "domain" => $domain,
            "php_version" => $phpVersion,
        ];

        // Log request
        logModuleCall('olspanel', 'CreateAccount', $body, null);

        // Call OLSPanel API
        $resp = $api->post('/admin_api/add_user/', $body);

        // Log response
        logModuleCall('olspanel', 'CreateAccount', $body, $resp, json_encode($resp));

        if (!empty($resp['success'])) {
            return 'success';
        }

        return 'CreateAccount failed: ' . json_encode($resp);

    } catch (\Exception $e) {
        return 'CreateAccount exception: ' . $e->getMessage();
    }
}



/** SUSPEND ACCOUNT */
function olspanel_SuspendAccount(array $params)
{
    try {
        $api = new \OLSP\API($params);
        $resp = $api->post('/admin_api/suspend_user/', [
            'username' => $params['username'],
            'state' => 'SUSPEND',
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'SuspendAccount failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'SuspendAccount exception: ' . $e->getMessage();
    }
}

/** UNSUSPEND ACCOUNT */
function olspanel_UnsuspendAccount(array $params)
{
    try {
        $api = new \OLSP\API($params);
        $resp = $api->post('/admin_api/suspend_user/', [
            'username' => $params['username'],
            'state' => 'UNSUSPEND',
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'UnsuspendAccount failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'UnsuspendAccount exception: ' . $e->getMessage();
    }
}

/** TERMINATE ACCOUNT (DELETE) — requires user suspended first per your logic */
function olspanel_TerminateAccount(array $params)
{
    try {
        $api = new \OLSP\API($params);
        $resp = $api->post('/admin_api/suspend_user/', [
            'username' => $params['username'],
            'state' => 'DELETE',
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'TerminateAccount failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'TerminateAccount exception: ' . $e->getMessage();
    }
}

/** CHANGE PASSWORD */
function olspanel_ChangePassword(array $params)
{
    try {
        $api = new \OLSP\API($params);
        $resp = $api->post('/admin_api/update_user/', [
            'username' => $params['username'],
            'password' => $params['password'],
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'ChangePassword failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'ChangePassword exception: ' . $e->getMessage();
    }
}

/** CHANGE PACKAGE (maps to update_user with pkg_id) */
function olspanel_ChangePackage(array $params)
{
    try {
        $api = new \OLSP\API($params);

        // You can map WHMCS product → your pkg_id here. For now, read custom field or fallback.
        $pkgId = olspanel_GetSavedPackage($params['serviceid'], true);
        if (!$pkgId) {
            return 'Please slect a olspanel package.';
        }

        $resp = $api->post('/admin_api/update_user/', [
            'username' => $params['username'],
            'pkg_id' => (int) $pkgId,
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'ChangePackage failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'ChangePackage exception: ' . $e->getMessage();
    }
}

/** ADMIN CUSTOM BUTTONS */
function olspanel_AdminCustomButtonArray()
{
    return [
        'Add Domain' => 'AddDomain',
        'Issue SSL' => 'IssueSSL',
    ];
}

/** ADD DOMAIN (admin button) — minimal: domain + php_version */
function olspanel_AddDomain(array $params)
{
    try {
        $api = new \OLSP\API($params);

        // Get from custom fields on the service for this action run
        $domain = $params['customfields']['domain'] ?? $params['domain'] ?? '';
        $phpVersion = $params['customfields']['php_version'] ?? $params['configoption5'] ?? '8.2';
        $path = $params['customfields']['path'] ?? 'public_html';

        if (!$domain) {
            return 'AddDomain requires custom field "new_domain".';
        }

        $resp = $api->post('/admin_api/add_domain/', [
            'domain' => $domain,
            'php_version' => $phpVersion,
            'path' => $path,
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'AddDomain failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'AddDomain exception: ' . $e->getMessage();
    }
}

/** ISSUE SSL (admin button) — accepts a domain in custom field "ssl_domain" */
function olspanel_IssueSSL(array $params)
{
    try {
        $api = new \OLSP\API($params);
        $domain = $params['customfields']['domain'] ?? $params['domain'] ?? '';
        if (!$domain) {
            return 'IssueSSL requires custom field "ssl_domain".';
        }
        $resp = $api->post('/admin_api/domain_issue_ssl/', [
            'domain' => $domain
        ]);
        if (!empty($resp['success'])) {
            return 'success';
        }
        return 'IssueSSL failed: ' . json_encode($resp);
    } catch (\Exception $e) {
        return 'IssueSSL exception: ' . $e->getMessage();
    }
}



function olspanel_GetPackageList()
{

    if (basename($_SERVER['PHP_SELF']) == 'configproducts.php' && !empty($_REQUEST['id'])) {

        $serverId = $_REQUEST['id'];


        $server = Capsule::table('tblservers')->where('id', $serverId)->first();
        if (!$server) {
            return ['error' => 'Server not found. Please save the product settings to select a server first.'];
        }

        try {
            $plainPassword = getServerPlainPassword($server->password);

            $api = new \OLSP\API([
                'serverhostname' => $server->ipaddress ?: $server->hostname,
                'serverport' => $server->port ?: 443,
                'serverusername' => $server->username,
                'serverpassword' => $plainPassword,
            ]);

            $resp = $api->post('/admin_api/packages_list/', ['all' => 'all']);

            if (!is_array($resp) || !isset($resp['packages']) || !is_array($resp['packages'])) {
                logModuleCall('olspanel', __FUNCTION__, $resp, 'Invalid API response received.');
                return ['error' => 'Invalid API response from server.'];
            }

            $packages = [];
            foreach ($resp['packages'] as $pkg) {
                if (isset($pkg['id']) && isset($pkg['name'])) {
                    $packages[$pkg['id']] = $pkg['name'];
                }
            }

            if (empty($packages)) {
                return ['error' => 'No packages were found on the server.'];
            }

            return $packages;

        } catch (\Exception $e) {
            logModuleCall('olspanel', __FUNCTION__, $e->getMessage(), $e->getTraceAsString());
            return ['error' => 'API Connection Failed: ' . $e->getMessage()];
        }

    }
}



function olspanel_ClientAreaCustomButtonArray()
{
    return [
        "Login to OLS Panel" => "SingleSignOn",
    ];
}


function olspanel_SingleSignOn(array $params)
{
    try {
        $api = new \OLSP\API($params);

        // Call your OLSPanel API endpoint for SSO
        $body = [
            'username' => $params['username']
        ];

        $resp = $api->post('/admin_api/sso_login/', $body);

        if (!empty($resp['success']) && !empty($resp['url'])) {

            $app = isset($_REQUEST['app']) ? urlencode($_REQUEST['app']) : '';


            if ($app) {
                $url = $resp['url'] . '&next=/' . $app;
            } else {
                $url = $resp['url'];
            }
            header("Location: " . $url);
            exit;
        }

        return "SSO failed: " . json_encode($resp);
    } catch (\Exception $e) {
        return "SSO exception: " . $e->getMessage();
    }
}


/** CLIENT AREA OUTPUT: show domain list */
function olspanel_ClientArea(array $params)
{
    // The template file to be displayed to the user.
    // We will use 'overview.tpl' located inside your module's 'templates' directory.
    // Full path: /modules/servers/olspanel/templates/overview.tpl
    $templateFile = 'templates/overview.tpl';

    try {
        // WHMCS automatically decrypts and provides the server password in $params!


        // Initialize your API client using the data from $params
        $api = new API($params);

        // Call the API to get user usage & package info
        $usage = $api->post('/admin_api/', [
            'username' => $params['username'], // The service username
        ]);

        // Check for a valid API response
        if (!is_array($usage)) {
            throw new Exception('Invalid API response received from server.');
        }

        $diskLimitMB = (float) ($usage['disk_limit'] ?? 0);
        $diskUsageMB = convertSizeToMB($usage['disk_used'] ?? '0');

        $bwLimitMB = (float) ($usage['bandwidth'] ?? 0);
        $bwUsageMB = convertSizeToMB($usage['bandwidth_use'] ?? '0');

        // --- 2. Calculate a "VISUAL" Percentage for the progress bars ---
        $diskPercent = 0;
        if ($diskLimitMB > 0) {
            $actualPercent = ($diskUsageMB / $diskLimitMB) * 100;
            $diskPercent = ($actualPercent > 0 && $actualPercent < 1) ? 1 : round($actualPercent);
        }

        $bwPercent = 0;
        if ($bwLimitMB > 0) {
            $actualPercent = ($bwUsageMB / $bwLimitMB) * 100;
            $bwPercent = ($actualPercent > 0 && $actualPercent < 1) ? 1 : round($actualPercent);
        }

        // WHMCS v7 compatibility: $params['model'] (Eloquent) is v8+ only.
        // Resolve product and product group via Capsule for both v7 and v8.
        $productName = '';
        $groupName = '';
        if (!empty($params['pid'])) {
            $product = Capsule::table('tblproducts')->where('id', $params['pid'])->first();
            if ($product) {
                $productName = $product->name;
                if (!empty($product->gid)) {
                    $group = Capsule::table('tblproductgroups')->where('id', $product->gid)->first();
                    if ($group) {
                        $groupName = $group->name;
                    }
                }
            }
        }
        $templateVariables = [
            'pkgname' => $productName,
            'groupname' => $groupName,
            'product' => $productName,
            'main_domain' => $usage['main_domain'] ?? $params['domain'],

            // Use _display variables for human-readable text in the template
            'disklimit_display' => ($usage['disk_limit'] ?? 0) . ' MB',
            'diskusage_display' => $usage['disk_used'] ?? '0 KB',
            'diskpercent' => $diskPercent, // The "visual" percentage

            'bwlimit_display' => ($usage['bandwidth'] ?? 0) . ' MB',
            'bwusage_display' => $usage['bandwidth_use'] ?? '0 KB',
            'bwpercent' => $bwPercent, // The "visual" percentage
        ];

        // Return the template file and the variables to WHMCS
        return [
            'tabOverviewReplacementTemplate' => $templateFile,
            'templateVariables' => $templateVariables,
        ];

    } catch (Exception $e) {
        // Record the error in WHMCS's module log for debugging.
        logModuleCall(
            'olspanel', // Your module name
            __FUNCTION__,
            $params,
            $e->getMessage(),
            $e->getTraceAsString()
        );

        // In case of an error, show a friendly error page to the client.
        // You need to create this file: /modules/servers/olspanel/templates/error.tpl
        return [
            'tabOverviewReplacementTemplate' => 'templates/error.tpl',
            'templateVariables' => [
                'errorMessage' => $e->getMessage(),
            ],
        ];
    }
}




function getServerPlainPassword($encryptedPassword)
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
    $adminUsername = getAutomationAdminUsername(); // Make sure an admin with this username exists.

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

function getAutomationAdminUsername()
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

function convertSizeToMB($sizeString)
{
    // Get the numeric part of the string
    $value = (float) $sizeString;

    // Get the unit (GB, MB, KB, etc.)
    $unit = strtoupper(trim(preg_replace('/[0-9\.]/', '', $sizeString)));

    switch ($unit) {
        case 'GB':
            return $value * 1024;
        case 'TB':
            return $value * 1024 * 1024;
        case 'MB':
            return $value;
        case 'KB':
            return $value / 1024;
        default:
            return $value; // Assume MB if no unit
    }
}

function olspanel_GetPackageListlive($params)
{
    // Get the hosting record


    try {

        $api = new \OLSP\API($params);

        $resp = $api->post('/admin_api/packages_list/', ['all' => 'all']);

        if (!is_array($resp) || !isset($resp['packages']) || !is_array($resp['packages'])) {
            logModuleCall('olspanel', __FUNCTION__, $resp, 'Invalid API response received.');
            return ['error' => 'Invalid API response from server.'];
        }

        $packages = [];
        foreach ($resp['packages'] as $pkg) {
            if (isset($pkg['id']) && isset($pkg['name'])) {
                $packages[$pkg['id']] = $pkg['name'];
            }
        }

        if (empty($packages)) {
            return ['error' => 'No packages were found on the server.'];
        }

        return $packages;

    } catch (\Exception $e) {
        logModuleCall('olspanel', __FUNCTION__, $e->getMessage(), $e->getTraceAsString());
        return ['error' => 'API Connection Failed: ' . $e->getMessage()];
    }
}

function olspanel_AdminServicesTabFields($params)
{


    $var1 = $data['var1'];

    $pkg = olspanel_GetPackageListlive($params);

    // Current value from your custom table

    $currentPkgId = olspanel_GetSavedPackage($params['serviceid']); // Assuming var2 holds selected package ID

    // Build dynamic <option> list
    $optionsHtml = '';
    if (!empty($pkg) && is_array($pkg)) {
        $optionsHtml .= "<option value=''>Select package</option>";

        foreach ($pkg as $id => $name) {
            $selected = ($currentPkgId == $id) ? 'selected' : '';
            $optionsHtml .= "<option value='{$id}' {$selected}>{$name}</option>";
        }
    } else {
        $optionsHtml .= "<option value=''>No packages found</option>";
    }

    // Return the fields array
    $fieldsarray = [
        'OLSPanel Package' => "<select name='modulefields[0]' onchange='savePackageChange(this.value)' class='form-control'>{$optionsHtml}</select>
<script>
function savePackageChange(value) {
                var serviceid = {$params['serviceid']};
                fetch('index.php', {
                    method: 'POST',
                    headers: {'Content-Type':'application/x-www-form-urlencoded'},
                    body: 'action=save_ols_package&serviceid=' + serviceid + '&package=' + encodeURIComponent(value)
                })
                .then(response => response.text())
                .then(console.log)
                .catch(console.error);
            }
</script>"
    ];


    return $fieldsarray;
}



// Get saved package from DB
function olspanel_GetSavedPackage($serviceid)
{
    db_import();

    // Use Capsule for v7 compatibility (legacy mysql_fetch_array wrapper is unreliable on PHP 7.4).
    try {
        $row = Capsule::table('olspanel_host')->where('serviceid', $serviceid)->first();
    } catch (\Exception $e) {
        return null;
    }

    if (!$row) {
        return null;
    }

    return is_object($row) ? ($row->package ?? null) : ($row['package'] ?? null);
}
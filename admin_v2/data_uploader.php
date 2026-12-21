<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
set_time_limit(0);
ini_set('max_execution_time', 0);
require_once('../global/config.php');
$title = "Data Uploader";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$PK_ACCOUNT_MASTER = $_SESSION['PK_ACCOUNT_MASTER'];

$UPLOAD_TYPES = [
    'customer_enrollments' => 'Customer & Enrollments',
    'payment_schedule'     => 'Payment Schedule',
    'appointments'         => 'Appointments',
    'staff'                => 'Staff / Teachers',
    'leads'                => 'Leads',
];

// Multi-token store
if (empty($_SESSION['UPLOAD_TOKENS']) || !is_array($_SESSION['UPLOAD_TOKENS'])) {
    $_SESSION['UPLOAD_TOKENS'] = [];
}
foreach ($_SESSION['UPLOAD_TOKENS'] as $t => $data) {
    if ($data['ts'] < time() - 600) {
        unset($_SESSION['UPLOAD_TOKENS'][$t]);
    }
}
$upload_token = bin2hex(random_bytes(16));
$_SESSION['UPLOAD_TOKENS'][$upload_token] = ['ts' => time(), 'used' => false];

if (!empty($_POST)) {

    $submitted_token = $_POST['upload_token'] ?? '';
    $token_ok = $submitted_token !== ''
        && isset($_SESSION['UPLOAD_TOKENS'][$submitted_token])
        && $_SESSION['UPLOAD_TOKENS'][$submitted_token]['used'] === false;

    $UPLOAD_TYPE = $_POST['UPLOAD_TYPE'] ?? '';
    if (!array_key_exists($UPLOAD_TYPE, $UPLOAD_TYPES)) {
        $upload_error = "Please select a valid upload type.";
    } elseif (!$token_ok) {
        $upload_error = "This upload link has expired or was already used. Please refresh the page and try again.";
    } else {
        $_SESSION['UPLOAD_TOKENS'][$submitted_token]['used'] = true;

        $fileMimes = [
            'text/x-comma-separated-values',
            'text/comma-separated-values',
            'application/octet-stream',
            'application/vnd.ms-excel',
            'application/x-csv',
            'text/x-csv',
            'text/csv',
            'application/csv',
            'application/excel',
            'application/vnd.msexcel',
            'text/plain'
        ];

        if (empty($_FILES['file']['name'])) {
            $upload_error = "No file uploaded.";
        } elseif (!in_array($_FILES['file']['type'], $fileMimes)) {
            $upload_error = "Invalid file type. Please upload a CSV file.";
        } elseif ($_FILES['file']['error'] !== UPLOAD_ERR_OK) {
            $upload_error = "Upload failed with error code " . $_FILES['file']['error'];
        } else {
            if ($UPLOAD_TYPE === 'customer_enrollments') {
                handleCustomerEnrollmentsUpload();
            } elseif ($UPLOAD_TYPE === 'payment_schedule') { // <-- ADD THIS
                handlePaymentScheduleUpload();
            } elseif ($UPLOAD_TYPE === 'appointments') {
                handleAppointmentsUpload();
            } elseif ($UPLOAD_TYPE === 'staff') {
                handleStaffUpload();
            } elseif ($UPLOAD_TYPE === 'leads') {
                handleLeadsUpload();
            }
        }
    }
}

/**
 * Shared helper: normalize the date to Y-m-d.
 */
function normalizeImportDate($raw)
{
    $raw = trim($raw);
    if ($raw === '') return '';
    if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
        return date('Y-m-d', strtotime($raw));
    }
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $raw, $m)) {
        return sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]);
    }
    $ts = strtotime($raw);
    return $ts ? date('Y-m-d', $ts) : '';
}

/**
 * ================================================================
 * HANDLER: Staff / Teachers
 * ================================================================
 */
function handleStaffUpload()
{
    global $db, $db_account, $PK_ACCOUNT_MASTER;
    global $upload_error, $upload_success;

    $account_data = $db->Execute("SELECT DB_NAME FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = " . $PK_ACCOUNT_MASTER);
    if (!$account_data || $account_data->RecordCount() == 0) {
        $upload_error = "Account configuration not found.";
        return;
    }
    $DB_NAME = $account_data->fields['DB_NAME'];

    require_once('../global/common_functions_account.php');
    $account_database = $DB_NAME;
    $db_account = new queryFactory();
    if ($_SERVER['HTTP_HOST'] == 'localhost') {
        $db_account->connect('localhost', 'root', '', $account_database);
    } else {
        $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $account_database);
    }
    if (mysqli_connect_error()) {
        $upload_error = "Account DB connection failed.";
        return;
    }

    $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$csvFile) {
        $upload_error = "Could not open uploaded file.";
        return;
    }

    $bom = fread($csvFile, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($csvFile);
    }

    // Map Headers
    $headerRow = fgetcsv($csvFile, 10000, ",");
    $col_map = [];
    if ($headerRow) {
        foreach ($headerRow as $index => $colName) {
            $cleanName = strtoupper(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $colName)));
            $col_map[$cleanName] = $index;
        }
    }

    $PK_LOCATION = $_POST['PK_LOCATION'];
    $skipped_rows = [];
    $created_rows = [];
    $rows_created = 0;
    $lineNumber = 2;

    while (($getData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
        if (empty($getData) || (count($getData) == 1 && trim($getData[0]) === '')) {
            $lineNumber++;
            continue;
        }

        // Extract Data
        $first_name = trim($getData[$col_map['FIRST NAME'] ?? 0] ?? '');
        $last_name  = trim($getData[$col_map['LAST NAME'] ?? 1] ?? '');
        $phone      = trim($getData[$col_map['PHONE'] ?? 2] ?? '');
        $email      = trim($getData[$col_map['EMAIL'] ?? 3] ?? '');
        $country    = trim($getData[$col_map['COUNTRY'] ?? 4] ?? 'United States');
        $state      = trim($getData[$col_map['STATE'] ?? 5] ?? 'Alabama');
        $appear_in_calendar = (int)($getData[$col_map['APPEAR IN CALENDAR'] ?? 6] ?? 1);

        if ($first_name === '' || $email === '') {
            $skipped_rows[] = "Line $lineNumber — Missing First Name or Email.";
            $lineNumber++;
            continue;
        }

        $email_escaped = addslashes($email);
        $existing = $db->Execute("SELECT U.PK_USER FROM DOA_USERS U WHERE U.EMAIL_ID = '$email_escaped' AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . " LIMIT 1");

        if ($existing && $existing->RecordCount() > 0) {
            $skipped_rows[] = "Line $lineNumber — Staff member '{$email}' already exists.";
            $lineNumber++;
            continue;
        }

        // Map Country
        $country_escaped = addslashes($country);
        $country_q = $db->Execute("SELECT PK_COUNTRY FROM DOA_COUNTRY WHERE COUNTRY_NAME = '$country_escaped' OR COUNTRY_CODE = '$country_escaped' LIMIT 1");
        $PK_COUNTRY = ($country_q && $country_q->RecordCount() > 0) ? $country_q->fields['PK_COUNTRY'] : 1; // Default to 1 if not found

        // Map State (Assumes your DB has a PK_COUNTRY column in DOA_STATES to prevent duplicate state names across countries)
        $state_escaped = addslashes($state);
        $state_q = $db->Execute("SELECT PK_STATES FROM DOA_STATES WHERE STATE_NAME = '$state_escaped' AND PK_COUNTRY = $PK_COUNTRY LIMIT 1");
        $PK_STATES = ($state_q && $state_q->RecordCount() > 0) ? $state_q->fields['PK_STATES'] : 0;

        // Get Next UNIQUE_ID
        $unique_id_q = $db->Execute("SELECT UNIQUE_ID FROM DOA_USERS ORDER BY UNIQUE_ID DESC LIMIT 1");
        $NEW_UNIQUE_ID = ($unique_id_q && $unique_id_q->RecordCount() > 0 && $unique_id_q->fields['UNIQUE_ID'] > 0) ? intval($unique_id_q->fields['UNIQUE_ID']) + 1 : 300580;

        // Build Master DB User Data (Matching saveProfileData logic)
        $USER_DATA = [
            'PK_ACCOUNT_MASTER'  => $PK_ACCOUNT_MASTER,
            'FIRST_NAME'         => $first_name,
            'LAST_NAME'          => $last_name,
            'EMAIL_ID'           => $email,
            'PHONE'              => $phone,
            'PK_COUNTRY'         => $PK_COUNTRY,
            'PK_STATES'          => $PK_STATES,
            'APPEAR_IN_CALENDAR' => $appear_in_calendar,
            'CREATE_LOGIN'       => 0,
            'TYPE'               => 'Staff', // Default type
            'DOB'                => '0000-00-00', // Required by schema
            'UNIQUE_ID'          => $NEW_UNIQUE_ID,
            'JOINING_DATE'       => date("Y-m-d H:i"),
            'ACTIVE'             => 1,
            'IS_DELETED'         => 0,
            'CREATED_BY'         => $_SESSION['PK_USER'],
            'CREATED_ON'         => date("Y-m-d H:i")
        ];

        db_perform('DOA_USERS', $USER_DATA, 'insert');
        $PK_USER = $db->insert_ID();

        if (!$PK_USER) {
            $conn = isset($db->connection) ? $db->connection : (isset($db->link) ? $db->link : null);
            $sql_error = $conn ? mysqli_error($conn) : 'Unknown Error';
            $skipped_rows[] = "Line $lineNumber — DB Error (DOA_USERS): " . htmlspecialchars($sql_error);
            $lineNumber++;
            continue;
        }

        // Build Account DB User Data
        $USER_DATA_ACCOUNT = [
            'PK_USER_MASTER_DB' => $PK_USER,
            'PK_ACCOUNT_MASTER' => $PK_ACCOUNT_MASTER,
            'FIRST_NAME'        => $first_name,
            'LAST_NAME'         => $last_name,
            'EMAIL_ID'          => $email,
            'PHONE'             => $phone,
            'ACCOUNT'           => 1,
            'CREATED_BY'        => $_SESSION['PK_USER'],
            'CREATED_ON'        => date("Y-m-d H:i")
        ];
        db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'insert');

        // Create Master Record (Required for Staff so they link to the location)
        $USER_MASTER_DATA = [
            'PK_USER'             => $PK_USER,
            'PK_ACCOUNT_MASTER'   => $PK_ACCOUNT_MASTER,
            'PRIMARY_LOCATION_ID' => $PK_LOCATION,
            'CREATED_BY'          => $_SESSION['PK_USER'],
            'CREATED_ON'          => date("Y-m-d H:i")
        ];
        db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'insert');
        $PK_USER_MASTER = $db->insert_ID();

        // Assign Role 5 (Staff/Teacher)
        db_perform('DOA_USER_ROLES', ['PK_USER' => $PK_USER, 'PK_ROLES' => 5], 'insert');

        // Assign Location
        db_perform('DOA_USER_LOCATION', ['PK_USER' => $PK_USER, 'PK_LOCATION' => $PK_LOCATION], 'insert');

        $created_rows[] = "Line $lineNumber — <b>Created:</b> {$first_name} {$last_name} ({$email})";
        $rows_created++;
        $lineNumber++;
    }

    fclose($csvFile);

    // Build Report
    $msg_parts = ["Staff CSV processed. New staff created: " . $rows_created . "."];
    if (!empty($created_rows)) $msg_parts[] = "<br><br><b>Created:</b><br>" . implode('<br>', $created_rows);
    if (!empty($skipped_rows)) $msg_parts[] = "<br><br><b>Skipped / Errors:</b><br>" . implode('<br>', $skipped_rows);

    $upload_success = implode('', $msg_parts);
}

/**
 * ================================================================
 * HANDLER: Customer & Enrollments
 * ================================================================
 */
function handleCustomerEnrollmentsUpload()
{
    global $db, $db_account, $PK_ACCOUNT_MASTER;
    global $upload_error, $upload_success;

    $account_data = $db->Execute("SELECT DB_NAME, ENROLLMENT_ID_CHAR, ENROLLMENT_ID_NUM FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = " . $PK_ACCOUNT_MASTER);
    if (!$account_data || $account_data->RecordCount() == 0) {
        $upload_error = "Account configuration not found.";
        return;
    }

    $DB_NAME = $account_data->fields['DB_NAME'];

    if ($account_data->fields['ENROLLMENT_ID_CHAR'] != null) {
        $enrollment_char = $account_data->fields['ENROLLMENT_ID_CHAR'];
    } else {
        $enrollment_char = 'ENR';
    }

    if (empty($DB_NAME)) {
        $upload_error = "Account database name missing.";
        return;
    }

    require_once('../global/common_functions_account.php');
    $account_database = $DB_NAME;
    $db_account = new queryFactory();
    if ($_SERVER['HTTP_HOST'] == 'localhost') {
        $conn_account = $db_account->connect('localhost', 'root', '', $account_database);
    } else {
        $conn_account = $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $account_database);
    }

    if (mysqli_connect_error()) {
        $upload_error = "Account database connection failed.";
        return;
    }

    $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$csvFile) {
        $upload_error = "Could not open uploaded file.";
        return;
    }

    // Strip UTF-8 BOM
    $bom = fread($csvFile, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($csvFile);
    }

    $headerRow = fgetcsv($csvFile, 10000, ",");
    $col_map = [];
    if ($headerRow) {
        foreach ($headerRow as $index => $colName) {
            $cleanName = strtoupper(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $colName)));
            $col_map[$cleanName] = $index;
        }
    }

    if (!isset($col_map['WALLET CREDIT']) || !isset($col_map['WALLET CREDIT NOTE'])) {
        $upload_error = "Warning: Required columns 'Wallet Credit' or 'Wallet Credit Note' were not found in the CSV header. Wallet credits will not be processed.";
        // If you want to STOP the upload entirely, uncomment the next line:
        // return; 
    }

    $lineNumber = 2;
    $PK_LOCATION = $_POST['PK_LOCATION'];

    $skipped_rows      = [];
    $duplicate_rows    = [];
    $balance_only_rows = [];
    $misc_rows         = [];
    $created_rows      = [];
    $rows_created      = 0;

    // =====================================================
    // Service lookup helper — strictly checks the location.
    // =====================================================
    $findServiceInLocation = function ($db_account, $PK_LOCATION, $service_code, $prefix = false) {
        $code_safe = addslashes($service_code);
        $loc_safe  = intval($PK_LOCATION);
        $op        = $prefix ? 'LIKE' : '=';

        return $db_account->Execute("
            SELECT SM.PK_SERVICE_MASTER, SM.SERVICE_NAME,
                   SC.PK_SERVICE_CODE, SC.SERVICE_CODE, SC.IS_GROUP
            FROM DOA_SERVICE_MASTER SM
            INNER JOIN DOA_SERVICE_CODE SC ON SC.PK_SERVICE_MASTER = SM.PK_SERVICE_MASTER
            WHERE SC.SERVICE_CODE $op '$code_safe" . ($prefix ? "%" : "") . "'
              AND SM.ACTIVE = 1 AND SM.IS_DELETED = 0
              -- MUST BELONG TO THE TARGET LOCATION
              AND SM.PK_LOCATION = $loc_safe 
            ORDER BY SC.PK_SERVICE_CODE DESC
            LIMIT 1
        ");
    };

    // =====================================================
    // Scheduling code helper (link table DOA_SCHEDULING_SERVICE)
    // =====================================================
    $ensureSchedulingCode = function ($db_account, $PK_LOCATION, $PK_SERVICE_MASTER, $PK_SERVICE_CODE, $code, $duration, &$created_rows, $ctx) {
        $existing = $db_account->Execute("SELECT PK_SCHEDULING_CODE, PK_LOCATION 
                                          FROM DOA_SCHEDULING_CODE 
                                          WHERE SCHEDULING_CODE = '" . addslashes($code) . "' 
                                            AND (PK_LOCATION = " . intval($PK_LOCATION) . " OR PK_LOCATION IS NULL)
                                          ORDER BY PK_LOCATION DESC 
                                          LIMIT 1");

        if ($existing && $existing->RecordCount() > 0) {
            $PK_SCHED = $existing->fields['PK_SCHEDULING_CODE'];
            $status = 'reused';
        } else {
            $SCH = [
                'PK_LOCATION'       => $PK_LOCATION,
                'PK_ACCOUNT_MASTER' => $_SESSION['PK_ACCOUNT_MASTER'],
                'SCHEDULING_CODE'   => $code,
                'SCHEDULING_NAME'   => $code,
                'DURATION'          => $duration,
                'UNIT'              => 1,
                'SORT_ORDER'        => 0,
                'ACTIVE'            => 1,
                'CREATED_ON'        => date('Y-m-d H:i'),
                'CREATED_BY'        => $_SESSION['PK_USER'],
            ];
            db_perform_account('DOA_SCHEDULING_CODE', $SCH, 'insert');
            $PK_SCHED = $db_account->insert_ID();
            $status = 'created';
        }

        if (!$PK_SCHED) return null;

        $link = $db_account->Execute("SELECT PK_SCHEDULING_SERVICE 
                                      FROM DOA_SCHEDULING_SERVICE 
                                      WHERE PK_SERVICE_CODE = " . intval($PK_SERVICE_CODE) . " 
                                        AND PK_SCHEDULING_CODE = " . intval($PK_SCHED) . " 
                                      LIMIT 1");

        $link_status = 'already linked';
        if (!$link || $link->RecordCount() == 0) {
            $LINK = [
                'PK_SCHEDULING_CODE' => $PK_SCHED,
                'PK_SERVICE_MASTER'  => $PK_SERVICE_MASTER,
                'PK_SERVICE_CODE'    => $PK_SERVICE_CODE,
            ];
            db_perform_account('DOA_SCHEDULING_SERVICE', $LINK, 'insert');
            $link_status = 'linked';
        }

        $created_rows[] = "• {$ctx['label']} ({$ctx['code']}) → scheduling code {$code} ({$duration} min): {$status}, {$link_status}";
        return $PK_SCHED;
    };

    // =====================================================
    // Service create-or-reuse helper — ensures location strictness.
    // =====================================================
    $ensureServiceInLocation = function ($db_account, $PK_LOCATION, $code, $label, $is_group, &$created_rows) use ($ensureSchedulingCode) {
        $code_safe = addslashes($code);
        $loc_safe  = intval($PK_LOCATION);

        // STRICT LOOKUP: Only find it if it's attached to the exact location
        $existing = $db_account->Execute("
            SELECT SM.PK_SERVICE_MASTER, SC.PK_SERVICE_CODE
            FROM DOA_SERVICE_MASTER SM
            INNER JOIN DOA_SERVICE_CODE SC ON SC.PK_SERVICE_MASTER = SM.PK_SERVICE_MASTER
            WHERE SC.SERVICE_CODE = '{$code_safe}'
              AND SM.ACTIVE = 1 AND SM.IS_DELETED = 0
              AND SM.PK_LOCATION = $loc_safe
            LIMIT 1
        ");

        if ($existing && $existing->RecordCount() > 0) {
            $PK_SERVICE_MASTER = $existing->fields['PK_SERVICE_MASTER'];
            $PK_SERVICE_CODE   = $existing->fields['PK_SERVICE_CODE'];
            $created_rows[] = "• {$label} ({$code}) already exists at this location — reusing";
        } else {
            // It doesn't exist here, so create a BRAND NEW one for this location
            $SERVICE_MASTER = [
                'PK_LOCATION'      => $PK_LOCATION,
                'SERVICE_NAME'     => $label,
                'PK_SERVICE_CLASS' => 1,
                'IS_SCHEDULE'      => 1,
                'IS_SUNDRY'        => 0,
                'DESCRIPTION'      => $label . ' imported from uploader',
                'ACTIVE'           => 1,
                'IS_DELETED'       => 0,
                'CREATED_BY'       => $_SESSION['PK_USER'],
                'CREATED_ON'       => date('Y-m-d H:i'),
            ];
            db_perform_account('DOA_SERVICE_MASTER', $SERVICE_MASTER, 'insert');
            $PK_SERVICE_MASTER = $db_account->insert_ID();
            if (!$PK_SERVICE_MASTER) return false;

            $SERVICE_CODE = [
                'PK_SERVICE_MASTER' => $PK_SERVICE_MASTER,
                'PK_LOCATION'       => $PK_LOCATION,
                'SERVICE_CODE'      => $code,
                'DESCRIPTION'       => $label,
                'IS_GROUP'          => $is_group ? 1 : 0,
                'IS_SUNDRY'         => 0,
                'CAPACITY'          => 0,
                'IS_CHARGEABLE'     => 1,
                'PRICE'             => 0,
                'COUNT_ON_CALENDAR' => 1,
                'SORT_ORDER'        => 100,
            ];
            db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE, 'insert');
            $PK_SERVICE_CODE = $db_account->insert_ID();

            $created_rows[] = "• {$label} ({$code}) <b>created</b> at location {$PK_LOCATION}";
        }

        $ctx = ['code' => $code, 'label' => $label];
        $ensureSchedulingCode($db_account, $PK_LOCATION, $PK_SERVICE_MASTER, $PK_SERVICE_CODE, $code . '30', 30, $created_rows, $ctx);
        $ensureSchedulingCode($db_account, $PK_LOCATION, $PK_SERVICE_MASTER, $PK_SERVICE_CODE, $code . '45', 45, $created_rows, $ctx);

        return true;
    };

    // Ensure PRI / GRP / Pty / CCH / MISC exist for the target location
    $required = [
        ['code' => 'PRI',  'label' => 'Private',       'is_group' => 0],
        ['code' => 'GRP',  'label' => 'Group',         'is_group' => 1],
        ['code' => 'Pty',  'label' => 'Party',         'is_group' => 1],
        ['code' => 'CCH',  'label' => 'Coach',         'is_group' => 0],
        ['code' => 'MISC', 'label' => 'Miscellaneous', 'is_group' => 0],
    ];
    foreach ($required as $r) {
        $ensureServiceInLocation($db_account, $PK_LOCATION, $r['code'], $r['label'], $r['is_group'], $created_rows);
    }

    // Default scheduling code for completed appointments
    $sched_code_lookup = $db_account->Execute("SELECT PK_SCHEDULING_CODE FROM DOA_SCHEDULING_CODE 
                                               WHERE UNIT = 1 
                                                 AND (PK_LOCATION = " . intval($PK_LOCATION) . " OR PK_LOCATION IS NULL)
                                               ORDER BY PK_LOCATION DESC 
                                               LIMIT 1");
    if (!$sched_code_lookup || $sched_code_lookup->RecordCount() == 0) {
        $sched_code_lookup = $db_account->Execute("SELECT PK_SCHEDULING_CODE FROM DOA_SCHEDULING_CODE LIMIT 1");
    }
    $PK_SCHEDULING_CODE_DEFAULT = ($sched_code_lookup && $sched_code_lookup->RecordCount() > 0)
        ? $sched_code_lookup->fields['PK_SCHEDULING_CODE'] : 0;

    // ==========================================================
    // CSV LOOP
    //
    // Column layout (0-based) with MINDBODY_CLIENT_ID prepended:
    //   0  MINDBODY_CLIENT_ID
    //   1  First Name
    //   2  Last Name
    //   3  Email
    //   4  Phone No
    //   5  Privates Used
    //   6  Groups Used
    //   7  Parties Used
    //   8  Coaches Used
    //   9  total cost of historical services
    //   10 Privates Remaining
    //   11 Groups Remaining
    //   12 Parties Remaining
    //   13 Coaches Remaining
    //   14 total cost of remaining services
    //   15 amount owed on remaining services
    //   16 $ Amount Paid Ahead or Amount Behind
    //   17 Partner First Name
    //   18 Partner Last Name
    //   19 Status (Active, Inactive, etc.)
    // ==========================================================
    while (($getData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
        if ($lineNumber === 1) {
            $lineNumber++;
            continue;
        }

        if (count($getData) < 5 || (empty($getData[1]) && empty($getData[3]))) {
            $lineNumber++;
            continue;
        }

        $PK_USER             = 0;
        $PK_USER_MASTER      = 0;
        $USER_ID             = 0;
        $PK_CUSTOMER_DETAILS = 0;

        $TOTAL_LESSONS = 0;          // Reset total lessons
        $amount_owed_for_misc = 0;   // Reset extra debt carry-over

        $MINDBODY_CLIENT_ID = trim($getData[0] ?? '');
        $MINDBODY_CLIENT_ID_INT = ($MINDBODY_CLIENT_ID === '') ? 0 : (int)$MINDBODY_CLIENT_ID;

        // Reject invalid / out-of-range client IDs before doing any DB work
        if ($MINDBODY_CLIENT_ID_INT > 100000000) {
            $skipped_rows[] = "Line $lineNumber — MINDBODY_CLIENT_ID '{$MINDBODY_CLIENT_ID}' exceeds the allowed maximum (100000000); row rejected.";
            $lineNumber++;
            continue;
        }

        $first_name = trim($getData[1] ?? '');
        $last_name  = trim($getData[2] ?? '');
        $email      = trim($getData[3] ?? '');
        $phone      = trim($getData[4] ?? '');

        // Extract the new columns based on the headers in your CSV
        $csv_dob     = isset($col_map['BIRTHDAY']) ? trim($getData[$col_map['BIRTHDAY']] ?? '') : '';
        $csv_address = isset($col_map['ADDRESS']) ? trim($getData[$col_map['ADDRESS']] ?? '') : '';
        $csv_city    = isset($col_map['CITY']) ? trim($getData[$col_map['CITY']] ?? '') : '';
        $csv_state   = isset($col_map['PROVINCE / STATE']) ? trim($getData[$col_map['PROVINCE / STATE']] ?? '') : '';
        $csv_zip     = isset($col_map['POSTAL CODE']) ? trim($getData[$col_map['POSTAL CODE']] ?? '') : '';

        // Format the birthday to Y-m-d (The function already handles YYYY-MM-DD, MM/DD/YYYY, and DD-MM-YYYY)
        $formatted_dob = normalizeImportDate($csv_dob);

        // Look up the State ID (e.g., convert "GA" to the database PK_STATES)
        $PK_STATES = 0;
        if ($csv_state !== '') {
            $state_escaped = addslashes($csv_state);
            $state_q = $db->Execute("SELECT PK_STATES FROM DOA_STATES WHERE (STATE_CODE = '$state_escaped' OR STATE_NAME = '$state_escaped') LIMIT 1");
            if ($state_q && $state_q->RecordCount() > 0) {
                $PK_STATES = $state_q->fields['PK_STATES'];
            }
        }

        $priv_completed  = (float)($getData[5]  ?? 0);
        $grp_completed   = (float)($getData[6]  ?? 0);
        $party_completed = (float)($getData[7]  ?? 0);
        $coach_completed = (float)($getData[8]  ?? 0);
        $cost_completed  = (float)($getData[9]  ?? 0);

        $priv_active     = (float)($getData[10] ?? 0);
        $grp_active      = (float)($getData[11] ?? 0);
        $party_active    = (float)($getData[12] ?? 0);
        $coach_active    = (float)($getData[13] ?? 0);
        $cost_active     = (float)($getData[14] ?? 0);
        $amount_owed_remaining = (float)($getData[15] ?? 0);

        $account_balance = (float)($getData[16] ?? 0);

        // No separate "amount paid ahead" column in this layout; default null.
        $amount_paid_active = null;

        $partner_first = isset($getData[17]) ? trim($getData[17]) : '';
        $partner_last  = isset($getData[18]) ? trim($getData[18]) : '';

        $status = isset($getData[19]) ? trim($getData[19]) : '';

        // =====================================================
        // CUSTOMER: split lookup (UNIQUE_ID first, then EMAIL) — no OR scan
        // =====================================================
        if ($MINDBODY_CLIENT_ID_INT > 0) {
            $r = $db->Execute("
                SELECT U.PK_USER, UM.PK_USER_MASTER, U.USER_ID, U.UNIQUE_ID
                FROM DOA_USERS U
                INNER JOIN DOA_USER_MASTER UM ON U.PK_USER = UM.PK_USER
                WHERE U.UNIQUE_ID = " . $MINDBODY_CLIENT_ID_INT . "
                  AND UM.PRIMARY_LOCATION_ID = " . intval($PK_LOCATION) . "
                  AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
                LIMIT 1
            ");
            if ($r && $r->RecordCount() > 0) {
                $PK_USER        = $r->fields['PK_USER'];
                $PK_USER_MASTER = $r->fields['PK_USER_MASTER'];
                $USER_ID        = $r->fields['USER_ID'];
            }
        }

        if ($PK_USER == 0 && $email !== '') {
            $email_escaped = addslashes($email);
            $r = $db->Execute("
                SELECT U.PK_USER, UM.PK_USER_MASTER, U.USER_ID, U.UNIQUE_ID
                FROM DOA_USERS U
                INNER JOIN DOA_USER_MASTER UM ON U.PK_USER = UM.PK_USER
                WHERE U.EMAIL_ID = '$email_escaped'
                  AND UM.PRIMARY_LOCATION_ID = " . intval($PK_LOCATION) . "
                  AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
                ORDER BY U.PK_USER DESC
                LIMIT 1
            ");
            if ($r && $r->RecordCount() > 0) {
                $PK_USER        = $r->fields['PK_USER'];
                $PK_USER_MASTER = $r->fields['PK_USER_MASTER'];
                $USER_ID        = $r->fields['USER_ID'];
                // Back-fill UNIQUE_ID if empty
                if ($MINDBODY_CLIENT_ID_INT > 0 && (empty($r->fields['UNIQUE_ID']) || $r->fields['UNIQUE_ID'] == 0)) {
                    $db->Execute("UPDATE DOA_USERS SET UNIQUE_ID = " . $MINDBODY_CLIENT_ID_INT . " WHERE PK_USER = " . intval($PK_USER));
                }
            }
        }

        // Not found → create new customer
        if ($PK_USER == 0) {
            $USER_DATA['PK_ACCOUNT_MASTER'] = $PK_ACCOUNT_MASTER;
            $USER_DATA['FIRST_NAME']        = $first_name;
            $USER_DATA['LAST_NAME']         = $last_name;
            $USER_DATA['EMAIL_ID']          = $email;
            $USER_DATA['PHONE']             = $phone;
            $USER_DATA['DOB']               = ($formatted_dob !== '') ? $formatted_dob : null;
            $USER_DATA['ADDRESS']           = $csv_address;
            $USER_DATA['ADDRESS_1']         = null;
            $USER_DATA['CITY']              = $csv_city;
            $USER_DATA['ZIP']               = $csv_zip;
            $USER_DATA['PK_COUNTRY']        = 1;
            $USER_DATA['PK_STATES']         = $PK_STATES;
            $USER_DATA['IS_DELETED']        = 0;
            // Default to Active (1) if empty or missing
            $USER_DATA['ACTIVE'] = 1;

            // Check for 0, "Inactive", or "0"
            if ($status === '0' || strcasecmp($status, 'Inactive') == 0) {
                $USER_DATA['ACTIVE'] = 0;
            }
            if ($MINDBODY_CLIENT_ID_INT > 0) {
                $USER_DATA['UNIQUE_ID'] = $MINDBODY_CLIENT_ID_INT;
            }
            $USER_DATA['CREATED_BY']        = $_SESSION['PK_USER'];
            $USER_DATA['CREATED_ON']        = date("Y-m-d H:i");
            db_perform('DOA_USERS', $USER_DATA, 'insert');
            $PK_USER = $db->insert_ID();

            if ($PK_USER) {
                $USER_ROLE_DATA['PK_USER']  = $PK_USER;
                $USER_ROLE_DATA['PK_ROLES'] = 4;
                db_perform('DOA_USER_ROLES', $USER_ROLE_DATA, 'insert');

                $USER_LOCATION_DATA['PK_USER']     = $PK_USER;
                $USER_LOCATION_DATA['PK_LOCATION'] = $PK_LOCATION;
                db_perform('DOA_USER_LOCATION', $USER_LOCATION_DATA, 'insert');

                $USER_MASTER_DATA['PK_USER']             = $PK_USER;
                $USER_MASTER_DATA['PK_ACCOUNT_MASTER']   = $PK_ACCOUNT_MASTER;
                $USER_MASTER_DATA['PRIMARY_LOCATION_ID'] = $PK_LOCATION;
                $USER_MASTER_DATA['CREATED_BY']          = $_SESSION['PK_USER'];
                $USER_MASTER_DATA['CREATED_ON']          = date("Y-m-d H:i");
                db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'insert');
                $PK_USER_MASTER = $db->insert_ID();
            }

            if ($PK_USER_MASTER) {
                $USER_DATA_ACCOUNT['PK_USER_MASTER_DB'] = $PK_USER;
                $USER_DATA_ACCOUNT['PK_ACCOUNT_MASTER'] = $PK_ACCOUNT_MASTER;
                $USER_DATA_ACCOUNT['FIRST_NAME']        = $first_name;
                $USER_DATA_ACCOUNT['LAST_NAME']         = $last_name;
                $USER_DATA_ACCOUNT['EMAIL_ID']          = $email;
                $USER_DATA_ACCOUNT['PHONE']             = $phone;
                $USER_DATA_ACCOUNT['CREATED_BY']        = $_SESSION['PK_USER'];
                $USER_DATA_ACCOUNT['CREATED_ON']        = date("Y-m-d H:i");
                db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'insert');

                $CUSTOMER_DATA['PK_USER_MASTER']     = $PK_USER_MASTER;
                $CUSTOMER_DATA['FIRST_NAME']         = $first_name;
                $CUSTOMER_DATA['LAST_NAME']          = $last_name;
                $CUSTOMER_DATA['EMAIL']              = $email;
                $CUSTOMER_DATA['PHONE']              = $phone;
                $CUSTOMER_DATA['ATTENDING_WITH']     = (!empty($partner_first) || !empty($partner_last)) ? 'With a Partner' : 'Solo';
                $CUSTOMER_DATA['PARTNER_FIRST_NAME'] = $partner_first;
                $CUSTOMER_DATA['PARTNER_LAST_NAME']  = $partner_last;
                db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_DATA, 'insert');
                $PK_CUSTOMER_DETAILS = $db_account->insert_ID();

                // Insert Internal Note into DOA_COMMENT if provided in CSV
                $customer_note = isset($getData[34]) ? trim($getData[34]) : '';
                if ($customer_note !== '') {
                    $COMMENT_DATA = [
                        'FOR_PK_USER'  => $PK_USER,
                        'BY_PK_USER'   => $_SESSION['PK_USER'],
                        'COMMENT'      => $customer_note,
                        'COMMENT_DATE' => date('Y-m-d H:i:s'),
                        'ACTIVE'       => 1
                    ];
                    db_perform_account('DOA_COMMENT', $COMMENT_DATA, 'insert');
                }
            }
        }

        if (empty($PK_USER_MASTER)) {
            $skipped_rows[] = "Line $lineNumber — could not resolve customer for email " . htmlspecialchars($email) . " (client ID " . htmlspecialchars($MINDBODY_CLIENT_ID) . ")";
            $lineNumber++;
            continue;
        }

        $row_created_enrollment = false;

        // COMPLETED ENROLLMENT
        $TOTAL_LESSONS = $priv_completed + $grp_completed + $party_completed + $coach_completed;
        if ($TOTAL_LESSONS > 0) {
            $ENROLLMENT_DATA = [];
            $dup_check = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER 
                                                FROM DOA_ENROLLMENT_MASTER 
                                                WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                AND PK_LOCATION = " . intval($PK_LOCATION) . " 
                                                AND STATUS = 'CO' 
                                                AND ENROLLMENT_DATE = '" . date('Y-m-d') . "' 
                                                LIMIT 1");
            if ($dup_check && $dup_check->RecordCount() > 0) {
                $duplicate_rows[] = "Line $lineNumber — completed enrollment already exists for " . htmlspecialchars($email);
            } else {
                $enrollment_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` 
                                                        WHERE `PK_USER_MASTER` = " . $PK_USER_MASTER . " 
                                                        ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                if ($enrollment_data && $enrollment_data->RecordCount() > 0) {
                    $last_enrollment_id = str_replace($enrollment_char, '', $enrollment_data->fields['ENROLLMENT_ID']);
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . (intval($last_enrollment_id) + 1);
                } else {
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . $account_data->fields['ENROLLMENT_ID_NUM'];
                }

                $customer_enrollment_number = $db_account->Execute("SELECT CUSTOMER_ENROLLMENT_NUMBER FROM `DOA_ENROLLMENT_MASTER` 
                                                                    WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                                    ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                if ($customer_enrollment_number && $customer_enrollment_number->RecordCount() > 0) {
                    $ENROLLMENT_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = $customer_enrollment_number->fields['CUSTOMER_ENROLLMENT_NUMBER'] + 1;
                } else {
                    $ENROLLMENT_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = 1;
                }

                $ENROLLMENT_DATA['PK_ENROLLMENT_TYPE'] = 35;

                $TOTAL_COST        = $cost_completed;
                $total_sessions_completed = $priv_completed + $grp_completed + $party_completed + $coach_completed;
                $PRICE_PER_SESSION = ($total_sessions_completed > 0) ? $TOTAL_COST / $total_sessions_completed : 0;

                $ENROLLMENT_DATA['PK_USER_MASTER']   = $PK_USER_MASTER;
                $ENROLLMENT_DATA['PK_LOCATION']      = $PK_LOCATION;
                $ENROLLMENT_DATA['CHARGE_TYPE']      = 'Session';
                $ENROLLMENT_DATA['ENROLLMENT_BY_ID'] = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['ACTIVE']           = 1;
                $ENROLLMENT_DATA['STATUS']           = "CO";
                $ENROLLMENT_DATA['ENROLLMENT_DATE']  = date("Y-m-d");
                $ENROLLMENT_DATA['EXPIRY_DATE']      = date("Y-m-d", strtotime("+1 year"));
                $ENROLLMENT_DATA['IS_IMPORTED']      = 1;
                $ENROLLMENT_DATA['CREATED_BY']       = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['CREATED_ON']       = date("Y-m-d H:i");
                db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_DATA, 'insert');
                $PK_ENROLLMENT_MASTER = $db_account->insert_ID();

                $BILLING_DATA = [
                    'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                    'BILLING_REF'          => '',
                    'BILLING_DATE'         => date('Y-m-d'),
                    'ACTUAL_AMOUNT'        => $TOTAL_COST,
                    'DISCOUNT'             => 0,
                    'SUB_TOTAL'            => $TOTAL_COST, // Added: Required NOT NULL column
                    'SALES_TAX'            => 0,           // Added: Force Tax to 0
                    'DOWN_PAYMENT'         => 0,
                    'BALANCE_PAYABLE'      => 0,
                    'TOTAL_AMOUNT'         => $TOTAL_COST,
                    'PAYMENT_METHOD'       => 'One Time',
                    'PAYMENT_TERM'         => '',
                    'NUMBER_OF_PAYMENT'    => 0,
                    'FIRST_DUE_DATE'       => date('Y-m-d'),
                    'INSTALLMENT_AMOUNT'   => 0,
                ];
                db_perform_account('DOA_ENROLLMENT_BILLING', $BILLING_DATA, 'insert');
                $PK_ENROLLMENT_BILLING = $db_account->insert_ID();

                // Determine where to place the total cost if there are no private lessons
                $grp_total_comp = ($priv_completed == 0 && $grp_completed > 0) ? $TOTAL_COST : 0;
                $pty_total_comp = ($priv_completed == 0 && $grp_completed == 0 && $party_completed > 0) ? $TOTAL_COST : 0;
                $cch_total_comp = ($priv_completed == 0 && $grp_completed == 0 && $party_completed == 0 && $coach_completed > 0) ? $TOTAL_COST : 0;

                $services = [
                    ['col' => $priv_completed,  'code' => 'PRI',  'price' => $PRICE_PER_SESSION, 'total' => $TOTAL_COST, 'paid' => $TOTAL_COST],
                    ['col' => $grp_completed,   'code' => 'GRP',  'price' => ($grp_completed > 0 ? ($grp_total_comp / $grp_completed) : 0), 'total' => $grp_total_comp, 'paid' => $grp_total_comp],
                    ['col' => $party_completed, 'code' => 'Pty',  'price' => ($party_completed > 0 ? ($pty_total_comp / $party_completed) : 0), 'total' => $pty_total_comp, 'paid' => $pty_total_comp],
                    ['col' => $coach_completed, 'code' => 'CCH',  'price' => ($coach_completed > 0 ? ($cch_total_comp / $coach_completed) : 0), 'total' => $cch_total_comp, 'paid' => $cch_total_comp],
                ];
                foreach ($services as $svc) {
                    if ($svc['col'] <= 0) continue;
                    $service_details = $findServiceInLocation($db_account, $PK_LOCATION, $svc['code'], false);
                    if (!$service_details || $service_details->RecordCount() == 0) {
                        $skipped_rows[] = "Line $lineNumber — no service with code '{$svc['code']}' in location $PK_LOCATION";
                        continue;
                    }

                    $SERVICE_DATA = [
                        'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                        'PK_SERVICE_MASTER'    => $service_details->fields['PK_SERVICE_MASTER'],
                        'PK_SERVICE_CODE'      => $service_details->fields['PK_SERVICE_CODE'],
                        'SERVICE_DETAILS'      => $service_details->fields['SERVICE_NAME'],
                        'NUMBER_OF_SESSION'    => $svc['col'],
                        'PRICE_PER_SESSION'    => $svc['price'],
                        'TOTAL'                => $svc['total'],
                        'TOTAL_AMOUNT_PAID'    => $svc['paid'],
                        'DISCOUNT'             => 0,
                        'FINAL_AMOUNT'         => $svc['total'],
                        'STATUS'               => 'CO',
                    ];
                    db_perform_account('DOA_ENROLLMENT_SERVICE', $SERVICE_DATA, 'insert');
                }

                $BILLING_LEDGER_DATA = [
                    'PK_ENROLLMENT_MASTER'     => $PK_ENROLLMENT_MASTER,
                    'PK_ENROLLMENT_BILLING '   => $PK_ENROLLMENT_BILLING,
                    'TRANSACTION_TYPE'         => 'Billing',
                    'ENROLLMENT_LEDGER_PARENT' => 0,
                    'DUE_DATE'                 => date('Y-m-d'),
                    'BILLED_AMOUNT'            => $TOTAL_COST,
                    'PAID_AMOUNT'              => $TOTAL_COST,
                    'BALANCE'                  => $TOTAL_COST,
                    'IS_PAID'                  => 1,
                    'STATUS'                   => 'CO',
                    'IS_DOWN_PAYMENT'          => 0,
                ];
                db_perform_account('DOA_ENROLLMENT_LEDGER', $BILLING_LEDGER_DATA, 'insert');
                $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();

                $ENROLLMENT_PAYMENT_DATA = [
                    'PK_ENROLLMENT_MASTER'  => $PK_ENROLLMENT_MASTER,
                    'PK_ENROLLMENT_BILLING' => $PK_ENROLLMENT_BILLING,
                    'PK_PAYMENT_TYPE'       => 12,
                    'PK_ENROLLMENT_LEDGER'  => $PK_ENROLLMENT_LEDGER,
                    'TYPE'                  => 'Payment',
                    'AMOUNT'                => $TOTAL_COST,
                    'NOTE'                  => '',
                    'PAYMENT_DATE'          => date('Y-m-d'),
                    'PAYMENT_INFO'          => '',
                    'PAYMENT_STATUS'        => 'Success',
                    'IS_IMPORTED'           => 1, // ADDED FLAG
                ];
                db_perform_account('DOA_ENROLLMENT_PAYMENT', $ENROLLMENT_PAYMENT_DATA, 'insert');

                $row_created_enrollment = true;
                $rows_created++;
            }
        }

        // ACTIVE ENROLLMENT
        $TOTAL_LESSONS = $priv_active + $grp_active + $party_active + $coach_active;
        if ($TOTAL_LESSONS > 0) {
            $ENROLLMENT_DATA = [];
            $dup_check = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER 
                                                FROM DOA_ENROLLMENT_MASTER 
                                                WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                AND PK_LOCATION = " . intval($PK_LOCATION) . " 
                                                AND STATUS = 'A' 
                                                AND ENROLLMENT_DATE = '" . date('Y-m-d') . "' 
                                                LIMIT 1");
            if ($dup_check && $dup_check->RecordCount() > 0) {
                $duplicate_rows[] = "Line $lineNumber — active enrollment already exists for " . htmlspecialchars($email);
            } else {
                $enrollment_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` 
                                                        WHERE `PK_USER_MASTER` = " . $PK_USER_MASTER . " 
                                                        ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                if ($enrollment_data && $enrollment_data->RecordCount() > 0) {
                    $last_enrollment_id = str_replace($enrollment_char, '', $enrollment_data->fields['ENROLLMENT_ID']);
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . (intval($last_enrollment_id) + 1);
                } else {
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . $account_data->fields['ENROLLMENT_ID_NUM'];
                }

                $customer_enrollment_number = $db_account->Execute("SELECT CUSTOMER_ENROLLMENT_NUMBER FROM `DOA_ENROLLMENT_MASTER` 
                                                                    WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                                    ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                if ($customer_enrollment_number && $customer_enrollment_number->RecordCount() > 0) {
                    $ENROLLMENT_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = $customer_enrollment_number->fields['CUSTOMER_ENROLLMENT_NUMBER'] + 1;
                } else {
                    $ENROLLMENT_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = 1;
                }

                $ENROLLMENT_DATA['PK_ENROLLMENT_TYPE'] = 35;

                // Read the new value columns (indices 20, 21, 22, 23)
                $val_priv = isset($getData[20]) && trim($getData[20]) !== '' ? (float)$getData[20] : null;
                $val_grp  = isset($getData[21]) && trim($getData[21]) !== '' ? (float)$getData[21] : null;
                $val_pty  = isset($getData[22]) && trim($getData[22]) !== '' ? (float)$getData[22] : null;
                $val_cch  = isset($getData[23]) && trim($getData[23]) !== '' ? (float)$getData[23] : null;

                $has_new_value_columns = ($val_priv !== null || $val_grp !== null || $val_pty !== null || $val_cch !== null);

                $TOTAL_COST = 0;
                $priv_price = 0;
                $grp_price = 0;
                $pty_price = 0;
                $cch_price = 0;
                $priv_total = 0;
                $grp_total = 0;
                $pty_total = 0;
                $cch_total = 0;

                if ($has_new_value_columns) {
                    // NEW LOGIC: Use the specific values from the CSV
                    $val_priv = $val_priv ?? 0;
                    $val_grp  = $val_grp ?? 0;
                    $val_pty  = $val_pty ?? 0;
                    $val_cch  = $val_cch ?? 0;

                    $TOTAL_COST = $val_priv + $val_grp + $val_pty + $val_cch;

                    // If the sum of new columns is 0, but there was a total cost, fallback to total cost
                    if ($TOTAL_COST == 0 && $cost_active > 0) {
                        $TOTAL_COST = $cost_active;
                        $val_priv = $cost_active;
                    }

                    $priv_total = $val_priv;
                    $grp_total  = $val_grp;
                    $pty_total  = $val_pty;
                    $cch_total  = $val_cch;

                    $priv_price = ($priv_active > 0) ? ($priv_total / $priv_active) : 0;
                    $grp_price  = ($grp_active > 0) ? ($grp_total / $grp_active) : 0;
                    $pty_price  = ($party_active > 0) ? ($pty_total / $party_active) : 0;
                    $cch_price  = ($coach_active > 0) ? ($cch_total / $coach_active) : 0;
                } else {
                    // OLD LOGIC (Backward Compatibility)
                    $TOTAL_COST = $cost_active;
                    $total_sessions = $priv_active + $grp_active + $party_active + $coach_active;
                    $PRICE_PER_SESSION = ($total_sessions > 0) ? $TOTAL_COST / $total_sessions : 0;

                    // Assign the total to whichever service actually has remaining sessions,
                    // preferring PRI only if it is non-zero.
                    if ($priv_active > 0) {
                        $priv_total = $TOTAL_COST;
                        $priv_price = $PRICE_PER_SESSION;
                    } elseif ($grp_active > 0) {
                        $grp_total = $TOTAL_COST;
                        $grp_price = $PRICE_PER_SESSION;
                    } elseif ($party_active > 0) {
                        $pty_total = $TOTAL_COST;
                        $pty_price = $PRICE_PER_SESSION;
                    } elseif ($coach_active > 0) {
                        $cch_total = $TOTAL_COST;
                        $cch_price = $PRICE_PER_SESSION;
                    }
                }

                // Initialize variables to track the extra debt
                $amount_owed_for_misc = 0;

                if ($amount_paid_active === null) {
                    if ($amount_owed_remaining > 0) {
                        if ($amount_owed_remaining > $TOTAL_COST) {
                            $prepaid_lessons_value = 0;
                            $amount_owed_for_misc = $amount_owed_remaining - $TOTAL_COST;
                        } else {
                            $prepaid_lessons_value = $TOTAL_COST - $amount_owed_remaining;
                            $amount_owed_for_misc = 0;
                        }
                    } else {
                        $prepaid_lessons_value = $TOTAL_COST;
                        $amount_owed_for_misc = 0;
                    }
                } else {
                    $prepaid_lessons_value = $amount_paid_active;
                    $amount_owed_for_misc = 0;
                }

                if ($prepaid_lessons_value > $TOTAL_COST) {
                    $prepaid_lessons_value = $TOTAL_COST;
                }

                $TOTAL_PAID      = $prepaid_lessons_value;
                $TOTAL_REMAINING = max(0, $TOTAL_COST - $prepaid_lessons_value);

                // Distribute the paid amount proportionally across the service lines
                $priv_paid = 0;
                $grp_paid = 0;
                $pty_paid = 0;
                $cch_paid = 0;

                if ($TOTAL_COST > 0) {
                    $priv_paid = ($priv_total / $TOTAL_COST) * $TOTAL_PAID;
                    $grp_paid  = ($grp_total / $TOTAL_COST) * $TOTAL_PAID;
                    $pty_paid  = ($pty_total / $TOTAL_COST) * $TOTAL_PAID;
                    $cch_paid  = ($cch_total / $TOTAL_COST) * $TOTAL_PAID;
                }

                // Read package expiry date (index 28)
                $raw_expiry = isset($getData[28]) ? trim($getData[28]) : '';
                $package_expiry_date = '';

                if ($raw_expiry !== '') {
                    // Try to parse the date (supports Y-m-d, d-m-Y, etc.)
                    $ts = strtotime($raw_expiry);
                    if ($ts !== false) {
                        $package_expiry_date = date('Y-m-d', $ts);
                    }
                }

                // Fallback to old behavior (+1 month) if empty or invalid
                if ($package_expiry_date === '') {
                    $package_expiry_date = date("Y-m-d", strtotime("+1 month"));
                }

                $ENROLLMENT_DATA['ENROLLMENT_NAME']      = $getData[37] ?? '';
                $ENROLLMENT_DATA['PK_USER_MASTER']   = $PK_USER_MASTER;
                $ENROLLMENT_DATA['PK_LOCATION']      = $PK_LOCATION;
                $ENROLLMENT_DATA['CHARGE_TYPE']      = 'Session';
                $ENROLLMENT_DATA['ENROLLMENT_BY_ID'] = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['ACTIVE']           = 1;
                $ENROLLMENT_DATA['STATUS']           = "A";
                $ENROLLMENT_DATA['ENROLLMENT_DATE']  = date("Y-m-d");
                $ENROLLMENT_DATA['EXPIRY_DATE']      = $package_expiry_date; // <-- Now using the CSV date
                $ENROLLMENT_DATA['IS_IMPORTED']      = 1;
                $ENROLLMENT_DATA['CREATED_BY']       = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['CREATED_ON']       = date("Y-m-d H:i");
                db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_DATA, 'insert');
                $PK_ENROLLMENT_MASTER = $db_account->insert_ID();

                $BILLING_DATA = [
                    'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                    'BILLING_REF'          => '',
                    'BILLING_DATE'         => date('Y-m-d'),
                    'ACTUAL_AMOUNT'        => $TOTAL_COST,
                    'DISCOUNT'             => 0,
                    'SUB_TOTAL'            => $TOTAL_COST, // Added: Required NOT NULL column
                    'SALES_TAX'            => 0,           // Added: Force Tax to 0
                    'DOWN_PAYMENT'         => 0,
                    'BALANCE_PAYABLE'      => $TOTAL_REMAINING,
                    'TOTAL_AMOUNT'         => $TOTAL_COST,
                    'PAYMENT_METHOD'       => 'One Time',
                    'PAYMENT_TERM'         => '',
                    'NUMBER_OF_PAYMENT'    => 0,
                    'FIRST_DUE_DATE'       => date('Y-m-d'),
                    'INSTALLMENT_AMOUNT'   => 0,
                ];
                db_perform_account('DOA_ENROLLMENT_BILLING', $BILLING_DATA, 'insert');
                $PK_ENROLLMENT_BILLING = $db_account->insert_ID();

                $services = [
                    ['col' => (float)$priv_active,  'code' => 'PRI',  'price' => (float)$priv_price, 'total' => (float)$priv_total, 'paid' => (float)$priv_paid],
                    ['col' => (float)$grp_active,   'code' => 'GRP',  'price' => (float)$grp_price,  'total' => (float)$grp_total,  'paid' => (float)$grp_paid],
                    ['col' => (float)$party_active, 'code' => 'Pty',  'price' => (float)$pty_price,  'total' => (float)$pty_total,  'paid' => (float)$pty_paid],
                    ['col' => (float)$coach_active, 'code' => 'CCH',  'price' => (float)$cch_price,  'total' => (float)$cch_total,  'paid' => (float)$cch_paid],
                ];

                foreach ($services as $svc) {
                    if ($svc['col'] <= 0) continue;
                    $service_details = $findServiceInLocation($db_account, $PK_LOCATION, $svc['code'], false);
                    if (!$service_details || $service_details->RecordCount() == 0) {
                        $skipped_rows[] = "Line $lineNumber — no service with code '{$svc['code']}' in location $PK_LOCATION";
                        continue;
                    }

                    $SERVICE_DATA = [
                        'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                        'PK_SERVICE_MASTER'    => $service_details->fields['PK_SERVICE_MASTER'],
                        'PK_SERVICE_CODE'      => $service_details->fields['PK_SERVICE_CODE'],
                        'SERVICE_DETAILS'      => $service_details->fields['SERVICE_NAME'],
                        'NUMBER_OF_SESSION'    => (float)$svc['col'], // Force Float
                        'PRICE_PER_SESSION'    => (float)$svc['price'], // Force Float
                        'TOTAL'                => (float)$svc['total'], // Force Float
                        'TOTAL_AMOUNT_PAID'    => (float)$svc['paid'], // Force Float
                        'DISCOUNT'             => 0,
                        'FINAL_AMOUNT'         => (float)$svc['total'],
                        'STATUS'               => 'A',
                    ];
                    db_perform_account('DOA_ENROLLMENT_SERVICE', $SERVICE_DATA, 'insert');
                }

                if ($prepaid_lessons_value > 0) {
                    $BILLING_LEDGER_DATA = [
                        'PK_ENROLLMENT_MASTER'     => $PK_ENROLLMENT_MASTER,
                        'PK_ENROLLMENT_BILLING '   => $PK_ENROLLMENT_BILLING,
                        'TRANSACTION_TYPE'         => 'Billing',
                        'ENROLLMENT_LEDGER_PARENT' => 0,
                        'DUE_DATE'                 => date('Y-m-d'),
                        'BILLED_AMOUNT'            => $prepaid_lessons_value,
                        'PAID_AMOUNT'              => $prepaid_lessons_value,
                        'BALANCE'                  => 0,
                        'IS_PAID'                  => 1,
                        'STATUS'                   => 'A',
                        'IS_DOWN_PAYMENT'          => 0,
                    ];
                    db_perform_account('DOA_ENROLLMENT_LEDGER', $BILLING_LEDGER_DATA, 'insert');
                    $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();

                    $ENROLLMENT_PAYMENT_DATA = [
                        'PK_ENROLLMENT_MASTER'  => $PK_ENROLLMENT_MASTER,
                        'PK_ENROLLMENT_BILLING' => $PK_ENROLLMENT_BILLING,
                        'PK_PAYMENT_TYPE'       => 12,
                        'PK_ENROLLMENT_LEDGER'  => $PK_ENROLLMENT_LEDGER,
                        'TYPE'                  => 'Payment',
                        'AMOUNT'                => $prepaid_lessons_value,
                        'NOTE'                  => 'Prepaid lessons imported',
                        'PAYMENT_DATE'          => date('Y-m-d'),
                        'PAYMENT_INFO'          => '',
                        'PAYMENT_STATUS'        => 'Success',
                        'IS_IMPORTED'           => 1, // ADDED FLAG
                    ];
                    db_perform_account('DOA_ENROLLMENT_PAYMENT', $ENROLLMENT_PAYMENT_DATA, 'insert');
                }

                if ($TOTAL_REMAINING > 0) {
                    $BILLING_LEDGER_DATA2 = [
                        'PK_ENROLLMENT_MASTER'     => $PK_ENROLLMENT_MASTER,
                        'PK_ENROLLMENT_BILLING '   => $PK_ENROLLMENT_BILLING,
                        'TRANSACTION_TYPE'         => 'Billing',
                        'ENROLLMENT_LEDGER_PARENT' => 0,
                        'DUE_DATE'                 => date('Y-m-d'),
                        'BILLED_AMOUNT'            => $TOTAL_REMAINING,
                        'PAID_AMOUNT'              => 0,
                        'BALANCE'                  => $TOTAL_REMAINING,
                        'IS_PAID'                  => 0,
                        'STATUS'                   => 'A',
                        'IS_DOWN_PAYMENT'          => 0,
                    ];
                    db_perform_account('DOA_ENROLLMENT_LEDGER', $BILLING_LEDGER_DATA2, 'insert');
                }

                $row_created_enrollment = true;
                $rows_created++;
            }
        }

        // --- HANDLE EXPLICIT WALLET CREDIT (from new columns) ---
        // Based on the confirmed CSV layout:
        // Index 35 = Wallet Credit
        // Index 36 = Wallet Credit Note

        // Ensure the array has enough elements to prevent "Undefined offset" errors
        // if the last columns are empty and get trimmed by fgetcsv
        $wallet_credit_index = $col_map['WALLET CREDIT'] ?? null;
        $wallet_credit_note_index = $col_map['WALLET CREDIT NOTE'] ?? null;

        $raw_wallet_credit = '';
        if ($wallet_credit_index !== null && isset($getData[$wallet_credit_index])) {
            $raw_wallet_credit = trim($getData[$wallet_credit_index]);
        }

        $wallet_credit_note = '';
        if ($wallet_credit_note_index !== null && isset($getData[$wallet_credit_note_index])) {
            $wallet_credit_note = trim($getData[$wallet_credit_note_index]);
        }

        $has_explicit_wallet_credit = false;

        if ($raw_wallet_credit !== '') {
            $clean_wallet_credit = str_replace(['$', ','], '', $raw_wallet_credit);
            $explicit_wallet_amount = (float)$clean_wallet_credit;

            if ($explicit_wallet_amount > 0) {
                $has_explicit_wallet_credit = true;
                $dup_check = $db_account->Execute("SELECT PK_CUSTOMER_WALLET 
                        FROM DOA_CUSTOMER_WALLET 
                        WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                        AND NOTE = '" . addslashes($wallet_credit_note) . "'
                        AND DATE(CREATED_ON) = '" . date('Y-m-d') . "' 
                        LIMIT 1");

                if ($dup_check && $dup_check->RecordCount() > 0) {
                    $duplicate_rows[] = "Line $lineNumber — wallet credit with this note already imported today for " . htmlspecialchars($email);
                } else {
                    // Get current running balance
                    $current_sum_data = $db_account->Execute("SELECT SUM(BALANCE_LEFT) AS TOTAL_BALANCE 
                                                              FROM DOA_CUSTOMER_WALLET 
                                                              WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                              AND IS_DELETED = 0");
                    $current_total = ($current_sum_data && $current_sum_data->RecordCount() > 0) ? (float)$current_sum_data->fields['TOTAL_BALANCE'] : 0;
                    $new_total_balance = $current_total + $explicit_wallet_amount;

                    // Generate Receipt Number
                    $receipt_lookup = $db_account->Execute("SELECT RECEIPT_NUMBER FROM DOA_CUSTOMER_WALLET WHERE RECEIPT_NUMBER IS NOT NULL AND RECEIPT_NUMBER != '' ORDER BY PK_CUSTOMER_WALLET DESC LIMIT 1");
                    if ($receipt_lookup && $receipt_lookup->RecordCount() > 0) {
                        $last_receipt = $receipt_lookup->fields['RECEIPT_NUMBER'];
                        $last_num = (int)str_replace('PMT-', '', $last_receipt);
                        $new_receipt = 'PMT-' . ($last_num + 1);
                    } else {
                        $new_receipt = 'PMT-1';
                    }

                    $WALLET_DATA = [
                        'CUSTOMER_WALLET_PARENT' => 0,
                        'PK_USER_MASTER'         => $PK_USER_MASTER,
                        'CURRENT_BALANCE'        => $explicit_wallet_amount,
                        'DEBIT'                  => 0,
                        'CREDIT'                 => $explicit_wallet_amount,
                        'BALANCE_LEFT'           => $new_total_balance,
                        'DESCRIPTION'            => 'Imported Wallet Credit',
                        'PK_PAYMENT_TYPE'        => 12, // Manual Payment
                        'RECEIPT_NUMBER'         => $new_receipt,
                        'NOTE'                   => $wallet_credit_note,
                        'IS_DELETED'             => 0,
                        'CREATED_BY'             => $_SESSION['PK_USER'],
                        'CREATED_ON'             => date('Y-m-d H:i:s'),
                    ];
                    db_perform_account('DOA_CUSTOMER_WALLET', $WALLET_DATA, 'insert');

                    $misc_rows[] = "Line $lineNumber — Explicit wallet credit added for " . htmlspecialchars($email) . " ($" . number_format($explicit_wallet_amount, 2) . " credit, Note: " . htmlspecialchars($wallet_credit_note) . ")";
                }
            }
        }

        // MISC ENROLLMENT
        // MISC ENROLLMENT / WALLET CREDIT
        $should_create_misc = false;
        $should_add_to_wallet = false;
        $misc_amount = 0;

        if ($account_balance > 0 && !$has_explicit_wallet_credit) {
            $should_add_to_wallet = true;
            $misc_amount = $account_balance;
        } elseif ($account_balance < 0) {
            // Negative value = Debt. 
            if ($TOTAL_LESSONS <= 0) {
                // NO LESSONS: Use their full account balance
                $should_create_misc = true;
                $misc_amount = abs($account_balance);
            } elseif ($amount_owed_for_misc > 0) {
                // HAS LESSONS, BUT OWES EXTRA: Use the leftover debt
                $should_create_misc = true;
                $misc_amount = $amount_owed_for_misc;
            }
        }

        // --- HANDLE WALLET CREDIT (Rule 1) ---
        if ($should_add_to_wallet && $misc_amount > 0) {
            $dup_check = $db_account->Execute("SELECT PK_CUSTOMER_WALLET 
                    FROM DOA_CUSTOMER_WALLET 
                    WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                    AND NOTE LIKE '%Imported from Mindbody%'
                    AND DATE(CREATED_ON) = '" . date('Y-m-d') . "' 
                    LIMIT 1");

            if ($dup_check && $dup_check->RecordCount() > 0) {
                $duplicate_rows[] = "Line $lineNumber — wallet credit already imported today for " . htmlspecialchars($email);
            } else {
                // 1. Get the current running balance of ALL wallet rows for this user
                $current_sum_data = $db_account->Execute("SELECT SUM(BALANCE_LEFT) AS TOTAL_BALANCE 
                                                          FROM DOA_CUSTOMER_WALLET 
                                                          WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                                                          AND IS_DELETED = 0");
                $current_total = ($current_sum_data && $current_sum_data->RecordCount() > 0) ? (float)$current_sum_data->fields['TOTAL_BALANCE'] : 0;

                $new_total_balance = $current_total + $misc_amount;

                // 2. Generate a Receipt Number
                $receipt_lookup = $db_account->Execute("SELECT RECEIPT_NUMBER FROM DOA_CUSTOMER_WALLET WHERE RECEIPT_NUMBER IS NOT NULL AND RECEIPT_NUMBER != '' ORDER BY PK_CUSTOMER_WALLET DESC LIMIT 1");
                if ($receipt_lookup && $receipt_lookup->RecordCount() > 0) {
                    $last_receipt = $receipt_lookup->fields['RECEIPT_NUMBER'];
                    $last_num = (int)str_replace('PMT-', '', $last_receipt);
                    $new_receipt = 'PMT-' . ($last_num + 1);
                } else {
                    $new_receipt = 'PMT-1';
                }

                // 3. Insert the Transaction as a parent row (CUSTOMER_WALLET_PARENT = 0) to match the UI
                $WALLET_DATA = [
                    'CUSTOMER_WALLET_PARENT' => 0, // The UI queries this
                    'PK_USER_MASTER'         => $PK_USER_MASTER,
                    'CURRENT_BALANCE'        => $misc_amount,
                    'DEBIT'                  => 0,
                    'CREDIT'                 => $misc_amount,
                    'BALANCE_LEFT'           => $new_total_balance, // Set the running total
                    'DESCRIPTION'            => 'Import Credit',
                    'PK_PAYMENT_TYPE'        => 12,
                    'RECEIPT_NUMBER'         => $new_receipt,
                    'NOTE'                   => 'Imported (Amount Paid Ahead)',
                    'IS_DELETED'             => 0,
                    'CREATED_BY'             => $_SESSION['PK_USER'],
                    'CREATED_ON'             => date('Y-m-d H:i:s'),
                ];
                db_perform_account('DOA_CUSTOMER_WALLET', $WALLET_DATA, 'insert');

                $misc_rows[] = "Line $lineNumber — Wallet credit added for " . htmlspecialchars($email) . " ($" . number_format($misc_amount, 2) . " credit, Receipt: $new_receipt)";
            }
        }

        // --- HANDLE MISC DEBT (Rule 2) ---
        $misc_service = $findServiceInLocation($db_account, $PK_LOCATION, 'MISC', false);
        if (!$misc_service || $misc_service->RecordCount() == 0) {
            $misc_service = $findServiceInLocation($db_account, $PK_LOCATION, 'MIS', false);
        }

        if ($should_create_misc && $misc_amount > 0) {
            $dup_check = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER 
                    FROM DOA_ENROLLMENT_MASTER 
                    WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                    AND PK_LOCATION = " . intval($PK_LOCATION) . " 
                    AND CHARGE_TYPE = 'Miscellaneous' 
                    AND ENROLLMENT_DATE = '" . date('Y-m-d') . "' 
                    LIMIT 1");

            if ($dup_check && $dup_check->RecordCount() > 0) {
                $duplicate_rows[] = "Line $lineNumber — miscellaneous enrollment already exists for " . htmlspecialchars($email);
            } else {
                $ENROLLMENT_DATA = [];

                $enrollment_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` 
                            WHERE `PK_USER_MASTER` = " . $PK_USER_MASTER . " 
                            ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                if ($enrollment_data && $enrollment_data->RecordCount() > 0) {
                    $last_enrollment_id = str_replace($enrollment_char, '', $enrollment_data->fields['ENROLLMENT_ID']);
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . (intval($last_enrollment_id) + 1);
                } else {
                    $ENROLLMENT_DATA['ENROLLMENT_ID'] = $enrollment_char . $account_data->fields['ENROLLMENT_ID_NUM'];
                }

                $cen_data = $db_account->Execute("SELECT CUSTOMER_ENROLLMENT_NUMBER FROM `DOA_ENROLLMENT_MASTER` 
                     WHERE PK_USER_MASTER = " . $PK_USER_MASTER . " 
                     ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
                $ENROLLMENT_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = ($cen_data && $cen_data->RecordCount() > 0)
                    ? $cen_data->fields['CUSTOMER_ENROLLMENT_NUMBER'] + 1 : 1;

                $ENROLLMENT_DATA['PK_USER_MASTER']       = $PK_USER_MASTER;
                $ENROLLMENT_DATA['PK_LOCATION']          = $PK_LOCATION;
                $ENROLLMENT_DATA['CHARGE_TYPE']          = 'Miscellaneous';
                $ENROLLMENT_DATA['ENROLLMENT_BY_ID']     = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['ACTIVE']               = 1;
                $ENROLLMENT_DATA['STATUS']               = 'A';
                $ENROLLMENT_DATA['ALL_APPOINTMENT_DONE'] = 0;
                $ENROLLMENT_DATA['COMPLETED_DATE']       = null;
                $ENROLLMENT_DATA['ENROLLMENT_DATE']      = date('Y-m-d');
                $ENROLLMENT_DATA['EXPIRY_DATE']          = date('Y-m-d', strtotime('+1 month'));
                $ENROLLMENT_DATA['IS_IMPORTED']          = 1;
                $ENROLLMENT_DATA['CREATED_BY']           = $_SESSION['PK_USER'];
                $ENROLLMENT_DATA['CREATED_ON']           = date('Y-m-d H:i');
                $ENROLLMENT_DATA['PK_ENROLLMENT_TYPE']   = 5;

                db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_DATA, 'insert');
                $PK_ENROLLMENT_MASTER = $db_account->insert_ID();

                $BILLING_DATA = [
                    'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                    'BILLING_REF'          => '',
                    'BILLING_DATE'         => date('Y-m-d'),
                    'ACTUAL_AMOUNT'        => $misc_amount,
                    'DISCOUNT'             => 0,
                    'SUB_TOTAL'            => $misc_amount, // Added: Required NOT NULL column
                    'SALES_TAX'            => 0,            // Added: Force Tax to 0
                    'DOWN_PAYMENT'         => 0,
                    'BALANCE_PAYABLE'      => $misc_amount,
                    'TOTAL_AMOUNT'         => $misc_amount,
                    'PAYMENT_METHOD'       => 'One Time',
                    'PAYMENT_TERM'         => '',
                    'NUMBER_OF_PAYMENT'    => 0,
                    'FIRST_DUE_DATE'       => date('Y-m-d'),
                    'INSTALLMENT_AMOUNT'   => 0,
                ];
                db_perform_account('DOA_ENROLLMENT_BILLING', $BILLING_DATA, 'insert');
                $PK_ENROLLMENT_BILLING = $db_account->insert_ID();

                if ($misc_service && $misc_service->RecordCount() > 0) {
                    $SERVICE_DATA = [
                        'PK_ENROLLMENT_MASTER' => $PK_ENROLLMENT_MASTER,
                        'PK_SERVICE_MASTER'    => $misc_service->fields['PK_SERVICE_MASTER'],
                        'PK_SERVICE_CODE'      => $misc_service->fields['PK_SERVICE_CODE'],
                        'SERVICE_DETAILS'      => $misc_service->fields['SERVICE_NAME'],
                        'NUMBER_OF_SESSION'    => 1,
                        'PRICE_PER_SESSION'    => $misc_amount,
                        'TOTAL'                => $misc_amount,
                        'TOTAL_AMOUNT_PAID'    => 0,
                        'DISCOUNT'             => 0,
                        'FINAL_AMOUNT'         => $misc_amount,
                        'STATUS'               => 'A',
                    ];
                    db_perform_account('DOA_ENROLLMENT_SERVICE', $SERVICE_DATA, 'insert');
                }

                $BILLING_LEDGER_DATA = [
                    'PK_ENROLLMENT_MASTER'     => $PK_ENROLLMENT_MASTER,
                    'PK_ENROLLMENT_BILLING '   => $PK_ENROLLMENT_BILLING,
                    'TRANSACTION_TYPE'         => 'Billing',
                    'ENROLLMENT_LEDGER_PARENT' => 0,
                    'DUE_DATE'                 => date('Y-m-d'),
                    'BILLED_AMOUNT'            => $misc_amount,
                    'PAID_AMOUNT'              => 0,
                    'BALANCE'                  => $misc_amount,
                    'IS_PAID'                  => 0,
                    'STATUS'                   => 'A',
                    'IS_DOWN_PAYMENT'          => 0,
                ];
                db_perform_account('DOA_ENROLLMENT_LEDGER', $BILLING_LEDGER_DATA, 'insert');

                if ($row_created_enrollment) {
                    $misc_rows[] = "Line $lineNumber — misc enrollment for " . htmlspecialchars($email) . " ($" . number_format($misc_amount, 2) . " from account balance)";
                } else {
                    $balance_only_rows[] = "Line $lineNumber — balance-only enrollment for " . htmlspecialchars($email) . " ($" . number_format($misc_amount, 2) . " owed)";
                }
                $rows_created++;
            }
        }

        $lineNumber++;
    }
    fclose($csvFile);

    $msg_parts = ["CSV processed successfully. Enrollments created: " . $rows_created . ". Rows processed: " . ($lineNumber - 1) . "."];

    if (!empty($created_rows)) {
        $msg_parts[] = "<br><br><b>Services / scheduling codes checked for location " . intval($PK_LOCATION) . ":</b><br>" . implode('<br>', $created_rows);
    }
    if (!empty($misc_rows)) {
        $msg_parts[] = "<br><br><b>Wallet Credits Added:</b><br>" . implode('<br>', $misc_rows);
    }
    if (!empty($balance_only_rows)) {
        $msg_parts[] = "<br><br><b>Miscellaneous Debts Created:</b><br>" . implode('<br>', $balance_only_rows);
    }
    if (!empty($duplicate_rows)) {
        $msg_parts[] = "<br><br><b>Skipped (already imported today):</b><br>" . implode('<br>', $duplicate_rows);
    }
    if (!empty($skipped_rows)) {
        $msg_parts[] = "<br><br><b>Warnings / Skipped:</b><br>" . implode('<br>', $skipped_rows);
    }

    $upload_success = implode('', $msg_parts);
}

// =====================================================================
// PAYMENT SCHEDULE UPLOAD
// =====================================================================

function handlePaymentScheduleUpload()
{
    global $db, $db_account, $PK_ACCOUNT_MASTER;
    global $upload_error, $upload_success;

    $account_data = $db->Execute("SELECT DB_NAME FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER));
    if (!$account_data || $account_data->RecordCount() == 0) {
        $upload_error = "Account configuration not found.";
        return;
    }
    $DB_NAME = $account_data->fields['DB_NAME'];
    if (empty($DB_NAME)) {
        $upload_error = "Account database name missing.";
        return;
    }

    require_once('../global/common_functions_account.php');
    $account_database = $DB_NAME;
    $db_account = new queryFactory();
    if ($_SERVER['HTTP_HOST'] == 'localhost') {
        $db_account->connect('localhost', 'root', '', $account_database);
    } else {
        $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $account_database);
    }
    if (mysqli_connect_error()) {
        $upload_error = "Account DB connection failed.";
        return;
    }

    $PK_LOCATION = intval($_POST['PK_LOCATION'] ?? 0);
    if ($PK_LOCATION <= 0) {
        $upload_error = "Please select a location.";
        return;
    }

    $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$csvFile) {
        $upload_error = "Could not open uploaded file.";
        return;
    }

    $bom = fread($csvFile, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($csvFile);
    }

    // ---- Header map (case-insensitive, BOM-safe, alias-tolerant) ----
    $headerRow = fgetcsv($csvFile, 10000, ",");
    if (!$headerRow) {
        fclose($csvFile);
        $upload_error = "CSV is empty or unreadable.";
        return;
    }

    if (isset($headerRow[0])) {
        $headerRow[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headerRow[0]);
    }

    $normalize = function ($s) {
        $s = trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $s));
        $s = preg_replace('/\s+/', ' ', $s);
        $s = str_replace(['（', '）'], ['(', ')'], $s);
        $s = str_replace(['–', '—'], '-', $s);
        return strtoupper($s);
    };

    $col_map = [];
    foreach ($headerRow as $index => $colName) {
        $col_map[$normalize($colName)] = $index;
    }

    $aliases = [
        'CLIENT_ID'  => ['CLIENT_ID', 'CLIENT ID', 'MINDBODY_CLIENT_ID', 'MINDBODY CLIENT ID', 'CUSTOMER_ID', 'CUSTOMER ID'],
        'ENROLLMENT' => ['ENROLLMENT NAME', 'ENROLLMENT_NAME', 'ENROLLMENT'],
        'DUE_DATE'   => ['DUE DATE', 'DUEDATE', 'DUE DATE (DD-MM-YYYY)', 'DUE DATE (DD/MM/YYYY)'],
        'AMOUNT'     => ['AMOUNT', 'AMOUNT (TAX INCLUDED)', 'AMOUNT (TAX INCL)', 'AMOUNT (INCL. TAX)', 'PAYMENT AMOUNT'],
        'AUTO_PAY'   => ['AUTO PAY', 'AUTO_PAY', 'AUTOPAY', 'AUTO-PAY', 'AUTO PAY (Y/N)', 'AUTO_PAY (Y/N)', 'AUTO-PAY (Y/N)'],
        'NOTE'       => ['NOTE', 'NOTES', 'MEMO'],
    ];

    $field_idx = [];
    $missing   = [];
    foreach ($aliases as $field => $names) {
        $found = null;
        foreach ($names as $n) {
            if (isset($col_map[$n])) {
                $found = $col_map[$n];
                break;
            }
        }
        if ($found === null) $missing[] = $field;
        else                 $field_idx[$field] = $found;
    }

    if (!empty($missing)) {
        fclose($csvFile);
        $upload_error = "Missing required column(s): " . implode(', ', $missing)
            . ". Headers found: " . implode(' | ', array_map('htmlspecialchars', $headerRow));
        return;
    }

    // ---- Parse all rows ----
    $rows = [];
    $lineNumber = 2;
    while (($getData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
        if (empty($getData) || (count($getData) == 1 && trim($getData[0]) === '')) {
            $lineNumber++;
            continue;
        }
        if (count($getData) < count($headerRow)) {
            $getData = array_pad($getData, count($headerRow), '');
        }
        $rows[] = [
            'rowIndex'   => $lineNumber,
            'client_id'  => trim($getData[$field_idx['CLIENT_ID']] ?? ''),
            'enrollment' => trim($getData[$field_idx['ENROLLMENT']] ?? ''),
            'due_date'   => trim($getData[$field_idx['DUE_DATE']] ?? ''),
            'amount'     => trim($getData[$field_idx['AMOUNT']] ?? ''),
            'auto_pay'   => strtoupper(trim($getData[$field_idx['AUTO_PAY']] ?? '')),
            'note'       => isset($field_idx['NOTE']) ? trim($getData[$field_idx['NOTE']] ?? '') : '',
        ];
        $lineNumber++;
    }
    fclose($csvFile);

    if (empty($rows)) {
        $upload_error = "No data rows found in the CSV.";
        return;
    }

    $results  = uploadPaymentSchedule($db, $db_account, $PK_LOCATION, $rows);

    $loaded           = [];
    $rejected         = [];
    $missingCardCount = 0;

    foreach ($results as $r) {
        if ($r['ok']) {
            $loaded[] = $r['message'];
            if (!empty($r['needs_card'])) $missingCardCount++;
        } else {
            $rejected[] = $r['message'];
        }
    }

    $msg_parts = ["Payment Schedule processed. Enrollments loaded: " . count($loaded)
        . ", rejected: " . count($rejected) . "."];

    if ($missingCardCount > 0) {
        $msg_parts[] = "<br><br><b>{$missingCardCount} enrollment(s) need a card before auto pay can be turned on.</b>";
    }

    if (!empty($loaded)) {
        $msg_parts[] = "<br><br><b>Loaded:</b><br>• " . implode('<br>• ', array_map('htmlspecialchars', $loaded));
    }
    if (!empty($rejected)) {
        $msg_parts[] = "<br><br><b>Rejected (not loaded):</b><br>• " . implode('<br>• ', array_map('htmlspecialchars', $rejected));
    }

    $upload_success = implode('', $msg_parts);
}

function resolveEnrollmentForSchedule($db, $db_account, $PK_ACCOUNT_MASTER, $PK_LOCATION, $CLIENT_ID, $ENROLLMENT_NAME)
{
    $CLIENT_ID_INT = (int)$CLIENT_ID;
    if ($CLIENT_ID_INT <= 0) {
        return [false, "CLIENT_ID '{$CLIENT_ID}' is not a valid numeric ID", null];
    }
    if ($CLIENT_ID_INT > 100000000) {
        return [false, "CLIENT_ID '{$CLIENT_ID}' exceeds the allowed maximum (100000000)", null];
    }

    // 1. Master DB: find user matching this UNIQUE_ID and PRIMARY_LOCATION_ID
    $um = $db->Execute("
        SELECT U.PK_USER, UM.PK_USER_MASTER
        FROM DOA_USERS U
        INNER JOIN DOA_USER_MASTER UM ON UM.PK_USER = U.PK_USER
        WHERE U.UNIQUE_ID = " . $CLIENT_ID_INT . "
          AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
          AND UM.PRIMARY_LOCATION_ID = " . intval($PK_LOCATION) . "
        LIMIT 1
    ");

    if (!$um || $um->RecordCount() == 0) {
        return [false, "CLIENT_ID {$CLIENT_ID} not found (no user profile for UNIQUE_ID {$CLIENT_ID_INT} at location {$PK_LOCATION})", null];
    }

    $PK_USER        = (int)$um->fields['PK_USER'];          // <-- needed for card lookup
    $PK_USER_MASTER = (int)$um->fields['PK_USER_MASTER'];

    // 2. Account DB: find active enrollment by name
    $enr = $db_account->Execute("
        SELECT PK_ENROLLMENT_MASTER
        FROM DOA_ENROLLMENT_MASTER
        WHERE PK_USER_MASTER = " . $PK_USER_MASTER . "
          AND ENROLLMENT_NAME = '" . addslashes($ENROLLMENT_NAME) . "'
          AND PK_LOCATION    = " . intval($PK_LOCATION) . "
          AND STATUS         = 'A'
        ORDER BY PK_ENROLLMENT_MASTER DESC
        LIMIT 1
    ");

    if (!$enr || $enr->RecordCount() == 0) {
        return [false, "Enrollment '{$ENROLLMENT_NAME}' not found for CLIENT_ID {$CLIENT_ID} at this location", null];
    }

    // Return enrollment + PK_USER (for card lookup) + PK_USER_MASTER (for context)
    return [true, (int)$enr->fields['PK_ENROLLMENT_MASTER'], [
        'PK_USER'        => $PK_USER,
        'PK_USER_MASTER' => $PK_USER_MASTER,
    ]];
}

function uploadPaymentSchedule($db, $db_account, $PK_LOCATION, array $rows)
{
    global $PK_ACCOUNT_MASTER;
    $results = [];

    $grouped = [];
    foreach ($rows as $r) {
        $key = strtoupper($r['client_id']) . '||' . $r['enrollment'];

        if ($r['client_id'] === '' || $r['enrollment'] === '') {
            $results[] = ['ok' => false, 'message' => "Line {$r['rowIndex']}: missing CLIENT_ID or Enrollment Name"];
            continue;
        }
        if (!in_array($r['auto_pay'], ['Y', 'N'], true)) {
            $results[] = ['ok' => false, 'message' => "Line {$r['rowIndex']}: Auto Pay must be Y or N (got '{$r['auto_pay']}')"];
            continue;
        }

        $grouped[$key]['client_id']      = $r['client_id'];
        $grouped[$key]['enrollment']     = $r['enrollment'];
        $grouped[$key]['auto_pay_set'][] = $r['auto_pay'];
        $grouped[$key]['rows'][] = [
            'rowIndex' => $r['rowIndex'],
            'due_date' => $r['due_date'],
            'amount'   => (float)str_replace(['$', ','], '', $r['amount']),
            'note'     => $r['note'],
        ];
    }

    foreach ($grouped as $g) {
        $client     = $g['client_id'];
        $name       = $g['enrollment'];
        $label      = "Enrollment '{$name}' (client {$client})";

        list($resolved, $payload, $ids) = resolveEnrollmentForSchedule(
            $db,
            $db_account,
            $PK_ACCOUNT_MASTER,
            $PK_LOCATION,
            $client,
            $name
        );
        if (!$resolved) {
            $results[] = ['ok' => false, 'message' => $label . ' rejected: ' . $payload];
            continue;
        }
        $PK_ENROLLMENT_MASTER = $payload;
        $PK_USER              = $ids['PK_USER'];

        $autoPayValues = array_unique($g['auto_pay_set']);
        if (count($autoPayValues) !== 1) {
            $results[] = ['ok' => false, 'message' => $label . ' rejected: Auto Pay is not consistent across rows (found: ' . implode(',', $autoPayValues) . ')'];
            continue;
        }
        $ACTIVE_AUTO_PAY = ($autoPayValues[0] === 'Y') ? 1 : 0;

        $scheduleSum = 0.0;
        $parsedRows  = [];
        $dateError   = false;
        foreach ($g['rows'] as $r) {
            $d = DateTime::createFromFormat('d-m-Y', $r['due_date']);
            if (!$d || $d->format('d-m-Y') !== $r['due_date']) {
                $results[] = ['ok' => false, 'message' => $label . " rejected: invalid Due Date '{$r['due_date']}' on line {$r['rowIndex']} (expected DD-MM-YYYY)"];
                $dateError = true;
                break;
            }
            $scheduleSum += $r['amount'];
            $parsedRows[] = [
                'due_date' => $d->format('Y-m-d'),
                'amount'   => round($r['amount'], 2),
                'note'     => $r['note'],
            ];
        }
        if ($dateError) continue;

        // 1. Get the total Amount (FINAL_AMOUNT of active services)
        $totalRes = $db_account->Execute("
            SELECT SUM(FINAL_AMOUNT) AS TOTAL_AMOUNT
            FROM DOA_ENROLLMENT_SERVICE
            WHERE PK_ENROLLMENT_MASTER = " . intval($PK_ENROLLMENT_MASTER) . "
              AND STATUS = 'A'
        ");
        $totalAmount = (float)($totalRes->fields['TOTAL_AMOUNT'] ?? 0);

        // 2. Get the total Paid (Sum of successful payments)
        $paidRes = $db_account->Execute("
            SELECT SUM(AMOUNT) AS TOTAL_PAID
            FROM DOA_ENROLLMENT_PAYMENT
            WHERE PK_ENROLLMENT_MASTER = " . intval($PK_ENROLLMENT_MASTER) . "
              AND PAYMENT_STATUS = 'Success'
        ");
        $totalPaid = (float)($paidRes->fields['TOTAL_PAID'] ?? 0);

        // 3. Calculate the open balance
        $openBalance = $totalAmount - $totalPaid;
        if ($openBalance < 0) $openBalance = 0; // Prevent negative balance edge cases

        // 4. Compare schedule total with open balance
        if (abs($scheduleSum - $openBalance) > 0.01) {
            $results[] = [
                'ok'             => false,
                'message'        => $label . ' rejected: schedule total ' . number_format($scheduleSum, 2, '.', '') .
                    ' does not match open Balance ' . number_format($openBalance, 2, '.', '') .
                    ' (Amount ' . number_format($totalAmount, 2, '.', '') .
                    ', Paid ' . number_format($totalPaid, 2, '.', '') . ')',
                'schedule_total' => $scheduleSum,
                'open_balance'   => $openBalance,
            ];
            continue;
        }

        $db_account->Execute("
            DELETE FROM DOA_ENROLLMENT_LEDGER
            WHERE PK_ENROLLMENT_MASTER = " . intval($PK_ENROLLMENT_MASTER) . "
              AND TRANSACTION_TYPE = 'Billing'
              AND IS_DOWN_PAYMENT = 0
        ");

        $billing = $db_account->Execute("
            SELECT PK_ENROLLMENT_BILLING
            FROM DOA_ENROLLMENT_BILLING
            WHERE PK_ENROLLMENT_MASTER = " . intval($PK_ENROLLMENT_MASTER) . "
            ORDER BY PK_ENROLLMENT_BILLING DESC
            LIMIT 1
        ");

        $BILLING_DATA = [
            'ACTUAL_AMOUNT'     => $totalAmount,
            'DOWN_PAYMENT'      => 0,
            'BALANCE_PAYABLE'   => $openBalance,
            'TOTAL_AMOUNT'      => $openBalance,
            'SUB_TOTAL'         => $totalAmount, // Added: Required NOT NULL column
            'SALES_TAX'         => 0,            // Added: Force Tax to 0
            'PAYMENT_METHOD'    => 'Flexible Payments',
            'NUMBER_OF_PAYMENT' => count($parsedRows),
            'FIRST_DUE_DATE'    => $parsedRows[0]['due_date'],
        ];

        if ($billing && $billing->RecordCount() > 0) {
            $PK_ENROLLMENT_BILLING = (int)$billing->fields['PK_ENROLLMENT_BILLING'];

            db_perform_account(
                'DOA_ENROLLMENT_BILLING',
                $BILLING_DATA,
                'update',
                " PK_ENROLLMENT_BILLING = " . $PK_ENROLLMENT_BILLING
            );
        } else {
            unset($BILLING_DATA['PK_ENROLLMENT_BILLING']);
            $BILLING_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $BILLING_DATA['BILLING_REF']          = '';
            $BILLING_DATA['BILLING_DATE']         = date('Y-m-d');
            $BILLING_DATA['DISCOUNT']             = 0;
            $BILLING_DATA['PAYMENT_TERM']         = '';
            $BILLING_DATA['INSTALLMENT_AMOUNT']   = 0;
            $BILLING_DATA['CREATED_BY']           = $_SESSION['PK_USER'];
            $BILLING_DATA['CREATED_ON']           = date('Y-m-d H:i');
            db_perform_account('DOA_ENROLLMENT_BILLING', $BILLING_DATA, 'insert');
            $PK_ENROLLMENT_BILLING = $db_account->insert_ID();
        }

        $balance = 0.0;
        $inserted = 0;
        foreach ($parsedRows as $pr) {
            $balance += $pr['amount'];
            $LEDGER = [
                'TRANSACTION_TYPE'         => 'Billing',
                'ENROLLMENT_LEDGER_PARENT' => 0,
                'PK_ENROLLMENT_MASTER'     => $PK_ENROLLMENT_MASTER,
                'PK_ENROLLMENT_BILLING'    => $PK_ENROLLMENT_BILLING,
                'DUE_DATE'                 => $pr['due_date'],
                'BILLED_AMOUNT'            => $pr['amount'],
                'PAID_AMOUNT'              => 0.00,
                'BALANCE'                  => $balance,
                'IS_PAID'                  => 0,
                'IS_DOWN_PAYMENT'          => 0,
                'STATUS'                   => 'A',
            ];
            db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER, 'insert');
            $inserted++;
        }

        $ENR_UPDATE = ['ACTIVE_AUTO_PAY' => $ACTIVE_AUTO_PAY];
        $autoPayStatusMsg = 'auto-pay OFF';

        if ($ACTIVE_AUTO_PAY == 1) {
            // Look up a card on file for this user (DOA_CUSTOMER_PAYMENT_INFO.PK_USER = DOA_USERS.PK_USER)
            $cardRes = $db_account->Execute("
                SELECT CUSTOMER_PAYMENT_ID
                FROM DOA_CUSTOMER_PAYMENT_INFO
                WHERE PK_USER = " . intval($PK_USER) . "
                ORDER BY PK_CUSTOMER_PAYMENT_INFO DESC
                LIMIT 1
            ");
            $card = ($cardRes && $cardRes->RecordCount() > 0)
                ? trim((string)$cardRes->fields['CUSTOMER_PAYMENT_ID'])
                : '';

            if ($card !== '') {
                $ENR_UPDATE['PAYMENT_METHOD_ID'] = $card;
                $autoPayStatusMsg = 'auto-pay ON';
            } else {
                // No card: do NOT turn the switch on
                $ENR_UPDATE['ACTIVE_AUTO_PAY']   = 0;
                $ENR_UPDATE['PAYMENT_METHOD_ID'] = '';
                $autoPayStatusMsg = 'auto-pay requested, no card on file, switch left OFF';
            }
        } else {
            // Explicit N → clear stale method id
            $ENR_UPDATE['PAYMENT_METHOD_ID'] = '';
        }

        db_perform_account(
            'DOA_ENROLLMENT_MASTER',
            $ENR_UPDATE,
            'update',
            " PK_ENROLLMENT_MASTER = " . intval($PK_ENROLLMENT_MASTER)
        );

        $results[] = [
            'ok'        => true,
            'message'   => $label . ': ' . $inserted . ' payment(s), total ' .
                number_format($scheduleSum, 2, '.', '') . ', ' . $autoPayStatusMsg,
            'needs_card' => ($ACTIVE_AUTO_PAY == 1 && $autoPayStatusMsg === 'auto-pay requested, no card on file, switch left OFF'),
        ];
    }

    return $results;
}


/**
 * ================================================================
 * HANDLER: Appointments
 * ================================================================
 */
function handleAppointmentsUpload()
{
    global $db, $PK_ACCOUNT_MASTER;
    global $upload_error, $upload_success;

    $account_data = $db->Execute("SELECT DB_NAME FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = " . $PK_ACCOUNT_MASTER);
    if (!$account_data || $account_data->RecordCount() == 0) {
        $upload_error = "Account configuration not found.";
        return;
    }
    $DB_NAME = $account_data->fields['DB_NAME'];
    if (empty($DB_NAME)) {
        $upload_error = "Account database name missing.";
        return;
    }

    require_once('../global/common_functions_account.php');
    $account_database = $DB_NAME;
    $db_account = new queryFactory();
    if ($_SERVER['HTTP_HOST'] == 'localhost') {
        $db_account->connect('localhost', 'root', '', $account_database);
    } else {
        $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $account_database);
    }
    if (mysqli_connect_error()) {
        $upload_error = "Account DB connection failed.";
        return;
    }

    $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$csvFile) {
        $upload_error = "Could not open uploaded file.";
        return;
    }

    $bom = fread($csvFile, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($csvFile);
    }

    $PK_LOCATION = $_POST['PK_LOCATION'];

    $IDX_MINDBODY_CLIENT_ID  = 0;
    $IDX_GROUP_NAME          = 6;
    $IDX_DATE                = 11;
    $IDX_START_TIME          = 12;
    $IDX_END_TIME            = 13;
    $IDX_PK_APPOINTMENT_ST   = 14;
    $IDX_NO_SHOW             = 15;
    $IDX_COMMENT             = 16;
    $IDX_INTERNAL_COMMENT    = 17;
    $IDX_IS_PAID             = 24;
    $IDX_IS_CHARGED          = 25;
    $IDX_APPOINTMENT_TYPE    = 26;
    $IDX_SERVICE_PROVIDER    = 36;
    $IDX_SP_EMAIL            = 37;
    $IDX_SERVICE_CODE        = 38;
    $IDX_SCHEDULING_CODE     = 39;

    $skipped_rows = [];
    $warn_rows    = [];
    $dup_rows     = [];
    $imported     = ['NORMAL' => 0, 'AD-HOC' => 0, 'DEMO' => 0, 'GROUP' => 0, 'TODO' => 0];

    $lineNumber = 1;

    // =====================================================
    // SERVICE LOOKUP (by text code)
    // =====================================================
    $findServiceByCode = function ($db_account, $PK_LOCATION, $service_code) {
        $code_safe = addslashes($service_code);
        $loc_safe  = intval($PK_LOCATION);
        return $db_account->Execute("
            SELECT SM.PK_SERVICE_MASTER, SM.SERVICE_NAME,
                   SC.PK_SERVICE_CODE, SC.SERVICE_CODE, SC.IS_GROUP
            FROM DOA_SERVICE_MASTER SM
            INNER JOIN DOA_SERVICE_CODE SC ON SC.PK_SERVICE_MASTER = SM.PK_SERVICE_MASTER
            WHERE SC.SERVICE_CODE = '$code_safe'
              AND SM.ACTIVE = 1 AND SM.IS_DELETED = 0
            ORDER BY (SC.PK_LOCATION = $loc_safe) DESC,
                     (SM.PK_LOCATION = $loc_safe) DESC,
                     SC.PK_SERVICE_CODE DESC
            LIMIT 1
        ");
    };

    // =====================================================
    // SCHEDULING CODE LOOKUP (by text code or name)
    // =====================================================
    $findSchedulingCodeByName = function ($db_account, $PK_LOCATION, $sched_code) {
        $code_safe = addslashes($sched_code);
        return $db_account->Execute("
            SELECT PK_SCHEDULING_CODE
            FROM DOA_SCHEDULING_CODE
            WHERE (SCHEDULING_CODE = '$code_safe' OR SCHEDULING_NAME = '$code_safe')
              AND (PK_LOCATION = " . intval($PK_LOCATION) . " OR PK_LOCATION IS NULL)
            ORDER BY PK_LOCATION DESC
            LIMIT 1
        ");
    };

    $group_cache = [];

    while (($getData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
        if ($lineNumber === 1) {
            $lineNumber++;
            continue;
        }

        if (count($getData) < 5) {
            $lineNumber++;
            continue;
        }

        // =====================================================
        // SCHEDULING CODE — from CSV Text (e.g. PRI45, STAFF)
        // =====================================================
        $sched_label = trim($getData[$IDX_SCHEDULING_CODE] ?? '');
        $PK_SCHEDULING_CODE = 0;

        if ($sched_label !== '') {
            $sched_row = $findSchedulingCodeByName($db_account, $PK_LOCATION, $sched_label);
            if ($sched_row && $sched_row->RecordCount() > 0) {
                $PK_SCHEDULING_CODE = $sched_row->fields['PK_SCHEDULING_CODE'];
            }
        }

        if ($PK_SCHEDULING_CODE == 0) {
            $skipped_rows[] = "Line $lineNumber — scheduling code '{$sched_label}' not found in location {$PK_LOCATION}";
            $lineNumber++;
            continue;
        }

        // Read the appointment type from the file (Index 26)
        $csv_appt_type = strtoupper(trim($getData[$IDX_APPOINTMENT_TYPE] ?? ''));

        // Is this a To-Do / Staff Block?
        // Check the explicit APPOINTMENT_TYPE first, then fallback to checking if the schedule code starts with STAFF
        $is_todo = ($csv_appt_type === 'TODO') || (strpos(strtoupper($sched_label), 'STAFF') === 0);

        // =====================================================
        // CUSTOMER (Optional for To-Dos)
        // =====================================================
        $mb_id_raw = trim($getData[$IDX_MINDBODY_CLIENT_ID] ?? '');
        $mb_id_int = ($mb_id_raw === '') ? 0 : (int)$mb_id_raw;

        if ($mb_id_int > 100000000) {
            $skipped_rows[] = "Line $lineNumber — MINDBODY_CLIENT_ID '{$mb_id_raw}' exceeds the allowed maximum (100000000); row rejected.";
            $lineNumber++;
            continue;
        }

        $PK_USER = 0;
        $PK_USER_MASTER = 0;

        if ($mb_id_int > 0) {
            $cust = $db->Execute("
                SELECT U.PK_USER, UM.PK_USER_MASTER
                FROM DOA_USERS U
                INNER JOIN DOA_USER_MASTER UM ON U.PK_USER = UM.PK_USER
                WHERE U.UNIQUE_ID = " . $mb_id_int . "
                  AND UM.PRIMARY_LOCATION_ID = " . intval($PK_LOCATION) . "
                  AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
                LIMIT 1
            ");
            if ($cust && $cust->RecordCount() > 0) {
                $PK_USER        = $cust->fields['PK_USER'];
                $PK_USER_MASTER = $cust->fields['PK_USER_MASTER'];
            } else if (!$is_todo) {
                // If it's a regular lesson, we NEED the customer
                $skipped_rows[] = "Line $lineNumber — no customer with MINDBODY_CLIENT_ID {$mb_id_int} in location {$PK_LOCATION}";
                $lineNumber++;
                continue;
            }
        } else if (!$is_todo && strtoupper(trim($getData[$IDX_GROUP_NAME] ?? '')) === '') {
            // Missing ID on a regular lesson (and it's not a group class)
            $skipped_rows[] = "Line $lineNumber — missing MINDBODY_CLIENT_ID";
            $lineNumber++;
            continue;
        }

        // =====================================================
        // SERVICE PROVIDER
        // =====================================================
        $sp_email = trim($getData[$IDX_SP_EMAIL] ?? '');
        $sp_name  = trim($getData[$IDX_SERVICE_PROVIDER] ?? '');
        $PK_SERVICE_PROVIDER = 0;

        // Try by Email first (Strictly checking Staff roles)
        if ($sp_email !== '') {
            $sp_email_esc = addslashes($sp_email);
            $sp = $db->Execute("
                SELECT U.PK_USER
                FROM DOA_USERS U
                INNER JOIN DOA_USER_LOCATION UL ON U.PK_USER = UL.PK_USER
                INNER JOIN DOA_USER_ROLES UR ON U.PK_USER = UR.PK_USER
                WHERE U.EMAIL_ID = '$sp_email_esc'
                  AND UL.PK_LOCATION = " . intval($PK_LOCATION) . "
                  AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
                  AND UR.PK_ROLES NOT IN (4) -- 4 is typically Customer role
                LIMIT 1
            ");
            if ($sp && $sp->RecordCount() > 0) {
                $PK_SERVICE_PROVIDER = $sp->fields['PK_USER'];
            }
        }

        // Fallback to Name (Strictly checking Staff roles)
        if ($PK_SERVICE_PROVIDER == 0 && $sp_name !== '') {
            $parts = preg_split('/\s+/', $sp_name, 2);
            $fn = addslashes($parts[0]);
            $ln = isset($parts[1]) ? addslashes($parts[1]) : '';
            $sp = $db->Execute("
                SELECT U.PK_USER
                FROM DOA_USERS U
                INNER JOIN DOA_USER_LOCATION UL ON U.PK_USER = UL.PK_USER
                INNER JOIN DOA_USER_ROLES UR ON U.PK_USER = UR.PK_USER
                WHERE U.FIRST_NAME = '$fn' AND U.LAST_NAME = '$ln'
                  AND UL.PK_LOCATION = " . intval($PK_LOCATION) . "
                  AND U.PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
                  AND UR.PK_ROLES NOT IN (4)
                LIMIT 1
            ");
            if ($sp && $sp->RecordCount() > 0) {
                $PK_SERVICE_PROVIDER = $sp->fields['PK_USER'];
            }
        }

        if ($PK_SERVICE_PROVIDER == 0) {
            $skipped_rows[] = "Line $lineNumber — service provider not found for '{$sp_name}' / '{$sp_email}'";
            $lineNumber++;
            continue;
        }

        // =====================================================
        // DATE / TIME
        // =====================================================
        $date       = normalizeImportDate($getData[$IDX_DATE] ?? '');
        $start_time = trim($getData[$IDX_START_TIME] ?? '');
        $end_time   = trim($getData[$IDX_END_TIME] ?? '');
        if ($date === '' || $start_time === '' || $end_time === '') {
            $skipped_rows[] = "Line $lineNumber — missing date/time (date='{$getData[$IDX_DATE]}', start='{$start_time}')";
            $lineNumber++;
            continue;
        }

        // =====================================================
        // SERVICE CODE — from CSV Text
        // =====================================================
        $csv_svc = strtoupper(trim($getData[$IDX_SERVICE_CODE] ?? ''));
        if ($csv_svc === '') $csv_svc = 'PRI'; // default to private

        $svc_details = $findServiceByCode($db_account, $PK_LOCATION, $csv_svc);

        // If no service is found, and it's NOT a To-Do, force it to use the MISC service
        // To-Dos don't need a service, they go to DOA_SPECIAL_APPOINTMENT
        if (!$is_todo && (!$svc_details || $svc_details->RecordCount() == 0)) {
            $svc_details = $findServiceByCode($db_account, $PK_LOCATION, 'MISC');
            if (!$svc_details || $svc_details->RecordCount() == 0) {
                $skipped_rows[] = "Line $lineNumber — Service code '{$csv_svc}' or 'MISC' not found in location {$PK_LOCATION}";
                $lineNumber++;
                continue;
            }
        }

        $PK_SERVICE_MASTER = $svc_details ? $svc_details->fields['PK_SERVICE_MASTER'] : 0;
        $PK_SERVICE_CODE   = $svc_details ? $svc_details->fields['PK_SERVICE_CODE'] : 0;
        $is_group_svc      = $svc_details ? (int)$svc_details->fields['IS_GROUP'] : 0;

        // =====================================================
        // ENROLLMENT LINK (Respects APPOINTMENT_TYPE from CSV)
        // =====================================================
        $PK_ENROLLMENT_MASTER = 0;
        $PK_ENROLLMENT_SERVICE = 0;

        // Default to AD-HOC, but if the file says NORMAL, we'll try to find the enrollment
        $derived_type = 'AD-HOC';

        if (!$is_todo && $PK_USER_MASTER > 0 && $csv_appt_type === 'NORMAL') {
            $enr = $db_account->Execute("
                SELECT EM.PK_ENROLLMENT_MASTER,
                       ES.PK_ENROLLMENT_SERVICE,
                       ES.NUMBER_OF_SESSION,
                       (SELECT COUNT(*) FROM DOA_APPOINTMENT_MASTER AM
                         WHERE AM.PK_ENROLLMENT_SERVICE = ES.PK_ENROLLMENT_SERVICE
                           AND AM.PK_APPOINTMENT_STATUS = 2) AS USED
                FROM DOA_ENROLLMENT_MASTER EM
                INNER JOIN DOA_ENROLLMENT_SERVICE ES ON ES.PK_ENROLLMENT_MASTER = EM.PK_ENROLLMENT_MASTER
                WHERE EM.PK_USER_MASTER = " . intval($PK_USER_MASTER) . "
                  AND EM.PK_LOCATION    = " . intval($PK_LOCATION) . "
                  AND EM.STATUS         = 'A'
                  AND ES.PK_SERVICE_CODE = " . intval($PK_SERVICE_CODE) . "
                ORDER BY EM.PK_ENROLLMENT_MASTER DESC, ES.PK_ENROLLMENT_SERVICE DESC
                LIMIT 1
            ");

            if ($enr && $enr->RecordCount() > 0) {
                $remaining = (float)$enr->fields['NUMBER_OF_SESSION'] - (int)$enr->fields['USED'];
                // If the file says NORMAL, and they have lessons left, link it.
                if ($remaining > 0) {
                    $derived_type          = 'NORMAL';
                    $PK_ENROLLMENT_MASTER  = $enr->fields['PK_ENROLLMENT_MASTER'];
                    $PK_ENROLLMENT_SERVICE = $enr->fields['PK_ENROLLMENT_SERVICE'];
                }
            }
        }

        // =====================================================
        // STATUS / FLAGS
        // =====================================================
        $status_pk = (int)($getData[$IDX_PK_APPOINTMENT_ST] ?? 0);
        if ($status_pk <= 0) $status_pk = 1;

        $no_show    = (int)($getData[$IDX_NO_SHOW] ?? 0);
        $is_paid    = (int)($getData[$IDX_IS_PAID] ?? 1);
        $is_charged = (int)($getData[$IDX_IS_CHARGED] ?? 0);
        $comment    = trim($getData[$IDX_COMMENT] ?? '');
        $internal   = trim($getData[$IDX_INTERNAL_COMMENT] ?? '');
        $group_name = trim($getData[$IDX_GROUP_NAME] ?? '');

        if ($is_todo) {
            $is_paid = 0;
            $is_charged = 0;
            $status_pk = 1; // Default scheduled for todo
            $no_show = 0;
        } elseif ($no_show === 1) {
            $status_pk = 4; // Assuming 4 is the PK_APPOINTMENT_STATUS for No Show
            $is_paid = 0;
            $is_charged = 0;
        }

        $is_group = ($is_group_svc === 1) || ($group_name !== '');

        // =====================================================
        // HANDLE TO-DO (SPECIAL APPOINTMENT)
        // =====================================================
        if ($is_todo) {
            // Duplicate check for To-Dos — must include the teacher
            $dup = $db_account->Execute("
        SELECT SA.PK_SPECIAL_APPOINTMENT
        FROM DOA_SPECIAL_APPOINTMENT SA
        INNER JOIN DOA_SPECIAL_APPOINTMENT_USER SAU
                ON SAU.PK_SPECIAL_APPOINTMENT = SA.PK_SPECIAL_APPOINTMENT
        WHERE SA.TITLE         = '" . addslashes($group_name) . "'
          AND SA.DATE          = '" . addslashes($date) . "'
          AND SA.START_TIME    = '" . addslashes($start_time) . "'
          AND SA.PK_LOCATION   = " . intval($PK_LOCATION) . "
          AND SAU.PK_USER      = " . intval($PK_SERVICE_PROVIDER) . "
        LIMIT 1
    ");

            if ($dup && $dup->RecordCount() > 0) {
                $dup_rows[] = "Line $lineNumber — duplicate To-Do on {$date} {$start_time} for teacher {$sp_name}";
                $lineNumber++;
                continue;
            }

            // Combine regular comment and internal comment for the To-Do description
            $todo_description = trim($comment);
            if ($internal !== '') {
                $todo_description = ($todo_description !== '') ? $todo_description . "\n\n" . $internal : $internal;
            }

            // Insert into DOA_SPECIAL_APPOINTMENT
            $SPECIAL_APPOINTMENT_DATA = [
                'STANDING_ID'            => 0,
                'PK_LOCATION'            => $PK_LOCATION,
                'TITLE'                  => $group_name,
                'DATE'                   => $date,
                'ALL_DAY'                => 0,
                'START_TIME'             => $start_time,
                'END_TIME'               => $end_time,
                'PK_SCHEDULING_CODE'     => $PK_SCHEDULING_CODE,
                'DESCRIPTION'            => $todo_description,
                'ACTIVE'                 => 1,
                'PK_APPOINTMENT_STATUS'  => $status_pk,
                'CREATED_BY'             => $_SESSION['PK_USER'],
                'CREATED_ON'             => date("Y-m-d H:i")
            ];

            $insert_ok = db_perform_account('DOA_SPECIAL_APPOINTMENT', $SPECIAL_APPOINTMENT_DATA, 'insert');

            if (!$insert_ok) {
                $warn_rows[] = "Line $lineNumber — could not create To-Do master";
                $lineNumber++;
                continue;
            }

            // Re-fetch the ID (db_perform_account may not expose insert_ID reliably)
            $row_back = $db_account->Execute("
        SELECT PK_SPECIAL_APPOINTMENT
        FROM DOA_SPECIAL_APPOINTMENT
        WHERE PK_LOCATION         = " . intval($PK_LOCATION) . "
          AND PK_SCHEDULING_CODE  = " . intval($PK_SCHEDULING_CODE) . "
          AND DATE                = '" . addslashes($date) . "'
          AND START_TIME          = '" . addslashes($start_time) . "'
          AND TITLE               = '" . addslashes($group_name) . "'
        ORDER BY PK_SPECIAL_APPOINTMENT DESC
        LIMIT 1
    ");

            if (!$row_back || $row_back->RecordCount() == 0) {
                $warn_rows[] = "Line $lineNumber — inserted To-Do but could not re-fetch its PK";
                $lineNumber++;
                continue;
            }

            $PK_SPECIAL_APPOINTMENT = (int)$row_back->fields['PK_SPECIAL_APPOINTMENT'];

            // Link Service Provider in DOA_SPECIAL_APPOINTMENT_USER
            $SPECIAL_APPOINTMENT_USER = [
                'PK_SPECIAL_APPOINTMENT' => $PK_SPECIAL_APPOINTMENT,
                'PK_USER'                => $PK_SERVICE_PROVIDER
            ];

            $user_insert_ok = db_perform_account('DOA_SPECIAL_APPOINTMENT_USER', $SPECIAL_APPOINTMENT_USER, 'insert');

            if (!$user_insert_ok) {
                $warn_rows[] = "Line $lineNumber — To-Do created but failed to link teacher (PK_USER: {$PK_SERVICE_PROVIDER})";
            }

            $imported['TODO']++;
            $lineNumber++;
            continue; // Skip the rest of the loop for To-Dos
        }

        // =====================================================
        // STANDARD APPOINTMENT (NORMAL / GROUP / AD-HOC)
        // =====================================================

        // DUPLICATE CHECK
        $dup = $db_account->Execute("
            SELECT AM.PK_APPOINTMENT_MASTER
            FROM DOA_APPOINTMENT_MASTER AM
            INNER JOIN DOA_APPOINTMENT_CUSTOMER AC ON AC.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER
            INNER JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ASP ON ASP.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER
            WHERE AC.PK_USER_MASTER = " . intval($PK_USER_MASTER) . "
              AND AM.DATE = '" . addslashes($date) . "'
              AND AM.START_TIME = '" . addslashes($start_time) . "'
              AND AM.PK_LOCATION = " . intval($PK_LOCATION) . "
              AND ASP.PK_USER = " . intval($PK_SERVICE_PROVIDER) . "
            LIMIT 1
        ");

        if ($dup && $dup->RecordCount() > 0) {
            $dup_rows[] = "Line $lineNumber — duplicate appointment on {$date} {$start_time}";
            $lineNumber++;
            continue;
        }

        // INSERT MASTER
        $PK_APPOINTMENT_MASTER = 0;

        if ($is_group) {
            $gkey = strtolower($group_name) . '|' . $date . '|' . $start_time . '|' . $PK_SERVICE_MASTER . '|' . $PK_SCHEDULING_CODE;
            if (isset($group_cache[$gkey])) {
                $PK_APPOINTMENT_MASTER = $group_cache[$gkey];
            }
        }

        if ($PK_APPOINTMENT_MASTER == 0) {

            $appointment_type = $is_group ? 'GROUP' : $derived_type;
            $title = $is_group ? $group_name : null;

            $APPT = [
                'PK_ENROLLMENT_MASTER'   => $PK_ENROLLMENT_MASTER,
                'PK_ENROLLMENT_SERVICE'  => $PK_ENROLLMENT_SERVICE,
                'SERIAL_NUMBER'          => 0,
                'STANDING_ID'            => 0,
                'GROUP_NAME'             => $title,
                'PK_SERVICE_MASTER'      => $PK_SERVICE_MASTER,
                'PK_SERVICE_CODE'        => $PK_SERVICE_CODE,
                'PK_SCHEDULING_CODE'     => $PK_SCHEDULING_CODE,
                'PK_LOCATION'            => $PK_LOCATION,
                'DATE'                   => $date,
                'START_TIME'             => $start_time,
                'END_TIME'               => $end_time,
                'PK_APPOINTMENT_STATUS'  => $status_pk,
                'NO_SHOW'                => $no_show,
                'COMMENT'                => $comment,
                'INTERNAL_COMMENT'       => $internal,
                'ACTIVE'                 => 1,
                'STATUS'                 => 'A',
                'IS_PAID'                => $is_paid,
                'IS_CHARGED'             => $is_charged,
                'APPOINTMENT_TYPE'       => $appointment_type,
                'IS_REMINDER_SEND'       => 0,
                'IS_FROM_AI_CALL'        => 0,
                'CREATED_BY'             => $_SESSION['PK_USER'],
                'CREATED_ON'             => date('Y-m-d H:i'),
            ];

            $insert_ok = db_perform_account('DOA_APPOINTMENT_MASTER', $APPT, 'insert');

            if (!$insert_ok) {
                $conn = null;
                if (isset($db_account->connection)) $conn = $db_account->connection;
                elseif (isset($db_account->conn))    $conn = $db_account->conn;
                elseif (isset($db_account->link))    $conn = $db_account->link;
                $mysql_err = $conn ? mysqli_error($conn) : '(no connection handle)';

                error_log("APPT INSERT FAILED line $lineNumber: $mysql_err");
                $warn_rows[] = "Line $lineNumber — could not create appointment master: " . htmlspecialchars($mysql_err);
                $lineNumber++;
                continue;
            }

            $row_back = $db_account->Execute("
                SELECT PK_APPOINTMENT_MASTER
                FROM DOA_APPOINTMENT_MASTER
                WHERE PK_LOCATION         = " . intval($PK_LOCATION) . "
                  AND PK_SERVICE_MASTER   = " . intval($PK_SERVICE_MASTER) . "
                  AND PK_SCHEDULING_CODE  = " . intval($PK_SCHEDULING_CODE) . "
                  AND DATE                = '" . addslashes($date) . "'
                  AND START_TIME          = '" . addslashes($start_time) . "'
                ORDER BY PK_APPOINTMENT_MASTER DESC
                LIMIT 1
            ");

            if (!$row_back || $row_back->RecordCount() == 0) {
                $warn_rows[] = "Line $lineNumber — inserted appointment but could not re-fetch its PK";
                $lineNumber++;
                continue;
            }

            $PK_APPOINTMENT_MASTER = (int)$row_back->fields['PK_APPOINTMENT_MASTER'];

            if ($is_group) {
                $group_cache[$gkey] = $PK_APPOINTMENT_MASTER;
                $imported['GROUP']++;
            } else {
                $imported[$derived_type]++;
            }
        }

        // =====================================================
        // ATTACH CUSTOMER (Only if a customer was found)
        // =====================================================
        if ($PK_USER_MASTER > 0) {
            $already = $db_account->Execute("
                SELECT PK_APPOINTMENT_CUSTOMER
                FROM DOA_APPOINTMENT_CUSTOMER
                WHERE PK_APPOINTMENT_MASTER = " . intval($PK_APPOINTMENT_MASTER) . "
                  AND PK_USER_MASTER = " . intval($PK_USER_MASTER) . "
                LIMIT 1
            ");
            if (!$already || $already->RecordCount() == 0) {
                $APPT_CUST = [
                    'PK_APPOINTMENT_MASTER' => $PK_APPOINTMENT_MASTER,
                    'PK_USER_MASTER'        => $PK_USER_MASTER,
                    'IS_PARTNER'            => 0,
                ];
                db_perform_account('DOA_APPOINTMENT_CUSTOMER', $APPT_CUST, 'insert');
            }
        }

        // =====================================================
        // ATTACH SERVICE PROVIDER
        // =====================================================
        $already_sp = $db_account->Execute("
            SELECT PK_APPOINTMENT_MASTER
            FROM DOA_APPOINTMENT_SERVICE_PROVIDER
            WHERE PK_APPOINTMENT_MASTER = " . intval($PK_APPOINTMENT_MASTER) . "
              AND PK_USER = " . intval($PK_SERVICE_PROVIDER) . "
            LIMIT 1
        ");
        if (!$already_sp || $already_sp->RecordCount() == 0) {
            $APPT_SP = [
                'PK_APPOINTMENT_MASTER' => $PK_APPOINTMENT_MASTER,
                'PK_USER'               => $PK_SERVICE_PROVIDER,
            ];
            db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPT_SP, 'insert');
        }

        // =====================================================
        // ENROLLMENT LINK — only when NORMAL
        // =====================================================
        if ($derived_type === 'NORMAL' && $PK_ENROLLMENT_SERVICE > 0) {
            $already_enr = $db_account->Execute("
                SELECT PK_APPOINTMENT_MASTER
                FROM DOA_APPOINTMENT_ENROLLMENT
                WHERE PK_APPOINTMENT_MASTER = " . intval($PK_APPOINTMENT_MASTER) . "
                  AND PK_USER_MASTER = " . intval($PK_USER_MASTER) . "
                LIMIT 1
            ");
            if (!$already_enr || $already_enr->RecordCount() == 0) {
                $APPT_ENR = [
                    'PK_APPOINTMENT_MASTER' => $PK_APPOINTMENT_MASTER,
                    'PK_USER_MASTER'        => $PK_USER_MASTER,
                    'PK_ENROLLMENT_MASTER'  => $PK_ENROLLMENT_MASTER,
                    'PK_ENROLLMENT_SERVICE' => $PK_ENROLLMENT_SERVICE,
                    'IS_CHARGED'            => $is_charged,
                ];
                db_perform_account('DOA_APPOINTMENT_ENROLLMENT', $APPT_ENR, 'insert');
            }
        }

        $lineNumber++;
    }

    fclose($csvFile);

    // =================================================================
    // REPORT
    // =================================================================
    $total_imported = $imported['NORMAL'] + $imported['AD-HOC'] + $imported['DEMO'] + $imported['GROUP'] + $imported['TODO'];
    $total_skipped  = count($skipped_rows);
    $total_dup      = count($dup_rows);
    $total_warn     = count($warn_rows);

    $skipped_by_reason = [];
    foreach ($skipped_rows as $row) {
        if (preg_match('/^Line \d+ — (.+)$/u', $row, $m)) $reason = $m[1];
        else                                           $reason = $row;

        if (preg_match('/^no customer with MINDBODY_CLIENT_ID (\d+) in location (\d+)$/', $reason, $m)) {
            $cat = "Customer not found by MINDBODY_CLIENT_ID in location " . $m[2];
        } elseif (preg_match("/^SERVICE_CODE '(.+)' \(or '(.+)'\) not found in location (\d+)$/", $reason, $m)) {
            $cat = "Service code not found in location " . $m[3];
        } elseif (preg_match("/^scheduling code '(.+)' not found in location (\d+)$/", $reason, $m)) {
            $cat = "Scheduling code not found in location " . $m[2];
        } elseif (preg_match("/^service provider not found for '(.+)' \/ '(.+)'$/", $reason, $m)) {
            $cat = "Service provider not found";
        } elseif (strpos($reason, 'missing MINDBODY_CLIENT_ID') !== false) {
            $cat = "Missing MINDBODY_CLIENT_ID";
        } elseif (strpos($reason, 'missing date/time') !== false) {
            $cat = "Missing date/time";
        } else {
            $cat = "Other";
        }
        $skipped_by_reason[$cat][] = $row;
    }

    $report  = '<div style="line-height:1.6;">';
    $report .= '<h5 style="margin-top:0;color:#166534;">✅ Appointments CSV processed</h5>';

    $report .= '<table style="border-collapse:collapse;margin-bottom:16px;font-size:0.9rem;">';
    $report .= '<tr><td style="padding:4px 14px 4px 0;font-weight:600;">Total rows imported</td>'
        . '<td style="padding:4px 0;"><b style="color:#39b54a;">' . $total_imported . '</b></td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;">&nbsp;&nbsp;• NORMAL (booked against enrollment)</td>'
        . '<td style="padding:4px 0;">' . $imported['NORMAL'] . '</td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;">&nbsp;&nbsp;• AD-HOC (no lessons left / no enrollment)</td>'
        . '<td style="padding:4px 0;">' . $imported['AD-HOC'] . '</td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;">&nbsp;&nbsp;• DEMO (historical record only)</td>'
        . '<td style="padding:4px 0;">' . $imported['DEMO'] . '</td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;">&nbsp;&nbsp;• GROUP (group class with attendees)</td>'
        . '<td style="padding:4px 0;">' . $imported['GROUP'] . '</td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;">&nbsp;&nbsp;• TODO (staff time blocks)</td>'
        . '<td style="padding:4px 0;">' . $imported['TODO'] . '</td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;font-weight:600;color:#b91c1c;">Total rows skipped</td>'
        . '<td style="padding:4px 0;"><b style="color:#b91c1c;">' . $total_skipped . '</b></td></tr>';
    $report .= '<tr><td style="padding:4px 14px 4px 0;color:#a16207;">Rows skipped as duplicates</td>'
        . '<td style="padding:4px 0;color:#a16207;">' . $total_dup . '</td></tr>';
    if ($total_warn > 0) {
        $report .= '<tr><td style="padding:4px 14px 4px 0;color:#a16207;">Warnings</td>'
            . '<td style="padding:4px 0;color:#a16207;">' . $total_warn . '</td></tr>';
    }
    $report .= '</table>';

    if (!empty($skipped_by_reason)) {
        $report .= '<h6 style="margin-top:18px;margin-bottom:8px;color:#b91c1c;">Why rows were skipped</h6>';
        foreach ($skipped_by_reason as $reason => $rows) {
            $count = count($rows);
            $report .= '<details style="margin-bottom:8px;border:1px solid #fca5a5;border-radius:8px;padding:8px 12px;background:#fef2f2;">';
            $report .= '<summary style="cursor:pointer;font-weight:600;color:#b91c1c;">'
                . htmlspecialchars($reason)
                . ' <span style="background:#fca5a5;color:#7f1d1d;border-radius:999px;padding:1px 8px;font-size:0.75rem;margin-left:6px;">' . $count . '</span>'
                . '</summary>';
            $report .= '<ul style="margin:8px 0 0 0;padding-left:20px;font-size:0.85rem;color:#7f1d1d;max-height:280px;overflow-y:auto;">';
            foreach ($rows as $r) $report .= '<li>' . htmlspecialchars($r) . '</li>';
            $report .= '</ul></details>';
        }
    }

    if (!empty($dup_rows)) {
        $report .= '<details style="margin-top:12px;border:1px solid #fde68a;border-radius:8px;padding:8px 12px;background:#fffbeb;">';
        $report .= '<summary style="cursor:pointer;font-weight:600;color:#a16207;">'
            . 'Duplicates already present in the system'
            . ' <span style="background:#fde68a;color:#78350f;border-radius:999px;padding:1px 8px;font-size:0.75rem;margin-left:6px;">' . count($dup_rows) . '</span>'
            . '</summary>';
        $report .= '<ul style="margin:8px 0 0 0;padding-left:20px;font-size:0.85rem;color:#78350f;max-height:280px;overflow-y:auto;">';
        foreach ($dup_rows as $r) $report .= '<li>' . htmlspecialchars($r) . '</li>';
        $report .= '</ul></details>';
    }

    if (!empty($warn_rows)) {
        $report .= '<details style="margin-top:12px;border:1px solid #93c5fd;border-radius:8px;padding:8px 12px;background:#eff6ff;" open>';
        $report .= '<summary style="cursor:pointer;font-weight:600;color:#1d4ed8;">'
            . 'Warnings'
            . ' <span style="background:#93c5fd;color:#1e3a8a;border-radius:999px;padding:1px 8px;font-size:0.75rem;margin-left:6px;">' . count($warn_rows) . '</span>'
            . '</summary>';
        $report .= '<ul style="margin:8px 0 0 0;padding-left:20px;font-size:0.85rem;color:#1e3a8a;max-height:280px;overflow-y:auto;">';
        foreach ($warn_rows as $r) $report .= '<li>' . $r . '</li>';
        $report .= '</ul></details>';
    }

    $report .= '</div>';

    $upload_success = $report;
}

/**
 * ================================================================
 * HANDLER: Leads
 * ================================================================
 */
function handleLeadsUpload()
{
    global $db, $PK_ACCOUNT_MASTER;
    global $upload_error, $upload_success;

    $PK_LOCATION = intval($_POST['PK_LOCATION'] ?? 0);
    if ($PK_LOCATION <= 0) {
        $upload_error = "Please select a location.";
        return;
    }

    // ---- Load this account's lead statuses (name => PK) ----
    // DOA_LEAD_STATUS is scoped by PK_ACCOUNT_MASTER (not PK_LOCATION),
    // so "statuses of the selected location" == "statuses of the account".
    $statuses_q = $db->Execute("
        SELECT PK_LEAD_STATUS, LEAD_STATUS
        FROM DOA_LEAD_STATUS
        WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . intval($PK_ACCOUNT_MASTER) . "
        ORDER BY DISPLAY_ORDER ASC
    ");
    if (!$statuses_q || $statuses_q->RecordCount() == 0) {
        $upload_error = "No active Lead Status configured for this account. Add at least one under Lead Status settings.";
        return;
    }

    $status_by_name = [];   // lowercased name => PK_LEAD_STATUS
    $fallback_id    = 0;    // "New" status if present, else first active
    $fallback_name  = '';
    $new_id         = 0;
    $first_id       = 0;
    $first_name_txt = '';

    while (!$statuses_q->EOF) {
        $id   = (int)$statuses_q->fields['PK_LEAD_STATUS'];
        $name = trim($statuses_q->fields['LEAD_STATUS']);
        $status_by_name[strtolower($name)] = $id;
        if ($first_id === 0) {
            $first_id = $id;
            $first_name_txt = $name;
        }
        if (strcasecmp($name, 'New') === 0) {
            $new_id = $id;
        }
        $statuses_q->MoveNext();
    }

    if ($new_id > 0) {
        $fallback_id   = $new_id;
        $fallback_name = 'New';
    } else {
        $fallback_id   = $first_id;
        $fallback_name = $first_name_txt;
    }

    // ---- Open CSV ----
    $csvFile = fopen($_FILES['file']['tmp_name'], 'r');
    if (!$csvFile) {
        $upload_error = "Could not open uploaded file.";
        return;
    }
    $bom = fread($csvFile, 3);
    if ($bom !== "\xEF\xBB\xBF") {
        rewind($csvFile);
    }

    // ---- Header map (case-insensitive) ----
    $headerRow = fgetcsv($csvFile, 10000, ",");
    $col_map = [];
    if ($headerRow) {
        foreach ($headerRow as $index => $colName) {
            $cleanName = strtoupper(trim(preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $colName)));
            $col_map[$cleanName] = $index;
        }
    }

    $skipped_rows         = [];
    $created_rows         = [];
    $status_fallback_rows = [];
    $rows_created         = 0;
    $lineNumber           = 2;

    // Normalize "DD-MM-YYYY HH:MM" (or other formats) to "Y-m-d H:i:s".
    $normalizeDateTime = function ($raw) {
        $raw = trim($raw);
        if ($raw === '' || strpos($raw, '0000-00-00') === 0) return date('Y-m-d H:i:s');
        // DD-MM-YYYY [HH:MM]
        if (preg_match('#^(\d{1,2})-(\d{1,2})-(\d{4})(?:\s+(\d{1,2}):(\d{2}))?$#', $raw, $m)) {
            $h = isset($m[4]) ? sprintf('%02d', (int)$m[4]) : '00';
            $i = isset($m[5]) ? sprintf('%02d', (int)$m[5]) : '00';
            // $m[1]=day, $m[2]=month, $m[3]=year
            return sprintf('%04d-%02d-%02d %s:%s:00', $m[3], $m[2], $m[1], $h, $i);
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d H:i:s', $ts) : date('Y-m-d H:i:s');
    };

    // Optional follow-up date: returns 'Y-m-d' or null when blank/unparseable.
    $normalizeFollowUpDate = function ($raw) {
        $raw = trim($raw);
        if ($raw === '' || strpos($raw, '0000-00-00') === 0) return null;
        if (preg_match('#^(\d{1,2})-(\d{1,2})-(\d{4})(?:\s+\d{1,2}:\d{2})?$#', $raw, $m)) {
            // DD-MM-YYYY (with optional time)
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }
        if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $raw, $m)) {
            // MM/DD/YYYY
            return sprintf('%04d-%02d-%02d', $m[3], $m[1], $m[2]);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $raw)) {
            return substr($raw, 0, 10);
        }
        $ts = strtotime($raw);
        return $ts ? date('Y-m-d', $ts) : null;
    };

    $has_follow_up_col = isset($col_map['FOLLOW_UP_DATE']);

    while (($getData = fgetcsv($csvFile, 10000, ",")) !== FALSE) {
        if (empty($getData) || (count($getData) == 1 && trim($getData[0]) === '')) {
            $lineNumber++;
            continue;
        }

        $first_name      = trim($getData[$col_map['FIRST_NAME']        ?? 2]  ?? '');
        $last_name       = trim($getData[$col_map['LAST_NAME']         ?? 3]  ?? '');
        $phone           = trim($getData[$col_map['PHONE']             ?? 4]  ?? '');
        $email           = trim($getData[$col_map['EMAIL_ID']          ?? 5]  ?? '');
        $status_name_raw = trim($getData[$col_map['LEAD_STATUS']       ?? 6]  ?? '');
        $description     = trim($getData[$col_map['DESCRIPTION']       ?? 7]  ?? '');
        $opportunity     = trim($getData[$col_map['OPPORTUNITY_SOURCE'] ?? 8] ?? '');
        $active          = trim($getData[$col_map['ACTIVE']            ?? 9]  ?? '1');
        $remote_addr     = trim($getData[$col_map['REMOTE_ADDRESS']    ?? 10] ?? '');
        $ip_addr         = trim($getData[$col_map['IP_ADDRESS']        ?? 11] ?? '');
        $is_called       = (int)($getData[$col_map['IS_CALLED']              ?? 12] ?? 0);
        $is_appt_created = (int)($getData[$col_map['IS_APPOINTMENT_CREATED'] ?? 13] ?? 0);
        $csv_created_on  = trim($getData[$col_map['CREATED_ON']        ?? 15] ?? '');
        $csv_follow_up   = $has_follow_up_col ? trim($getData[$col_map['FOLLOW_UP_DATE']] ?? '') : '';

        // Skip only if BOTH first and last name are empty.
        if ($first_name === '' && $last_name === '') {
            $skipped_rows[] = "Line $lineNumber — skipped (both First Name and Last Name empty)";
            $lineNumber++;
            continue;
        }

        // Duplicate check against DOA_LEADS only (scoped to location;
        // DOA_LEADS has no PK_ACCOUNT_MASTER column).
        if ($email !== '') {
            $email_esc = addslashes($email);
            $dup = $db->Execute("
                SELECT PK_LEADS FROM DOA_LEADS
                WHERE EMAIL_ID = '$email_esc'
                  AND PK_LOCATION = " . $PK_LOCATION . "
                LIMIT 1
            ");
            if ($dup && $dup->RecordCount() > 0) {
                $skipped_rows[] = "Line $lineNumber — lead with email '{$email}' already exists at this location";
                $lineNumber++;
                continue;
            }
        }

        // ---- Resolve LEAD_STATUS by name (case-insensitive) ----
        $PK_LEAD_STATUS = 0;
        $status_warning = '';
        if ($status_name_raw !== '') {
            $key = strtolower($status_name_raw);
            if (isset($status_by_name[$key])) {
                $PK_LEAD_STATUS = $status_by_name[$key];
            } else {
                $PK_LEAD_STATUS = $fallback_id;
                $status_warning = "Line $lineNumber: status '" . $status_name_raw . "' not found at this location, set to {$fallback_name}";
            }
        } else {
            $PK_LEAD_STATUS = $fallback_id;
            $status_warning = "Line $lineNumber: status blank, set to {$fallback_name}";
        }
        if ($status_warning !== '') {
            $status_fallback_rows[] = $status_warning;
        }

        $active_val = ($active === '0' || strcasecmp($active, 'inactive') === 0) ? 0 : 1;

        // CREATED_ON: file value if parseable, else now (upload date).
        $created_on = $normalizeDateTime($csv_created_on);

        // FOLLOW_UP_DATE: file value if parseable, else NULL (no follow-up date).
        $follow_up_date = $normalizeFollowUpDate($csv_follow_up);

        $LEADS_DATA = [
            'PK_LOCATION'            => $PK_LOCATION,
            'FIRST_NAME'             => $first_name,
            'LAST_NAME'              => $last_name,
            'PHONE'                  => $phone,
            'EMAIL_ID'               => $email,
            'PK_LEAD_STATUS'         => $PK_LEAD_STATUS,
            'DESCRIPTION'            => $description,
            'OPPORTUNITY_SOURCE'     => $opportunity,
            'REMOTE_ADDRESS'         => $remote_addr !== '' ? $remote_addr : $_SERVER['REMOTE_ADDR'],
            'IP_ADDRESS'             => $ip_addr,
            'IS_CALLED'              => $is_called,
            'IS_APPOINTMENT_CREATED' => $is_appt_created,
            'ACTIVE'                 => $active_val,
            'CREATED_BY'             => $_SESSION['PK_USER'],
            'CREATED_ON'             => $created_on,
        ];
        db_perform('DOA_LEADS', $LEADS_DATA, 'insert');
        $PK_LEADS = $db->insert_ID();

        if (!$PK_LEADS) {
            $conn = isset($db->connection) ? $db->connection : (isset($db->link) ? $db->link : null);
            $sql_error = $conn ? mysqli_error($conn) : 'Unknown Error';
            $skipped_rows[] = "Line $lineNumber — DB Error (DOA_LEADS): " . htmlspecialchars($sql_error);
            $lineNumber++;
            continue;
        }

        // Force CREATED_ON explicitly — guards against db_perform/schema overwriting it.
        $db->Execute("UPDATE DOA_LEADS SET CREATED_ON = '" . addslashes($created_on) . "' WHERE PK_LEADS = " . intval($PK_LEADS));

        // Initial status-history row.
        $LEAD_DATE = [
            'PK_LEADS'       => $PK_LEADS,
            'PK_LEAD_STATUS' => $PK_LEAD_STATUS,
            'DATE'           => $follow_up_date, // NULL when blank in CSV
            'COMMENT'        => $description,
            'CREATED_BY'     => $_SESSION['PK_USER'],
            'CREATED_ON'     => $created_on,
        ];
        db_perform('DOA_LEAD_DATE', $LEAD_DATE, 'insert');
        $PK_LEAD_DATE = $db->insert_ID();
        if ($PK_LEAD_DATE) {
            $date_sql = ($follow_up_date === null) ? 'NULL' : "'" . addslashes($follow_up_date) . "'";
            $db->Execute("UPDATE DOA_LEAD_DATE SET CREATED_ON = '" . addslashes($created_on) . "', DATE = $date_sql WHERE PK_LEAD_DATE = " . intval($PK_LEAD_DATE));
        }

        $final_status_label = ($status_name_raw !== '' && isset($status_by_name[strtolower($status_name_raw)]))
            ? $status_name_raw
            : $fallback_name;

        $created_rows[] = "Line $lineNumber — <b>Created:</b> {$first_name} {$last_name}"
            . ($email !== '' ? " ({$email})" : '')
            . " — status: {$final_status_label}"
            . ($follow_up_date !== null ? " — follow-up: {$follow_up_date}" : '');

        $rows_created++;
        $lineNumber++;
    }

    fclose($csvFile);

    // ---- Report ----
    $msg_parts = ["Leads CSV processed. New leads created: " . $rows_created . "."];
    if (!empty($created_rows))         $msg_parts[] = "<br><br><b>Created:</b><br>" . implode('<br>', $created_rows);
    if (!empty($status_fallback_rows)) $msg_parts[] = "<br><br><b>Status fallbacks:</b><br>" . implode('<br>', array_map('htmlspecialchars', $status_fallback_rows));
    if (!empty($skipped_rows))         $msg_parts[] = "<br><br><b>Skipped:</b><br>" . implode('<br>', $skipped_rows);

    $upload_success = implode('', $msg_parts);
}

$header_text = '';
$header_data = $db->Execute("SELECT * FROM `DOA_HEADER_TEXT` WHERE ACTIVE = 1 AND HEADER_TITLE = 'Data Uploader page'");
if ($header_data && $header_data->RecordCount() > 0) {
    $header_text = $header_data->fields['HEADER_TEXT'];
}

$selected_upload_type = $_POST['UPLOAD_TYPE'] ?? 'customer_enrollments';
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'layout/header_script.php'; ?>
<?php include 'layout/header.php'; ?>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title) ?> - Setup Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="assets/css/setup-styles.css" rel="stylesheet">
    <style>
        .main-card form label.form-label {
            font-weight: 500;
            font-size: 0.85rem;
            color: #374151;
            margin-bottom: 6px;
        }

        .main-card form .form-control,
        .main-card form .form-select {
            border-radius: 10px;
            border: 1px solid #e5e7eb;
            padding: 9px 14px;
            font-size: 0.9rem;
        }

        .main-card form .form-control:focus,
        .main-card form .form-select:focus {
            border-color: #39b54a;
            box-shadow: 0 0 0 3px rgba(57, 181, 74, 0.15);
        }

        .main-card form a {
            font-size: 0.8rem;
            color: #39b54a;
            text-decoration: none;
            display: inline-block;
            margin-top: 6px;
        }

        .main-card form a:hover {
            text-decoration: underline;
        }

        .btn-uploader-submit {
            background: #39b54a;
            color: #fff;
            border: none;
            border-radius: 999px;
            padding: 9px 26px;
            font-size: 0.9rem;
            font-weight: 600;
            height: 42px;
            display: inline-flex;
            align-items: center;
        }

        .btn-uploader-submit:hover {
            background: #2f9a3f;
            color: #fff;
        }

        .btn-uploader-submit:disabled {
            opacity: 0.65;
            cursor: not-allowed;
        }

        .uploader-info-note {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
            border-radius: 12px;
            padding: 12px 16px;
            font-size: 0.85rem;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-4 px-4 m-auto mx-auto dashboard-container">
        <div class="row g-4">
            <div class="col-12 col-md-4 col-xl-2">
                <?php include 'layout/setup_sidebar.php'; ?>
            </div>

            <div class="col-12 col-md-8 col-xl-10">
                <div class="main-card">
                    <div class="d-flex justify-content-between align-items-start mb-4 flex-wrap gap-3">
                        <div>
                            <h2 class="fw-semibold h4 mb-1">
                                <i class="bi bi-database-up me-2" style="color: #39b54a;"></i><?= htmlspecialchars($title) ?>
                            </h2>
                            <p class="text-muted small mb-0">Upload customer, enrollment, or appointment data via CSV</p>
                            <?php if (!empty($header_text)): ?>
                                <div class="mt-2 alert alert-light py-2 px-3 small bg-light rounded-3">
                                    <i class="bi bi-info-circle-fill me-1 text-info"></i>
                                    <?= htmlspecialchars($header_text) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="uploader-info-note">
                        <i class="bi bi-info-circle me-1"></i>
                        Choose an uploader type, then select a location and CSV file.
                    </div>

                    <?php if (!empty($upload_success)): ?>
                        <div class="alert alert-success" role="alert">
                            <i class="bi bi-check-circle-fill me-2"></i>
                            <?= $upload_success ?>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($upload_error)): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <?= htmlspecialchars($upload_error) ?>
                        </div>
                    <?php endif; ?>

                    <form action="" method="post" enctype="multipart/form-data" id="uploaderForm">
                        <input type="hidden" name="upload_token" value="<?= htmlspecialchars($upload_token) ?>">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label">Select Uploader</label>
                                    <select class="form-select" name="UPLOAD_TYPE" id="UPLOAD_TYPE" required>
                                        <option value="staff" data-file="../uploads/demo_sheet/Demo Sheet (Staff).csv" <?= ($selected_upload_type === 'staff') ? 'selected' : '' ?>>
                                            Staff / Teachers
                                        </option>
                                        <option value="customer_enrollments" data-file="../uploads/demo_sheet/Demo Sheet (Customers & Enrollments).csv" <?= ($selected_upload_type === 'customer_enrollments') ? 'selected' : '' ?>>
                                            Customer & Enrollments
                                        </option>
                                        <option value="payment_schedule" data-file="../uploads/demo_sheet/Demo Sheet (Payment Schedule).csv" <?= ($selected_upload_type === 'payment_schedule') ? 'selected' : '' ?>>
                                            Payment Schedule
                                        </option>
                                        <option value="appointments" data-file="../uploads/demo_sheet/Demo Sheet (Appointments).csv" <?= ($selected_upload_type === 'appointments') ? 'selected' : '' ?>>
                                            Appointments
                                        </option>
                                        <option value="leads" data-file="../uploads/demo_sheet/Demo Sheet (Leads).csv" <?= ($selected_upload_type === 'leads') ? 'selected' : '' ?>>
                                            Leads
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label class="form-label">Select Location</label>
                                    <select class="form-select" name="PK_LOCATION" id="PK_LOCATION" required>
                                        <option value="">Select Location</option>
                                        <?php
                                        $row = $db->Execute("SELECT PK_LOCATION, LOCATION_NAME FROM DOA_LOCATION WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER']);
                                        while (!$row->EOF) { ?>
                                            <option value="<?php echo $row->fields['PK_LOCATION']; ?>"><?= $row->fields['LOCATION_NAME'] ?></option>
                                        <?php $row->MoveNext();
                                        } ?>
                                    </select>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label class="form-label">Select CSV</label>
                                    <input type="file" class="form-control" name="file" accept=".csv" required>
                                    <a href="../uploads/demo_sheet/Demo Sheet (Customers & Enrollments).csv" id="demoSheetLink" target="_blank">
                                        <i class="bi bi-download me-1"></i>Download Demo Sheet
                                    </a>
                                </div>
                            </div>

                            <div class="col-md-2 d-flex align-items-end">
                                <div class="form-group w-100" style="margin-bottom: 27px;">
                                    <button type="submit" class="btn-uploader-submit w-100 justify-content-center">
                                        <i class="bi bi-upload me-1"></i> Submit
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <script>
        document.getElementById('uploaderForm').addEventListener('submit', function(e) {
            const btn = this.querySelector('button[type="submit"]');
            if (btn.disabled) {
                e.preventDefault();
                return;
            }
            btn.disabled = true;
            btn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Uploading…';
        });

        document.getElementById('UPLOAD_TYPE').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            var fileUrl = selectedOption.getAttribute('data-file');
            if (fileUrl) {
                document.getElementById('demoSheetLink').href = fileUrl;
            }
        });
    </script>
</body>

</html>
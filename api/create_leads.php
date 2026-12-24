<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

// Set to false once the problem is fixed, so database errors are not shown to the public.
const DEBUG = true;

ini_set('display_errors', '0');   // keeps PHP warnings from breaking the JSON
error_reporting(E_ALL);

function respond($success, $message, $extra = [], $code = 200)
{
    http_response_code($code);
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $extra));
    exit;
}

function fail($step, $detail, $code = 500)
{
    error_log("Lead API failed at [$step]: $detail");
    $public = ($code < 500 || DEBUG) ? $detail : 'Unable to save lead';
    respond(0, $public, DEBUG ? ['step' => $step] : [], $code);
}

// Escapes and quotes one value using the connection from config.php
function quoteValue($value)
{
    global $db;
    if ($value === null) {
        return 'NULL';
    }
    if (method_exists($db, 'prepare_input')) {
        return "'" . $db->prepare_input((string)$value) . "'";
    }
    if (method_exists($db, 'qstr')) {
        return $db->qstr((string)$value);
    }
    if (isset($db->link) && $db->link instanceof mysqli) {
        return "'" . mysqli_real_escape_string($db->link, (string)$value) . "'";
    }
    fail('connection', 'No escaping method found on class ' . get_class($db));
}

// Fills each ? with a quoted value, then runs the query with ONE argument
function run($step, $sql, $params = [])
{
    global $db;
    $parts = explode('?', $sql);
    $query = array_shift($parts);
    foreach ($parts as $i => $part) {
        $query .= quoteValue($params[$i]) . $part;
    }
    $rs = $db->Execute($query);
    if ($rs === false || !empty($db->error_number)) {
        $error = method_exists($db, 'ErrorMsg') ? $db->ErrorMsg() : ($db->error_text ?? 'Query failed');
        fail($step, "DB error: $error");
    }
    return $rs;
}

// Column names come only from this script, never from the request
function insertRow($step, $table, $data)
{
    $columns = implode(', ', array_keys($data));
    $marks = implode(', ', array_fill(0, count($data), '?'));
    run($step, "INSERT INTO $table ($columns) VALUES ($marks)", array_values($data));
}

try {
    require_once("../global/config.php");
    require_once("../global/vendor/twilio/sdk/src/Twilio/autoload.php");

    /* if (!isset($db) || !is_object($db)) {
        fail('connection', '$db is not set by config.php');
    } */

    $post = !empty($_POST) ? $_POST : json_decode(file_get_contents("php://input"), true);
    if (!is_array($post) || empty($post)) {
        fail('input', 'No data provided or invalid JSON: ' . json_last_error_msg(), 400);
    }
    $post = array_map(function ($v) {
        return is_scalar($v) ? trim((string)$v) : '';
    }, $post);

    $ip = getUserIP();
    if ($ip == '35.161.112.234' || $ip == '34.210.22.147') {
        fail('ip_check', 'Action not allowed from this IP', 403);
    }

    $isUpdate = isset($_GET['id']);
    $id = $isUpdate ? (int)$_GET['id'] : 0;
    if ($isUpdate && $id <= 0) {
        fail('input', 'Invalid lead id in URL', 400);
    }

    if (!$isUpdate) {
        foreach (['FIRST_NAME', 'PHONE'] as $field) {
            if (empty($post[$field])) {
                fail('input', "$field is required (field names are case sensitive)", 400);
            }
        }
    }

    // ---- Location ----
    if (!empty($post['LOCATION_ID'])) {
        $loc = run('location', "SELECT * FROM DOA_LOCATION WHERE PK_LOCATION = ?", [$post['LOCATION_ID']]);
    } elseif (!empty($post['LOCATION_NAME'])) {
        $loc = run('location', "SELECT * FROM DOA_LOCATION WHERE LOCATION_NAME = ?", [$post['LOCATION_NAME']]);
        if ($loc->RecordCount() == 0) {
            $loc = run('location', "SELECT * FROM DOA_LOCATION WHERE LOCATION_NAME LIKE ?", ['%' . $post['LOCATION_NAME'] . '%']);
        }
    } else {
        fail('location', 'LOCATION_ID or LOCATION_NAME is required', 400);
    }

    if ($loc->RecordCount() == 0) {
        fail('location', 'Location not found', 400);
    }
    if ($loc->RecordCount() > 1) {
        fail('location', 'LOCATION_NAME matches more than one location, send LOCATION_ID', 400);
    }
    $pkLocation = $loc->fields['PK_LOCATION'];
    $pkAccount = $loc->fields['PK_ACCOUNT_MASTER'];
    $locationName = $loc->fields['LOCATION_NAME'];
    $locationPhone = $loc->fields['PHONE'];
    if (empty($pkAccount)) {
        fail('location', "Location $pkLocation has no PK_ACCOUNT_MASTER");
    }

    // ---- Lead statuses ----
    $statuses = ['New' => '#fffbb9', 'Scheduled' => '#ffb74d', 'Enrolled' => '#96d35f', 'Not Enrolled' => '#ffa57d'];
    $order = 1;
    foreach ($statuses as $name => $color) {
        $exists = run('lead_status_check', "SELECT PK_LEAD_STATUS FROM DOA_LEAD_STATUS WHERE LEAD_STATUS = ? AND PK_ACCOUNT_MASTER = ?", [$name, $pkAccount]);
        if ($exists->RecordCount() == 0) {
            insertRow('lead_status_insert', 'DOA_LEAD_STATUS', [
                'PK_ACCOUNT_MASTER' => $pkAccount,   // was $_SESSION, which is empty for API calls
                'LEAD_STATUS' => $name,
                'STATUS_COLOR' => $color,
                'DISPLAY_ORDER' => $order,
                'ACTIVE' => 1,
            ]);
        }
        $order++;
    }

    $fields = ['FIRST_NAME', 'LAST_NAME', 'PHONE', 'EMAIL_ID', 'ADDRESS', 'CITY', 'STATE', 'ZIP', 'DESCRIPTION', 'OPPORTUNITY_SOURCE'];
    $dbName = run('database', "SELECT DATABASE() AS DB_NAME")->fields['DB_NAME'];

    // ---- Update ----
    if ($isUpdate) {
        $found = run('update_check', "SELECT PK_LEADS FROM DOA_LEADS WHERE PK_LEADS = ? AND PK_LOCATION = ?", [$id, $pkLocation]);
        if ($found->RecordCount() == 0) {
            fail('update_check', "Lead $id not found for location $pkLocation", 404);
        }

        // Only change the fields that were actually sent
        $data = ['EDITED_BY' => 0, 'EDITED_ON' => date("Y-m-d H:i:s")];
        foreach (array_merge($fields, ['ACTIVE']) as $field) {
            if (array_key_exists($field, $post)) {
                $data[$field] = $post[$field];
            }
        }
        $set = implode(', ', array_map(function ($c) {
            return "$c = ?";
        }, array_keys($data)));
        run('update', "UPDATE DOA_LEADS SET $set WHERE PK_LEADS = ?", array_merge(array_values($data), [$id]));
        respond(1, 'Lead updated successfully', DEBUG ? ['lead_id' => $id, 'database' => $dbName] : []);
    }

    // ---- Create ----
    $status = run('new_status', "SELECT PK_LEAD_STATUS FROM DOA_LEAD_STATUS WHERE ACTIVE = 1 AND LEAD_STATUS LIKE '%New%' AND PK_ACCOUNT_MASTER = ?", [$pkAccount]);
    if ($status->RecordCount() == 0) {
        fail('new_status', "No active 'New' lead status for account $pkAccount");
    }

    $data = ['PK_LOCATION' => $pkLocation];
    foreach ($fields as $field) {
        $data[$field] = isset($post[$field]) ? $post[$field] : '';
    }
    $data['PK_LEAD_STATUS'] = $status->fields['PK_LEAD_STATUS'];
    $data['REMOTE_ADDRESS'] = $_SERVER['REMOTE_ADDR'];
    $data['IP_ADDRESS'] = $ip;
    $data['ACTIVE'] = 1;
    $data['CREATED_BY'] = 0;
    $data['CREATED_ON'] = date("Y-m-d H:i:s");
    insertRow('lead_insert', 'DOA_LEADS', $data);

    $leadId = $db->Insert_ID();
    $saved = run('verify', "SELECT PK_LEADS FROM DOA_LEADS WHERE PK_LEADS = ?", [$leadId]);
    if ($leadId <= 0 || $saved->RecordCount() == 0) {
        fail('verify', "Insert ran but the lead was not found (id: $leadId, database: $dbName)");
    }

    // ---- SMS: a failure here must not hide that the lead was saved ----
    $smsStatus = 'not sent';
    $smsReason = '';
    try {
        $message = "Hi " . $post['FIRST_NAME'] . " " . ($post['LAST_NAME'] ?? '') . ", thanks for reaching out to " . $locationName . "! We've got your message and someone from our team will follow up soon. This is a no-reply number, so if you have any urgent questions, please give us a call at " . $locationPhone . ".";
        if (sendSMS($pkLocation, $post['PHONE'], $message) === false) {
            $smsReason = 'sendSMS() returned false';
        } else {
            $smsStatus = 'sent';
        }
    } catch (Throwable $e) {
        $smsReason = $e->getMessage();
    }
    if ($smsStatus !== 'sent') {
        error_log("Lead $leadId saved, SMS not sent: $smsReason");
    }

    $extra = ['sms_status' => $smsStatus];
    if (DEBUG) {
        $extra += ['sms_reason' => $smsReason, 'lead_id' => $leadId, 'location_id' => $pkLocation];
    }
    respond(1, 'Lead created successfully', $extra);
} catch (Throwable $e) {
    fail('exception', $e->getMessage() . ' in ' . basename($e->getFile()) . ' line ' . $e->getLine());
}

<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once("../../global/config.php");

$input = json_decode(file_get_contents('php://input'), true);

$account_id     = $input['account']        ?? null;
$location_code  = $input['location']       ?? null;
$name           = trim($input['name']      ?? '');
$phone          = trim($input['phone']     ?? '');
$preferred_time = trim($input['preferred_time'] ?? '');

if (!$account_id || !$location_code || !$name || !$phone) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    exit;
}

// Resolve location
$location_data = $db->Execute("SELECT * FROM DOA_LOCATION WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . (int)$account_id . " AND LOCATION_CODE = '" . addslashes($location_code) . "'");
if ($location_data->RecordCount() == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Location not found.']);
    exit;
}
$PK_LOCATION = (int)$location_data->fields['PK_LOCATION'];

// Save into DOA_LEADS as a new lead (OPPORTUNITY_SOURCE = 'chatbot_callback')
$first  = addslashes(trim(explode(' ', $name)[0]));
$last   = addslashes(trim(substr($name, strlen(explode(' ', $name)[0]))));
$phone  = addslashes($phone);
$desc   = addslashes("Callback request via chatbot. Preferred time: $preferred_time");
$src    = 'chatbot_callback';
$now    = date('Y-m-d H:i:s');

// Find the first lead status for this account (new/open)
$status_data = $db->Execute("SELECT PK_LEAD_STATUS FROM DOA_LEAD_STATUS WHERE PK_ACCOUNT_MASTER = " . (int)$account_id . " AND ACTIVE = 1 ORDER BY DISPLAY_ORDER ASC LIMIT 1");
$PK_LEAD_STATUS = $status_data->RecordCount() > 0 ? (int)$status_data->fields['PK_LEAD_STATUS'] : 1;

$db->Execute("INSERT INTO DOA_LEADS
    (PK_LOCATION, FIRST_NAME, LAST_NAME, PHONE, EMAIL_ID, PK_LEAD_STATUS, DESCRIPTION, OPPORTUNITY_SOURCE, ACTIVE, IS_CALLED, IS_APPOINTMENT_CREATED, CREATED_BY, CREATED_ON, EDITED_BY, EDITED_ON)
    VALUES
    ($PK_LOCATION, '$first', '$last', '$phone', '', $PK_LEAD_STATUS, '$desc', '$src', 1, 0, 0, 0, '$now', 0, '$now')");

if ($db->error_number) {
    echo json_encode(['status' => 'error', 'message' => 'Database error saving callback request.']);
    exit;
}

$new_lead_id = $db->Insert_ID();

// Also add an entry in DOA_LEAD_DATE for the callback note
$db->Execute("INSERT INTO DOA_LEAD_DATE
    (PK_LEADS, PK_LEAD_STATUS, DATE, COMMENT, CREATED_BY, CREATED_ON, DESCRIPTION)
    VALUES
    ($new_lead_id, $PK_LEAD_STATUS, '" . date('Y-m-d') . "', 'Chatbot callback request', 0, '$now', '$desc')");

echo json_encode(['status' => 'success', 'lead_id' => $new_lead_id]);

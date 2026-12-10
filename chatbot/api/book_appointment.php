<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') { http_response_code(204); exit; }

require_once("../../global/config.php");

$input = json_decode(file_get_contents('php://input'), true);

$account_id   = $input['account']      ?? null;
$location_code= $input['location']     ?? null;
$date         = $input['date']         ?? null;   // Y-m-d
$slot         = $input['slot']         ?? null;   // display label e.g. "6:00 PM"
$slot_start   = $input['slot_start']   ?? null;   // raw "HH:MM:SS" from API
$slot_end     = $input['slot_end']     ?? null;   // raw "HH:MM:SS" from API
$name         = trim($input['name']    ?? '');
$phone        = trim($input['phone']   ?? '');
$email        = trim($input['email']   ?? '');
$with_partner = isset($input['with_partner']) ? (int)(bool)$input['with_partner'] : 0;
$gender_pref  = $input['gender_pref']  ?? null;   // 'Female', 'Male', or null/empty
$provider_id  = isset($input['provider_id']) ? (int)$input['provider_id'] : null;

if (!$account_id || !$location_code || !$date || !$slot || !$name || !$phone) {
    echo json_encode(['status' => 'error', 'message' => 'Missing required fields.']);
    exit;
}

// ── Resolve account ────────────────────────────────────────────────────────
$account_data = $db->Execute("SELECT * FROM DOA_ACCOUNT_MASTER WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . (int)$account_id);
if ($account_data->RecordCount() == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Account not found.']);
    exit;
}

// ── Resolve location (master DB) ───────────────────────────────────────────
$location_data = $db->Execute("SELECT * FROM DOA_LOCATION WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . (int)$account_id . " AND LOCATION_CODE = '" . addslashes($location_code) . "'");
if ($location_data->RecordCount() == 0) {
    echo json_encode(['status' => 'error', 'message' => 'Location not found.']);
    exit;
}
$PK_LOCATION = (int)$location_data->fields['PK_LOCATION'];

// Resolve timezone: location first, fall back to account, then default
$PK_TZ = !empty($location_data->fields['PK_TIMEZONE'])
    ? $location_data->fields['PK_TIMEZONE']
    : ($account_data->fields['PK_TIMEZONE'] ?? null);
if ($PK_TZ) {
    $tz_lookup = $db->Execute("SELECT TIMEZONE FROM DOA_TIMEZONE WHERE PK_TIMEZONE = " . (int)$PK_TZ);
    $location_tz = (!$tz_lookup->EOF && !empty($tz_lookup->fields['TIMEZONE']))
        ? $tz_lookup->fields['TIMEZONE']
        : 'America/New_York';
} else {
    $location_tz = 'America/New_York';
}

// ── Connect to per-account DB ──────────────────────────────────────────────
$DB_NAME = $account_data->fields['DB_NAME'];
$db_account = new queryFactory();
if ($_SERVER['HTTP_HOST'] == 'localhost') {
    $db_account->connect('localhost', 'root', '', $DB_NAME);
} else {
    $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $DB_NAME);
}
if ($db_account->error_number) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection error.']);
    exit;
}

// ── Resolve start/end times ───────────────────────────────────────────────
// Prefer raw slot_start/slot_end passed directly from the API (HH:MM:SS).
// Fall back to parsing the display label if raw times are not provided.
if (!empty($slot_start) && !empty($slot_end)) {
    // Raw times from API — ensure H:i:s format
    $start_time = date('H:i:s', strtotime($slot_start));
    $end_time   = date('H:i:s', strtotime($slot_end));
} else {
    // Legacy fallback: parse display label like "6:00 PM" or "9:00 AM - 9:45 AM"
    $ts = strtotime($slot);
    if ($ts === false) {
        echo json_encode(['status' => 'error', 'message' => 'Could not parse slot time.']);
        exit;
    }
    $start_time = date('H:i:s', $ts);
    $end_time   = date('H:i:s', $ts + 2700); // assume 45-min session as fallback
}
if (!$start_time || !$end_time) {
    echo json_encode(['status' => 'error', 'message' => 'Could not parse slot time.']);
    exit;
}

// ── Reject bookings in the past (use studio's local timezone) ────────────
$tz_obj      = new DateTimeZone($location_tz);
$slot_dt     = DateTime::createFromFormat('Y-m-d H:i:s', $date . ' ' . $start_time, $tz_obj);
$now_local   = new DateTime('now', $tz_obj);
if ($slot_dt && $slot_dt <= $now_local) {
    echo json_encode(['status' => 'error', 'message' => 'Sorry, that time slot has already passed. Please choose a future time.']);
    exit;
}

// ── Split name into first / last ──────────────────────────────────────────
$name_parts = explode(' ', trim($name), 2);
$first_name = addslashes($name_parts[0]);
$last_name  = addslashes($name_parts[1] ?? '');
$phone_safe = addslashes($phone);
$email_safe = addslashes($email);
$date_safe  = addslashes($date);
$now        = date('Y-m-d H:i:s');

// ── Pick a lead/appointment status ────────────────────────────────────────
$status_data = $db->Execute("SELECT PK_LEAD_STATUS FROM DOA_LEAD_STATUS WHERE PK_ACCOUNT_MASTER = " . (int)$account_id . " AND ACTIVE = 1 ORDER BY DISPLAY_ORDER ASC LIMIT 1");
$PK_STATUS = $status_data->RecordCount() > 0 ? (int)$status_data->fields['PK_LEAD_STATUS'] : 1;

// ── Save or find the lead in DOA_LEADS ───────────────────────────────────
$existing_lead = $db->Execute("SELECT PK_LEADS FROM DOA_LEADS WHERE PK_LOCATION = $PK_LOCATION AND PHONE = '$phone_safe' AND ACTIVE = 1 ORDER BY PK_LEADS DESC LIMIT 1");
if ($existing_lead->RecordCount() > 0) {
    $PK_LEAD = (int)$existing_lead->fields['PK_LEADS'];
} else {
    $db->Execute("INSERT INTO DOA_LEADS
        (PK_LOCATION, FIRST_NAME, LAST_NAME, PHONE, EMAIL_ID, PK_LEAD_STATUS,
         OPPORTUNITY_SOURCE, ACTIVE, IS_CALLED, IS_APPOINTMENT_CREATED,
         CREATED_BY, CREATED_ON, EDITED_BY, EDITED_ON)
        VALUES
        ($PK_LOCATION, '$first_name', '$last_name', '$phone_safe', '$email_safe', $PK_STATUS,
         'chatbot', 1, 0, 1, 0, '$now', 0, '$now')");
    if ($db->error_number) {
        echo json_encode(['status' => 'error', 'message' => 'Could not create lead.']);
        exit;
    }
    $PK_LEAD = $db->Insert_ID();
}

// ── Build gender_pref / with_partner values safe for SQL ─────────────────
$gender_pref_safe = (!empty($gender_pref) && in_array($gender_pref, ['Female', 'Male']))
    ? "'" . addslashes($gender_pref) . "'"
    : "NULL";
$with_partner_val = $with_partner ? 1 : 0;

// ── Fetch scheduling code from per-account DB ─────────────────────────────
$sched_data = $db_account->Execute("SELECT PK_SCHEDULING_CODE FROM DOA_SCHEDULING_CODE ORDER BY PK_SCHEDULING_CODE ASC LIMIT 1");
$PK_SCHEDULING_CODE = ($sched_data->RecordCount() > 0) ? (int)$sched_data->fields['PK_SCHEDULING_CODE'] : 'NULL';

// ── Insert appointment into per-account DB ───────────────────────────────
$comment_safe = addslashes("Chatbot booking. Lead ID: $PK_LEAD. Name: $name. Phone: $phone.");
$db_account->Execute("INSERT INTO DOA_APPOINTMENT_MASTER
    (PK_LOCATION, DATE, START_TIME, END_TIME,
     APPOINTMENT_TYPE, PK_SCHEDULING_CODE,
     COMMENT, WITH_PARTNER, GENDER_PREF,
     PK_APPOINTMENT_STATUS, ACTIVE, CREATED_BY, CREATED_ON, EDITED_BY, EDITED_ON)
    VALUES
    ($PK_LOCATION, '$date_safe', '$start_time', '$end_time',
     'AD-HOC', $PK_SCHEDULING_CODE,
     '$comment_safe', $with_partner_val, $gender_pref_safe,
     1, 1, 0, '$now', 0, '$now')");

if ($db_account->error_number) {
    echo json_encode(['status' => 'error', 'message' => 'Could not save appointment: ' . $db_account->error_number]);
    exit;
}

$PK_APPOINTMENT = $db_account->Insert_ID();

// ── Link service provider to appointment ─────────────────────────────────
if ($provider_id) {
    $db_account->Execute("INSERT INTO DOA_APPOINTMENT_SERVICE_PROVIDER
        (PK_APPOINTMENT_MASTER, PK_USER)
        VALUES ($PK_APPOINTMENT, $provider_id)");
}

// Mark lead as appointment created
$db->Execute("UPDATE DOA_LEADS SET IS_APPOINTMENT_CREATED = 1 WHERE PK_LEADS = $PK_LEAD");

// ── Send confirmation email to the person who booked ─────────────────────
if (!empty($email)) {
    $location_name = !empty($location_data->fields['NAME']) ? $location_data->fields['NAME'] : 'our studio';
    $location_phone = !empty($location_data->fields['PHONE']) ? $location_data->fields['PHONE'] : '';
    $location_address = !empty($location_data->fields['ADDRESS']) ? $location_data->fields['ADDRESS'] : '';

    // Format date and time for display
    $display_date = date('l, F j, Y', strtotime($date));
    $display_start = date('g:i A', strtotime($start_time));
    $display_end   = date('g:i A', strtotime($end_time));

    $to      = $email;
    $subject = "Your appointment at $location_name is confirmed!";

    $location_details = '';
    if ($location_address) $location_details .= "<p style='margin:4px 0;'>📍 $location_address</p>";
    if ($location_phone)   $location_details .= "<p style='margin:4px 0;'>📞 $location_phone</p>";

    $body = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='font-family:Arial,sans-serif;background:#f4f4f4;margin:0;padding:20px;'>
  <div style='max-width:520px;margin:0 auto;background:#fff;border-radius:10px;overflow:hidden;box-shadow:0 2px 8px rgba(0,0,0,0.08);'>
    <div style='background:#c8102e;padding:24px 28px;'>
      <h1 style='color:#fff;margin:0;font-size:22px;'>Booking Confirmed ✅</h1>
    </div>
    <div style='padding:28px;'>
      <p style='margin:0 0 18px;font-size:15px;color:#333;'>Hi $first_name,</p>
      <p style='margin:0 0 20px;font-size:15px;color:#333;'>Your appointment has been booked. Here are your details:</p>
      <div style='background:#f8f8f8;border-radius:8px;padding:16px 20px;margin-bottom:20px;'>
        <p style='margin:4px 0;font-size:15px;'><strong>📅 Date:</strong> $display_date</p>
        <p style='margin:4px 0;font-size:15px;'><strong>🕐 Time:</strong> $display_start – $display_end</p>
        <p style='margin:4px 0;font-size:15px;'><strong>📍 Location:</strong> $location_name</p>
        $location_details
      </div>
      <p style='font-size:14px;color:#666;margin:0 0 8px;'>If you need to make changes, please contact us directly.</p>
      <p style='font-size:14px;color:#666;margin:0;'>We look forward to seeing you!</p>
    </div>
    <div style='background:#f0f0f0;padding:14px 28px;text-align:center;'>
      <p style='font-size:12px;color:#999;margin:0;'>$location_name</p>
    </div>
  </div>
</body>
</html>";

    $headers  = "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "From: $location_name <noreply@doable.net>\r\n";
    $headers .= "Reply-To: noreply@doable.net\r\n";

    @mail($to, $subject, $body, $headers);
}

echo json_encode([
    'status'         => 'success',
    'appointment_id' => $PK_APPOINTMENT,
    'lead_id'        => $PK_LEAD,
]);

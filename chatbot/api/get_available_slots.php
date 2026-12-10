<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
//session_start(); // ← start session ourselves before config.php does
require_once("../../global/config.php");

$account_id  = $_GET['account']  ?? null;
$PK_LOCATION = $_GET['location'] ?? null;
$date        = $_GET['date']     ?? null;
$gender_pref = $_GET['gender']   ?? null; // 'Female', 'Male', or null/empty = any

if (!$account_id) {
    $return_data['status'] = 'error';
    $return_data['message'] = 'Account ID is required.';
    echo json_encode($return_data);
    exit;
} else {
    $account_data = $db->Execute("SELECT * FROM DOA_ACCOUNT_MASTER WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . $account_id);

    if ($account_data->RecordCount() == 0) {
        $return_data['status'] = 'error';
        $return_data['message'] = 'Account not found.';
        echo json_encode($return_data);
        exit;
    } else {
        $location_data = $db->Execute("SELECT * FROM DOA_LOCATION WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . $account_id . " AND LOCATION_CODE = '$PK_LOCATION'");
        $PK_LOCATION   = $location_data->fields['PK_LOCATION'] ?? null;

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

        $DB_NAME = $account_data->fields['DB_NAME'];
        $db_account = new queryFactory();
        if ($_SERVER['HTTP_HOST'] == 'localhost') {
            $conn1 = $db_account->connect('localhost', 'root', '', $DB_NAME);
            $http_path = 'http://localhost/doable/';
        } else {
            $conn1 = $db_account->connect('localhost', 'root', 'b54eawxj5h8ev', $DB_NAME);
            $http_path = 'https://doable.net/';
        }

        if ($db_account->error_number) {
            die("Connection Error");
        }

        $PK_USER_MORNING   = explode(',', $location_data->fields['PK_USER_MORNING']   ?? null);
        $PK_USER_AFTERNOON = explode(',', $location_data->fields['PK_USER_AFTERNOON'] ?? null);
        $PK_USER_EVENING   = explode(',', $location_data->fields['PK_USER_EVENING']   ?? null);
        $PK_USER_NIGHT     = explode(',', $location_data->fields['PK_USER_NIGHT']     ?? null);

        // Filter providers by gender preference if supplied
        // DOA_USERS.GENDER is in the master DB
        if (!empty($gender_pref) && in_array($gender_pref, ['Female', 'Male'])) {
            $all_provider_ids = array_filter(array_unique(array_merge(
                $PK_USER_MORNING, $PK_USER_AFTERNOON, $PK_USER_EVENING, $PK_USER_NIGHT
            )));
            $ids_safe = implode(',', array_map('intval', $all_provider_ids));
            if ($ids_safe) {
                $gender_safe = addslashes($gender_pref);
                $gender_data = $db->Execute("SELECT PK_USER FROM DOA_USERS WHERE PK_USER IN ($ids_safe) AND GENDER = '$gender_safe' AND ACTIVE = 1 AND IS_DELETED = 0");
                $gender_ids  = [];
                while (!$gender_data->EOF) {
                    $gender_ids[] = (string)$gender_data->fields['PK_USER'];
                    $gender_data->MoveNext();
                }
                $PK_USER_MORNING   = array_intersect($PK_USER_MORNING,   $gender_ids);
                $PK_USER_AFTERNOON = array_intersect($PK_USER_AFTERNOON, $gender_ids);
                $PK_USER_EVENING   = array_intersect($PK_USER_EVENING,   $gender_ids);
                $PK_USER_NIGHT     = array_intersect($PK_USER_NIGHT,     $gender_ids);
            }
        }

        // Read slot duration from DOA_SCHEDULING_CODE (DURATION is stored in minutes)
        $scheduling_code = $db_account->Execute("SELECT DURATION FROM DOA_SCHEDULING_CODE ORDER BY PK_SCHEDULING_CODE ASC LIMIT 1");
        if ($scheduling_code->RecordCount() > 0 && !empty($scheduling_code->fields['DURATION'])) {
            $duration_minutes = (int)$scheduling_code->fields['DURATION'];
            $hours   = floor($duration_minutes / 60);
            $minutes = $duration_minutes % 60;
            $slot_duration = sprintf('%02d:%02d:00', $hours, $minutes);
        } else {
            $slot_duration = '00:45:00'; // fallback default
        }
        $slot_data = [];
        $seen_slots = [];
        $provider_ids = array_filter(array_merge($PK_USER_MORNING, $PK_USER_AFTERNOON, $PK_USER_EVENING, $PK_USER_NIGHT));

        foreach ($provider_ids as $provider_id) {
            $available_slots = getAvailableSlots($db_account, $provider_id, $PK_LOCATION, $date, $slot_duration, $location_tz);
            foreach ($available_slots as $slot) {
                $slot_key = $slot['slot_start_time'] . '|' . $slot['slot_end_time'];
                if (!isset($seen_slots[$slot_key])) {
                    $seen_slots[$slot_key] = true;
                    $slot_data[] = $slot;
                }
            }
        }

        // Sort all slots by start time ascending
        usort($slot_data, function($a, $b) {
            return strcmp($a['slot_start_time'], $b['slot_start_time']);
        });

        // Include studio's current time so the chatbot page can use it
        // instead of the visitor's local clock for filtering past slots.
        $studio_now_obj = new DateTime('now', new DateTimeZone($location_tz));
        $return_data['status']     = 'success';
        $return_data['data']       = $slot_data;
        $return_data['studio_now'] = $studio_now_obj->format('H:i:s'); // e.g. "14:32:00"
        $return_data['studio_tz']  = $location_tz;
        echo json_encode($return_data);
    }
}

function getAvailableSlots($db_account, $provider_id, $location_id, $date, $slot_duration, $location_tz = 'America/New_York')
{
    $provider_id   = (int)$provider_id;
    $location_id   = (int)$location_id;
    $date          = addslashes($date);
    $slot_duration = addslashes($slot_duration);

    // Get provider working hours for the day
    $day_name  = strtoupper(substr(date('l', strtotime($date)), 0, 3));
    $dayNumber = date('N', strtotime($date));

    $sql_hours = "
        SELECT
            {$day_name}_START_TIME AS WORK_START,
            {$day_name}_END_TIME   AS WORK_END
        FROM DOA_SERVICE_PROVIDER_LOCATION_HOURS
        WHERE PK_USER = $provider_id AND PK_LOCATION = $location_id
    ";

    $hours_data = $db_account->Execute($sql_hours);
    $hours = ($hours_data->RecordCount() > 0) ? $hours_data->fields : null;

    if (!$hours || !$hours['WORK_START'] || !$hours['WORK_END']) return [];

    $location_operational_hour = $db_account->Execute("SELECT MIN(DOA_OPERATIONAL_HOUR.OPEN_TIME) AS OPEN_TIME, MAX(DOA_OPERATIONAL_HOUR.CLOSE_TIME) AS CLOSE_TIME FROM DOA_OPERATIONAL_HOUR WHERE DAY_NUMBER = '$dayNumber' AND PK_LOCATION = $location_id");
    $LOCATION_SLOT_START = $location_operational_hour->fields['OPEN_TIME'] ?? '00:00:00';
    $LOCATION_SLOT_END   = $location_operational_hour->fields['CLOSE_TIME'] ?? '23:00:00';

    if ($LOCATION_SLOT_START > $hours['WORK_START']) {
        $hours['WORK_START'] = $LOCATION_SLOT_START;
    }
    if ($LOCATION_SLOT_END < $hours['WORK_END']) {
        $hours['WORK_END'] = $LOCATION_SLOT_END;
    }

    $work_start = strtotime("$date " . $hours['WORK_START']);
    $work_end   = strtotime("$date " . $hours['WORK_END']);
    $duration   = strtotime("1970-01-01 $slot_duration UTC") - strtotime("1970-01-01 00:00:00 UTC");

    // ── Filter past slots when date is today (use studio's local timezone) ──
    $tz_obj       = new DateTimeZone($location_tz);
    $now_local    = new DateTime('now', $tz_obj);
    $today_local  = $now_local->format('Y-m-d');
    $now_ts       = $now_local->getTimestamp();

    if ($date === $today_local && $work_start < $now_ts) {
        // Round up to next slot boundary from now
        $work_start = ceil($now_ts / $duration) * $duration;
    }

    // Nothing left in the day
    if ($work_start >= $work_end) return [];

    // Get all booked slots
    $sql_booked = "
        SELECT START_TIME, END_TIME FROM (
            SELECT START_TIME, END_TIME
            FROM DOA_APPOINTMENT_MASTER a
            LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER sp
                ON a.PK_APPOINTMENT_MASTER = sp.PK_APPOINTMENT_MASTER
            WHERE a.PK_LOCATION = $location_id
                AND a.PK_APPOINTMENT_STATUS NOT IN (2,6)
                AND sp.PK_USER = $provider_id
                AND a.DATE = '$date'
            UNION ALL
            SELECT START_TIME, END_TIME
            FROM DOA_SPECIAL_APPOINTMENT sa
            LEFT JOIN DOA_SPECIAL_APPOINTMENT_USER sau
                ON sa.PK_SPECIAL_APPOINTMENT = sau.PK_SPECIAL_APPOINTMENT
            WHERE sa.PK_LOCATION = $location_id
                AND sa.PK_APPOINTMENT_STATUS NOT IN (2,6)
                AND sau.PK_USER = $provider_id
                AND sa.DATE = '$date'
        ) AS combined_slots
        ORDER BY START_TIME ASC
    ";

    $booked_data  = $db_account->Execute($sql_booked);
    $booked_slots = [];
    while (!$booked_data->EOF) {
        $booked_slots[] = [
            'start' => strtotime("$date " . $booked_data->fields['START_TIME']),
            'end'   => strtotime("$date " . $booked_data->fields['END_TIME'])
        ];
        $booked_data->MoveNext();
    }

    // Sort booked slots by start time
    usort($booked_slots, function($a, $b) {
        return $a['start'] - $b['start'];
    });

    $available_slots = [];
    $current = $work_start;

    foreach ($booked_slots as $b) {
        if ($current + $duration <= $b['start']) {
            $slot_start = $current;
            while ($slot_start + $duration <= $b['start']) {
                $available_slots[] = [
                    'slot_start_time' => date('H:i:s', $slot_start),
                    'slot_end_time'   => date('H:i:s', $slot_start + $duration),
                    'provider_id'     => $provider_id
                ];
                $slot_start += $duration;
            }
        }
        if ($current < $b['end']) {
            $current = $b['end'];
        }
    }

    // Slots after last booked slot until work_end
    while ($current + $duration <= $work_end) {
        $available_slots[] = [
            'slot_start_time' => date('H:i:s', $current),
            'slot_end_time'   => date('H:i:s', $current + $duration),
            'provider_id'     => $provider_id
        ];
        $current += $duration;
    }

    return $available_slots;
}

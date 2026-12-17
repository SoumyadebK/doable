<?php
require_once('../global/config.php');
global $db;
global $db_account;
global $master_database;

$DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];

$title = "SUMMARY OF STUDIO BUSINESS REPORT";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$type = $_GET['type'] ?? 'view';

$from_date = date('Y-m-d', strtotime($_GET['start_date'] ?? ''));
// If an end_date is provided (date-range mode), honor it.
if (!empty($_GET['end_date'])) {
    $to_date = date('Y-m-d', strtotime($_GET['end_date']));
} else {
    $to_date = date('Y-m-d', strtotime($from_date . ' +6 day'));
}

// Safety: if end < start, swap so query doesn't return nothing
if ($to_date < $from_date) {
    $tmp = $from_date;
    $from_date = $to_date;
    $to_date = $tmp;
}

// Calculate the correct week number based on a Sunday start
if (empty($_GET['week_number'])) {
    $temp_week_date = new DateTime($from_date);
    if ($temp_week_date->format('w') == 0) { // If Sunday, shift to Saturday
        $temp_week_date->modify('-1 day');
    }
    $week_number = $temp_week_date->format('W');
} else {
    $week_number = $_GET['week_number'];
}
$YEAR = date('Y', strtotime($from_date));

$ytd_form_date = firstSundayOfYear($YEAR);
$prev_form_date = firstSundayOfYear($YEAR - 1);

$weekly_date_condition = "'" . date('Y-m-d', strtotime($from_date)) . "' AND '" . date('Y-m-d', strtotime($to_date)) . "'";
$net_year_date_condition = "'" . $ytd_form_date . "' AND '" . date('Y-m-d', strtotime($to_date)) . "'";
$prev_year_date_condition = "'" . $prev_form_date . "' AND '" . (date('Y', strtotime($to_date)) - 1) . date('-m-d', strtotime($to_date)) . "'";

/* echo $weekly_date_condition . "<br>";
echo $net_year_date_condition . "<br>";
echo $prev_year_date_condition . "<br>";
die(); */

$appointment_date = "AND DOA_APPOINTMENT_MASTER.DATE BETWEEN '" . date('Y-m-d', strtotime($from_date)) . "' AND '" . date('Y-m-d', strtotime($to_date)) . "'";

// Calculate the year and week number of the selected date
$selected_year = date('Y', strtotime($from_date));
$selected_week = date('W', strtotime($from_date));

// Calculate the previous year
$previous_year = $selected_year - 1;

// Find the first day of the selected week in the previous year
$first_day_of_week_previous_year = date('Y-m-d', strtotime($previous_year . 'W' . str_pad($selected_week, 2, '0', STR_PAD_LEFT)));

// Find the last day of the selected week in the previous year
$last_day_of_week_previous_year = date('Y-m-d', strtotime($first_day_of_week_previous_year . ' +6 days'));

$res = $db->Execute("SELECT BUSINESS_NAME, FRANCHISE FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");
$business_name = $res->RecordCount() > 0 ? $res->fields['BUSINESS_NAME'] : '';
if (preg_match("/^[a-zA-Z0-9._%+-]+@[a-zA-Z0-9.-]+\.[a-zA-Z]{2,}$/", $business_name)) {
    $business_name = '';
} else {
    $business_name = 'Franchisee: ' . $business_name;
}

$location_name = '';
$results = $db->Execute("SELECT PK_LOCATION, LOCATION_NAME FROM DOA_LOCATION WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND ACTIVE = 1 AND PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");
$resultsArray = [];
while (!$results->EOF) {
    $resultsArray[] = $results->fields['LOCATION_NAME'];
    $results->MoveNext();
}
$totalResults = count($resultsArray);
$concatenatedResults = "";
foreach ($resultsArray as $key => $result) {
    // Append the current result to the concatenated string
    $concatenatedResults .= $result;

    // If it's not the last result, append a comma
    if ($key < $totalResults - 1) {
        $concatenatedResults .= ", ";
    }
}

$regular_data_query = "SELECT 
                            sm.PK_SERVICE_CLASS,
                            em.PK_LOCATION,
                            SUM(
                                ROUND(
                                    (es.FINAL_AMOUNT / total_service.total_final_amount) * total_payment.total_paid_amount,
                                    2
                                )
                            ) AS REGULAR_TOTAL
                        FROM DOA_ENROLLMENT_SERVICE es
                        JOIN DOA_SERVICE_MASTER sm 
                            ON es.PK_SERVICE_MASTER = sm.PK_SERVICE_MASTER
                        JOIN DOA_ENROLLMENT_MASTER em
                            ON es.PK_ENROLLMENT_MASTER = em.PK_ENROLLMENT_MASTER
                        JOIN (
                            -- Total FINAL_AMOUNT for all services under same enrollment
                            SELECT PK_ENROLLMENT_MASTER, SUM(FINAL_AMOUNT) AS total_final_amount
                            FROM DOA_ENROLLMENT_SERVICE
                            GROUP BY PK_ENROLLMENT_MASTER
                        ) AS total_service 
                            ON es.PK_ENROLLMENT_MASTER = total_service.PK_ENROLLMENT_MASTER
                        JOIN (
                            -- Total paid amount from payment table in the date range
                            SELECT PK_ENROLLMENT_MASTER, SUM(AMOUNT) AS total_paid_amount
                            FROM DOA_ENROLLMENT_PAYMENT
                            WHERE IS_REFUNDED = 0 AND (TYPE = 'Payment' || TYPE = 'Adjustment') 
                            AND PK_PAYMENT_TYPE NOT IN (5)
                            AND IS_IMPORTED = 0 
                            AND PAYMENT_DATE BETWEEN %s
                            GROUP BY PK_ENROLLMENT_MASTER
                        ) AS total_payment 
                            ON es.PK_ENROLLMENT_MASTER = total_payment.PK_ENROLLMENT_MASTER
                        WHERE sm.PK_SERVICE_CLASS != 5
                        AND em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
                        GROUP BY sm.PK_SERVICE_CLASS, em.PK_LOCATION";

$misc_data_query = "SELECT 
                            sm.PK_SERVICE_CLASS,
                            em.PK_LOCATION,
                            SUM(
                                ROUND(
                                    (es.FINAL_AMOUNT / total_service.total_final_amount) * total_payment.total_paid_amount,
                                    2
                                )
                            ) AS MISC_TOTAL
                        FROM DOA_ENROLLMENT_SERVICE es
                        JOIN DOA_SERVICE_MASTER sm 
                            ON es.PK_SERVICE_MASTER = sm.PK_SERVICE_MASTER
                        JOIN DOA_ENROLLMENT_MASTER em
                            ON es.PK_ENROLLMENT_MASTER = em.PK_ENROLLMENT_MASTER
                        JOIN (
                            -- Total FINAL_AMOUNT for all services under same enrollment
                            SELECT PK_ENROLLMENT_MASTER, SUM(FINAL_AMOUNT) AS total_final_amount
                            FROM DOA_ENROLLMENT_SERVICE
                            GROUP BY PK_ENROLLMENT_MASTER
                        ) AS total_service 
                            ON es.PK_ENROLLMENT_MASTER = total_service.PK_ENROLLMENT_MASTER
                        JOIN (
                            -- Total paid amount from payment table in the date range
                            SELECT PK_ENROLLMENT_MASTER, SUM(AMOUNT) AS total_paid_amount
                            FROM DOA_ENROLLMENT_PAYMENT
                            WHERE IS_REFUNDED = 0 AND (TYPE = 'Payment' || TYPE = 'Adjustment') 
                            AND PK_PAYMENT_TYPE NOT IN (5) 
                            AND IS_IMPORTED = 0
                            AND PAYMENT_DATE BETWEEN %s
                            GROUP BY PK_ENROLLMENT_MASTER
                        ) AS total_payment 
                            ON es.PK_ENROLLMENT_MASTER = total_payment.PK_ENROLLMENT_MASTER
                        WHERE sm.PK_SERVICE_CLASS = 5
                        AND em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
                        GROUP BY sm.PK_SERVICE_CLASS, em.PK_LOCATION";

if ($type === 'export') {
    $location_array = explode(",", $DEFAULT_LOCATION_ID);
    if (count($location_array) > 1) {
        $error_message = "Please select any one location from top to export data.";
    } else {
        $access_token = getAccessToken();
        $authorization = "Authorization: Bearer " . $access_token;

        $user_data = $db->Execute("SELECT DISTINCT (DOA_USERS.PK_USER), DOA_USERS.FIRST_NAME, DOA_USERS.LAST_NAME, DOA_USERS.USER_NAME, DOA_USERS.EMAIL_ID, DOA_USERS.ACTIVE FROM DOA_USERS LEFT JOIN DOA_USER_ROLES ON DOA_USERS.PK_USER = DOA_USER_ROLES.PK_USER LEFT JOIN DOA_USER_LOCATION ON DOA_USERS.PK_USER = DOA_USER_LOCATION.PK_USER LEFT JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_LOCATION.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_USER_ROLES.PK_ROLES = 5 AND DOA_USERS.ACTIVE = 1 AND DOA_USERS.IS_DELETED = 0 AND DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER']);

        $regular_data = $db_account->Execute(sprintf($regular_data_query, $weekly_date_condition));
        $other_payment_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS OTHER_TOTAL FROM DOA_ENROLLMENT_PAYMENT WHERE PK_ENROLLMENT_MASTER = 0 AND DOA_ENROLLMENT_PAYMENT.IS_REFUNDED = 0 AND (DOA_ENROLLMENT_PAYMENT.TYPE = 'Payment' || DOA_ENROLLMENT_PAYMENT.TYPE = 'Adjustment') AND DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE NOT IN (5) AND DOA_ENROLLMENT_PAYMENT.IS_IMPORTED = 0 AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
        $misc_data = $db_account->Execute(sprintf($misc_data_query, $weekly_date_condition));

        $regular_cash = $regular_data->fields['REGULAR_TOTAL'] > 0 ? number_format($regular_data->fields['REGULAR_TOTAL'] + $other_payment_data->fields['OTHER_TOTAL'], 2) : '0.00';
        $misc_cash = $misc_data->fields['MISC_TOTAL'] > 0 ? number_format($misc_data->fields['MISC_TOTAL'], 2) : '0.00';

        $regular_refund_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS REGULAR_REFUND FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER LEFT JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE (DOA_ENROLLMENT_MASTER.MISC_TYPE IS NULL || DOA_ENROLLMENT_MASTER.MISC_TYPE = '') AND DOA_USERS.IS_DELETED = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Refund' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
        $regular_refund = number_format($regular_refund_data->fields['REGULAR_REFUND'], 2);
        $misc_refund_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS MISC_REFUND FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER LEFT JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_ENROLLMENT_MASTER.MISC_TYPE != '' AND DOA_USERS.IS_DELETED = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Refund' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
        $misc_refund = number_format($misc_refund_data->fields['MISC_REFUND'], 2);

        $weekly_customer_data = $db->Execute("SELECT DOA_USER_MASTER.PK_USER_MASTER FROM DOA_USERS LEFT JOIN DOA_USER_ROLES ON DOA_USER_ROLES.PK_USER = DOA_USERS.PK_USER LEFT JOIN DOA_USER_MASTER ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . " AND DOA_USERS.IS_DELETED = 0 AND DOA_USER_MASTER.PRIMARY_LOCATION_ID IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_USER_ROLES.PK_ROLES = 4 AND DOA_USERS.JOINING_DATE BETWEEN $weekly_date_condition");
        $weekly_customer_id = [];
        if ($weekly_customer_data->RecordCount() > 0) {
            $weekly_customer_count = $weekly_customer_data->RecordCount();
            while (!$weekly_customer_data->EOF) {
                $weekly_customer_id[] = $weekly_customer_data->fields['PK_USER_MASTER'];
                $weekly_customer_data->MoveNext();
            }
        } else {
            $weekly_customer_count = 0;
        }
        $weekly_booked_data = $db_account->Execute("SELECT COUNT(DISTINCT(PK_USER_MASTER)) AS BOOKED_COUNT FROM DOA_APPOINTMENT_MASTER LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $weekly_customer_id) . ")");
        $weekly_showed_data = $db_account->Execute("SELECT IFNULL(count(*),0) AS SHOWED_COUNT FROM (SELECT PK_USER_MASTER, MIN(DOA_APPOINTMENT_MASTER.DATE) AS FIRST_APPT FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'NORMAL' AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS = 2 GROUP BY PK_USER_MASTER) A WHERE FIRST_APPT BETWEEN $weekly_date_condition");

        $weekly_interview_renewal_data = $db_account->Execute("SELECT CONCAT(SUM(CASE WHEN W.DATE <= M.twelfth_date OR M.twelfth_date IS NULL THEN W.total_units ELSE 0 END),'/',SUM(CASE WHEN W.DATE > M.twelfth_date THEN W.total_units ELSE 0 END)) AS INTERVIEW_RENEWAL_COUNT FROM (SELECT AC.PK_USER_MASTER,SUM(SC.UNIT) AS total_lessons,SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','),',',12),',',-1) AS twelfth_date FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') GROUP BY AC.PK_USER_MASTER HAVING total_lessons>=12) AS M RIGHT JOIN (SELECT AC.PK_USER_MASTER,AM.DATE,SUM(SC.UNIT) AS total_units FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND AM.DATE BETWEEN $weekly_date_condition GROUP BY AC.PK_USER_MASTER,AM.DATE) AS W USING (PK_USER_MASTER)");
        $interview_renewal_data = $weekly_interview_renewal_data->fields['INTERVIEW_RENEWAL_COUNT'] ?? 0;
        $weekly_interview_renewal_count = explode('/', $interview_renewal_data);

        $active_interview_renewal_data = $db_account->Execute("
                                                                SELECT (
                                                                    SELECT CONCAT(
                                                                        SUM(IF(Active.PK_USER_MASTER IS NOT NULL AND (twelfth_date IS NULL OR Active.DATE <= twelfth_date), 1, 0)), 
                                                                        '/', 
                                                                        SUM(IF(Active.PK_USER_MASTER IS NOT NULL AND Active.DATE > twelfth_date, 1, 0))
                                                                    ) 
                                                                    FROM (
                                                                        SELECT AC.PK_USER_MASTER, SUM(SC.UNIT) AS total_lessons, 
                                                                        SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','), ',', 12), ',', -1) AS twelfth_date 
                                                                        FROM DOA_APPOINTMENT_CUSTOMER AC 
                                                                        INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER 
                                                                        INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE = SC.PK_SCHEDULING_CODE 
                                                                        WHERE AM.STATUS = 'A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) 
                                                                        AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') 
                                                                        GROUP BY AC.PK_USER_MASTER 
                                                                        HAVING total_lessons >= 12
                                                                    ) markers 
                                                                    RIGHT JOIN (
                                                                        SELECT AC.PK_USER_MASTER, MAX(AM.DATE) AS DATE 
                                                                        FROM DOA_APPOINTMENT_CUSTOMER AC 
                                                                        INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER 
                                                                        WHERE AM.STATUS = 'A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) 
                                                                        AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') 
                                                                        AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                                        AND AM.DATE BETWEEN DATE_ADD('$to_date', INTERVAL -23 DAY) AND '$to_date' 
                                                                        GROUP BY AC.PK_USER_MASTER
                                                                    ) Active USING (PK_USER_MASTER)
                                                                ) AS ACTIVE_INTERVIEW_RENEWAL_COUNT
                                                            ");
        $active_interview_renewal = $active_interview_renewal_data->fields['ACTIVE_INTERVIEW_RENEWAL_COUNT'] ?? 0;
        $active_interview_renewal_count = explode('/', $active_interview_renewal);

        $group_data_weekly = $db_account->Execute("SELECT COUNT(DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_CUSTOMER) AS GROUP_COUNT FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'GROUP' AND DOA_APPOINTMENT_MASTER.PK_SERVICE_MASTER != 2 AND DOA_APPOINTMENT_MASTER.IS_PAID = 1 AND DOA_APPOINTMENT_MASTER.DATE BETWEEN $weekly_date_condition");

        $weekly_pre_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_pre_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        $weekly_pre_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_pre_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        //$weekly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        $weekly_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        //$weekly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_extension_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        $weekly_extension_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_extension_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        //$weekly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_renewal_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        $weekly_renewal_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $weekly_renewal_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

        $pre_original_tried = $weekly_booked_data->fields['BOOKED_COUNT'] ?? 0 > 0 ? $weekly_booked_data->fields['BOOKED_COUNT'] ?? 0 : 0;
        $pre_original_sold = $weekly_pre_original_sold->fields['SOLD'] > 0 ? $weekly_pre_original_sold->fields['SOLD'] : 0;
        $original_tried = $weekly_original_tried->fields['TRIED'] > 0 ? $weekly_original_tried->fields['TRIED'] : 0;
        $original_sold = $weekly_original_sold->fields['SOLD'] > 0 ? $weekly_original_sold->fields['SOLD'] : 0;
        $extension_tried = $weekly_extension_tried->fields['TRIED'] > 0 ? $weekly_extension_tried->fields['TRIED'] : 0;
        $extension_sold = $weekly_extension_sold->fields['SOLD'] > 0 ? $weekly_extension_sold->fields['SOLD'] : 0;
        $renewal_tried = $weekly_renewal_tried->fields['TRIED'] > 0 ? $weekly_renewal_tried->fields['TRIED'] : 0;
        $renewal_sold = $weekly_renewal_sold->fields['SOLD'] > 0 ? $weekly_renewal_sold->fields['SOLD'] : 0;

        $pre_original_units = $weekly_pre_original_units->fields['UNITS'] > 0 ? number_format($weekly_pre_original_units->fields['UNITS'], 2) : 0;
        $original_units = $weekly_original_units->fields['UNITS'] > 0 ? number_format($weekly_original_units->fields['UNITS'], 2) : 0;
        $extension_units = $weekly_extension_units->fields['UNITS'] > 0 ? number_format($weekly_extension_units->fields['UNITS'], 2) : 0;
        $renewal_units = $weekly_renewal_units->fields['UNITS'] > 0 ? number_format($weekly_renewal_units->fields['UNITS'], 2) : 0;

        $pre_original_sales = $weekly_pre_original_sales->fields['SALES'] > 0 ? number_format($weekly_pre_original_sales->fields['SALES'], 2) : 0;
        $original_sales = $weekly_original_sales->fields['SALES'] > 0 ? number_format($weekly_original_sales->fields['SALES'], 2) : 0;
        $extension_sales = $weekly_extension_sales->fields['SALES'] > 0 ? number_format($weekly_extension_sales->fields['SALES'], 2) : 0;
        $renewal_sales = $weekly_renewal_sales->fields['SALES'] > 0 ? number_format($weekly_renewal_sales->fields['SALES'], 2) : 0;

        $week_class_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_SERVICE.TOTAL) AS AMOUNT, SUM(DOA_ENROLLMENT_SERVICE.NUMBER_OF_SESSION) AS SERVICE FROM DOA_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_SERVICE ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_SERVICE_CODE.PK_SERVICE_CODE=DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_MASTER.CREATED_ON BETWEEN '" . date('Y-m-d', strtotime($from_date)) . "' AND '" . date('Y-m-d', strtotime($to_date)) . "' GROUP BY DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER HAVING COUNT(DISTINCT DOA_SERVICE_CODE.IS_GROUP) = 1 AND MIN(DOA_SERVICE_CODE.IS_GROUP) = '1' AND MAX(DOA_SERVICE_CODE.IS_GROUP) = '1'");
        $week_amount = 0;
        $week_service = 0;
        while (!$week_class_data->EOF) {
            $week_amount += $week_class_data->fields['AMOUNT'] > 0 ? $week_class_data->fields['AMOUNT'] : 0.00;
            $week_service += $week_class_data->RecordCount() > 0 ? $week_class_data->fields['SERVICE'] : 0;
            $week_class_data->MoveNext();
        }

        $week_sundry_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_SERVICE.TOTAL) AS AMOUNT, SUM(DOA_ENROLLMENT_SERVICE.NUMBER_OF_SESSION) AS SERVICE FROM DOA_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_SERVICE ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_SERVICE_CODE.PK_SERVICE_CODE=DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_SUNDRY = 1 AND DOA_ENROLLMENT_MASTER.CREATED_ON BETWEEN '" . date('Y-m-d', strtotime($from_date)) . "' AND '" . date('Y-m-d', strtotime($to_date)) . "'");
        $week_sundry_amount = $week_sundry_data->fields['AMOUNT'] > 0 ? $week_sundry_data->fields['AMOUNT'] : 0.00;

        $week_miscellaneous_data = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
        $week_miscellaneous_amount = $week_miscellaneous_data->fields['SALES'] > 0 ? $week_miscellaneous_data->fields['SALES'] : 0.00;

        $data = [
            'type' => 'studio_business',
            'prepared_by' => $user_data->fields['FIRST_NAME'] . ' ' . $user_data->fields['LAST_NAME'],
            'week_number' => $week_number,
            'week_year' => $YEAR,
            'cash' => $regular_cash,
            'miscellaneous' => $misc_cash,
            'refund_cash' => $regular_refund,
            'refund_miscellaneous' => $misc_refund,
            'contact' => $weekly_customer_count,
            'booked' => $weekly_booked_data->fields['BOOKED_COUNT'] ?? 0,
            'showed' => $weekly_showed_data->fields['SHOWED_COUNT'] ?? 0,
            'lessons_interviewed' => $weekly_interview_renewal_count[0] ?? 0,
            'lessons_renewed' => $weekly_interview_renewal_count[1] ?? 0,
            'number_in_class' => $group_data_weekly->fields['GROUP_COUNT'] ?? 0,
            'active_students_interview' => $active_interview_renewal_count[0] ?? 0,
            'active_students_renewal' => $active_interview_renewal_count[1] ?? 0,
            'pre_original_tried' => $pre_original_tried,
            'pre_original_sold' => $pre_original_sold,
            'pre_original_units' => $pre_original_units,
            'pre_original_sales' => $pre_original_sales,
            'original_tried' => $original_tried,
            'original_sold' => $original_sold,
            'original_units' => $original_units,
            'original_sales' => $original_sales,
            'extension_tried' => $extension_tried,
            'extension_sold' => $extension_sold,
            'extension_units' => $extension_units,
            'extension_sales' => $extension_sales,
            'renewal_tried' => $renewal_tried,
            'renewal_sold' => $renewal_sold,
            'renewal_units' => $renewal_units,
            'renewal_sales' => $renewal_sales,
            'non_unit_private_lessons' => 0,
            'non_unit_private_sales' => 0,
            'non_unit_class_lessons' => $week_service,
            'non_unit_class_sales' => $week_amount,
            'miscellaneous_sales' => $week_miscellaneous_amount
        ];

        $report_details = $db_account->Execute("SELECT * FROM `DOA_REPORT_EXPORT_DETAILS` WHERE PK_LOCATION = $DEFAULT_LOCATION_ID AND `REPORT_TYPE` = 'summary_of_studio_business_report' AND `YEAR` = '$YEAR' AND `WEEK_NUMBER` = " . $week_number);
        if ($report_details->RecordCount() > 0) {
            if ($report_details->fields['ID'] != '' && $report_details->fields['ID'] != null) {
                $url = constant('ami_api_url') . '/api/v1/reports/' . $report_details->fields['ID'];
                $post_data = callArturMurrayApi($url, $data, $authorization, 'PUT');
            } else {
                $get_url = constant('ami_api_url') . '/api/v1/reports';
                $get_data = [
                    'type' => 'studio_business',
                    'week_number' => $week_number,
                    'week_year' => $YEAR
                ];
                $post_get_data = callArturMurrayApiGet($get_url, $get_data, $authorization);
                $return_data_get = json_decode($post_get_data, true);

                if (!empty($return_data_get) && isset($return_data_get[0]['id'])) {
                    $report_id = $return_data_get[0]['id'];

                    $url = constant('ami_api_url') . '/api/v1/reports/' . $report_id;
                    $post_data = callArturMurrayApi($url, $data, $authorization, 'PUT');
                } else {
                    $url = constant('ami_api_url') . '/api/v1/reports';
                    $post_data = callArturMurrayApi($url, $data, $authorization);

                    $response = json_decode($post_data);
                    $report_id = isset($response->id) ? $response->id : '';
                }

                $REPORT_DATA['ID'] = $report_id;
                $REPORT_DATA['SUBMISSION_DATE'] = date('Y-m-d H:i:s');
                db_perform_account('DOA_REPORT_EXPORT_DETAILS', $REPORT_DATA, "update", " PK_REPORT_EXPORT_DETAILS = " . $report_details->fields['PK_REPORT_EXPORT_DETAILS']);
            }

            $response = json_decode($post_data);
        } else {
            $url = constant('ami_api_url') . '/api/v1/reports';
            $post_data = callArturMurrayApi($url, $data, $authorization);

            $response = json_decode($post_data);

            if (isset($response->error) || isset($response->errors)) {
                $get_url = constant('ami_api_url') . '/api/v1/reports';
                $get_data = [
                    'type' => 'studio_business',
                    'week_number' => $week_number,
                    'week_year' => $YEAR
                ];
                $post_get_data = callArturMurrayApiGet($get_url, $get_data, $authorization);
                $return_data_get = json_decode($post_get_data, true);

                if (!empty($return_data_get) && isset($return_data_get[0]['id'])) {
                    $report_id = $return_data_get[0]['id'];

                    $url = constant('ami_api_url') . '/api/v1/reports/' . $report_id;
                    $post_data = callArturMurrayApi($url, $data, $authorization, 'PUT');

                    $REPORT_DATA['PK_LOCATION'] = $DEFAULT_LOCATION_ID;
                    $REPORT_DATA['REPORT_TYPE'] = 'summary_of_studio_business_report';
                    $REPORT_DATA['YEAR'] = $YEAR;
                    $REPORT_DATA['WEEK_NUMBER'] = $week_number;
                    $REPORT_DATA['ID'] = $report_id;
                    $REPORT_DATA['SUBMISSION_DATE'] = date('Y-m-d H:i:s');
                    db_perform_account('DOA_REPORT_EXPORT_DETAILS', $REPORT_DATA, "insert");
                }
            } else {
                $REPORT_DATA['REPORT_TYPE'] = 'summary_of_studio_business_report';
                $REPORT_DATA['PK_LOCATION'] = $DEFAULT_LOCATION_ID;
                $REPORT_DATA['ID'] = isset($response->id) ? $response->id : '';
                $REPORT_DATA['WEEK_NUMBER'] = $week_number;
                $REPORT_DATA['YEAR'] = $YEAR;
                $REPORT_DATA['SUBMISSION_DATE'] = date('Y-m-d H:i:s');
                db_perform_account('DOA_REPORT_EXPORT_DETAILS', $REPORT_DATA);
            }
        }
    }
}

// Only handle PDF/Excel generation triggered from THIS page's form.
// Never redirect back to this same page — that caused the infinite loop.
if (!empty($_GET['generate_pdf']) || !empty($_GET['generate_excel'])) {
    $generate_pdf   = !empty($_GET['generate_pdf'])   ? 1 : 0;
    $generate_excel = !empty($_GET['generate_excel']) ? 1 : 0;
    $report_name    = 'summary_of_studio_business_report';

    $WEEK_NUMBER = '';
    if (!empty($_GET['WEEK_NUMBER']) && strpos($_GET['WEEK_NUMBER'], ' ') !== false) {
        $WEEK_NUMBER = explode(' ', $_GET['WEEK_NUMBER'])[2];
    } elseif (!empty($_GET['start_date'])) {
        $WEEK_NUMBER = date('W', strtotime($_GET['start_date']));
    }

    $START_DATE = $_GET['start_date'] ?? '';
    $END_DATE   = $_GET['end_date']   ?? '';

    if ($generate_pdf === 1) {
        header('location:generate_report_pdf.php?week_number=' . $WEEK_NUMBER
            . '&start_date=' . urlencode($START_DATE)
            . '&end_date='   . urlencode($END_DATE)
            . '&report_type=' . $report_name);
        exit;
    }
    if ($generate_excel === 1) {
        header('location:excel_' . $report_name . '.php?week_number=' . $WEEK_NUMBER
            . '&start_date=' . urlencode($START_DATE)
            . '&end_date='   . urlencode($END_DATE)
            . '&report_type=' . $report_name);
        exit;
    }
}

function roundToNearestFiveCents($num)
{
    return round($num / 0.05) * 0.05;
}

function firstSundayOfYear($year)
{
    $date = new DateTime("$year-01-01");
    $date->modify('first sunday of january ' . $year);
    return $date->format('Y-m-d');
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'layout/header_script.php'; ?>
<?php require_once('../includes/header.php'); ?>
<?php include 'layout/header.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css" rel="stylesheet">

<style>
    /* Custom styles for the header */
    a {
        color: #690C24;
        text-decoration: none;
        font-size: 14px;
    }

    .btn {
        border: 0;
        color: #fff;
        border-radius: 50rem;
        padding-left: 1.5rem;
        padding-right: 1.5rem;
    }

    input.form-control,
    select.form-control,
    textarea.form-control {
        border-radius: 0.375rem !important;
    }
</style>

<body class="skin-default-dark fixed-layout">
    <?php require_once('../includes/loader.php'); ?>
    <div id="main-wrapper">
        <div class="page-wrapper" style="padding-top: 1px !important;">
            <div class="container-fluid" style="padding: 10px 20px 0 20px; margin-top: 0px;">

                <div class="row page-titles">
                    <div class="col-md-5 align-self-center">
                        <h4 class="text-themecolor"><?= $title ?></h4>
                    </div>
                    <div class="col-md-7 align-self-center text-end">
                        <div class="d-flex justify-content-end align-items-center">
                            <ol class="breadcrumb justify-content-end">
                                <li class="breadcrumb-item active"><a href="reports.php">Reports</a></li>
                                <li class="breadcrumb-item active"><a href="customer_summary_report.php"><?= $title ?></a></li>
                            </ol>

                        </div>
                    </div>
                </div>

                <?php
                if ($type != 'export') { ?>
                    <div class="row">
                        <div class="col-12 align-self-center">
                            <div class="card">
                                <div class="card-body" style="padding-bottom: 0px !important;">
                                    <form class="form-material form-horizontal" action="" method="get" id="reportForm">
                                        <input type="hidden" name="start_date" id="weekly_start_date" value="<?= !empty($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : '' ?>">
                                        <input type="hidden" name="end_date" id="weekly_end_date" value="<?= !empty($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : '' ?>">
                                        <input type="hidden" name="NAME" id="NAME" value="summary_of_studio_business_report">

                                        <div class="row mb-2">
                                            <div class="col-12">
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="MODE" id="mode_week" value="week"
                                                        <?= empty($_GET['end_date']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="mode_week">By Week</label>
                                                </div>
                                                <div class="form-check form-check-inline">
                                                    <input class="form-check-input" type="radio" name="MODE" id="mode_range" value="range"
                                                        <?= !empty($_GET['end_date']) ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="mode_range">By Date Range</label>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row justify-content-start">
                                            <div class="col-2" id="weekWrap" <?= !empty($_GET['end_date']) ? 'style="display:none;"' : '' ?>>
                                                <div class="form-group mb-3">
                                                    <input type="text" id="WEEK_NUMBER1" name="WEEK_NUMBER" class="form-control week-picker" placeholder="Select Week"
                                                        value="<?= !empty($_GET['WEEK_NUMBER']) ? htmlspecialchars($_GET['WEEK_NUMBER']) : (!empty($week_number) ? 'Week Number ' . $week_number : '') ?>">
                                                </div>
                                            </div>

                                            <div class="col-2" id="rangeStartWrap" <?= empty($_GET['end_date']) ? 'style="display:none;"' : '' ?>>
                                                <div class="form-group mb-3">
                                                    <input type="text" id="range_start" class="form-control" placeholder="Start Date"
                                                        value="<?= !empty($_GET['start_date']) ? htmlspecialchars($_GET['start_date']) : '' ?>">
                                                </div>
                                            </div>
                                            <div class="col-2" id="rangeEndWrap" <?= empty($_GET['end_date']) ? 'style="display:none;"' : '' ?>>
                                                <div class="form-group mb-3">
                                                    <input type="text" id="range_end" class="form-control" placeholder="End Date"
                                                        value="<?= !empty($_GET['end_date']) ? htmlspecialchars($_GET['end_date']) : '' ?>">
                                                </div>
                                            </div>

                                            <div class="col-4">
                                                <?php if (in_array('Reports Create', $PERMISSION_ARRAY)) { ?>
                                                    <input type="submit" name="view" value="View" class="btn btn-info" style="background-color: #39B54A !important;">
                                                    <input type="submit" name="generate_pdf" value="Generate PDF" class="btn btn-info" style="background-color: #39B54A !important;">
                                                    <input type="submit" name="generate_excel" value="Generate Excel" class="btn btn-info" style="background-color: #39B54A !important;">
                                                <?php } ?>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>

                <?php
                if ($type === 'export') {
                    if (isset($error_message)) {
                        echo '<div class="alert alert-danger alert-dismissible" role="alert">' . $error_message . '</div>';
                    } else {
                        $response = json_decode($post_data);
                        if (isset($response->error)) {
                            echo '<div class="alert alert-danger alert-dismissible" role="alert">' . $response->error_description . '</div>';
                        } elseif (isset($response->errors)) {
                            if (isset($response->errors->errors[0])) {
                                echo '<div class="alert alert-danger alert-dismissible" role="alert">' . $response->errors->errors[0] . '</div>';
                            } else {
                                echo '<div class="alert alert-danger alert-dismissible" role="alert">' . $response->message . '</div>';
                            }
                        } else {
                            echo "<h3 style='color: green;'>Data export to Arthur Murray API Successfully</h3>";
                        }
                    }
                } else { ?>
                    <div class="row">
                        <div class="col-12">
                            <div class="card">
                                <div class="card-body">
                                    <div>
                                        <img src="../assets/images/background/doable_logo.png" style="margin-bottom:-35px; height: 60px; width: auto;">
                                        <h3 class="card-title" style="padding-bottom:15px; text-align: center; font-weight: bold"><?= $title ?></h3>
                                    </div>
                                    <div class="table-responsive">
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr>
                                                    <th style="width:40%; text-align: center; vertical-align:auto; font-weight: bold"><?= $concatenatedResults ?></th>
                                                    <th style="width:20%; text-align: center; font-weight: bold">(<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold">
                                                        <?php if (!empty($_GET['end_date'])): ?>
                                                            <?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>
                                                        <?php else: ?>
                                                            Week # <?= $week_number ?>
                                                        <?php endif; ?>
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="table-responsive">
                                        <label style="width:100%; text-align: center; font-weight: bold">CASH RECEIPTS</label>
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr style='font-weight: normal;'>
                                                    <th style="width:20%; text-align: center; vertical-align:auto; font-weight: bold">Period</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold">Regular</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold">Misc. / NonUnit</th>
                                                    <th style="width:30%; text-align: center; font-weight: bold">Total</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $regular_data = $db_account->Execute(sprintf($regular_data_query, $weekly_date_condition));
                                                    $other_payment_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS OTHER_TOTAL FROM DOA_ENROLLMENT_PAYMENT WHERE PK_ENROLLMENT_MASTER = 0 AND DOA_ENROLLMENT_PAYMENT.IS_REFUNDED = 0 AND (DOA_ENROLLMENT_PAYMENT.TYPE = 'Payment' || DOA_ENROLLMENT_PAYMENT.TYPE = 'Adjustment') AND DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE NOT IN (5) AND DOA_ENROLLMENT_PAYMENT.IS_IMPORTED = 0 AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
                                                    $misc_data = $db_account->Execute(sprintf($misc_data_query, $weekly_date_condition));
                                                    ?>
                                                    <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">Week</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important;">$<?= number_format(roundToNearestFiveCents($regular_data->fields['REGULAR_TOTAL']) + roundToNearestFiveCents($other_payment_data->fields['OTHER_TOTAL']), 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">$<?= number_format(roundToNearestFiveCents($misc_data->fields['MISC_TOTAL']), 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important"><b>$<?= number_format(roundToNearestFiveCents($regular_data->fields['REGULAR_TOTAL']) + roundToNearestFiveCents($other_payment_data->fields['OTHER_TOTAL']) + roundToNearestFiveCents($misc_data->fields['MISC_TOTAL']), 2) ?></b></th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $regular_refund_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS REGULAR_REFUND FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER LEFT JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE (DOA_ENROLLMENT_MASTER.MISC_TYPE IS NULL || DOA_ENROLLMENT_MASTER.MISC_TYPE = '') AND DOA_USERS.IS_DELETED = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Refund' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
                                                    $misc_refund_data = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS MISC_REFUND FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER LEFT JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_ENROLLMENT_MASTER.MISC_TYPE != '' AND DOA_USERS.IS_DELETED = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Refund' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $weekly_date_condition");
                                                    ?>
                                                    <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">Week Refunds</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important;">$<?= ($regular_refund_data->fields['REGULAR_REFUND'] > 0) ? '-' : '' ?><?= number_format($regular_refund_data->fields['REGULAR_REFUND'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">$<?= ($regular_refund_data->fields['REGULAR_REFUND'] > 0) ? '-' : '' ?><?= number_format($misc_refund_data->fields['MISC_REFUND'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">$<?= ($regular_refund_data->fields['REGULAR_REFUND'] > 0) ? '-' : '' ?><?= number_format($regular_refund_data->fields['REGULAR_REFUND'] + $misc_refund_data->fields['MISC_REFUND'], 2) ?></th>
                                                </tr>
                                                <tr>
                                                    <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">Transfer out</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">0.00</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">0.00</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">0.00</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $regular_data_yearly = $db_account->Execute(sprintf($regular_data_query, $net_year_date_condition));
                                                    $other_payment_data_yearly = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS OTHER_TOTAL FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = 0 AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Payment' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $net_year_date_condition");
                                                    $misc_data_yearly = $db_account->Execute(sprintf($misc_data_query, $net_year_date_condition));
                                                    ?>
                                                    <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">NET Y.T.D.</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important;">$<?= number_format($regular_data_yearly->fields['REGULAR_TOTAL'] + $other_payment_data_yearly->fields['OTHER_TOTAL'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">$<?= number_format($misc_data_yearly->fields['MISC_TOTAL'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important"><b>$<?= number_format($regular_data_yearly->fields['REGULAR_TOTAL'] + $other_payment_data_yearly->fields['OTHER_TOTAL'] + $misc_data_yearly->fields['MISC_TOTAL'], 2) ?></b></th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $regular_data_prev_year = $db_account->Execute(sprintf($regular_data_query, $prev_year_date_condition));
                                                    $other_payment_data_prev_year = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_PAYMENT.AMOUNT) AS OTHER_TOTAL FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = 0 AND DOA_ENROLLMENT_PAYMENT.TYPE = 'Payment' AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN $prev_year_date_condition");
                                                    $misc_data_prev_year = $db_account->Execute(sprintf($misc_data_query, $prev_year_date_condition));
                                                    ?>
                                                    <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">PRV. Y.T.D.</th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important;">$<?= number_format($regular_data_prev_year->fields['REGULAR_TOTAL'] + $other_payment_data_prev_year->fields['OTHER_TOTAL'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important">$<?= number_format($misc_data_prev_year->fields['MISC_TOTAL'], 2) ?></th>
                                                    <th style="width:25%; text-align: center; font-weight: normal !important"><b>$<?= number_format($regular_data_prev_year->fields['REGULAR_TOTAL'] + $other_payment_data_prev_year->fields['OTHER_TOTAL'] + $misc_data_prev_year->fields['MISC_TOTAL'], 2) ?></b></th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>
                                    <div class="table-responsive">
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:auto; font-weight: bold; border: 1px solid black; border-bottom: 0px solid black;" colspan="4">INQUIRIES</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold" colspan="3">LESSONS TAUGHT | Exchange</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold" rowspan="2">ACTIVE<br />
                                                        STUDENTS</th>
                                                </tr>
                                                <tr>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold; border-left: 1px solid black;" colspan="2">Contact</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold">Booked</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold; border-right: 1px solid black;">Showed</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold">Pvt Intv(front)</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold">Pvt Ren(back)</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold"># in class [incl.core]</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $active_interview_renewal_data = $db_account->Execute("SELECT (SELECT CONCAT(SUM(IF(Active.PK_USER_MASTER IS NOT NULL AND (twelfth_date IS NULL OR Active.DATE <= twelfth_date), 1, 0)), '/', SUM(IF(Active.PK_USER_MASTER IS NOT NULL AND Active.DATE > twelfth_date, 1, 0))) FROM (SELECT AC.PK_USER_MASTER, SUM(SC.UNIT) AS total_lessons, SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','), ',', 12), ',', -1) AS twelfth_date FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE = SC.PK_SCHEDULING_CODE WHERE AM.STATUS = 'A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') GROUP BY AC.PK_USER_MASTER HAVING total_lessons >= 12) markers RIGHT JOIN (SELECT AC.PK_USER_MASTER, MAX(AM.DATE) AS DATE FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER WHERE AM.STATUS = 'A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND AM.DATE BETWEEN DATE_ADD('$to_date', INTERVAL -30 DAY) AND '$to_date' GROUP BY AC.PK_USER_MASTER) Active USING (PK_USER_MASTER)) AS ACTIVE_INTERVIEW_RENEWAL_COUNT");
                                                    $active_interview_renewal_count = explode('/', $active_interview_renewal_data->fields['ACTIVE_INTERVIEW_RENEWAL_COUNT']);

                                                    $weekly_interview_renewal_data = $db_account->Execute("SELECT CONCAT(SUM(CASE WHEN W.DATE <= M.twelfth_date OR M.twelfth_date IS NULL THEN W.total_units ELSE 0 END),'/',SUM(CASE WHEN W.DATE > M.twelfth_date THEN W.total_units ELSE 0 END)) AS INTERVIEW_RENEWAL_COUNT FROM (SELECT AC.PK_USER_MASTER,SUM(SC.UNIT) AS total_lessons,SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','),',',12),',',-1) AS twelfth_date FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') GROUP BY AC.PK_USER_MASTER HAVING total_lessons>=12) AS M RIGHT JOIN (SELECT AC.PK_USER_MASTER,AM.DATE,SUM(SC.UNIT) AS total_units FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND AM.DATE BETWEEN $weekly_date_condition GROUP BY AC.PK_USER_MASTER,AM.DATE) AS W USING (PK_USER_MASTER)");
                                                    $weekly_interview_renewal_count = explode('/', $weekly_interview_renewal_data->fields['INTERVIEW_RENEWAL_COUNT']);
                                                    $group_data_weekly = $db_account->Execute("SELECT 
    COUNT(dac.PK_USER_MASTER) AS GROUP_COUNT
FROM DOA_APPOINTMENT_CUSTOMER dac
LEFT JOIN DOA_APPOINTMENT_MASTER dam 
    ON dac.PK_APPOINTMENT_MASTER = dam.PK_APPOINTMENT_MASTER
WHERE dam.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
    AND dam.APPOINTMENT_TYPE = 'GROUP'
    AND dam.PK_SERVICE_MASTER != 2
    AND dam.DATE BETWEEN $weekly_date_condition");

                                                    $weekly_customer_data = $db->Execute("SELECT DOA_USER_MASTER.PK_USER_MASTER FROM DOA_USERS LEFT JOIN DOA_USER_ROLES ON DOA_USER_ROLES.PK_USER = DOA_USERS.PK_USER LEFT JOIN DOA_USER_MASTER ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . " AND DOA_USERS.IS_DELETED = 0 AND DOA_USER_MASTER.PRIMARY_LOCATION_ID IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_USER_ROLES.PK_ROLES = 4 AND DOA_USERS.JOINING_DATE BETWEEN $weekly_date_condition");
                                                    $weekly_customer_id = [];
                                                    if ($weekly_customer_data->RecordCount() > 0) {
                                                        $weekly_customer_count = $weekly_customer_data->RecordCount();
                                                        while (!$weekly_customer_data->EOF) {
                                                            $weekly_customer_id[] = $weekly_customer_data->fields['PK_USER_MASTER'];
                                                            $weekly_customer_data->MoveNext();
                                                        }
                                                    } else {
                                                        $weekly_customer_count = 0;
                                                    }
                                                    $weekly_booked_data = $db_account->Execute("SELECT COUNT(DISTINCT(PK_USER_MASTER)) AS BOOKED_COUNT FROM DOA_APPOINTMENT_MASTER LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $weekly_customer_id) . ")");
                                                    $weekly_showed_data = $db_account->Execute("SELECT IFNULL(count(*),0) AS SHOWED_COUNT FROM (SELECT PK_USER_MASTER, MIN(DOA_APPOINTMENT_MASTER.DATE) AS FIRST_APPT FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $weekly_customer_id) . ") AND DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'NORMAL' AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS = 2 GROUP BY PK_USER_MASTER) A WHERE FIRST_APPT BETWEEN $weekly_date_condition");

                                                    $weekly_leads_data = $db->Execute("SELECT COUNT(PK_LEADS) AS LEADS_COUNT FROM DOA_LEADS WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND CREATED_ON BETWEEN $weekly_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold; border-left: 1px solid black;">Week</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= ($weekly_customer_count + $weekly_leads_data->fields['LEADS_COUNT']) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $weekly_booked_data->fields['BOOKED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important; border-right: 1px solid black;"><?= $weekly_showed_data->fields['SHOWED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $weekly_interview_renewal_count[0] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $weekly_interview_renewal_count[1] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $group_data_weekly->fields['GROUP_COUNT'] . " [" . $group_data_weekly->fields['GROUP_COUNT'] . "]" ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: bold">Department</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $yearly_interview_renewal_data = $db_account->Execute("SELECT CONCAT(SUM(CASE WHEN W.DATE <= M.twelfth_date OR M.twelfth_date IS NULL THEN W.total_units ELSE 0 END),'/',SUM(CASE WHEN W.DATE > M.twelfth_date THEN W.total_units ELSE 0 END)) AS INTERVIEW_RENEWAL_COUNT FROM (SELECT AC.PK_USER_MASTER,SUM(SC.UNIT) AS total_lessons,SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','),',',12),',',-1) AS twelfth_date FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') GROUP BY AC.PK_USER_MASTER HAVING total_lessons>=12) AS M RIGHT JOIN (SELECT AC.PK_USER_MASTER,AM.DATE,SUM(SC.UNIT) AS total_units FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND AM.DATE BETWEEN $net_year_date_condition GROUP BY AC.PK_USER_MASTER,AM.DATE) AS W USING (PK_USER_MASTER)");
                                                    $yearly_interview_renewal_count = explode('/', $yearly_interview_renewal_data->fields['INTERVIEW_RENEWAL_COUNT']);
                                                    $group_data_yearly = $db_account->Execute("SELECT 
    COUNT(dac.PK_USER_MASTER) AS GROUP_COUNT
FROM DOA_APPOINTMENT_CUSTOMER dac
LEFT JOIN DOA_APPOINTMENT_MASTER dam 
    ON dac.PK_APPOINTMENT_MASTER = dam.PK_APPOINTMENT_MASTER
WHERE dam.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
    AND dam.APPOINTMENT_TYPE = 'GROUP'
    AND dam.PK_SERVICE_MASTER != 2
    AND dam.DATE BETWEEN $net_year_date_condition");

                                                    $yearly_customer_data = $db->Execute("SELECT DOA_USER_MASTER.PK_USER_MASTER FROM DOA_USERS LEFT JOIN DOA_USER_ROLES ON DOA_USER_ROLES.PK_USER = DOA_USERS.PK_USER LEFT JOIN DOA_USER_MASTER ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . " AND DOA_USERS.IS_DELETED = 0 AND DOA_USER_MASTER.PRIMARY_LOCATION_ID IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_USER_ROLES.PK_ROLES = 4 AND DOA_USERS.JOINING_DATE BETWEEN $net_year_date_condition");
                                                    $yearly_customer_id = [];
                                                    if ($yearly_customer_data->RecordCount() > 0) {
                                                        $yearly_customer_count = $yearly_customer_data->RecordCount();
                                                        while (!$yearly_customer_data->EOF) {
                                                            $yearly_customer_id[] = $yearly_customer_data->fields['PK_USER_MASTER'];
                                                            $yearly_customer_data->MoveNext();
                                                        }
                                                    } else {
                                                        $yearly_customer_count = 0;
                                                    }
                                                    $yearly_booked_data = $db_account->Execute("SELECT COUNT(DISTINCT(PK_USER_MASTER)) AS BOOKED_COUNT FROM DOA_APPOINTMENT_MASTER LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $yearly_customer_id) . ")");
                                                    $yearly_showed_data = $db_account->Execute("SELECT IFNULL(count(*),0) AS SHOWED_COUNT FROM (SELECT PK_USER_MASTER, MIN(DOA_APPOINTMENT_MASTER.DATE) AS FIRST_APPT FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $yearly_customer_id) . ") AND DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'NORMAL' AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS = 2 GROUP BY PK_USER_MASTER) A WHERE FIRST_APPT BETWEEN $net_year_date_condition");

                                                    $yearly_leads_data = $db->Execute("SELECT COUNT(PK_LEADS) AS LEADS_COUNT FROM DOA_LEADS WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND CREATED_ON BETWEEN $net_year_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold; border-left: 1px solid black;">YTD</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $yearly_customer_count + $yearly_leads_data->fields['LEADS_COUNT'] ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $yearly_booked_data->fields['BOOKED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important; border-right: 1px solid black;"><?= $yearly_showed_data->fields['SHOWED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $yearly_interview_renewal_count[0] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $yearly_interview_renewal_count[1] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $group_data_yearly->fields['GROUP_COUNT'] . " [" . $group_data_yearly->fields['GROUP_COUNT'] . "]" ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= (isset($active_interview_renewal_count[0]) && $active_interview_renewal_count[0] !== '') ? $active_interview_renewal_count[0] : '0' ?> Intv(front)</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $prev_year_interview_renewal_data = $db_account->Execute("SELECT CONCAT(SUM(CASE WHEN W.DATE <= M.twelfth_date OR M.twelfth_date IS NULL THEN W.total_units ELSE 0 END),'/',SUM(CASE WHEN W.DATE > M.twelfth_date THEN W.total_units ELSE 0 END)) AS INTERVIEW_RENEWAL_COUNT FROM (SELECT AC.PK_USER_MASTER,SUM(SC.UNIT) AS total_lessons,SUBSTRING_INDEX(SUBSTRING_INDEX(GROUP_CONCAT(AM.DATE ORDER BY AM.DATE SEPARATOR ','),',',12),',',-1) AS twelfth_date FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') GROUP BY AC.PK_USER_MASTER HAVING total_lessons>=12) AS M RIGHT JOIN (SELECT AC.PK_USER_MASTER,AM.DATE,SUM(SC.UNIT) AS total_units FROM DOA_APPOINTMENT_CUSTOMER AC INNER JOIN DOA_APPOINTMENT_MASTER AM ON AC.PK_APPOINTMENT_MASTER=AM.PK_APPOINTMENT_MASTER INNER JOIN DOA_SCHEDULING_CODE SC ON AM.PK_SCHEDULING_CODE=SC.PK_SCHEDULING_CODE WHERE AM.STATUS='A' AND AM.PK_APPOINTMENT_STATUS IN (1,2,3,5,7,8) AND AM.APPOINTMENT_TYPE IN ('NORMAL','AD-HOC') AND AM.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND AM.DATE BETWEEN $prev_year_date_condition GROUP BY AC.PK_USER_MASTER,AM.DATE) AS W USING (PK_USER_MASTER)");
                                                    $prev_year_interview_renewal_count = explode('/', $prev_year_interview_renewal_data->fields['INTERVIEW_RENEWAL_COUNT']);
                                                    $group_data_prev_year = $db_account->Execute("SELECT 
    COUNT(dac.PK_USER_MASTER) AS GROUP_COUNT
FROM DOA_APPOINTMENT_CUSTOMER dac
LEFT JOIN DOA_APPOINTMENT_MASTER dam 
    ON dac.PK_APPOINTMENT_MASTER = dam.PK_APPOINTMENT_MASTER
WHERE dam.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
    AND dam.APPOINTMENT_TYPE = 'GROUP'
    AND dam.PK_SERVICE_MASTER != 2
    AND dam.DATE BETWEEN $prev_year_date_condition");

                                                    $prev_year_customer_data = $db->Execute("SELECT DOA_USER_MASTER.PK_USER_MASTER FROM DOA_USERS LEFT JOIN DOA_USER_ROLES ON DOA_USER_ROLES.PK_USER = DOA_USERS.PK_USER LEFT JOIN DOA_USER_MASTER ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER WHERE DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . " AND DOA_USERS.IS_DELETED = 0 AND DOA_USER_MASTER.PRIMARY_LOCATION_ID IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_USER_ROLES.PK_ROLES = 4 AND DOA_USERS.JOINING_DATE BETWEEN $prev_year_date_condition");
                                                    $prev_year_customer_id = [];
                                                    if ($prev_year_customer_data->RecordCount() > 0) {
                                                        $prev_year_customer_count = $prev_year_customer_data->RecordCount();
                                                        while (!$prev_year_customer_data->EOF) {
                                                            $prev_year_customer_id[] = $prev_year_customer_data->fields['PK_USER_MASTER'];
                                                            $prev_year_customer_data->MoveNext();
                                                        }
                                                    } else {
                                                        $prev_year_customer_count = 0;
                                                    }
                                                    $prev_year_booked_data = $db_account->Execute("SELECT COUNT(DISTINCT(PK_USER_MASTER)) AS BOOKED_COUNT FROM DOA_APPOINTMENT_MASTER LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $prev_year_customer_id) . ")");
                                                    $prev_year_showed_data = $db_account->Execute("SELECT IFNULL(count(*),0) AS SHOWED_COUNT FROM (SELECT PK_USER_MASTER, MIN(DOA_APPOINTMENT_MASTER.DATE) AS FIRST_APPT FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER IN (" . implode(',', $prev_year_customer_id) . ") AND DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'NORMAL' AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS = 2 GROUP BY PK_USER_MASTER) A WHERE FIRST_APPT BETWEEN $prev_year_date_condition");

                                                    $prev_year_leads_data = $db->Execute("SELECT COUNT(PK_LEADS) AS LEADS_COUNT FROM DOA_LEADS WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND CREATED_ON BETWEEN $prev_year_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold; border-left: 1px solid black; border-bottom: 1px solid black;">PREV</th>
                                                    <th style="width:10%; text-align: center; border-bottom: 1px solid black; font-weight: normal !important"><?= $prev_year_customer_count + $prev_year_leads_data->fields['LEADS_COUNT'] ?></th>
                                                    <th style="width:10%; text-align: center; border-bottom: 1px solid black; font-weight: normal !important"><?= $prev_year_booked_data->fields['BOOKED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; border-bottom: 1px solid black; font-weight: normal !important; border-right: 1px solid black;"><?= $prev_year_showed_data->fields['SHOWED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $prev_year_interview_renewal_count[0] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $prev_year_interview_renewal_count[1] ?? 0 ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= $group_data_prev_year->fields['GROUP_COUNT'] . " [" . $group_data_prev_year->fields['GROUP_COUNT'] . "]" ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important"><?= (isset($active_interview_renewal_count[1]) && $active_interview_renewal_count[1] !== '') ? $active_interview_renewal_count[1] : '0' ?> Ren(back)</th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>
                                    <div class="table-responsive">
                                        <?php if ($res->fields['FRANCHISE'] == 1) { ?>
                                            <label style="width:100%; text-align: center; font-weight: bold">UNIT SALES TRACKING</label>
                                        <?php } else { ?>
                                            <label style="width:100%; text-align: center; font-weight: bold">SALES TRACKING</label>
                                        <?php } ?>
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr>
                                                    <th style="width:5%; text-align: center; vertical-align:auto; font-weight: normal !important"></th>
                                                    <th style="width:19%; text-align: center; font-weight: bold" colspan="2">1st Enrollment</th>
                                                    <th style="width:19%; text-align: center; font-weight: bold" colspan="2">2nd Enrollment</th>
                                                    <th style="width:19%; text-align: center; font-weight: bold" colspan="2">3rd Enrollment</th>
                                                    <th style="width:19%; text-align: center; font-weight: bold" colspan="2">4+ Enrollment</th>
                                                    <th style="width:19%; text-align: center; font-weight: bold" colspan="2">Total</th>
                                                </tr>
                                                <?php
                                                $weekly_pre_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_pre_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                $weekly_pre_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_pre_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                //$weekly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                $weekly_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                //$weekly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_extension_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                $weekly_extension_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_extension_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                //$weekly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_renewal_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND IS_SALE = 'Y' AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");

                                                $weekly_renewal_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_renewal_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                ?>
                                                <tr>
                                                    <th style="width:5%; text-align: center; vertical-align:center; font-weight: bold" rowspan="3">Week</th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $weekly_booked_data->fields['BOOKED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $weekly_pre_original_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $weekly_original_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $weekly_original_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $weekly_extension_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $weekly_extension_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $weekly_renewal_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $weekly_renewal_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= ($weekly_booked_data->fields['BOOKED_COUNT'] ?? 0) + $weekly_original_tried->fields['TRIED'] + $weekly_extension_tried->fields['TRIED'] + $weekly_renewal_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $weekly_pre_original_sold->fields['SOLD'] + $weekly_original_sold->fields['SOLD'] + $weekly_extension_sold->fields['SOLD'] + $weekly_renewal_sold->fields['SOLD'] ?></th>
                                                </tr>
                                                <tr>
                                                    <th style="width:18%; text-align: center; vertical-align:auto; font-weight: normal !important" colspan="2">Units: <?= number_format($weekly_pre_original_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($weekly_original_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($weekly_extension_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($weekly_renewal_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($weekly_pre_original_units->fields['UNITS'] + $weekly_original_units->fields['UNITS'] + $weekly_extension_units->fields['UNITS'] + $weekly_renewal_units->fields['UNITS'], 2) ?></th>
                                                </tr>
                                                <tr>
                                                    <th style="width:18%; text-align: center; vertical-align:auto; font-weight: normal !important" colspan="2">$<?= number_format($weekly_pre_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($weekly_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($weekly_extension_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($weekly_renewal_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($weekly_pre_original_sales->fields['SALES'] + $weekly_original_sales->fields['SALES'] + $weekly_extension_sales->fields['SALES'] + $weekly_renewal_sales->fields['SALES'], 2) ?></th>
                                                </tr>

                                                <?php
                                                $weekly_pre_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS, SUM(ORIGINAL_SESSION_COUNT) AS ORIGINAL_UNITS, SUM(FINAL_AMOUNT) AS AMOUNT, SUM(ORIGINAL_AMOUNT) AS ORIGINAL_AMOUNT FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_SERVICE.STATUS IN ('C', 'CA') AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS, SUM(ORIGINAL_SESSION_COUNT) AS ORIGINAL_UNITS, SUM(FINAL_AMOUNT) AS AMOUNT, SUM(ORIGINAL_AMOUNT) AS ORIGINAL_AMOUNT FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_SERVICE.STATUS IN ('C', 'CA') AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_extension_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS, SUM(ORIGINAL_SESSION_COUNT) AS ORIGINAL_UNITS, SUM(FINAL_AMOUNT) AS AMOUNT, SUM(ORIGINAL_AMOUNT) AS ORIGINAL_AMOUNT FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_SERVICE.STATUS IN ('C', 'CA') AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                $weekly_renewal_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS, SUM(ORIGINAL_SESSION_COUNT) AS ORIGINAL_UNITS, SUM(FINAL_AMOUNT) AS AMOUNT, SUM(ORIGINAL_AMOUNT) AS ORIGINAL_AMOUNT FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_SERVICE.STATUS IN ('C', 'CA') AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                ?>
                                                <tr>
                                                    <th style="width:9%; text-align: center;font-weight: bold">Adjust</th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2"><?= $wpo_unit = (($weekly_pre_original_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_pre_original_units->fields['ORIGINAL_UNITS'] - $weekly_pre_original_units->fields['UNITS']) : 0) ?> / <?= number_format($wpo_session_price = (($weekly_pre_original_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_pre_original_units->fields['ORIGINAL_AMOUNT'] / $weekly_pre_original_units->fields['ORIGINAL_UNITS']) : 0), 2) ?> / $<?= number_format($wpo_total = (($weekly_pre_original_units->fields['ORIGINAL_UNITS'] > 0) ? (($weekly_pre_original_units->fields['ORIGINAL_UNITS'] - $weekly_pre_original_units->fields['UNITS']) * ($weekly_pre_original_units->fields['ORIGINAL_AMOUNT'] / $weekly_pre_original_units->fields['ORIGINAL_UNITS'])) : 0.00), 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2"><?= $wo_unit = (($weekly_original_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_original_units->fields['ORIGINAL_UNITS'] - $weekly_original_units->fields['UNITS']) : 0) ?> / <?= number_format($wo_session_price = (($weekly_original_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_original_units->fields['ORIGINAL_AMOUNT'] / $weekly_original_units->fields['ORIGINAL_UNITS']) : 0), 2) ?> / $<?= number_format($wo_total = (($weekly_original_units->fields['ORIGINAL_UNITS'] > 0) ? (($weekly_original_units->fields['ORIGINAL_UNITS'] - $weekly_original_units->fields['UNITS']) * ($weekly_original_units->fields['ORIGINAL_AMOUNT'] / $weekly_original_units->fields['ORIGINAL_UNITS'])) : 0.00), 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2"><?= $we_unit = (($weekly_extension_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_extension_units->fields['ORIGINAL_UNITS'] - $weekly_extension_units->fields['UNITS']) : 0) ?> / <?= number_format($we_session_price = (($weekly_extension_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_extension_units->fields['ORIGINAL_AMOUNT'] / $weekly_extension_units->fields['ORIGINAL_UNITS']) : 0), 2) ?> / $<?= number_format($we_total = (($weekly_extension_units->fields['ORIGINAL_UNITS'] > 0) ? (($weekly_extension_units->fields['ORIGINAL_UNITS'] - $weekly_extension_units->fields['UNITS']) * ($weekly_extension_units->fields['ORIGINAL_AMOUNT'] / $weekly_extension_units->fields['ORIGINAL_UNITS'])) : 0.00), 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2"><?= $wr_unit = (($weekly_renewal_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_renewal_units->fields['ORIGINAL_UNITS'] - $weekly_renewal_units->fields['UNITS']) : 0) ?> / <?= number_format($wr_session_price = (($weekly_renewal_units->fields['ORIGINAL_UNITS'] > 0) ? ($weekly_renewal_units->fields['ORIGINAL_AMOUNT'] / $weekly_renewal_units->fields['ORIGINAL_UNITS']) : 0), 2) ?> / $<?= number_format($wr_total = (($weekly_renewal_units->fields['ORIGINAL_UNITS'] > 0) ? (($weekly_renewal_units->fields['ORIGINAL_UNITS'] - $weekly_renewal_units->fields['UNITS']) * ($weekly_renewal_units->fields['ORIGINAL_AMOUNT'] / $weekly_renewal_units->fields['ORIGINAL_UNITS'])) : 0.00), 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2"><?= $wpo_unit + $wo_unit + $we_unit + $wr_unit ?> / <?= number_format($wpo_session_price + $wo_session_price + $we_session_price + $wr_session_price, 2) ?>/ $<?= number_format($wpo_total + $wo_total + $we_total + $wr_total, 2) ?></th>
                                                </tr>


                                                <?php
                                                $yearly_pre_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_pre_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                $yearly_pre_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_pre_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                //$yearly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_original_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_original_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                $yearly_original_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                //$yearly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_extension_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_extension_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                $yearly_extension_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_extension_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                //$yearly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_renewal_tried = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS TRIED FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('C', 'CO') AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_renewal_sold = $db_account->Execute("SELECT COUNT(DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER) AS SOLD FROM `DOA_ENROLLMENT_MASTER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND IS_SALE = 'Y' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");

                                                $yearly_renewal_units = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS UNITS FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0 AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                $yearly_renewal_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.IS_IMPORTED = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                ?>
                                                <tr>
                                                    <th style="width:5%; text-align: center; vertical-align:auto; font-weight: bold" rowspan="3">Net YTD</th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $yearly_booked_data->fields['BOOKED_COUNT'] ?? 0 ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $yearly_pre_original_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $yearly_original_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $yearly_original_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $yearly_extension_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $yearly_extension_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $yearly_renewal_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $yearly_renewal_sold->fields['SOLD'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">T : <?= $yearly_booked_data->fields['BOOKED_COUNT'] ?? 0 + $yearly_original_tried->fields['TRIED'] + $yearly_extension_tried->fields['TRIED'] + $yearly_renewal_tried->fields['TRIED'] ?></th>
                                                    <th style="width:9%; text-align: center; font-weight: normal !important">S : <?= $yearly_pre_original_sold->fields['SOLD'] + $yearly_original_sold->fields['SOLD'] + $yearly_extension_sold->fields['SOLD'] + $yearly_renewal_sold->fields['SOLD'] ?></th>
                                                </tr>
                                                <tr>
                                                    <th style="width:18%; text-align: center; vertical-align:auto; font-weight: normal !important" colspan="2">Units: <?= number_format($yearly_pre_original_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($yearly_original_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($yearly_extension_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($yearly_renewal_units->fields['UNITS'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">Units: <?= number_format($yearly_pre_original_units->fields['UNITS'] + $yearly_original_units->fields['UNITS'] + $yearly_extension_units->fields['UNITS'] + $yearly_renewal_units->fields['UNITS'], 2) ?></th>
                                                </tr>
                                                <tr>
                                                    <th style="width:18%; text-align: center; vertical-align:auto; font-weight: normal !important" colspan="2">$<?= number_format($yearly_pre_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($yearly_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($yearly_extension_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($yearly_renewal_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($yearly_pre_original_sales->fields['SALES'] + $yearly_original_sales->fields['SALES'] + $yearly_extension_sales->fields['SALES'] + $yearly_renewal_sales->fields['SALES'], 2) ?></th>
                                                </tr>


                                                <?php
                                                $prev_year_pre_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 5 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                $prev_year_original_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 2 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                $prev_year_extension_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 9 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                $prev_year_renewal_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND DOA_SERVICE_CODE.IS_GROUP = 0 AND PK_ENROLLMENT_TYPE = 13 AND ENROLLMENT_ID NOT LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                ?>
                                                <tr>
                                                    <th style="width:5%; text-align: center; vertical-align:auto; font-weight: bold">Prev</th>
                                                    <th style="width:18%; text-align: center; vertical-align:auto; font-weight: normal !important" colspan="2">$<?= number_format($prev_year_pre_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($prev_year_original_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($prev_year_extension_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($prev_year_renewal_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:18%; text-align: center; font-weight: normal !important" colspan="2">$<?= number_format($prev_year_pre_original_sales->fields['SALES'] + $prev_year_original_sales->fields['SALES'] + $prev_year_extension_sales->fields['SALES'] + $prev_year_renewal_sales->fields['SALES'], 2) ?></th>
                                                </tr>

                                            </thead>
                                        </table>
                                    </div>
                                    <div class="table-responsive">
                                        <?php if ($res->fields['FRANCHISE'] == 1) { ?>
                                            <label style="width:100%; text-align: center; font-weight: bold">MISCELLANEOUS / FESTIVAL SALES TRACKING</label>
                                        <?php } else { ?>
                                            <label style="width:100%; text-align: center; font-weight: bold">MISCELLANEOUS</label>
                                        <?php } ?>
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:auto; font-weight: bold" rowspan="2"></th>
                                                    <th style="width:20%; text-align: center; vertical-align:auto; font-weight: bold" colspan="2">NON-UNIT SALES</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold" rowspan="2">SUNDRY</th>
                                                    <th style="width:20%; text-align: center; font-weight: bold" rowspan="2">MISCELLANEOUS</th>
                                                </tr>
                                                <tr>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold">Private/coach</th>
                                                    <th style="width:10%; text-align: center; font-weight: bold">Class</th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $weekly_misc_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                    $weekly_private_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                    $weekly_class_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 1 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $weekly_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold">Week</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($weekly_private_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($weekly_class_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$0.00</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($weekly_misc_sales->fields['SALES'], 2) ?></th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $yearly_misc_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                    $yearly_private_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                    $yearly_class_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 1 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $net_year_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold">YTD</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($yearly_private_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($yearly_class_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$0.00</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($yearly_misc_sales->fields['SALES'], 2) ?></th>
                                                </tr>
                                                <tr>
                                                    <?php
                                                    $prev_year_misc_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                    $prev_year_private_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 0 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                    $prev_year_class_sales = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS SALES FROM `DOA_ENROLLMENT_SERVICE` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_SERVICE_CODE.IS_GROUP = 1 AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND MISC_ID LIKE '%MISC%' AND ENROLLMENT_DATE BETWEEN $prev_year_date_condition");
                                                    ?>
                                                    <th style="width:10%; text-align: center; vertical-align:auto; font-weight: bold">Prev.</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($prev_year_private_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($prev_year_class_sales->fields['SALES'], 2) ?></th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$0.00</th>
                                                    <th style="width:10%; text-align: center; font-weight: normal !important">$<?= number_format($prev_year_misc_sales->fields['SALES'], 2) ?></th>
                                                </tr>
                                            </thead>
                                        </table>
                                    </div>

                                    <!-- Add this after the miscellaneous table and before closing card-body -->
                                    <div class="table-responsive mt-4">
                                        <label style="width:100%; text-align: center; font-weight: bold">NON-UNIT SALES ENROLLMENT DETAILS</label>
                                        <table id="myTable" class="table table-bordered" data-page-length='50'>
                                            <thead>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:auto; font-weight: bold">Period</th>
                                                    <th style="width:40%; text-align: center; font-weight: bold">Private/Coach Enrollments</th>
                                                    <th style="width:40%; text-align: center; font-weight: bold">Class Enrollments</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                // Get non-unit private enrollment details for week with amounts
                                                $week_private_enrollments = $db_account->Execute("
                                                SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                    SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                FROM DOA_ENROLLMENT_MASTER em
                                                INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                AND em.MISC_ID LIKE '%MISC%' 
                                                AND sc.IS_GROUP = 0
                                                AND em.ENROLLMENT_DATE BETWEEN $weekly_date_condition
                                                GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                            ");

                                                // Get non-unit class enrollment details for week with amounts
                                                $week_class_enrollments = $db_account->Execute("
                                                SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                    SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                FROM DOA_ENROLLMENT_MASTER em
                                                INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                AND em.MISC_ID LIKE '%MISC%'
                                                AND sc.IS_GROUP = 1
                                                AND em.ENROLLMENT_DATE BETWEEN $weekly_date_condition
                                                GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                            ");

                                                // Calculate week totals
                                                $week_private_total = 0;
                                                $week_class_total = 0;
                                                ?>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:top; font-weight: bold">Week</th>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $private_count = $week_private_enrollments->RecordCount();
                                                        $private_details = [];
                                                        while (!$week_private_enrollments->EOF) {
                                                            $amount = $week_private_enrollments->fields['TOTAL_AMOUNT'];
                                                            $week_private_total += $amount;
                                                            $private_details[] = '#' . $week_private_enrollments->fields['ENROLLMENT_ID'] . ' - ' . $week_private_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($week_private_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $week_private_enrollments->MoveNext();
                                                        }
                                                        echo $private_count . ' enrollment' . ($private_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($week_private_total, 2) . '</strong>';
                                                        if ($private_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $private_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $class_count = $week_class_enrollments->RecordCount();
                                                        $class_details = [];
                                                        while (!$week_class_enrollments->EOF) {
                                                            $amount = $week_class_enrollments->fields['TOTAL_AMOUNT'];
                                                            $week_class_total += $amount;
                                                            $class_details[] = '#' . $week_class_enrollments->fields['ENROLLMENT_ID'] . ' - ' . $week_class_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($week_class_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $week_class_enrollments->MoveNext();
                                                        }
                                                        echo $class_count . ' enrollment' . ($class_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($week_class_total, 2) . '</strong>';
                                                        if ($class_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $class_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>

                                                <?php
                                                // Get non-unit private enrollment details for YTD with amounts
                                                $ytd_private_enrollments = $db_account->Execute("
                                                    SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                        SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                    FROM DOA_ENROLLMENT_MASTER em
                                                    INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                    INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                    WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                    AND em.MISC_ID LIKE '%MISC%' 
                                                    AND sc.IS_GROUP = 0
                                                    AND em.ENROLLMENT_DATE BETWEEN $net_year_date_condition
                                                    GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                                ");

                                                // Get non-unit class enrollment details for YTD with amounts
                                                $ytd_class_enrollments = $db_account->Execute("
                                                    SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                        SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                    FROM DOA_ENROLLMENT_MASTER em
                                                    INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                    INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                    WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                    AND em.MISC_ID LIKE '%MISC%'
                                                    AND sc.IS_GROUP = 1
                                                    AND em.ENROLLMENT_DATE BETWEEN $net_year_date_condition
                                                    GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                                ");

                                                // Calculate YTD totals
                                                $ytd_private_total = 0;
                                                $ytd_class_total = 0;
                                                ?>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:top; font-weight: bold">YTD</th>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $ytd_private_count = $ytd_private_enrollments->RecordCount();
                                                        $ytd_private_details = [];
                                                        while (!$ytd_private_enrollments->EOF) {
                                                            $amount = $ytd_private_enrollments->fields['TOTAL_AMOUNT'];
                                                            $ytd_private_total += $amount;
                                                            $ytd_private_details[] = '#' . $ytd_private_enrollments->fields['PK_ENROLLMENT_MASTER'] . ' - ' . $ytd_private_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($ytd_private_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $ytd_private_enrollments->MoveNext();
                                                        }
                                                        echo $ytd_private_count . ' enrollment' . ($ytd_private_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($ytd_private_total, 2) . '</strong>';
                                                        if ($ytd_private_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $ytd_private_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $ytd_class_count = $ytd_class_enrollments->RecordCount();
                                                        $ytd_class_details = [];
                                                        while (!$ytd_class_enrollments->EOF) {
                                                            $amount = $ytd_class_enrollments->fields['TOTAL_AMOUNT'];
                                                            $ytd_class_total += $amount;
                                                            $ytd_class_details[] = '#' . $ytd_class_enrollments->fields['PK_ENROLLMENT_MASTER'] . ' - ' . $ytd_class_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($ytd_class_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $ytd_class_enrollments->MoveNext();
                                                        }
                                                        echo $ytd_class_count . ' enrollment' . ($ytd_class_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($ytd_class_total, 2) . '</strong>';
                                                        if ($ytd_class_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $ytd_class_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>

                                                <?php
                                                // Get non-unit private enrollment details for Previous Year with amounts
                                                $prev_private_enrollments = $db_account->Execute("
                                                SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                    SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                FROM DOA_ENROLLMENT_MASTER em
                                                INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                AND em.MISC_ID LIKE '%MISC%'
                                                AND sc.IS_GROUP = 0
                                                AND em.ENROLLMENT_DATE BETWEEN $prev_year_date_condition
                                                GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                            ");

                                                // Get non-unit class enrollment details for Previous Year with amounts
                                                $prev_class_enrollments = $db_account->Execute("
                                                SELECT DISTINCT em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_ID, em.ENROLLMENT_NAME, em.ENROLLMENT_DATE, 
                                                    SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT
                                                FROM DOA_ENROLLMENT_MASTER em
                                                INNER JOIN DOA_ENROLLMENT_SERVICE es ON em.PK_ENROLLMENT_MASTER = es.PK_ENROLLMENT_MASTER
                                                INNER JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
                                                WHERE em.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
                                                AND em.MISC_ID LIKE '%MISC%'
                                                AND sc.IS_GROUP = 1
                                                AND em.ENROLLMENT_DATE BETWEEN $prev_year_date_condition
                                                GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
                                            ");

                                                // Calculate Previous Year totals
                                                $prev_private_total = 0;
                                                $prev_class_total = 0;
                                                ?>
                                                <tr>
                                                    <th style="width:20%; text-align: center; vertical-align:top; font-weight: bold">Prev.</th>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $prev_private_count = $prev_private_enrollments->RecordCount();
                                                        $prev_private_details = [];
                                                        while (!$prev_private_enrollments->EOF) {
                                                            $amount = $prev_private_enrollments->fields['TOTAL_AMOUNT'];
                                                            $prev_private_total += $amount;
                                                            $prev_private_details[] = '#' . $prev_private_enrollments->fields['ENROLLMENT_ID'] . ' - ' . $prev_private_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($prev_private_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $prev_private_enrollments->MoveNext();
                                                        }
                                                        echo $prev_private_count . ' enrollment' . ($prev_private_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($prev_private_total, 2) . '</strong>';
                                                        if ($prev_private_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $prev_private_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                    <td style="text-align: center;">
                                                        <?php
                                                        $prev_class_count = $prev_class_enrollments->RecordCount();
                                                        $prev_class_details = [];
                                                        while (!$prev_class_enrollments->EOF) {
                                                            $amount = $prev_class_enrollments->fields['TOTAL_AMOUNT'];
                                                            $prev_class_total += $amount;
                                                            $prev_class_details[] = '#' . $prev_class_enrollments->fields['ENROLLMENT_ID'] . ' - ' . $prev_class_enrollments->fields['ENROLLMENT_NAME'] . ' - ' . date('m/d/Y', strtotime($prev_class_enrollments->fields['ENROLLMENT_DATE'])) .
                                                                ' ($' . number_format($amount, 2) . ')';
                                                            $prev_class_enrollments->MoveNext();
                                                        }
                                                        echo $prev_class_count . ' enrollment' . ($prev_class_count != 1 ? 's' : '');
                                                        echo ' - Total: <strong>$' . number_format($prev_class_total, 2) . '</strong>';
                                                        if ($prev_class_count > 0) {
                                                            echo '<br><small style="font-weight:normal;">' . implode('<br>', $prev_class_details) . '</small>';
                                                        }
                                                        ?>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>

                                    <!-- Add this after the NON-UNIT SALES ENROLLMENT DETAILS section -->
                                    <div class="table-responsive mt-4">
                                        <label style="width:100%; text-align: center; font-weight: bold; background-color: #f8f9fa; padding: 10px;">ENROLLMENT AUDIT - DETAILED BREAKDOWN BY TYPE</label>

                                        <?php
                                        /**
                                         * Helper function to get enrollment details matching the main report
                                         * - Units queries use DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0
                                         * - Sales queries DO NOT use DOA_ENROLLMENT_BILLING
                                         * - Both use DOA_SERVICE_CODE.IS_GROUP = 0
                                         */
                                        function getEnrollmentDetailsAudit($db_account, $type_id, $date_condition, $location_id, $include_billing = true)
                                        {
                                            // For units: include billing with TOTAL_AMOUNT > 0
                                            // For sales: exclude billing
                                            $billing_join = $include_billing ? "LEFT JOIN DOA_ENROLLMENT_BILLING eb ON em.PK_ENROLLMENT_MASTER = eb.PK_ENROLLMENT_MASTER" : "";
                                            $billing_where = $include_billing ? "AND eb.TOTAL_AMOUNT > 0" : "";

                                            $details = $db_account->Execute("
            SELECT 
                em.PK_ENROLLMENT_MASTER,
                em.ENROLLMENT_ID,
                em.ENROLLMENT_NAME,
                em.ENROLLMENT_DATE,
                em.PK_ENROLLMENT_TYPE,
                SUM(es.NUMBER_OF_SESSION) AS TOTAL_UNITS,
                SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT,
                CONCAT(u.FIRST_NAME, ' ', u.LAST_NAME) AS CLIENT_NAME
            FROM DOA_ENROLLMENT_SERVICE es
            LEFT JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
            LEFT JOIN DOA_ENROLLMENT_MASTER em ON es.PK_ENROLLMENT_MASTER = em.PK_ENROLLMENT_MASTER
            LEFT JOIN DOA_MASTER.DOA_USER_MASTER um ON em.PK_USER_MASTER = um.PK_USER_MASTER
            LEFT JOIN DOA_MASTER.DOA_USERS u ON um.PK_USER = u.PK_USER
            " . $billing_join . "
            WHERE em.PK_LOCATION IN (" . $location_id . ")
            AND sc.IS_GROUP = 0
            AND em.PK_ENROLLMENT_TYPE = " . $type_id . "
            AND em.IS_IMPORTED = 0
            AND em.ENROLLMENT_DATE BETWEEN " . $date_condition . "
            " . $billing_where . "
            GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
            ORDER BY em.ENROLLMENT_DATE DESC
        ");

                                            $enrollments = [];
                                            $total_amount = 0;
                                            $total_units = 0;

                                            while (!$details->EOF) {
                                                $enrollments[] = [
                                                    'id' => $details->fields['ENROLLMENT_ID'],
                                                    'name' => $details->fields['ENROLLMENT_NAME'],
                                                    'client_name' => $details->fields['CLIENT_NAME'],
                                                    'date' => $details->fields['ENROLLMENT_DATE'],
                                                    'amount' => $details->fields['TOTAL_AMOUNT'],
                                                    'units' => $details->fields['TOTAL_UNITS'],
                                                    'pk_enrollment' => $details->fields['PK_ENROLLMENT_MASTER']
                                                ];
                                                $total_amount += $details->fields['TOTAL_AMOUNT'];
                                                $total_units += $details->fields['TOTAL_UNITS'];
                                                $details->MoveNext();
                                            }

                                            return [
                                                'enrollments' => $enrollments,
                                                'total_amount' => $total_amount,
                                                'total_units' => $total_units,
                                                'count' => count($enrollments)
                                            ];
                                        }

                                        /**
                                         * Helper function to get MISC enrollment details - matches main report
                                         * Main report uses MISC_ID LIKE '%MISC%' for misc section
                                         */
                                        function getMiscEnrollmentDetailsAudit($db_account, $date_condition, $location_id)
                                        {
                                            $details = $db_account->Execute("
            SELECT 
                em.PK_ENROLLMENT_MASTER,
                em.ENROLLMENT_ID,
                em.ENROLLMENT_NAME,
                em.ENROLLMENT_DATE,
                em.PK_ENROLLMENT_TYPE,
                SUM(es.NUMBER_OF_SESSION) AS TOTAL_UNITS,
                SUM(es.FINAL_AMOUNT) AS TOTAL_AMOUNT,
                CONCAT(u.FIRST_NAME, ' ', u.LAST_NAME) AS CLIENT_NAME
            FROM DOA_ENROLLMENT_SERVICE es
            LEFT JOIN DOA_SERVICE_CODE sc ON es.PK_SERVICE_CODE = sc.PK_SERVICE_CODE
            LEFT JOIN DOA_ENROLLMENT_MASTER em ON es.PK_ENROLLMENT_MASTER = em.PK_ENROLLMENT_MASTER
            LEFT JOIN DOA_MASTER.DOA_USER_MASTER um ON em.PK_USER_MASTER = um.PK_USER_MASTER
            LEFT JOIN DOA_MASTER.DOA_USERS u ON um.PK_USER = u.PK_USER
            WHERE em.PK_LOCATION IN (" . $location_id . ")
            AND sc.IS_GROUP = 0
            AND em.MISC_ID LIKE '%MISC%'
            AND em.IS_IMPORTED = 0
            AND em.ENROLLMENT_DATE BETWEEN " . $date_condition . "
            GROUP BY em.PK_ENROLLMENT_MASTER, em.ENROLLMENT_DATE
            ORDER BY em.ENROLLMENT_DATE DESC
        ");

                                            $enrollments = [];
                                            $total_amount = 0;
                                            $total_units = 0;

                                            while (!$details->EOF) {
                                                $enrollments[] = [
                                                    'id' => $details->fields['ENROLLMENT_ID'],
                                                    'name' => $details->fields['ENROLLMENT_NAME'],
                                                    'client_name' => $details->fields['CLIENT_NAME'],
                                                    'date' => $details->fields['ENROLLMENT_DATE'],
                                                    'amount' => $details->fields['TOTAL_AMOUNT'],
                                                    'units' => $details->fields['TOTAL_UNITS'],
                                                    'pk_enrollment' => $details->fields['PK_ENROLLMENT_MASTER']
                                                ];
                                                $total_amount += $details->fields['TOTAL_AMOUNT'];
                                                $total_units += $details->fields['TOTAL_UNITS'];
                                                $details->MoveNext();
                                            }

                                            return [
                                                'enrollments' => $enrollments,
                                                'total_amount' => $total_amount,
                                                'total_units' => $total_units,
                                                'count' => count($enrollments)
                                            ];
                                        }

                                        // Get data for each enrollment type
                                        // UNITS queries use billing (include_billing = true) - matches main report's units queries
                                        // SALES queries DON'T use billing (include_billing = false) - matches main report's sales queries

                                        // For UNITS display - with billing filter (matches main report units queries)
                                        $pre_original_units_data = getEnrollmentDetailsAudit($db_account, 5, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], true);
                                        $original_units_data = getEnrollmentDetailsAudit($db_account, 2, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], true);
                                        $extension_units_data = getEnrollmentDetailsAudit($db_account, 9, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], true);
                                        $renewal_units_data = getEnrollmentDetailsAudit($db_account, 13, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], true);

                                        // For SALES display - without billing filter (matches main report sales queries)
                                        $pre_original_sales_data = getEnrollmentDetailsAudit($db_account, 5, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], false);
                                        $original_sales_data = getEnrollmentDetailsAudit($db_account, 2, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], false);
                                        $extension_sales_data = getEnrollmentDetailsAudit($db_account, 9, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], false);
                                        $renewal_sales_data = getEnrollmentDetailsAudit($db_account, 13, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID'], false);

                                        // Get MISC data using MISC_ID LIKE '%MISC%'
                                        $misc_data = getMiscEnrollmentDetailsAudit($db_account, $weekly_date_condition, $_SESSION['DEFAULT_LOCATION_ID']);
                                        ?>

                                        <!-- 1st Enrollment (Pre-Original) - Type 5 -->
                                        <div style="margin-top: 20px; padding: 10px; background-color: #e3f2fd; border-left: 4px solid #1976d2; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0;">
                                                <i class="bi bi-file-text"></i> 1st Enrollment (Pre-Original) - Type 5
                                                <span style="font-weight: normal; font-size: 14px; color: #1976d2;">
                                                    (Count: <?= $pre_original_units_data['count'] ?>)
                                                </span>
                                            </h6>
                                            <table class="table table-bordered table-sm" style="margin: 5px 0 0 0;">
                                                <thead style="background-color: #bbdefb;">
                                                    <tr>
                                                        <th style="width: 20%; text-align: center;">Enrollment ID</th>
                                                        <th style="width: 35%; text-align: center;">Enrollment Name</th>
                                                        <th style="width: 20%; text-align: center;">Date</th>
                                                        <th style="width: 15%; text-align: center;">Units</th>
                                                        <th style="width: 15%; text-align: center;">Sales</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    // Get unique enrollments from units data
                                                    $enrollments = [];
                                                    foreach ($pre_original_units_data['enrollments'] as $e) {
                                                        $enrollments[$e['pk_enrollment']] = $e;
                                                    }
                                                    // Add sales data
                                                    foreach ($pre_original_sales_data['enrollments'] as $e) {
                                                        if (isset($enrollments[$e['pk_enrollment']])) {
                                                            $enrollments[$e['pk_enrollment']]['sales_amount'] = $e['amount'];
                                                        }
                                                    }
                                                    if (count($enrollments) > 0) {
                                                        foreach ($enrollments as $enrollment) { ?>
                                                            <tr>
                                                                <td style="text-align: center;">#<?= $enrollment['id'] ?></td>
                                                                <td style="text-align: left;"><?= htmlspecialchars($enrollment['name']) . ' (' . htmlspecialchars($enrollment['client_name']) . ')' ?></td>
                                                                <td style="text-align: center;"><?= date('m/d/Y', strtotime($enrollment['date'])) ?></td>
                                                                <td style="text-align: center;"><?= number_format($enrollment['units'], 2) ?></td>
                                                                <td style="text-align: center; font-weight: bold;">$<?= number_format(isset($enrollment['sales_amount']) ? $enrollment['sales_amount'] : $enrollment['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php }
                                                    } else { ?>
                                                        <tr>
                                                            <td colspan="5" style="text-align: center; color: #666; font-style: italic;">No enrollments found for this period.</td>
                                                        </tr>
                                                    <?php } ?>
                                                </tbody>
                                                <tfoot style="background-color: #e3f2fd; font-weight: bold;">
                                                    <tr>
                                                        <td colspan="3" style="text-align: right;">TOTALS:</td>
                                                        <td style="text-align: center;"><?= number_format($pre_original_units_data['total_units'], 2) ?></td>
                                                        <td style="text-align: center;">$<?= number_format($pre_original_sales_data['total_amount'], 2) ?></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- 2nd Enrollment (Original) - Type 2 -->
                                        <div style="margin-top: 15px; padding: 10px; background-color: #e8f5e9; border-left: 4px solid #388e3c; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0;">
                                                <i class="bi bi-file-text"></i> 2nd Enrollment (Original) - Type 2
                                                <span style="font-weight: normal; font-size: 14px; color: #388e3c;">
                                                    (Count: <?= $original_units_data['count'] ?>)
                                                </span>
                                            </h6>
                                            <table class="table table-bordered table-sm" style="margin: 5px 0 0 0;">
                                                <thead style="background-color: #c8e6c9;">
                                                    <tr>
                                                        <th style="width: 20%; text-align: center;">Enrollment ID</th>
                                                        <th style="width: 35%; text-align: center;">Enrollment Name</th>
                                                        <th style="width: 20%; text-align: center;">Date</th>
                                                        <th style="width: 15%; text-align: center;">Units</th>
                                                        <th style="width: 15%; text-align: center;">Sales</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $enrollments = [];
                                                    foreach ($original_units_data['enrollments'] as $e) {
                                                        $enrollments[$e['pk_enrollment']] = $e;
                                                    }
                                                    foreach ($original_sales_data['enrollments'] as $e) {
                                                        if (isset($enrollments[$e['pk_enrollment']])) {
                                                            $enrollments[$e['pk_enrollment']]['sales_amount'] = $e['amount'];
                                                        }
                                                    }
                                                    if (count($enrollments) > 0) {
                                                        foreach ($enrollments as $enrollment) { ?>
                                                            <tr>
                                                                <td style="text-align: center;">#<?= $enrollment['id'] ?></td>
                                                                <td style="text-align: left;"><?= htmlspecialchars($enrollment['name']) . ' (' . htmlspecialchars($enrollment['client_name']) . ')' ?></td>
                                                                <td style="text-align: center;"><?= date('m/d/Y', strtotime($enrollment['date'])) ?></td>
                                                                <td style="text-align: center;"><?= number_format($enrollment['units'], 2) ?></td>
                                                                <td style="text-align: center; font-weight: bold;">$<?= number_format(isset($enrollment['sales_amount']) ? $enrollment['sales_amount'] : $enrollment['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php }
                                                    } else { ?>
                                                        <tr>
                                                            <td colspan="5" style="text-align: center; color: #666; font-style: italic;">No enrollments found for this period.</td>
                                                        </tr>
                                                    <?php } ?>
                                                </tbody>
                                                <tfoot style="background-color: #e8f5e9; font-weight: bold;">
                                                    <tr>
                                                        <td colspan="3" style="text-align: right;">TOTALS:</td>
                                                        <td style="text-align: center;"><?= number_format($original_units_data['total_units'], 2) ?></td>
                                                        <td style="text-align: center;">$<?= number_format($original_sales_data['total_amount'], 2) ?></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- 3rd Enrollment (Extension) - Type 9 -->
                                        <div style="margin-top: 15px; padding: 10px; background-color: #fff3e0; border-left: 4px solid #f57c00; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0;">
                                                <i class="bi bi-file-text"></i> 3rd Enrollment (Extension) - Type 9
                                                <span style="font-weight: normal; font-size: 14px; color: #f57c00;">
                                                    (Count: <?= $extension_units_data['count'] ?>)
                                                </span>
                                            </h6>
                                            <table class="table table-bordered table-sm" style="margin: 5px 0 0 0;">
                                                <thead style="background-color: #ffe0b2;">
                                                    <tr>
                                                        <th style="width: 20%; text-align: center;">Enrollment ID</th>
                                                        <th style="width: 35%; text-align: center;">Enrollment Name</th>
                                                        <th style="width: 20%; text-align: center;">Date</th>
                                                        <th style="width: 15%; text-align: center;">Units</th>
                                                        <th style="width: 15%; text-align: center;">Sales</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $enrollments = [];
                                                    foreach ($extension_units_data['enrollments'] as $e) {
                                                        $enrollments[$e['pk_enrollment']] = $e;
                                                    }
                                                    foreach ($extension_sales_data['enrollments'] as $e) {
                                                        if (isset($enrollments[$e['pk_enrollment']])) {
                                                            $enrollments[$e['pk_enrollment']]['sales_amount'] = $e['amount'];
                                                        }
                                                    }
                                                    if (count($enrollments) > 0) {
                                                        foreach ($enrollments as $enrollment) { ?>
                                                            <tr>
                                                                <td style="text-align: center;">#<?= $enrollment['id'] ?></td>
                                                                <td style="text-align: left;"><?= htmlspecialchars($enrollment['name']) . ' (' . htmlspecialchars($enrollment['client_name']) . ')' ?></td>
                                                                <td style="text-align: center;"><?= date('m/d/Y', strtotime($enrollment['date'])) ?></td>
                                                                <td style="text-align: center;"><?= number_format($enrollment['units'], 2) ?></td>
                                                                <td style="text-align: center; font-weight: bold;">$<?= number_format(isset($enrollment['sales_amount']) ? $enrollment['sales_amount'] : $enrollment['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php }
                                                    } else { ?>
                                                        <tr>
                                                            <td colspan="5" style="text-align: center; color: #666; font-style: italic;">No enrollments found for this period.</td>
                                                        </tr>
                                                    <?php } ?>
                                                </tbody>
                                                <tfoot style="background-color: #fff3e0; font-weight: bold;">
                                                    <tr>
                                                        <td colspan="3" style="text-align: right;">TOTALS:</td>
                                                        <td style="text-align: center;"><?= number_format($extension_units_data['total_units'], 2) ?></td>
                                                        <td style="text-align: center;">$<?= number_format($extension_sales_data['total_amount'], 2) ?></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- 4+ Enrollment (Renewal) - Type 13 -->
                                        <div style="margin-top: 15px; padding: 10px; background-color: #fce4ec; border-left: 4px solid #c62828; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0;">
                                                <i class="bi bi-file-text"></i> 4+ Enrollment (Renewal) - Type 13
                                                <span style="font-weight: normal; font-size: 14px; color: #c62828;">
                                                    (Count: <?= $renewal_units_data['count'] ?>)
                                                </span>
                                            </h6>
                                            <table class="table table-bordered table-sm" style="margin: 5px 0 0 0;">
                                                <thead style="background-color: #f8bbd0;">
                                                    <tr>
                                                        <th style="width: 20%; text-align: center;">Enrollment ID</th>
                                                        <th style="width: 35%; text-align: center;">Enrollment Name</th>
                                                        <th style="width: 20%; text-align: center;">Date</th>
                                                        <th style="width: 15%; text-align: center;">Units</th>
                                                        <th style="width: 15%; text-align: center;">Sales</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php
                                                    $enrollments = [];
                                                    foreach ($renewal_units_data['enrollments'] as $e) {
                                                        $enrollments[$e['pk_enrollment']] = $e;
                                                    }
                                                    foreach ($renewal_sales_data['enrollments'] as $e) {
                                                        if (isset($enrollments[$e['pk_enrollment']])) {
                                                            $enrollments[$e['pk_enrollment']]['sales_amount'] = $e['amount'];
                                                        }
                                                    }
                                                    if (count($enrollments) > 0) {
                                                        foreach ($enrollments as $enrollment) { ?>
                                                            <tr>
                                                                <td style="text-align: center;">#<?= $enrollment['id'] ?></td>
                                                                <td style="text-align: left;"><?= htmlspecialchars($enrollment['name']) . ' (' . htmlspecialchars($enrollment['client_name']) . ')' ?></td>
                                                                <td style="text-align: center;"><?= date('m/d/Y', strtotime($enrollment['date'])) ?></td>
                                                                <td style="text-align: center;"><?= number_format($enrollment['units'], 2) ?></td>
                                                                <td style="text-align: center; font-weight: bold;">$<?= number_format(isset($enrollment['sales_amount']) ? $enrollment['sales_amount'] : $enrollment['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php }
                                                    } else { ?>
                                                        <tr>
                                                            <td colspan="5" style="text-align: center; color: #666; font-style: italic;">No enrollments found for this period.</td>
                                                        </tr>
                                                    <?php } ?>
                                                </tbody>
                                                <tfoot style="background-color: #fce4ec; font-weight: bold;">
                                                    <tr>
                                                        <td colspan="3" style="text-align: right;">TOTALS:</td>
                                                        <td style="text-align: center;"><?= number_format($renewal_units_data['total_units'], 2) ?></td>
                                                        <td style="text-align: center;">$<?= number_format($renewal_sales_data['total_amount'], 2) ?></td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </div>

                                        <!-- Miscellaneous -->
                                        <div style="margin-top: 15px; padding: 10px; background-color: #f3e5f5; border-left: 4px solid #6a1b9a; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0;">
                                                <i class="bi bi-file-text"></i> Miscellaneous
                                                <span style="font-weight: normal; font-size: 14px; color: #6a1b9a;">
                                                    (MISC_ID LIKE '%MISC%')
                                                </span>
                                                <span style="font-weight: normal; font-size: 14px; color: #555;">
                                                    (Count: <?= $misc_data['count'] ?> | Units: <?= number_format($misc_data['total_units'], 2) ?> | Sales: $<?= number_format($misc_data['total_amount'], 2) ?>)
                                                </span>
                                            </h6>
                                            <?php if (count($misc_data['enrollments']) > 0) { ?>
                                                <table class="table table-bordered table-sm" style="margin: 5px 0 0 0;">
                                                    <thead style="background-color: #e1bee7;">
                                                        <tr>
                                                            <th style="width: 20%; text-align: center;">Enrollment ID</th>
                                                            <th style="width: 35%; text-align: center;">Enrollment Name</th>
                                                            <th style="width: 20%; text-align: center;">Date</th>
                                                            <th style="width: 15%; text-align: center;">Units</th>
                                                            <th style="width: 15%; text-align: center;">Sales</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($misc_data['enrollments'] as $enrollment) { ?>
                                                            <tr>
                                                                <td style="text-align: center;">#<?= $enrollment['id'] ?></td>
                                                                <td style="text-align: left;"><?= htmlspecialchars($enrollment['name']) . ' (' . htmlspecialchars($enrollment['client_name']) . ')' ?></td>
                                                                <td style="text-align: center;"><?= date('m/d/Y', strtotime($enrollment['date'])) ?></td>
                                                                <td style="text-align: center;"><?= number_format($enrollment['units'], 2) ?></td>
                                                                <td style="text-align: center; font-weight: bold;">$<?= number_format($enrollment['amount'], 2) ?></td>
                                                            </tr>
                                                        <?php } ?>
                                                    </tbody>
                                                    <tfoot style="background-color: #f3e5f5; font-weight: bold;">
                                                        <tr>
                                                            <td colspan="3" style="text-align: right;">TOTALS:</td>
                                                            <td style="text-align: center;"><?= number_format($misc_data['total_units'], 2) ?></td>
                                                            <td style="text-align: center;">$<?= number_format($misc_data['total_amount'], 2) ?></td>
                                                        </tr>
                                                    </tfoot>
                                                </table>
                                            <?php } else { ?>
                                                <p style="margin: 5px 0 0 0; color: #666; font-style: italic;">No miscellaneous enrollments found for this period.</p>
                                            <?php } ?>
                                        </div>

                                        <!-- GRAND TOTAL -->
                                        <div style="margin-top: 15px; padding: 10px; background-color: #e0e0e0; border-left: 4px solid #333; border-radius: 4px;">
                                            <h6 style="font-weight: bold; margin: 0 0 5px 0; text-align: center;">
                                                <i class="bi bi-calculator"></i> GRAND TOTAL - All Enrollments
                                                <span style="font-weight: normal; font-size: 14px; color: #333;">
                                                    (Count: <?= $pre_original_units_data['count'] + $original_units_data['count'] + $extension_units_data['count'] + $renewal_units_data['count'] + $misc_data['count'] ?> |
                                                    Units: <?= number_format($pre_original_units_data['total_units'] + $original_units_data['total_units'] + $extension_units_data['total_units'] + $renewal_units_data['total_units'] + $misc_data['total_units'], 2) ?> |
                                                    Sales: $<?= number_format($pre_original_sales_data['total_amount'] + $original_sales_data['total_amount'] + $extension_sales_data['total_amount'] + $renewal_sales_data['total_amount'] + $misc_data['total_amount'], 2) ?>)
                                                </span>
                                            </h6>
                                        </div>

                                        <!-- Summary Audit Note -->
                                        <!-- <div style="margin-top: 20px; padding: 12px; background-color: #fff3cd; border: 1px solid #ffc107; border-radius: 5px;">
                                            <strong style="color: #856404;">📋 Query Logic Summary:</strong>
                                            <ul style="margin: 5px 0 0 20px; color: #856404;">
                                                <li><strong>Units Queries:</strong> Use <code>DOA_ENROLLMENT_BILLING.TOTAL_AMOUNT > 0</code> + <code>DOA_SERVICE_CODE.IS_GROUP = 0</code></li>
                                                <li><strong>Sales Queries:</strong> Use <code>DOA_SERVICE_CODE.IS_GROUP = 0</code> (NO billing filter)</li>
                                                <li><strong>Miscellaneous:</strong> Use <code>MISC_ID LIKE '%MISC%'</code> + <code>DOA_SERVICE_CODE.IS_GROUP = 0</code></li>
                                                <li><strong>Enrollment Type Mapping:</strong> Type 5 = 1st, Type 2 = 2nd, Type 9 = 3rd, Type 13 = 4+</li>
                                            </ul>
                                            <small style="color: #856404; display: block; margin-top: 5px;">
                                                ⚠️ <strong>Verify:</strong> Units and sales totals should now match the main report's Unit Sales Tracking section.
                                            </small>
                                        </div> -->
                                    </div>

                                </div>
                            </div>
                        </div>
                    </div>
                <?php } ?>

            </div>
        </div>
    </div>

    <?php require_once('../includes/footer.php'); ?>

</body>

</html>

<script>
    $(function() {
        // helper to read query params
        function getParam(name) {
            name = name.replace(/[\[\]]/g, "\\$&");
            var url = window.location.href;
            var regex = new RegExp("[?&]" + name + "(=([^&#]*)|&|#|$)");
            var results = regex.exec(url);
            if (!results || !results[2]) return null;
            return decodeURIComponent(results[2].replace(/\+/g, " "));
        }

        // 1) On page load: if URL contains week_number, populate the week picker
        var urlWeek = getParam('week_number') || getParam('WEEK_NUMBER');
        var urlStart = getParam('start_date') || getParam('START_DATE');

        if (urlWeek && urlStart) {
            // Format the week display
            $('#WEEK_NUMBER1').val("Week Number " + urlWeek);
            $('#weekly_start_date').val(urlStart);
        }

        // 2) Form submission handler - FIXED for Safari
        // 2) Form submission handler (week + range aware)
        $('#reportForm input[type="submit"]').on('click', function(e) {
            e.preventDefault();

            var mode = $("input[name='MODE']:checked").val();
            var clicked = $(this).attr('name'); // view | generate_pdf | generate_excel
            var params = {
                NAME: 'summary_of_studio_business_report',
                MODE: mode
            };

            if (mode === 'range') {
                var s = $('#range_start').val();
                var en = $('#range_end').val();
                if (!s || !en) {
                    alert('Select both Start Date and End Date.');
                    return false;
                }
                params.start_date = s;
                params.end_date = en;
            } else {
                var weekValue = $('#WEEK_NUMBER1').val();
                var startDate = $('#weekly_start_date').val();
                if (!weekValue || !startDate) {
                    alert('Please select a week');
                    return false;
                }
                params.WEEK_NUMBER = weekValue;
                params.start_date = startDate;
            }

            params[clicked] = 1;

            window.location.href = '<?= $_SERVER['PHP_SELF'] ?>?' + $.param(params);
            return false;
        });

        // 3) Week picker handler
        $(".week-picker").datepicker({
            showWeek: true,
            showOtherMonths: true,
            selectOtherMonths: true,
            changeMonth: true,
            changeYear: true,
            calculateWeek: function(date) {
                return '#' + getBusinessWeek(date).week;
            },

            beforeShowDay: function(date) {
                return [date.getDay() === 0, ''];
            },

            onSelect: function(dateText) {
                let d = new Date(dateText);
                let bw = getBusinessWeek(d);

                let start_date = (d.getMonth() + 1) + '/' + d.getDate() + '/' + d.getFullYear();

                $('#weekly_start_date').val(start_date);
                $(this).val("Week Number " + bw.week);
            }
        });

        function startOfWeekSunday(d) {
            let s = new Date(d);
            s.setHours(0, 0, 0, 0);
            s.setDate(s.getDate() - s.getDay()); // Sunday = 0
            return s;
        }

        function getBusinessWeek(date) {
            let d = new Date(date);
            d.setHours(0, 0, 0, 0);

            let weekStart = startOfWeekSunday(d);

            // Decide which year this week belongs to (majority rule)
            let yearCounts = {};
            for (let i = 0; i < 7; i++) {
                let wd = new Date(weekStart);
                wd.setDate(weekStart.getDate() + i);
                let y = wd.getFullYear();
                yearCounts[y] = (yearCounts[y] || 0) + 1;
            }

            let weekYear = Object.keys(yearCounts).reduce(function(a, b) {
                return yearCounts[a] >= yearCounts[b] ? a : b;
            });

            weekYear = parseInt(weekYear, 10);

            // Find Week 1 start for that weekYear:
            // First Sunday whose week has >=4 days in weekYear
            let jan1 = new Date(weekYear, 0, 1);
            jan1.setHours(0, 0, 0, 0);

            let w1 = startOfWeekSunday(jan1);

            let daysInWeekYear = 0;
            for (let j = 0; j < 7; j++) {
                let d1 = new Date(w1);
                d1.setDate(w1.getDate() + j);
                if (d1.getFullYear() === weekYear) {
                    daysInWeekYear++;
                }
            }

            if (daysInWeekYear < 4) {
                w1.setDate(w1.getDate() + 7);
            }

            // Count Sundays between w1 and weekStart
            let weeks = 0;
            let cursor = new Date(w1);

            while (cursor <= weekStart) {
                weeks++;
                cursor.setDate(cursor.getDate() + 7);
            }

            return {
                week: weeks,
                year: weekYear
            };
        }

        // Set initial value based on PHP variables
        <?php if (!empty($week_number)): ?>
            $('#WEEK_NUMBER1').val("Week Number <?= $week_number ?>");
        <?php endif; ?>
        <?php if (!empty($from_date)): ?>
            $('#weekly_start_date').val("<?= date('m/d/Y', strtotime($from_date)) ?>");
        <?php endif; ?>
    });
</script>

<script>
    $(function() {

        // helper to read query params
        function getParam(name) {
            name = name.replace(/[\[\]]/g, "\\$&");
            var url = window.location.href;
            var regex = new RegExp("[?&]" + name + "(=([^&#]*)|&|#|$)");
            var results = regex.exec(url);
            if (!results || !results[2]) return null;
            return decodeURIComponent(results[2].replace(/\+/g, " "));
        }

        // 1) On page load: if URL contains start_date/end_date, populate visible date fields
        var urlStart = getParam('start_date') || getParam('START_DATE') || getParam('startDate');
        var urlEnd = getParam('end_date') || getParam('END_DATE') || getParam('endDate');

        if (urlStart) {
            // If your server uses yyyy-mm-dd, convert to mm/dd/YYYY for your datepicker if needed.
            // Try to detect simple ISO format and convert:
            var s = urlStart;
            if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
                var d = new Date(s);
                if (!isNaN(d)) {
                    var mm = ('0' + (d.getMonth() + 1)).slice(-2);
                    var dd = ('0' + d.getDate()).slice(-2);
                    s = mm + '/' + dd + '/' + d.getFullYear();
                }
            }
            $('#START_DATE').val(s);
            $('#start_date').val(urlStart); // also set hidden (raw)
        }
        if (urlEnd) {
            var e = urlEnd;
            if (/^\d{4}-\d{2}-\d{2}$/.test(e)) {
                var d2 = new Date(e);
                if (!isNaN(d2)) {
                    var mm2 = ('0' + (d2.getMonth() + 1)).slice(-2);
                    var dd2 = ('0' + d2.getDate()).slice(-2);
                    e = mm2 + '/' + dd2 + '/' + d2.getFullYear();
                }
            }
            $('#END_DATE').val(e);
            $('#end_date').val(urlEnd);
        }

        // 2) Whenever the visible date fields change, keep hidden ones in sync
        $('#START_DATE, #END_DATE').on('change', function() {
            // Convert mm/dd/yyyy visible to server expected raw format (yyyy-mm-dd) if needed.
            function toIso(val) {
                if (!val) return '';
                var parts = val.split('/');
                if (parts.length === 3) {
                    return parts[2] + '-' + ('0' + parts[0]).slice(-2) + '-' + ('0' + parts[1]).slice(-2);
                }
                return val;
            }
            var visStart = $('#START_DATE').val();
            var visEnd = $('#END_DATE').val();
            $('#start_date').val(toIso(visStart));
            $('#end_date').val(toIso(visEnd));
        });

        // 3) On form submit or on clicking any generate button: ensure hidden inputs are up-to-date
        $('#reportForm').on('submit', function() {
            // copy visible to hidden just before submission
            var visStart = $('#START_DATE').val();
            var visEnd = $('#END_DATE').val();

            function toIso(val) {
                if (!val) return '';
                var parts = val.split('/');
                if (parts.length === 3) {
                    return parts[2] + '-' + ('0' + parts[0]).slice(-2) + '-' + ('0' + parts[1]).slice(-2);
                }
                return val;
            }
            $('#start_date').val(toIso(visStart));
            $('#end_date').val(toIso(visEnd));
            return true;
        });

        // Extra: if you have separate buttons triggering generation via JS (not standard submit),
        // make sure they trigger the above copy before any AJAX call. Example:
        $('input[name="generate_excel"], input[name="generate_pdf"]').on('click', function() {
            var visStart = $('#START_DATE').val();
            var visEnd = $('#END_DATE').val();

            function toIso(val) {
                if (!val) return '';
                var parts = val.split('/');
                if (parts.length === 3) {
                    return parts[2] + '-' + ('0' + parts[0]).slice(-2) + '-' + ('0' + parts[1]).slice(-2);
                }
                return val;
            }
            $('#start_date').val(toIso(visStart));
            $('#end_date').val(toIso(visEnd));
            // let the normal submit happen if button is submit-type; if not, you might need:
            // $(this).closest('form').submit();
        });

    });
</script>
<script>
    $(document).ready(function() {
        // Initialize Datepickers for the Range Mode
        $("#range_start").datepicker({
            dateFormat: "mm/dd/yy",
            changeMonth: true,
            changeYear: true,
            yearRange: "2000:2035",
            onSelect: function(selected) {
                $("#range_end").datepicker("option", "minDate", selected);
            }
        });
        $("#range_end").datepicker({
            dateFormat: "mm/dd/yy",
            changeMonth: true,
            changeYear: true,
            yearRange: "2000:2035"
        });

        // Toggle between Week and Range modes
        $("input[name='MODE']").on('change', function() {
            if ($(this).val() === 'range') {
                $('#weekWrap').hide();
                $('#rangeStartWrap, #rangeEndWrap').show();
                $('#WEEK_NUMBER1').prop('disabled', true).prop('required', false);
                $('#range_start, #range_end').prop('required', true);
            } else {
                $('#weekWrap').show();
                $('#rangeStartWrap, #rangeEndWrap').hide();
                $('#WEEK_NUMBER1').prop('disabled', false).prop('required', true);
                $('#range_start, #range_end').prop('required', false);

                // Clear out the range if they switch back to Week
                $('#weekly_end_date').val('');
                $('#range_start, #range_end').val('');
            }
        });

        // On submit, handle validation and set hidden fields
        $('#reportForm').on('submit', function(e) {
            if ($("input[name='MODE']:checked").val() === 'range') {
                var s = $('#range_start').val(),
                    en = $('#range_end').val();
                if (!s || !en) {
                    e.preventDefault();
                    alert('Select both Start Date and End Date.');
                    return false;
                }

                // Set the hidden fields that PHP expects
                $('#weekly_start_date').val(s);
                $('#weekly_end_date').val(en);

                // Important: Disable the week picker so its value isn't submitted
                // This forces the backend to rely purely on start_date and end_date
                $('#WEEK_NUMBER1').prop('disabled', true);

            } else {
                // Week mode
                $('#weekly_end_date').val(''); // clear end date
                $('#WEEK_NUMBER1').prop('disabled', false);

                // The week picker's onSelect already updates #weekly_start_date
                // We just need to make sure WEEK_NUMBER is submitted
            }
        });
    });
</script>
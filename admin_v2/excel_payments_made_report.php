<?php
set_time_limit(0);
ini_set('memory_limit', '1024M');

require_once('../global/config.php');
global $db, $db_account, $master_database, $account_database;
error_reporting(E_ALL);
ini_set('display_errors', 1);

include('../global/excel/Classes/PHPExcel/IOFactory.php');

$title = "PAYMENTS MADE REPORT";
$week_number = $from_date = $to_date = '';

$week_number = $_GET['week_number'] ?? $_GET['WEEK_NUMBER'] ?? $_SESSION['week_number'] ?? '';
$start_raw   = $_GET['start_date']  ?? $_GET['START_DATE']  ?? $_SESSION['start_date']  ?? '';
$end_raw     = $_GET['end_date']    ?? $_GET['END_DATE']    ?? $_SESSION['end_date']    ?? '';

if ($week_number !== '' && strpos($week_number, ' ') !== false) {
    $parts = explode(' ', $week_number);
    $week_number = $parts[2] ?? $parts[0];
}

if ($start_raw === '' || $end_raw === '') {
    header('Content-Type: text/html; charset=utf-8');
    echo "<h3>Error: Start Date and End Date are required.</h3>";
    exit;
}

$from_date = date('Y-m-d', strtotime($start_raw));
$to_date   = date('Y-m-d', strtotime($end_raw));

$payment_date    = " AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN '{$from_date}' AND '{$to_date}'";
$enrollment_date = " AND DOA_ENROLLMENT_MASTER.ENROLLMENT_DATE BETWEEN '{$from_date}' AND '{$to_date}'";

$account_data = $db->Execute("SELECT BUSINESS_NAME, FRANCHISE FROM DOA_ACCOUNT_MASTER WHERE PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");

// Location names
$results = $db->Execute("SELECT PK_LOCATION, LOCATION_NAME FROM DOA_LOCATION WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND ACTIVE = 1 AND PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");
$resultsArray = [];
while (!$results->EOF) {
    $resultsArray[] = $results->fields['LOCATION_NAME'];
    $results->MoveNext();
}
$concatenatedResults = implode(', ', $resultsArray);

// Tax rates (used only to decide whether the Sales Tax column is shown)
$location_tax_rates = [];
$has_any_tax = false;
foreach (explode(',', $_SESSION['DEFAULT_LOCATION_ID']) as $loc_id) {
    $tax_rate = getSalesTax($loc_id);
    $location_tax_rates[$loc_id] = $tax_rate;
    if ($tax_rate > 0) $has_any_tax = true;
}

$lastCol = $has_any_tax ? 'T' : 'S';

$objPHPExcel = new PHPExcel();
$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

$widths = ['A' => 13, 'B' => 15, 'C' => 18, 'D' => 13, 'E' => 9, 'F' => 18, 'G' => 15, 'H' => 13, 'I' => 13, 'J' => 20, 'K' => 20, 'L' => 15, 'M' => 15, 'N' => 15, 'O' => 18, 'P' => 13, 'Q' => 13, 'R' => 13, 'S' => 13, 'T' => 13];
foreach ($widths as $c => $w) $objPHPExcel->getActiveSheet()->getColumnDimension($c)->setWidth($w);

// Title
$objPHPExcel->getActiveSheet()->mergeCells("A1:{$lastCol}1");
$objPHPExcel->getActiveSheet()->setCellValue('A1', $title);
$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setSize(18)->setBold(true);
$objPHPExcel->getActiveSheet()->getRowDimension(1)->setRowHeight(36);
$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment()
    ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

// Row 2 - Location / Date range
$objPHPExcel->getActiveSheet()->mergeCells("A2:{$lastCol}2");
$objPHPExcel->getActiveSheet()->setCellValue(
    'A2',
    ($account_data->fields['FRANCHISE'] == 1 ? 'Franchisee: ' : '') . $concatenatedResults .
        '   (' . date('m/d/Y', strtotime($from_date)) . ' - ' . date('m/d/Y', strtotime($to_date)) . ')'
);
$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment()
    ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

$styleArray = ['borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']]]];
$objPHPExcel->getActiveSheet()->getStyle("A2:{$lastCol}2")->applyFromArray($styleArray);

// Headers
$headers = ['A' => 'Payment Date', 'B' => 'Payment Amount', 'C' => 'Enrollment Payment'];
if ($has_any_tax) $headers['D'] = 'Sales Tax';
$headers = array_merge($headers, [
    ($has_any_tax ? 'E' : 'D') => 'Tip',
    ($has_any_tax ? 'F' : 'E') => 'Payment Title',
    ($has_any_tax ? 'G' : 'F') => 'Payment Method',
    ($has_any_tax ? 'H' : 'G') => 'Card Type',
    ($has_any_tax ? 'I' : 'H') => 'Receipt',
    ($has_any_tax ? 'J' : 'I') => 'Memo',
    ($has_any_tax ? 'K' : 'J') => 'Client',
    ($has_any_tax ? 'L' : 'K') => 'Enrollment Name',
    ($has_any_tax ? 'M' : 'L') => 'Enrollment Date',
    ($has_any_tax ? 'N' : 'M') => 'Enrollment Type',
    ($has_any_tax ? 'O' : 'N') => 'Enrollment Cost',
    ($has_any_tax ? 'P' : 'O') => 'Enrollment Balance',
    ($has_any_tax ? 'Q' : 'P') => 'Closer',
    ($has_any_tax ? 'R' : 'Q') => 'Teacher1',
    ($has_any_tax ? 'S' : 'R') => 'Teacher2',
    ($has_any_tax ? 'T' : 'S') => 'Teacher3',
]);
foreach ($headers as $col => $header) {
    $cell = $col . '3';
    $objPHPExcel->getActiveSheet()->setCellValue($cell, $header);
    $objPHPExcel->getActiveSheet()->getStyle($cell)->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle($cell)->getAlignment()
        ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
        ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getStyle($cell)->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)->getStartColor()->setRGB('E8F4FF');
}
$objPHPExcel->getActiveSheet()->getStyle("A3:{$lastCol}3")->applyFromArray($styleArray);

$row = 4;

// ---------- QUERIES ----------
$all_payments = $db_account->Execute("SELECT
    DOA_ENROLLMENT_MASTER.PK_LOCATION,
    DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER,
    DOA_ENROLLMENT_MASTER.PK_USER_MASTER,
    DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE,
    DOA_ENROLLMENT_PAYMENT.TYPE,
    PAYMENT_DATE, AMOUNT, PAYMENT_INFO, PAYMENT_TYPE, RECEIPT_NUMBER, MEMO,
    CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS CLIENT,
    DOA_ENROLLMENT_MASTER.ENROLLMENT_NAME,
    DOA_ENROLLMENT_MASTER.ENROLLMENT_ID,
    DOA_ENROLLMENT_MASTER.MISC_ID,
    ENROLLMENT_DATE, ENROLLMENT_TYPE, TOTAL_AMOUNT, ENROLLMENT_BY_ID,
    COALESCE(DOA_ENROLLMENT_TIP.TIP_AMOUNT, 0) AS TIP_AMOUNT,
    DOA_ENROLLMENT_BILLING.SALES_TAX,
    DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT
FROM DOA_ENROLLMENT_PAYMENT
INNER JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER
INNER JOIN {$master_database}.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE=DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE
INNER JOIN {$master_database}.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER=DOA_USER_MASTER.PK_USER_MASTER
INNER JOIN {$master_database}.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER=DOA_USERS.PK_USER
INNER JOIN {$master_database}.DOA_ENROLLMENT_TYPE AS DOA_ENROLLMENT_TYPE ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_TYPE=DOA_ENROLLMENT_TYPE.PK_ENROLLMENT_TYPE
INNER JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER
LEFT JOIN DOA_ENROLLMENT_TIP ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_PAYMENT = DOA_ENROLLMENT_TIP.PK_ENROLLMENT_PAYMENT
WHERE DOA_USERS.IS_DELETED = 0 AND IS_REFUNDED = 0
AND DOA_ENROLLMENT_PAYMENT.NOT_EXPORT_TO_AMI = 0
AND DOA_ENROLLMENT_PAYMENT.IS_IMPORTED = 0
AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
{$payment_date}
GROUP BY DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_PAYMENT
ORDER BY DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE ASC");

$gift_payments = $db_account->Execute("SELECT
    DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_PAYMENT,
    DOA_ENROLLMENT_PAYMENT.PK_GIFT_CERTIFICATE_MASTER,
    DOA_PAYMENT_TYPE.PAYMENT_TYPE,
    DOA_ENROLLMENT_PAYMENT.TYPE,
    DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE,
    DOA_ENROLLMENT_PAYMENT.AMOUNT,
    DOA_ENROLLMENT_PAYMENT.PAYMENT_INFO,
    DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE,
    DOA_ENROLLMENT_PAYMENT.RECEIPT_NUMBER,
    DOA_ENROLLMENT_PAYMENT.IS_REFUNDED,
    DOA_ENROLLMENT_PAYMENT.PK_LOCATION,
    DOA_PAYMENT_TYPE.PAYMENT_TYPE AS PAYMENT_TYPE_NAME,
    DOA_GIFT_CERTIFICATE_MASTER.SENDER,
    DOA_GIFT_CERTIFICATE_MASTER.RECIPIENT,
    DOA_GIFT_CERTIFICATE_MASTER.LAST_NAME,
    DOA_GIFT_CERTIFICATE_MASTER.UNIQUE_ID,
    NULL AS ENROLLMENT_NAME, NULL AS ENROLLMENT_ID,
    NULL AS MISC_ID, NULL AS ENROLLMENT_DATE, NULL AS ENROLLMENT_TYPE,
    NULL AS TOTAL_AMOUNT, NULL AS ENROLLMENT_BY_ID, NULL AS PK_USER_MASTER,
    NULL AS CLIENT, 0 AS TIP_AMOUNT, 0 AS SALES_TAX, 0 AS SALES_TAX_PERCENT,
    NULL AS MEMO
FROM DOA_ENROLLMENT_PAYMENT
INNER JOIN {$master_database}.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE
    ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE
LEFT JOIN DOA_GIFT_CERTIFICATE_MASTER AS DOA_GIFT_CERTIFICATE_MASTER
    ON DOA_ENROLLMENT_PAYMENT.PK_GIFT_CERTIFICATE_MASTER = DOA_GIFT_CERTIFICATE_MASTER.PK_GIFT_CERTIFICATE_MASTER
WHERE (DOA_ENROLLMENT_PAYMENT.TYPE = 'Gift Certificate' OR DOA_ENROLLMENT_PAYMENT.TYPE = 'Refund Gift Certificate')
AND DOA_ENROLLMENT_PAYMENT.NOT_EXPORT_TO_AMI = 0
AND DOA_ENROLLMENT_PAYMENT.IS_IMPORTED = 0
AND DOA_ENROLLMENT_PAYMENT.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
{$payment_date}
ORDER BY DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE ASC");

$wallet_payments = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.*,
    CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS CLIENT,
    DOA_PAYMENT_TYPE.PAYMENT_TYPE, DOA_CUSTOMER_WALLET.BALANCE_LEFT, 0 AS TIP_AMOUNT
FROM DOA_ENROLLMENT_PAYMENT
LEFT JOIN DOA_CUSTOMER_WALLET ON DOA_ENROLLMENT_PAYMENT.PK_CUSTOMER_WALLET = DOA_CUSTOMER_WALLET.PK_CUSTOMER_WALLET
LEFT JOIN {$master_database}.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_CUSTOMER_WALLET.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER
LEFT JOIN {$master_database}.DOA_USERS AS DOA_USERS ON DOA_USER_MASTER.PK_USER = DOA_USERS.PK_USER
LEFT JOIN {$master_database}.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE = DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE
WHERE DOA_ENROLLMENT_PAYMENT.TYPE = 'Wallet'
AND DOA_ENROLLMENT_PAYMENT.PAYMENT_INFO != 'Gift Certificate'
AND DOA_ENROLLMENT_PAYMENT.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
AND DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE BETWEEN '{$from_date}' AND '{$to_date}'
ORDER BY DOA_ENROLLMENT_PAYMENT.PAYMENT_DATE ASC");

$regular_payments = [];
$refund_payments = [];
while (!$all_payments->EOF) {
    if ($all_payments->fields['TYPE'] == 'Refund') $refund_payments[] = $all_payments->fields;
    if ($all_payments->fields['TYPE'] == 'Payment') $regular_payments[] = $all_payments->fields;
    $all_payments->MoveNext();
}
while (!$gift_payments->EOF) {
    $g = $gift_payments->fields;
    if ($g['TYPE'] == 'Refund Gift Certificate') $refund_payments[] = $g;
    else $regular_payments[] = $g;
    $gift_payments->MoveNext();
}

$total_amount = $total_refund = $total_tips = $total_refund_tips = 0;
$total_tax_db = $total_refund_tax = 0;
$processed_teachers = [];

// Helper: write one row
function writeRow($sheet, &$row, $data, $isRefund, $lastCol, $styleArray)
{
    $colIdx = 0;
    foreach ($data as $val) {
        $colLetter = PHPExcel_Cell::stringFromColumnIndex($colIdx);
        $sheet->setCellValue($colLetter . $row, $val);
        if ($isRefund) {
            $sheet->getStyle($colLetter . $row)->getFont()->getColor()->setRGB('FF0000');
        }
        $colIdx++;
    }
    $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray($styleArray);
    $row++;
}

// ---- Wallet payments ----
while (!$wallet_payments->EOF) {
    if ($wallet_payments->fields['BALANCE_LEFT'] > 0) {
        $r = [
            date('m/d/Y', strtotime($wallet_payments->fields['PAYMENT_DATE'])),
            '$' . number_format($wallet_payments->fields['BALANCE_LEFT'], 2),
            '$' . number_format($wallet_payments->fields['BALANCE_LEFT'], 2),
        ];
        if ($has_any_tax) $r[] = '$0.00';
        $r[] = '$0.00';
        $r[] = 'Wallet';
        $r[] = $wallet_payments->fields['PAYMENT_TYPE'];
        $r[] = '-';
        $r[] = $wallet_payments->fields['RECEIPT_NUMBER'];
        $r[] = $wallet_payments->fields['MEMO'] ?? '-';
        $r[] = $wallet_payments->fields['CLIENT'];
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        $r[] = '-';
        writeRow($objPHPExcel->getActiveSheet(), $row, $r, false, $lastCol, $styleArray);
    }
    $wallet_payments->MoveNext();
}

// ---- Regular payments ----
foreach ($regular_payments as $payment) {
    $is_gift_certificate = ($payment['TYPE'] == 'Gift Certificate' || $payment['TYPE'] == 'Refund Gift Certificate');

    // Gift certificate buyer / receiver / code
    if ($is_gift_certificate) {
        $gift_buyer    = trim($payment['SENDER'] ?? '');
        $gift_receiver = trim(($payment['RECIPIENT'] ?? '') . ' ' . ($payment['LAST_NAME'] ?? ''));
        $gift_code     = trim($payment['UNIQUE_ID'] ?? '');
        $gift_memo     = ($gift_receiver !== '' ? 'To: ' . $gift_receiver : '') . ($gift_code !== '' ? ' | Code: ' . $gift_code : '');
    }

    $closer = '';
    if (!$is_gift_certificate && !empty($payment['ENROLLMENT_BY_ID'])) {
        $q = $db->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS CLOSER FROM DOA_USERS WHERE PK_USER = " . (int)$payment['ENROLLMENT_BY_ID']);
        $closer = $q->fields['CLOSER'] ?? '';
    }

    $teachers = [];
    if (!$is_gift_certificate && !empty($payment['PK_ENROLLMENT_MASTER'])) {
        $key = $payment['PK_ENROLLMENT_MASTER'];
        if (!isset($processed_teachers[$key])) {
            $q = $db_account->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS TEACHER
                FROM {$account_database}.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER
                LEFT JOIN {$account_database}.DOA_ENROLLMENT_SERVICE_PROVIDER AS DOA_ENROLLMENT_SERVICE_PROVIDER
                    ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE_PROVIDER.PK_ENROLLMENT_MASTER
                LEFT JOIN DOA_USERS ON DOA_ENROLLMENT_SERVICE_PROVIDER.SERVICE_PROVIDER_ID=DOA_USERS.PK_USER
                WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . (int)$key);
            $t = [];
            while (!$q->EOF) {
                $t[] = $q->fields['TEACHER'];
                $q->MoveNext();
            }
            $processed_teachers[$key] = $t;
        }
        $teachers = $processed_teachers[$key];
    }

    $tip_amount = $payment['TIP_AMOUNT'] ?? 0;

    $total_payment = $payment['AMOUNT'];
    $total_amount += $payment['AMOUNT'];
    $total_tips   += $tip_amount;

    $sales_tax_val     = $payment['SALES_TAX'] ?? 0;
    $sales_tax_percent = $payment['SALES_TAX_PERCENT'] ?? 0;
    $tax_display       = $sales_tax_val . '(' . number_format($sales_tax_percent, 2) . '%)';
    $total_tax_db     += $sales_tax_val;

    $pre_tax_payment = $payment['AMOUNT'] - $sales_tax_val - $tip_amount;
    $pre_tax_cost    = !empty($payment['TOTAL_AMOUNT']) ? $payment['TOTAL_AMOUNT'] - $sales_tax_val : 0;

    $card_type = in_array($payment['PAYMENT_TYPE'], ['Credit Card', 'Visa', 'Master Card', 'American Express', 'Card', 'Card On File'])
        ? $payment['PAYMENT_TYPE'] : '';

    if ($is_gift_certificate) {
        $payment_type = 'Gift Certificate';
        $enrollment_name = $gift_receiver !== '' ? $gift_receiver : '';
        $ENROLLMENT_ID = '';
        $MISC_ID = '';
        $client_name = $gift_buyer;
        $total_amount_display = '';
        $enrollment_date_display = '';
        $enrollment_type_display = '';
        $enrollment_balance_display = '';
        $memo_display = $gift_memo;
    } else {
        $pi = json_decode($payment['PAYMENT_INFO']);
        if ($payment['TYPE'] == 'Move') {
            $payment_type = 'Wallet';
        } elseif ($payment['PK_PAYMENT_TYPE'] == '2') {
            $payment_type = $payment['PAYMENT_TYPE'] . ' : ' . ($pi->CHECK_NUMBER ?? '');
        } elseif (in_array($payment['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
            $payment_type = $payment['PAYMENT_TYPE'] . ' # ' . ($pi->LAST4 ?? '');
        } else {
            $payment_type = $payment['PAYMENT_TYPE'];
        }
        $ENROLLMENT_ID = $payment['ENROLLMENT_ID'] ?? '';
        $MISC_ID       = $payment['MISC_ID'] ?? '';
        $client_name   = $payment['CLIENT'] ?? '';
        $total_amount_display     = !empty($pre_tax_cost) ? '$' . number_format($pre_tax_cost, 2) : '';
        $enrollment_date_display  = !empty($payment['ENROLLMENT_DATE']) ? date('m/d/Y', strtotime($payment['ENROLLMENT_DATE'])) : '';
        $enrollment_type_display  = $payment['ENROLLMENT_TYPE'] ?? '';
        $enrollment_balance_display = !empty($payment['TOTAL_AMOUNT']) ? '$' . number_format($pre_tax_cost - $pre_tax_payment, 2) : '';

        $nm = $payment['ENROLLMENT_NAME'] ?? '';
        $enrollment_name = $nm ? $nm . ' - ' : '';
        $memo_display = $payment['MEMO'] ?? '';
    }

    $enrollment_col = $is_gift_certificate
        ? $enrollment_name
        : (($enrollment_name . $ENROLLMENT_ID == null) ? $enrollment_name . $MISC_ID : $enrollment_name . $ENROLLMENT_ID);

    $r = [
        date('m/d/Y', strtotime($payment['PAYMENT_DATE'])),
        '$' . number_format($total_payment, 2),
        '$' . number_format($pre_tax_payment, 2),
    ];
    if ($has_any_tax) $r[] = $tax_display;
    $r[] = '$' . number_format($tip_amount, 2);
    $r[] = $payment_type;
    $r[] = $payment['PAYMENT_TYPE'];
    $r[] = $card_type;
    $r[] = $payment['RECEIPT_NUMBER'];
    $r[] = $memo_display;
    $r[] = $client_name;
    $r[] = $enrollment_col;
    $r[] = $enrollment_date_display;
    $r[] = $enrollment_type_display;
    $r[] = $total_amount_display;
    $r[] = $enrollment_balance_display;
    $r[] = $closer;
    $r[] = $teachers[0] ?? '';
    $r[] = $teachers[1] ?? '';
    $r[] = $teachers[2] ?? '';

    writeRow($objPHPExcel->getActiveSheet(), $row, $r, false, $lastCol, $styleArray);
}

// ---- Refunds ----
foreach ($refund_payments as $refund) {
    $is_gift_refund = ($refund['TYPE'] == 'Refund Gift Certificate');

    if ($is_gift_refund) {
        $gift_buyer    = trim($refund['SENDER'] ?? '');
        $gift_receiver = trim(($refund['RECIPIENT'] ?? '') . ' ' . ($refund['LAST_NAME'] ?? ''));
        $gift_code     = trim($refund['UNIQUE_ID'] ?? '');
        $gift_memo     = ($gift_receiver !== '' ? 'To: ' . $gift_receiver : '') . ($gift_code !== '' ? ' | Code: ' . $gift_code : '');
    }

    $total_refund += $refund['AMOUNT'];
    $refund_tip    = $refund['TIP_AMOUNT'] ?? 0;
    $total_refund_tips += $refund_tip;
    $refund_total  = $refund['AMOUNT'] + $refund_tip;

    $closer = '';
    if (!$is_gift_refund && !empty($refund['ENROLLMENT_BY_ID'])) {
        $q = $db->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS CLOSER FROM DOA_USERS WHERE PK_USER = " . (int)$refund['ENROLLMENT_BY_ID']);
        $closer = $q->fields['CLOSER'] ?? '';
    }

    $teachers = [];
    if (!$is_gift_refund && !empty($refund['PK_ENROLLMENT_MASTER'])) {
        $key = $refund['PK_ENROLLMENT_MASTER'];
        if (!isset($processed_teachers[$key])) {
            $q = $db_account->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS TEACHER
                FROM {$account_database}.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER
                LEFT JOIN {$account_database}.DOA_ENROLLMENT_SERVICE_PROVIDER AS DOA_ENROLLMENT_SERVICE_PROVIDER
                    ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE_PROVIDER.PK_ENROLLMENT_MASTER
                LEFT JOIN DOA_USERS ON DOA_ENROLLMENT_SERVICE_PROVIDER.SERVICE_PROVIDER_ID=DOA_USERS.PK_USER
                WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . (int)$key);
            $t = [];
            while (!$q->EOF) {
                $t[] = $q->fields['TEACHER'];
                $q->MoveNext();
            }
            $processed_teachers[$key] = $t;
        }
        $teachers = $processed_teachers[$key];
    }

    $refund_tax = 0;
    $refund_tax_display = '$0.00';
    $refund_location = $refund['PK_LOCATION'] ?? '';
    if ($has_any_tax && isset($location_tax_rates[$refund_location]) && $location_tax_rates[$refund_location] > 0) {
        $tax_rate = $location_tax_rates[$refund_location];
        $refund_base = $refund['AMOUNT'] / (1 + ($tax_rate / 100));
        $refund_tax = $refund['AMOUNT'] - $refund_base;
        $refund_tax_display = '$' . number_format($refund_tax, 2) . ' (' . $tax_rate . '%)';
    } else {
        $refund_tax_display = '$0.00';
    }
    $total_refund_tax += $refund_tax;

    $pre_tax_refund_payment = $refund['AMOUNT'] - $refund_tax - $refund_tip;
    $pre_tax_refund_cost    = !empty($refund['TOTAL_AMOUNT']) ? $refund['TOTAL_AMOUNT'] - $refund_tax : 0;

    $card_type = in_array($refund['PAYMENT_TYPE'], ['Credit Card', 'Visa', 'Master Card', 'American Express', 'Card', 'Card On File'])
        ? $refund['PAYMENT_TYPE'] : '';

    if ($is_gift_refund) {
        $refund_payment_type = 'Gift Certificate Refund';
        $enrollment_name = $gift_receiver !== '' ? $gift_receiver : '';
        $ENROLLMENT_ID = '';
        $MISC_ID = '';
        $client_name = $gift_buyer;
        $total_amount_display = '';
        $enrollment_date_display = '';
        $enrollment_type_display = '';
        $enrollment_balance_display = '';
        $memo_display = $gift_memo;
    } else {
        $pi = json_decode($refund['PAYMENT_INFO']);
        if ($refund['PK_PAYMENT_TYPE'] == '2') {
            $refund_payment_type = $refund['PAYMENT_TYPE'] . ' : ' . ($pi->CHECK_NUMBER ?? '');
        } elseif (in_array($refund['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
            $refund_payment_type = $refund['PAYMENT_TYPE'] . ' # ' . ($pi->LAST4 ?? '');
        } else {
            $refund_payment_type = $refund['PAYMENT_TYPE'];
        }
        $ENROLLMENT_ID = $refund['ENROLLMENT_ID'] ?? '';
        $MISC_ID       = $refund['MISC_ID'] ?? '';
        $client_name   = $refund['CLIENT'] ?? '';
        $total_amount_display       = !empty($pre_tax_refund_cost) ? '$' . number_format($pre_tax_refund_cost, 2) : '';
        $enrollment_date_display    = !empty($refund['ENROLLMENT_DATE']) ? date('m/d/Y', strtotime($refund['ENROLLMENT_DATE'])) : '';
        $enrollment_type_display    = $refund['ENROLLMENT_TYPE'] ?? '';
        $enrollment_balance_display = !empty($refund['TOTAL_AMOUNT']) ? '$' . number_format($pre_tax_refund_cost - $refund['AMOUNT'], 2) : '';

        $nm = $refund['ENROLLMENT_NAME'] ?? '';
        $enrollment_name = $nm ? $nm . ' - ' : '';
        $memo_display = $refund['MEMO'] ?? '';
    }

    $enrollment_col = $is_gift_refund
        ? $enrollment_name
        : (($enrollment_name . $ENROLLMENT_ID == null) ? $enrollment_name . $MISC_ID : $enrollment_name . $ENROLLMENT_ID);

    $title_cell = ($refund['PAYMENT_TYPE'] == 'Cash' && !$is_gift_refund)
        ? $refund['TYPE'] : $refund_payment_type;

    $r = [
        date('m/d/Y', strtotime($refund['PAYMENT_DATE'])),
        '$' . number_format($refund_total, 2),
        '$' . number_format($pre_tax_refund_payment, 2),
    ];
    if ($has_any_tax) $r[] = $refund_tax_display;
    $r[] = '$' . number_format($refund_tip, 2);
    $r[] = $title_cell;
    $r[] = $refund['PAYMENT_TYPE'];
    $r[] = $card_type;
    $r[] = $refund['RECEIPT_NUMBER'];
    $r[] = $memo_display;
    $r[] = $client_name;
    $r[] = $enrollment_col;
    $r[] = $enrollment_date_display;
    $r[] = $enrollment_type_display;
    $r[] = $total_amount_display;
    $r[] = $enrollment_balance_display;
    $r[] = $closer;
    $r[] = $teachers[0] ?? '';
    $r[] = $teachers[1] ?? '';
    $r[] = $teachers[2] ?? '';

    writeRow($objPHPExcel->getActiveSheet(), $row, $r, true, $lastCol, $styleArray);
}

// ---- Totals row ----
$objPHPExcel->getActiveSheet()->setCellValue('A' . $row, 'Total');
$objPHPExcel->getActiveSheet()->setCellValue('B' . $row, '$' . number_format(($total_amount + $total_tips) - ($total_refund + $total_refund_tips), 2));
$objPHPExcel->getActiveSheet()->setCellValue('C' . $row, '$' . number_format(
    ($total_amount - $total_tax_db - $total_tips) - ($total_refund - $total_refund_tax - $total_refund_tips),
    2
));

if ($has_any_tax) {
    $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, '$' . number_format($total_tax_db - $total_refund_tax, 2));
    $tipCol = 'E';
} else {
    $tipCol = 'D';
}
$objPHPExcel->getActiveSheet()->setCellValue($tipCol . $row, '$' . number_format($total_tips - $total_refund_tips, 2));

$objPHPExcel->getActiveSheet()->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
    'font' => ['bold' => true],
    'borders' => ['allborders' => ['style' => PHPExcel_Style_Border::BORDER_THIN, 'color' => ['rgb' => '000000']]],
    'fill' => ['type' => PHPExcel_Style_Fill::FILL_SOLID, 'color' => ['rgb' => 'E8F4FF']],
]);

if (ob_get_length()) ob_clean();
$outputFileName = 'PAYMENT_MADE_REPORT_' . date('Y-m-d_H-i-s') . '.xlsx';
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="' . $outputFileName . '"');
header('Cache-Control: max-age=0');
header('Cache-Control: max-age=1');
header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
header('Cache-Control: cache, must-revalidate');
header('Pragma: public');

$objWriter->save('php://output');
exit;

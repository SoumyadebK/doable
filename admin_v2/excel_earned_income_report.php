<?php
require_once('../global/config.php');
global $db;
global $db_account;
global $master_database;
global $account_database;
error_reporting(0);

include('../global/excel/Classes/PHPExcel/IOFactory.php');

$title = "Earned Income Report";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$type = $_GET['type'] ?? '';

$week_number = $_GET['week_number'] ?? '';
$YEAR = date('Y');

$from_date = date('Y-m-d', strtotime($_GET['start_date'] ?? date('Y-m-d')));
$to_date = date('Y-m-d', strtotime($_GET['end_date'] ?? date('Y-m-d')));

$instructor_id = $_GET['instructor_id'] ?? '';

$inputFileType = 'Excel2007';
$outputFileName = 'EARNED_INCOME_REPORT_' . date('Y-m-d_H-i-s') . '.xlsx';

$objPHPExcel = new PHPExcel();
$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

// Set column widths
$objPHPExcel->getActiveSheet()->getColumnDimension("A")->setWidth(13);
$objPHPExcel->getActiveSheet()->getColumnDimension("B")->setWidth(15);
$objPHPExcel->getActiveSheet()->getColumnDimension("C")->setWidth(18);
$objPHPExcel->getActiveSheet()->getColumnDimension("D")->setWidth(13);
$objPHPExcel->getActiveSheet()->getColumnDimension("E")->setWidth(20);
$objPHPExcel->getActiveSheet()->getColumnDimension("F")->setWidth(18);
$objPHPExcel->getActiveSheet()->getColumnDimension("G")->setWidth(13);
$objPHPExcel->getActiveSheet()->getColumnDimension("H")->setWidth(13);

// Title
$objPHPExcel->getActiveSheet()->mergeCells('A1:H1');
$objPHPExcel->getActiveSheet()->setCellValue('A1', $title);
$objPHPExcel->getActiveSheet()->getStyle('A1')->getFont()->setSize(18)->setBold(true);
$objPHPExcel->getActiveSheet()->getRowDimension(1)->setRowHeight(36);
$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment()
    ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

$objPHPExcel->getActiveSheet()->mergeCells('A2:H2');
$objPHPExcel->getActiveSheet()->setCellValue('A2', '(' . date('m/d/Y', strtotime($from_date)) . ' - ' . date('m/d/Y', strtotime($to_date)) . ')');
$objPHPExcel->getActiveSheet()->getStyle('A2')->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('A2')->getAlignment()
    ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
    ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

$styleArray = [
    'borders' => [
        'allborders' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ]
];
$objPHPExcel->getActiveSheet()->getStyle('A2:H2')->applyFromArray($styleArray);

// Headers - EXACTLY matching the main view
$headers = [
    'A' => 'Client',
    'B' => 'Instructor',
    'C' => 'Enrollment',
    'D' => 'Service & Scheduling Code',
    'E' => 'Date of Lesson',
    'F' => 'Time of Lesson',
    'G' => 'Amount of Lesson',
    'H' => 'Tax'
];

foreach ($headers as $col => $header) {
    $cell_no = $col . "3";
    $objPHPExcel->getActiveSheet()->setCellValue($cell_no, $header);
    $objPHPExcel->getActiveSheet()->getStyle($cell_no)->getFont()->setBold(true);
    $objPHPExcel->getActiveSheet()->getStyle($cell_no)->getAlignment()
        ->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER)
        ->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getStyle($cell_no)->getFill()
        ->setFillType(PHPExcel_Style_Fill::FILL_SOLID)
        ->getStartColor()->setRGB('E8F4FF');
}

$objPHPExcel->getActiveSheet()->getStyle('A3:H3')->applyFromArray($styleArray);

$row = 4;

$total_lesson_amount = 0;
$total_tax_amount = 0;
$lesson_count = 0;

$instructor_filter = '';
if ($instructor_id !== '') {
    $instructor_filter = " AND EXISTS (
        SELECT 1 FROM DOA_APPOINTMENT_SERVICE_PROVIDER ASPF
        WHERE ASPF.PK_APPOINTMENT_MASTER = AP.PK_APPOINTMENT_MASTER
          AND ASPF.PK_USER = " . (int)$instructor_id . "
    )";
}

$query = "SELECT 
            AP.PK_APPOINTMENT_MASTER,
            AP.PK_ENROLLMENT_MASTER,
            AP.DATE, 
            AP.START_TIME, 
            AP.END_TIME,
            AP.PK_SERVICE_MASTER,
            AP.PK_SCHEDULING_CODE,
            AP.PK_APPOINTMENT_STATUS
            FROM DOA_APPOINTMENT_MASTER AP
            WHERE AP.PK_APPOINTMENT_STATUS = 2 
            AND AP.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") 
            AND AP.DATE BETWEEN '" . $from_date . "' AND '" . $to_date . "' 
            " . $instructor_filter . " ORDER BY AP.DATE ASC, AP.START_TIME ASC";

$result = $db_account->Execute($query);

if (!$result) {
    die('Query failed: ' . $db_account->ErrorMsg());
}

while (!$result->EOF) {
    $lesson_count++;
    $enrollment_master_id = $result->fields['PK_ENROLLMENT_MASTER'];
    $appointment_master_id = $result->fields['PK_APPOINTMENT_MASTER'];

    // Default values for Ad-hoc / Group classes
    $customer_name = 'N/A';
    $enrollment_name = 'N/A (Ad-hoc/Group)';
    $amount = 0;
    $tax = 0;

    // 1. Logic if Enrollment Exists
    if ($enrollment_master_id > 0) {
        // --- STANDARD ENROLLMENT LOGIC ---
        // Get Client Name
        $customer = $db->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME 
                                                                              FROM DOA_USERS 
                                                                              INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER 
                                                                              LEFT JOIN $account_database.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER=DOA_USER_MASTER.PK_USER_MASTER 
                                                                              WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
        if ($customer->RecordCount() > 0) {
            $customer_name = $customer->fields['NAME'];
        }

        // Get Enrollment ID
        $enrollment = $db_account->Execute("SELECT ENROLLMENT_NAME, ENROLLMENT_ID FROM DOA_ENROLLMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
        if ($enrollment->RecordCount() > 0) {
            if ($enrollment->fields['ENROLLMENT_NAME'] == '') {
                $enrollment_name = $enrollment->fields['ENROLLMENT_ID'];
            } else {
                $enrollment_name = $enrollment->fields['ENROLLMENT_NAME'] . ' (' . $enrollment->fields['ENROLLMENT_ID'] . ')';
            }
        }

        // Get Amount and Tax
        $price = $db_account->Execute("SELECT PRICE_PER_SESSION FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
        $billing = $db_account->Execute("SELECT TOTAL_AMOUNT, SALES_TAX, SALES_TAX_PERCENT FROM DOA_ENROLLMENT_BILLING WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);

        $amount = ($price->RecordCount() > 0) ? $price->fields['PRICE_PER_SESSION'] : 0;
        $tax = ($billing->RecordCount() > 0) ? ($amount * $billing->fields['SALES_TAX_PERCENT'] / 100) : 0;
    } else {
        // --- NEW LOGIC: FOR AD-HOC / GROUP CLASSES ---

        // 1. Get Client Name from DOA_APPOINTMENT_CUSTOMER
        $adhoc_client_query = "SELECT CONCAT(U.FIRST_NAME, ' ', U.LAST_NAME) AS NAME 
                                                                           FROM DOA_APPOINTMENT_CUSTOMER AC
                                                                           INNER JOIN $master_database.DOA_USER_MASTER UM ON AC.PK_USER_MASTER = UM.PK_USER_MASTER
                                                                           INNER JOIN $master_database.DOA_USERS U ON UM.PK_USER = U.PK_USER
                                                                           WHERE AC.PK_APPOINTMENT_MASTER = " . $appointment_master_id . " 
                                                                           LIMIT 1";

        $adhoc_customer = $db_account->Execute($adhoc_client_query);

        if ($adhoc_customer->RecordCount() > 0) {
            $customer_name = $adhoc_customer->fields['NAME'];
        } else {
            // Fallback if no customer is found for this specific appointment
            $customer_name = 'Group/Ad-hoc';
        }

        // Set amount/tax to 0 for ad-hoc unless you have separate pricing logic
        $amount = 0;
        $tax = 0;
    }

    // 2. Get Service & Scheduling Code (From the specific Appointment Row)
    $service_name = 'N/A';
    $scheduling_code = 'N/A';

    if ($result->fields['PK_SERVICE_MASTER'] > 0) {
        $service = $db_account->Execute("SELECT SERVICE_NAME FROM DOA_SERVICE_MASTER WHERE PK_SERVICE_MASTER = " . $result->fields['PK_SERVICE_MASTER']);
        if ($service->RecordCount() > 0) $service_name = $service->fields['SERVICE_NAME'];
    }

    if ($result->fields['PK_SCHEDULING_CODE'] > 0) {
        $sc = $db_account->Execute("SELECT SCHEDULING_CODE FROM DOA_SCHEDULING_CODE WHERE PK_SCHEDULING_CODE = " . $result->fields['PK_SCHEDULING_CODE']);
        if ($sc->RecordCount() > 0) $scheduling_code = $sc->fields['SCHEDULING_CODE'];
    }

    // 3. Get Instructor (From the specific Appointment Row)
    $instructor_query = "SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS INSTRUCTOR_NAME 
                                                                     FROM DOA_APPOINTMENT_SERVICE_PROVIDER 
                                                                     INNER JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER = DOA_USERS.PK_USER
                                                                     WHERE DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER = " . $appointment_master_id . " LIMIT 1";

    $instructor = $db_account->Execute($instructor_query);
    $instructor_name = ($instructor->RecordCount() > 0) ? $instructor->fields['INSTRUCTOR_NAME'] : 'N/A';

    // Add to totals
    $total_lesson_amount += $amount;
    $total_tax_amount += $tax;

    $objPHPExcel->getActiveSheet()->setCellValue('A' . $row, $customer_name);
    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $instructor_name);
    $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, $enrollment_name);
    $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, $service_name . ' / ' . $scheduling_code);
    $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, date('m/d/Y', strtotime($result->fields['DATE'])));
    $objPHPExcel->getActiveSheet()->setCellValue('F' . $row, date('h:i A', strtotime($result->fields['START_TIME'])) . ' - ' . date('h:i A', strtotime($result->fields['END_TIME'])));
    $objPHPExcel->getActiveSheet()->setCellValue('G' . $row, '$' . number_format($amount, 2));
    $objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
    $objPHPExcel->getActiveSheet()->setCellValue('H' . $row, '$' . number_format($tax, 2));
    $objPHPExcel->getActiveSheet()->getStyle('H' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

    $objPHPExcel->getActiveSheet()->getStyle('A' . $row . ':H' . $row)->applyFromArray($styleArray);
    $row++;
    $result->MoveNext();
}

// Total row - EXACTLY matching the main view
$objPHPExcel->getActiveSheet()->setCellValue('F' . $row, 'Total');
$objPHPExcel->getActiveSheet()->getStyle('F' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('F' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

$objPHPExcel->getActiveSheet()->setCellValue('G' . $row, '$' . number_format($total_lesson_amount, 2));
$objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->setCellValue('H' . $row, '$' . number_format($total_tax_amount, 2));
$objPHPExcel->getActiveSheet()->getStyle('H' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('H' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->getStyle('A' . $row . ':H' . $row)->applyFromArray([
    'font' => ['bold' => true],
    'borders' => [
        'allborders' => [
            'style' => PHPExcel_Style_Border::BORDER_THIN,
            'color' => ['rgb' => '000000']
        ]
    ],
    'fill' => [
        'type' => PHPExcel_Style_Fill::FILL_SOLID,
        'color' => ['rgb' => 'E8F4FF']
    ]
]);

// Clear output buffer and send file
if (ob_get_length()) {
    ob_clean();
}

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

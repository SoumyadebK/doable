<?php
require_once('../global/config.php');
global $db;
global $db_account;
global $master_database;
global $account_database;
error_reporting(0);

include('../global/excel/Classes/PHPExcel/IOFactory.php');

$title = "Gift Certificate Report";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$type = $_GET['type'] ?? '';

$from_date = date('Y-m-d', strtotime($_GET['start_date'] ?? date('Y-m-d')));
$to_date = date('Y-m-d', strtotime($_GET['end_date'] ?? date('Y-m-d')));

$inputFileType = 'Excel2007';
$outputFileName = 'GIFT_CERTIFICATE_REPORT_' . date('Y-m-d_H-i-s') . '.xlsx';

$objPHPExcel = new PHPExcel();
$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');

// Set column widths
$objPHPExcel->getActiveSheet()->getColumnDimension("A")->setWidth(22);
$objPHPExcel->getActiveSheet()->getColumnDimension("B")->setWidth(22);
$objPHPExcel->getActiveSheet()->getColumnDimension("C")->setWidth(18);
$objPHPExcel->getActiveSheet()->getColumnDimension("D")->setWidth(15);
$objPHPExcel->getActiveSheet()->getColumnDimension("E")->setWidth(13);
$objPHPExcel->getActiveSheet()->getColumnDimension("F")->setWidth(13);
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
    'A' => 'Buyer',
    'B' => 'Recipient',
    'C' => 'Code',
    'D' => 'Purchase Date',
    'E' => 'Amount',
    'F' => 'Amount Used',
    'G' => 'Balance',
    'H' => 'Status'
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

$total_amount = 0;
$total_used = 0;
$total_balance = 0;
$cert_count = 0;

$query = "SELECT 
            DOA_GIFT_CERTIFICATE_MASTER.PK_GIFT_CERTIFICATE_MASTER,
            DOA_GIFT_CERTIFICATE_MASTER.RECIPIENT,
            DOA_GIFT_CERTIFICATE_MASTER.LAST_NAME,
            DOA_GIFT_CERTIFICATE_MASTER.SENDER,
            DOA_GIFT_CERTIFICATE_MASTER.UNIQUE_ID,
            DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE,
            DOA_GIFT_CERTIFICATE_MASTER.AMOUNT,
            DOA_GIFT_CERTIFICATE_MASTER.IS_REDEEMED,
            DOA_GIFT_CERTIFICATE_MASTER.REDEEMED_DATE,
            DOA_GIFT_CERTIFICATE_MASTER.ACTIVE
          FROM DOA_GIFT_CERTIFICATE_MASTER
          WHERE DOA_GIFT_CERTIFICATE_MASTER.PK_ACCOUNT_MASTER = " . intval($_SESSION['PK_ACCOUNT_MASTER']) . "
            AND DATE(DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE) BETWEEN '" . $from_date . "' AND '" . $to_date . "'
          ORDER BY DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE DESC";

$result = $db_account->Execute($query);

if (!$result) {
    die('Query failed: ' . $db_account->ErrorMsg());
}

while (!$result->EOF) {
    $cert_count++;

    $buyer = trim($result->fields['SENDER']);
    $recipient = trim($result->fields['RECIPIENT'] . ' ' . $result->fields['LAST_NAME']);
    $code = $result->fields['UNIQUE_ID'];
    $purchase_date = $result->fields['DATE_OF_PURCHASE'];
    $amount = floatval($result->fields['AMOUNT']);
    $is_redeemed = $result->fields['IS_REDEEMED'] == 1;
    $is_active = $result->fields['ACTIVE'] == 1;

    // Amount used & balance logic
    $amount_used = $is_redeemed ? $amount : 0;
    $balance = $amount - $amount_used;

    // Status
    if ($is_redeemed) {
        $status = 'Redeemed';
    } elseif ($is_active) {
        $status = 'Active';
    } else {
        $status = 'Inactive';
    }

    $total_amount += $amount;
    $total_used += $amount_used;
    $total_balance += $balance;

    $objPHPExcel->getActiveSheet()->setCellValue('A' . $row, $buyer);
    $objPHPExcel->getActiveSheet()->setCellValue('B' . $row, $recipient);
    $objPHPExcel->getActiveSheet()->setCellValue('C' . $row, $code);
    $objPHPExcel->getActiveSheet()->setCellValue('D' . $row, date('m/d/Y', strtotime($purchase_date)));
    $objPHPExcel->getActiveSheet()->setCellValue('E' . $row, '$' . number_format($amount, 2));
    $objPHPExcel->getActiveSheet()->getStyle('E' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
    $objPHPExcel->getActiveSheet()->setCellValue('F' . $row, '$' . number_format($amount_used, 2));
    $objPHPExcel->getActiveSheet()->getStyle('F' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
    $objPHPExcel->getActiveSheet()->setCellValue('G' . $row, '$' . number_format($balance, 2));
    $objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);
    $objPHPExcel->getActiveSheet()->setCellValue('H' . $row, $status);
    $objPHPExcel->getActiveSheet()->getStyle('H' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);

    $objPHPExcel->getActiveSheet()->getStyle('A' . $row . ':H' . $row)->applyFromArray($styleArray);
    $row++;
    $result->MoveNext();
}

if ($cert_count == 0) {
    $objPHPExcel->getActiveSheet()->mergeCells('A' . $row . ':H' . $row);
    $objPHPExcel->getActiveSheet()->setCellValue('A' . $row, 'No records found for the selected date range.');
    $objPHPExcel->getActiveSheet()->getStyle('A' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
    $objPHPExcel->getActiveSheet()->getStyle('A' . $row . ':H' . $row)->applyFromArray($styleArray);
    $row++;
}

// Total row - EXACTLY matching the main view
$objPHPExcel->getActiveSheet()->mergeCells('A' . $row . ':D' . $row);
$objPHPExcel->getActiveSheet()->setCellValue('A' . $row, 'Total');
$objPHPExcel->getActiveSheet()->getStyle('A' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('A' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->setCellValue('E' . $row, '$' . number_format($total_amount, 2));
$objPHPExcel->getActiveSheet()->getStyle('E' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('E' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->setCellValue('F' . $row, '$' . number_format($total_used, 2));
$objPHPExcel->getActiveSheet()->getStyle('F' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('F' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->setCellValue('G' . $row, '$' . number_format($total_balance, 2));
$objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getFont()->setBold(true);
$objPHPExcel->getActiveSheet()->getStyle('G' . $row)->getAlignment()->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_RIGHT);

$objPHPExcel->getActiveSheet()->setCellValue('H' . $row, '');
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

<?php
require_once('../global/config.php');
global $db;
global $db_account;
global $master_database;
global $upload_path;
global $http_path;

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4])) {
    header("location:../login.php");
    exit;
}

$PK_GIFT_CERTIFICATE_MASTER = $_GET['id'] ?: 0;

$enrollment_data = $db_account->Execute("SELECT GIFT_CERTIFICATE_PDF FROM DOA_GIFT_CERTIFICATE_MASTER WHERE PK_GIFT_CERTIFICATE_MASTER = '$PK_GIFT_CERTIFICATE_MASTER'");

$filePath = "../" . $upload_path . "/gift_certificate_pdf/" . $enrollment_data->fields['GIFT_CERTIFICATE_PDF'];

//echo $filePath; die;

// 3. Confirm file exists
if (!file_exists($filePath)) {
    http_response_code(404);
    die('File not found.');
}

// 4. Stream it
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="gift_certificate.pdf"'); // inline = opens in browser
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

readfile($filePath);
exit;

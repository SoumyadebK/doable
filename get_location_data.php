<?php
require_once('global/config.php');
global $db;

$data = $db->Execute("SELECT PK_LOCATION, PK_ACCOUNT_MASTER, LOCATION_NAME, LOCATION_CODE, EMAIL FROM `DOA_LOCATION` WHERE ACTIVE = 1 ORDER BY `PK_LOCATION` DESC");

while (!$data->EOF) {
    echo "<pre>";
    print_r($data->fields);
    echo "</pre>";
    $data->MoveNext();
}

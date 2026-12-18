<?php
require_once('global/config.php');
global $db;

$data = $db->Execute("SELECT PK_USER_AUTH_LOG, OTP, LOGIN_TIME FROM `DOA_USER_AUTH_LOG` ORDER BY `PK_USER_AUTH_LOG` DESC LIMIT 5");

while (!$data->EOF) {
    echo "<pre>";
    print_r($data->fields);
    echo "</pre>";
    $data->MoveNext();
}

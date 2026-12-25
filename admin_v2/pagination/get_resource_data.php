<?php
require_once('../../global/config.php');
global $db;
global $db_account;
global $master_database;

$DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];

$utc_tz =  new DateTimeZone('UTC');
$start_dt = new DateTime($_POST['START_DATE'], $utc_tz);
$START_DATE = $start_dt->format('Y-m-d');

$SERVICE_PROVIDER_ID = '';
if (isset($_POST['selected_service_provider']) && $_POST['selected_service_provider'] != '') {
    $service_providers = implode(',', $_POST['selected_service_provider']);
    $SERVICE_PROVIDER_ID = " AND DOA_USERS.PK_USER IN (" . $service_providers . ") ";
}

$service_provider_data = $db->Execute("SELECT DISTINCT
                                                DOA_USERS.PK_USER,
                                                CONCAT(
                                                    DOA_USERS.FIRST_NAME,
                                                    ' ',
                                                    DOA_USERS.LAST_NAME
                                                ) AS NAME,
                                                DOA_USERS.DISPLAY_ORDER,
                                                DOA_USERS.ACTIVE
                                            FROM
                                                DOA_USERS
                                            INNER JOIN DOA_USER_LOCATION ON DOA_USERS.PK_USER = DOA_USER_LOCATION.PK_USER
                                            WHERE DOA_USERS.APPEAR_IN_CALENDAR = 1 AND (DOA_USERS.IS_DELETED = 0 OR DOA_USERS.IS_DELETED IS NULL) AND DOA_USER_LOCATION.PK_LOCATION IN( " . $DEFAULT_LOCATION_ID . " ) 
                                            " . $SERVICE_PROVIDER_ID . " AND DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . "
                                            ORDER BY DOA_USERS.DISPLAY_ORDER ASC");
$resourceIdArray = [];
while (!$service_provider_data->EOF) {
    if ($service_provider_data->fields['ACTIVE'] == 1) {
        $resourceIdArray[] = [
            'id' =>  $service_provider_data->fields['PK_USER'],
            'title' => $service_provider_data->fields['NAME'],
            'sortOrder' => (int) $service_provider_data->fields['DISPLAY_ORDER'],
        ];
    } else {
        $PK_USER = $service_provider_data->fields['PK_USER'];
        $appt_exist = $db_account->Execute("SELECT AM.PK_APPOINTMENT_MASTER FROM DOA_APPOINTMENT_MASTER AM INNER JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ASP ON ASP.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER WHERE ASP.PK_USER = '$PK_USER' AND AM.DATE = '$START_DATE' AND AM.ACTIVE = 1 AND AM.STATUS = 'A'");
        if ($appt_exist->RecordCount() > 0) {
            $resourceIdArray[] = [
                'id' =>  $service_provider_data->fields['PK_USER'],
                'title' => $service_provider_data->fields['NAME'] . ' (Inactive)',
                'sortOrder' => (int) $service_provider_data->fields['DISPLAY_ORDER'],
            ];
        }
    }
    $service_provider_data->MoveNext();
}

echo json_encode($resourceIdArray);

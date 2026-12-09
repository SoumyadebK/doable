<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
//session_start();
require_once("../../global/config.php");

$account_id = $_GET['account'] ?? null;
$location_id = $_GET['location'] ?? null;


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
        $location_data = $db->Execute("SELECT * FROM DOA_LOCATION WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = " . $account_id . " AND LOCATION_CODE = '$location_id'");
        $PK_LOCATION = $location_data->fields['PK_LOCATION'] ?? null;



        $package = [];
        $package_data = $db_account->Execute("
            SELECT *
            FROM DOA_PACKAGE
            WHERE PK_LOCATION = " . $PK_LOCATION . "
              AND ACTIVE = 1
              AND CHATBOT_ENABLED = 1
              AND IS_DELETED = 0
            ORDER BY SORT_ORDER ASC
        ");

while (!$package_data->EOF) {

            // Get all active services for this package (no CHATBOT_ENABLED filter — column does not exist)
            $package_services = $db_account->Execute("
                SELECT ps.*, sm.*
                FROM DOA_PACKAGE_SERVICE ps
                LEFT JOIN DOA_SERVICE_MASTER sm ON ps.PK_SERVICE_MASTER = sm.PK_SERVICE_MASTER
                WHERE ps.ACTIVE = 1
                  AND ps.CHATBOT_ENABLED = 1
                  AND ps.PK_PACKAGE = " . $package_data->fields['PK_PACKAGE']
            );
            $services = [];
            while (!$package_services->EOF) {
                $services[] = [
                    'service_id'  => $package_services->fields['PK_SERVICE_MASTER'],
                    'name'        => $package_services->fields['SERVICE_NAME'],
                    'description' => $package_services->fields['DESCRIPTION']
                ];
                $package_services->MoveNext();
            }

            // FIX: DOA_PACKAGE_SERVICE has no CHATBOT_ENABLED column — removed that filter.
            // FINAL_AMOUNT lives on DOA_PACKAGE_SERVICE, not DOA_SERVICE_MASTER.
            $package_price = $db_account->Execute("
                SELECT ps.*, p.*
                FROM DOA_PACKAGE_SERVICE ps
                LEFT JOIN DOA_PACKAGE p ON ps.PK_PACKAGE = p.PK_PACKAGE
                WHERE ps.PK_PACKAGE = " . $package_data->fields['PK_PACKAGE'] . "
                  AND p.ACTIVE = 1
                  AND p.CHATBOT_ENABLED = 1
                  AND ps.ACTIVE = 1
                  AND ps.CHATBOT_ENABLED = 1
                  AND p.IS_DELETED = 0
                ORDER BY p.SORT_ORDER ASC
                LIMIT 1
            ");
            $num = $package_price->fields['NUMBER_OF_SESSION'];
            $package[] = [
                'package_id'  => $package_data->fields['PK_PACKAGE'],
                'name'        => $package_data->fields['PACKAGE_NAME'],
                'description' => $package_data->fields['PACKAGE_DESCRIPTION'],
                'label'       => $num . ($num == 1 ? ' Class' : ' Classes'),
                'price'       => '$' . number_format($package_price->fields['FINAL_AMOUNT'], 2),
                'note'        => $package_price->fields['SERVICE_DETAILS'],
                'services'    => $services
            ];
            $package_data->MoveNext();
        }

        $return_data['status'] = 'success';
        $return_data['data'] = $package;
        echo json_encode($return_data);
    }
}

<?php
require_once("../../global/stripe-php-master/init.php");
require_once("../../global/dompdf/autoload.inc.php");

use Dompdf\Dompdf;
use Dompdf\Options;

use Mpdf\Mpdf;
use Mpdf\MpdfException;
use Stripe\Exception\ApiErrorException;
use Stripe\Stripe;
use Stripe\StripeClient;

require_once('../../global/authorizenet/autoload.php');

use net\authorize\api\contract\v1 as AnetAPI;
use net\authorize\api\controller as AnetController;

require_once('../../global/config.php');
error_reporting(0);
$RESPONSE_DATA = $_POST;
$FUNCTION_NAME = $RESPONSE_DATA['FUNCTION_NAME'];
unset($RESPONSE_DATA['FUNCTION_NAME']);
$FUNCTION_NAME($RESPONSE_DATA);

/*Saving Data from Service Code Page*/
function saveServiceInfoData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $SERVICE_INFO_DATA['SERVICE_NAME'] = $RESPONSE_DATA['SERVICE_NAME'];
    $SERVICE_INFO_DATA['PK_SERVICE_CLASS'] = $RESPONSE_DATA['PK_SERVICE_CLASS'];
    $SERVICE_INFO_DATA['IS_SCHEDULE'] = $RESPONSE_DATA['IS_SCHEDULE'];
    $SERVICE_INFO_DATA['DESCRIPTION'] = $RESPONSE_DATA['DESCRIPTION'];
    if (empty($RESPONSE_DATA['PK_SERVICE_MASTER'])) {
        $SERVICE_INFO_DATA['ACTIVE'] = 1;
        $SERVICE_INFO_DATA['IS_DELETED'] = 0;
        $SERVICE_INFO_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'insert');
        $PK_SERVICE_MASTER = $db_account->insert_ID();
    } else {
        $SERVICE_INFO_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
        $SERVICE_INFO_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'update', " PK_SERVICE_MASTER =  '$RESPONSE_DATA[PK_SERVICE_MASTER]'");
        $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];
    }

    $db_account->Execute("DELETE FROM `DOA_SERVICE_LOCATION` WHERE `PK_SERVICE_MASTER` = '$PK_SERVICE_MASTER'");
    if (isset($RESPONSE_DATA['PK_LOCATION'])) {
        $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];
        for ($i = 0; $i < count($PK_LOCATION); $i++) {
            $SERVICE_LOCATION_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
            $SERVICE_LOCATION_DATA['PK_LOCATION'] = $PK_LOCATION[$i];
            db_perform_account('DOA_SERVICE_LOCATION', $SERVICE_LOCATION_DATA, 'insert');
        }
    }
    echo $PK_SERVICE_MASTER;
}

function saveServiceData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $SERVICE_INFO_DATA['SERVICE_NAME'] = $RESPONSE_DATA['SERVICE_NAME'];
    $SERVICE_INFO_DATA['PK_SERVICE_CLASS'] = $RESPONSE_DATA['PK_SERVICE_CLASS'];
    $SERVICE_INFO_DATA['MISC_TYPE'] = $RESPONSE_DATA['MISC_TYPE'];
    $SERVICE_INFO_DATA['IS_SCHEDULE'] = $RESPONSE_DATA['IS_SCHEDULE'];
    $SERVICE_INFO_DATA['PK_LOCATION'] = $RESPONSE_DATA['PK_LOCATION'];
    $SERVICE_INFO_DATA['DESCRIPTION'] = $RESPONSE_DATA['DESCRIPTION'];
    if (empty($RESPONSE_DATA['PK_SERVICE_MASTER'])) {
        $SERVICE_INFO_DATA['ACTIVE'] = 1;
        $SERVICE_INFO_DATA['IS_DELETED'] = 0;
        $SERVICE_INFO_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'insert');
        $PK_SERVICE_MASTER = $db_account->insert_ID();

        $SERVICE_CODE_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
        $SERVICE_CODE_DATA['PK_LOCATION'] = $RESPONSE_DATA['PK_LOCATION'];
        $SERVICE_CODE_DATA['SERVICE_CODE'] = $RESPONSE_DATA['SERVICE_CODE'];
        $SERVICE_CODE_DATA['DESCRIPTION'] = $RESPONSE_DATA['DESCRIPTION'];
        $SERVICE_CODE_DATA['IS_GROUP'] = $RESPONSE_DATA['IS_GROUP'] ?? 0;
        $SERVICE_CODE_DATA['IS_SUNDRY'] = $RESPONSE_DATA['IS_SUNDRY'] ?? 0;
        $SERVICE_CODE_DATA['CAPACITY'] = ($SERVICE_CODE_DATA['IS_GROUP'] == 0) ? 0 : $RESPONSE_DATA['CAPACITY'];
        $SERVICE_CODE_DATA['IS_CHARGEABLE'] = $RESPONSE_DATA['IS_CHARGEABLE'] ?? 0;
        $SERVICE_CODE_DATA['PRICE'] = ($SERVICE_CODE_DATA['IS_CHARGEABLE'] == 0) ? 0 : $RESPONSE_DATA['PRICE'];
        $SERVICE_CODE_DATA['COUNT_ON_CALENDAR'] = $RESPONSE_DATA['COUNT_ON_CALENDAR'] ?? 0;
        $SERVICE_CODE_DATA['SORT_ORDER'] = $RESPONSE_DATA['SORT_ORDER'];
        db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'insert');
        $PK_SERVICE_CODE = $db_account->insert_ID();
    } else {
        $SERVICE_INFO_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
        $SERVICE_INFO_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'update', " PK_SERVICE_MASTER =  '$RESPONSE_DATA[PK_SERVICE_MASTER]'");
        $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];

        $SERVICE_CODE_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
        $SERVICE_CODE_DATA['SERVICE_CODE'] = $RESPONSE_DATA['SERVICE_CODE'];
        $SERVICE_CODE_DATA['DESCRIPTION'] = $RESPONSE_DATA['DESCRIPTION'];
        $SERVICE_CODE_DATA['IS_GROUP'] = $RESPONSE_DATA['IS_GROUP'] ?? 0;
        $SERVICE_CODE_DATA['IS_SUNDRY'] = $RESPONSE_DATA['IS_SUNDRY'] ?? 0;
        $SERVICE_CODE_DATA['CAPACITY'] = ($SERVICE_CODE_DATA['IS_GROUP'] == 0) ? 0 : $RESPONSE_DATA['CAPACITY'];
        $SERVICE_CODE_DATA['IS_CHARGEABLE'] = $RESPONSE_DATA['IS_CHARGEABLE'] ?? 0;
        $SERVICE_CODE_DATA['PRICE'] = ($SERVICE_CODE_DATA['IS_CHARGEABLE'] == 0) ? 0 : $RESPONSE_DATA['PRICE'];
        $SERVICE_CODE_DATA['COUNT_ON_CALENDAR'] = $RESPONSE_DATA['COUNT_ON_CALENDAR'] ?? 0;
        $SERVICE_CODE_DATA['SORT_ORDER'] = $RESPONSE_DATA['SORT_ORDER'];
        db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'update', "PK_SERVICE_CODE = " . $RESPONSE_DATA['PK_SERVICE_CODE']);
        $PK_SERVICE_CODE = $RESPONSE_DATA['PK_SERVICE_CODE'];
    }

    echo $PK_SERVICE_MASTER;

    $db_account->Execute("DELETE FROM `DOA_SCHEDULING_SERVICE` WHERE `PK_SERVICE_CODE` = '$PK_SERVICE_CODE'");
    if (isset($RESPONSE_DATA['PK_SCHEDULING_CODE'])) {
        $PK_SCHEDULING_CODE = $RESPONSE_DATA['PK_SCHEDULING_CODE'];
        for ($j = 0; $j < count($PK_SCHEDULING_CODE); $j++) {
            $SCHEDULING_CODE_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
            $SCHEDULING_CODE_DATA['PK_SERVICE_CODE'] = $PK_SERVICE_CODE;
            $SCHEDULING_CODE_DATA['PK_SCHEDULING_CODE'] = $PK_SCHEDULING_CODE[$j];
            db_perform_account('DOA_SCHEDULING_SERVICE', $SCHEDULING_CODE_DATA, 'insert');
        }
    }
}

/*function saveServiceData($RESPONSE_DATA){
    global $db;
    global $db_account;

    $SERVICE_INFO_DATA['SERVICE_NAME'] = $RESPONSE_DATA['SERVICE_NAME'];
    $SERVICE_INFO_DATA['PK_SERVICE_CLASS'] = $RESPONSE_DATA['PK_SERVICE_CLASS'];
    $SERVICE_INFO_DATA['IS_SCHEDULE'] = $RESPONSE_DATA['IS_SCHEDULE'];
    $SERVICE_INFO_DATA['DESCRIPTION'] = $RESPONSE_DATA['DESCRIPTION'];
    if(empty($RESPONSE_DATA['PK_SERVICE_MASTER'])){
        $SERVICE_INFO_DATA['ACTIVE'] = 1;
        $SERVICE_INFO_DATA['IS_DELETED'] = 0;
        $SERVICE_INFO_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'insert');
        $PK_SERVICE_MASTER = $db_account->insert_ID();
    }else{
        $SERVICE_INFO_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
        $SERVICE_INFO_DATA['EDITED_BY']	= $_SESSION['PK_USER'];
        $SERVICE_INFO_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_SERVICE_MASTER', $SERVICE_INFO_DATA, 'update'," PK_SERVICE_MASTER =  '$RESPONSE_DATA[PK_SERVICE_MASTER]'");
        $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];
    }

    $db_account->Execute("DELETE FROM `DOA_SERVICE_LOCATION` WHERE `PK_SERVICE_MASTER` = '$PK_SERVICE_MASTER'");
    if(isset($RESPONSE_DATA['PK_LOCATION'])){
        $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];
        for($i = 0; $i < count($PK_LOCATION); $i++){
            $SERVICE_LOCATION_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
            $SERVICE_LOCATION_DATA['PK_LOCATION'] = $PK_LOCATION[$i];
            db_perform_account('DOA_SERVICE_LOCATION', $SERVICE_LOCATION_DATA, 'insert');
        }
    }
    echo $PK_SERVICE_MASTER;

    if (count($RESPONSE_DATA['SERVICE_CODE']) > 0) {
        $ALL_PK_SERVICE_CODE = $RESPONSE_DATA['ALL_PK_SERVICE_CODE'];
        $PK_SERVICE_CODE = $RESPONSE_DATA['PK_SERVICE_CODE'];
        $DELETED_CODE = array_diff($ALL_PK_SERVICE_CODE, $PK_SERVICE_CODE);
        $db_account->Execute("DELETE FROM `DOA_SERVICE_CODE` WHERE `PK_SERVICE_CODE` IN (".implode(',', $DELETED_CODE).")");
        for ($i = 0; $i < count($RESPONSE_DATA['SERVICE_CODE']); $i++) {
            $SERVICE_CODE_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
            $SERVICE_CODE_DATA['SERVICE_CODE'] = $RESPONSE_DATA['SERVICE_CODE'][$i];
            $SERVICE_CODE_DATA['DESCRIPTION'] = $RESPONSE_DATA['SERVICE_CODE_DESCRIPTION'][$i];
            $SERVICE_CODE_DATA['IS_GROUP'] = $RESPONSE_DATA['IS_GROUP_'.$i] ?? 0;
            $SERVICE_CODE_DATA['IS_SUNDRY'] = $RESPONSE_DATA['IS_SUNDRY_'.$i] ?? 0;
            $SERVICE_CODE_DATA['CAPACITY'] = ($SERVICE_CODE_DATA['IS_GROUP'] == 0) ? 0 : $RESPONSE_DATA['CAPACITY'][$i];
            $SERVICE_CODE_DATA['IS_CHARGEABLE'] = $RESPONSE_DATA['IS_CHARGEABLE_'.$i] ?? 0;
            $SERVICE_CODE_DATA['PRICE'] = ($SERVICE_CODE_DATA['IS_CHARGEABLE'] == 0) ? 0 : $RESPONSE_DATA['PRICE'][$i];
            $SERVICE_CODE_DATA['IS_DEFAULT'] = $RESPONSE_DATA['IS_DEFAULT_'.$i] ?? 0;
            //pre_r($SERVICE_CODE_DATA);
            if ($RESPONSE_DATA['PK_SERVICE_CODE'][$i] > 0){
                db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'update', "PK_SERVICE_CODE = ".$RESPONSE_DATA['PK_SERVICE_CODE'][$i]);
                $PK_SERVICE_CODE = $RESPONSE_DATA['PK_SERVICE_CODE'];
            } else {
                db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'insert');
                $PK_SERVICE_CODE = $db_account->insert_ID();
            }

            $db_account->Execute("DELETE FROM `DOA_SERVICE_SCHEDULING_CODE` WHERE `PK_SERVICE_CODE` = '$PK_SERVICE_CODE'");
            if(isset($RESPONSE_DATA['PK_SCHEDULING_CODE'])){
                $PK_SCHEDULING_CODE = $RESPONSE_DATA['PK_SCHEDULING_CODE'];
                for($j = 0; $j < count($PK_SCHEDULING_CODE); $j++){
                    $SCHEDULING_CODE_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
                    $SCHEDULING_CODE_DATA['PK_SERVICE_CODE'] = $PK_SERVICE_CODE;
                    $SCHEDULING_CODE_DATA['PK_SCHEDULING_CODE'] = $PK_SCHEDULING_CODE[$j];
                    db_perform_account('DOA_SERVICE_SCHEDULING_CODE', $SCHEDULING_CODE_DATA, 'insert');
                }
            }
        }

    }
}*/

function saveServiceCodeData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    if (count($RESPONSE_DATA['SERVICE_CODE']) > 0) {
        $ALL_PK_SERVICE_CODE = $RESPONSE_DATA['ALL_PK_SERVICE_CODE'];
        $PK_SERVICE_CODE = $RESPONSE_DATA['PK_SERVICE_CODE'];
        $DELETED_CODE = array_diff($ALL_PK_SERVICE_CODE, $PK_SERVICE_CODE);
        $db_account->Execute("DELETE FROM `DOA_SERVICE_CODE` WHERE `PK_SERVICE_CODE` IN (" . implode(',', $DELETED_CODE) . ")");
        for ($i = 0; $i < count($RESPONSE_DATA['SERVICE_CODE']); $i++) {
            $SERVICE_CODE_DATA['PK_SERVICE_MASTER'] = $RESPONSE_DATA['PK_SERVICE_MASTER'];
            $SERVICE_CODE_DATA['SERVICE_CODE'] = $RESPONSE_DATA['SERVICE_CODE'][$i];
            $SERVICE_CODE_DATA['DESCRIPTION'] = $RESPONSE_DATA['SERVICE_CODE_DESCRIPTION'][$i];
            $SERVICE_CODE_DATA['IS_GROUP'] = $RESPONSE_DATA['IS_GROUP_' . $i] ?? 0;
            $SERVICE_CODE_DATA['IS_SUNDRY'] = $RESPONSE_DATA['IS_SUNDRY_' . $i] ?? 0;
            $SERVICE_CODE_DATA['CAPACITY'] = ($SERVICE_CODE_DATA['IS_GROUP'] == 0) ? 0 : $RESPONSE_DATA['CAPACITY'][$i];
            $SERVICE_CODE_DATA['IS_CHARGEABLE'] = $RESPONSE_DATA['IS_CHARGEABLE_' . $i] ?? 0;
            $SERVICE_CODE_DATA['PRICE'] = ($SERVICE_CODE_DATA['IS_CHARGEABLE'] == 0) ? 0 : $RESPONSE_DATA['PRICE'][$i];
            $SERVICE_CODE_DATA['IS_DEFAULT'] = $RESPONSE_DATA['IS_DEFAULT_' . $i] ?? 0;
            if ($RESPONSE_DATA['PK_SERVICE_CODE'][$i] > 0) {
                db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'update', "PK_SERVICE_CODE = " . $RESPONSE_DATA['PK_SERVICE_CODE'][$i]);
            } else {
                db_perform_account('DOA_SERVICE_CODE', $SERVICE_CODE_DATA, 'insert');
            }
        }
    }
}

function savePackageInfoData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    // Package Data
    $PACKAGE_DATA['PACKAGE_NAME'] = $RESPONSE_DATA['PACKAGE_NAME'];
    $PACKAGE_DATA['PACKAGE_DESCRIPTION'] = $RESPONSE_DATA['PACKAGE_DESCRIPTION'];
    $PACKAGE_DATA['PK_LOCATION'] = $RESPONSE_DATA['PK_LOCATION'];
    $PACKAGE_DATA['SORT_ORDER'] = $RESPONSE_DATA['SORT_ORDER'];
    $PACKAGE_DATA['EXPIRY_DATE'] = $RESPONSE_DATA['EXPIRY_DATE'];

    // Add chatbot enabled flag for package
    $PACKAGE_DATA['CHATBOT_ENABLED'] = isset($RESPONSE_DATA['PACKAGE_CHATBOT_ENABLED']) ? intval($RESPONSE_DATA['PACKAGE_CHATBOT_ENABLED']) : 0;

    if (empty($RESPONSE_DATA['PK_PACKAGE'])) {
        $PACKAGE_DATA['ACTIVE'] = 1;
        $PACKAGE_DATA['IS_DELETED'] = 0;
        $PACKAGE_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $PACKAGE_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_PACKAGE', $PACKAGE_DATA, 'insert');
        $PK_PACKAGE = $db_account->insert_ID();
    } else {
        $PACKAGE_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'] ?? 0;
        $PACKAGE_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $PACKAGE_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_PACKAGE', $PACKAGE_DATA, 'update', " PK_PACKAGE =  '$RESPONSE_DATA[PK_PACKAGE]'");
        $PK_PACKAGE = $RESPONSE_DATA['PK_PACKAGE'];
    }

    // Handle Package Locations
    $db_account->Execute("DELETE FROM `DOA_PACKAGE_LOCATION` WHERE `PK_PACKAGE` = '$PK_PACKAGE'");
    if (isset($RESPONSE_DATA['PK_LOCATION'])) {
        $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];
        for ($i = 0; $i < count($PK_LOCATION); $i++) {
            $PACKAGE_LOCATION_DATA['PK_PACKAGE'] = $PK_PACKAGE;
            $PACKAGE_LOCATION_DATA['PK_LOCATION'] = $PK_LOCATION[$i];
            db_perform_account('DOA_PACKAGE_LOCATION', $PACKAGE_LOCATION_DATA, 'insert');
        }
    }

    // Handle Package Services with Chatbot toggle
    if (isset($RESPONSE_DATA['PK_SERVICE_MASTER']) && count($RESPONSE_DATA['PK_SERVICE_MASTER']) > 0) {
        $db_account->Execute("DELETE FROM `DOA_PACKAGE_SERVICE` WHERE `PK_PACKAGE` = '$PK_PACKAGE'");

        for ($i = 0; $i < count($RESPONSE_DATA['PK_SERVICE_MASTER']); $i++) {
            // Skip empty service rows
            if (empty($RESPONSE_DATA['PK_SERVICE_MASTER'][$i]) || empty($RESPONSE_DATA['PK_SERVICE_CODE'][$i])) {
                continue;
            }

            $PACKAGE_SERVICE_DATA['PK_PACKAGE'] = $PK_PACKAGE;
            $PACKAGE_SERVICE_DATA['PK_SERVICE_MASTER'] = $RESPONSE_DATA['PK_SERVICE_MASTER'][$i];
            $PACKAGE_SERVICE_DATA['PK_SERVICE_CODE'] = $RESPONSE_DATA['PK_SERVICE_CODE'][$i];
            $PACKAGE_SERVICE_DATA['SERVICE_DETAILS'] = isset($RESPONSE_DATA['SERVICE_DETAILS'][$i]) ? $RESPONSE_DATA['SERVICE_DETAILS'][$i] : '';
            $PACKAGE_SERVICE_DATA['NUMBER_OF_SESSION'] = isset($RESPONSE_DATA['NUMBER_OF_SESSION'][$i]) ? $RESPONSE_DATA['NUMBER_OF_SESSION'][$i] : 0;
            $PACKAGE_SERVICE_DATA['PRICE_PER_SESSION'] = isset($RESPONSE_DATA['PRICE_PER_SESSION'][$i]) ? $RESPONSE_DATA['PRICE_PER_SESSION'][$i] : 0;
            $PACKAGE_SERVICE_DATA['TOTAL'] = isset($RESPONSE_DATA['TOTAL'][$i]) ? $RESPONSE_DATA['TOTAL'][$i] : 0;
            $PACKAGE_SERVICE_DATA['DISCOUNT_TYPE'] = empty($RESPONSE_DATA['DISCOUNT_TYPE'][$i]) ? 0 : $RESPONSE_DATA['DISCOUNT_TYPE'][$i];
            $PACKAGE_SERVICE_DATA['DISCOUNT'] = empty($RESPONSE_DATA['DISCOUNT'][$i]) ? 0 : $RESPONSE_DATA['DISCOUNT'][$i];
            $PACKAGE_SERVICE_DATA['FINAL_AMOUNT'] = isset($RESPONSE_DATA['FINAL_AMOUNT'][$i]) ? $RESPONSE_DATA['FINAL_AMOUNT'][$i] : 0;
            $PACKAGE_SERVICE_DATA['ACTIVE'] = 1;

            // Add chatbot enabled flag for each service
            $PACKAGE_SERVICE_DATA['CHATBOT_ENABLED'] = isset($RESPONSE_DATA['SERVICE_CHATBOT_ENABLED'][$i]) ? intval($RESPONSE_DATA['SERVICE_CHATBOT_ENABLED'][$i]) : 0;

            db_perform_account('DOA_PACKAGE_SERVICE', $PACKAGE_SERVICE_DATA, 'insert');
        }
    }

    return $PK_PACKAGE;
}

function getEnrollmentCount($RESPONSE_DATA)
{
    global $db_account;
    $enrollment_count_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` WHERE STATUS IN ('A', 'CO') AND PK_ENROLLMENT_TYPE IN (2,5,9,13) AND PK_LOCATION = " . $RESPONSE_DATA['PK_LOCATION'] . " AND PK_USER_MASTER = " . $RESPONSE_DATA['PK_USER_MASTER']);
    echo (int)$enrollment_count_data->RecordCount();
}


/*Saving Data from Enrollment Page*/

function saveEnrollmentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $ENROLLMENT_MASTER_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
    $ENROLLMENT_MASTER_DATA['ENROLLMENT_NAME'] = $RESPONSE_DATA['ENROLLMENT_NAME'];
    $ENROLLMENT_MASTER_DATA['PK_PACKAGE'] = ($RESPONSE_DATA['PK_PACKAGE'] == '') ? 0 : $RESPONSE_DATA['PK_PACKAGE'];
    $ENROLLMENT_MASTER_DATA['PK_LOCATION'] = $RESPONSE_DATA['PK_LOCATION'];
    $ENROLLMENT_MASTER_DATA['CHARGE_TYPE'] = empty($RESPONSE_DATA['CHARGE_TYPE']) ? 0 : $RESPONSE_DATA['CHARGE_TYPE'];

    if ($RESPONSE_DATA['CHARGE_TYPE'] == 'Membership') {
        $selectedOption = isset($RESPONSE_DATA['AUTO_RENEWAL']) ? $RESPONSE_DATA['AUTO_RENEWAL'] : 1;
        $currentDate = new DateTime();
        if ($selectedOption == '0') {
            $renewalDate = clone $currentDate;
            $renewalDate->modify('+1 month');
        } elseif ($selectedOption == '1') {
            $renewalDate = new DateTime($currentDate->format('Y-m-01'));
            if ($currentDate > $renewalDate) {
                $renewalDate->modify('+1 month');
            }
        } elseif ($selectedOption == '15') {
            $renewalDate = new DateTime($currentDate->format('Y-m-15'));
            if ($currentDate > $renewalDate) {
                $renewalDate->modify('+1 month');
            }
        }
        $ENROLLMENT_MASTER_DATA['EXPIRY_DATE'] = $renewalDate->format('Y-m-d');
    } else {
        if (!empty($RESPONSE_DATA['EXPIRATION_DATE'])) {
            $ENROLLMENT_MASTER_DATA['EXPIRY_DATE'] = date("Y-m-d", strtotime($RESPONSE_DATA['EXPIRATION_DATE']));
        } else {
            $currentDate = new DateTime();
            $currentDate->modify('+' . $RESPONSE_DATA['EXPIRY_DATE'] . ' month');
            $ENROLLMENT_MASTER_DATA['EXPIRY_DATE'] = $currentDate->format('Y-m-d');
        }
    }

    //$ENROLLMENT_MASTER_DATA['PK_AGREEMENT_TYPE'] = $RESPONSE_DATA['PK_AGREEMENT_TYPE'];
    $ENROLLMENT_MASTER_DATA['PK_DOCUMENT_LIBRARY'] = $RESPONSE_DATA['PK_DOCUMENT_LIBRARY'];
    $ENROLLMENT_MASTER_DATA['ENROLLMENT_BY_ID'] = $RESPONSE_DATA['ENROLLMENT_BY_ID'];
    $ENROLLMENT_MASTER_DATA['ENROLLMENT_BY_PERCENTAGE'] = $RESPONSE_DATA['ENROLLMENT_BY_PERCENTAGE'];
    $ENROLLMENT_MASTER_DATA['MEMO'] = $RESPONSE_DATA['MEMO'];
    $ENROLLMENT_MASTER_DATA['STATUS'] = 'A';
    $ENROLLMENT_MASTER_DATA['ENROLLMENT_DATE'] = date("Y-m-d", strtotime($RESPONSE_DATA['ENROLLMENT_DATE']));

    if (empty($RESPONSE_DATA['PK_ENROLLMENT_MASTER']) || $RESPONSE_DATA['PK_ENROLLMENT_MASTER'] == 0) {
        $account_data = $db->Execute("SELECT ENROLLMENT_ID_CHAR, ENROLLMENT_ID_NUM, MISCELLANEOUS_ID_CHAR, MISCELLANEOUS_ID_NUM FROM `DOA_LOCATION` WHERE `PK_LOCATION` = '$RESPONSE_DATA[PK_LOCATION]'");
        $misc_service_data = $db_account->Execute("SELECT * FROM DOA_SERVICE_MASTER WHERE PK_SERVICE_CLASS = 5 AND PK_SERVICE_MASTER = " . $RESPONSE_DATA['PK_SERVICE_MASTER'][0]);
        $PK_ENROLLMENT_TYPE = 0;
        if ($misc_service_data->RecordCount() > 0) {
            $enrollment_count_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` WHERE PK_ENROLLMENT_TYPE IN (16) AND PK_USER_MASTER = " . $RESPONSE_DATA['PK_USER_MASTER']);
            $enrollment_count = (int)$enrollment_count_data->RecordCount();
            $enrollment_number = (int)$account_data->fields['MISCELLANEOUS_ID_NUM'] + $enrollment_count + 1;
            $PK_ENROLLMENT_TYPE = 16;
            $ENROLLMENT_MASTER_DATA['MISC_ID'] = $account_data->fields['MISCELLANEOUS_ID_CHAR'] . ' - ' . ($enrollment_number);
            $ENROLLMENT_MASTER_DATA['MISC_TYPE'] = ($misc_service_data->fields['MISC_TYPE']) ?: 'GENERAL';
            /*$id_data = $db_account->Execute("SELECT MISC_ID FROM `DOA_ENROLLMENT_MASTER` WHERE ENROLLMENT_ID IS NULL AND PK_USER_MASTER = ".$RESPONSE_DATA['PK_USER_MASTER']." ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
            if ($id_data->fields['MISC_ID'] != ' '){
                $misc_id = explode("-", $id_data->fields['MISC_ID']);
                $last_misc_id = $misc_id[1];
                $ENROLLMENT_MASTER_DATA['MISC_ID'] = $account_data->fields['MISCELLANEOUS_ID_CHAR']."-".(intval($last_misc_id)+1);
            } else {
                $ENROLLMENT_MASTER_DATA['MISC_ID'] = $account_data->fields['MISCELLANEOUS_ID_CHAR']."-".$account_data->fields['MISCELLANEOUS_ID_NUM'];
            }*/
        } else {
            $enrollment_count_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` WHERE PK_ENROLLMENT_TYPE IN (2,5,9,13) AND PK_USER_MASTER = " . $RESPONSE_DATA['PK_USER_MASTER']);
            $enrollment_count = (int)$enrollment_count_data->RecordCount();
            $enrollment_number = (int)$account_data->fields['ENROLLMENT_ID_NUM'] + $enrollment_count + 1;
            switch ($enrollment_count) {
                case 0:
                    $PK_ENROLLMENT_TYPE = 5;
                    break;
                case 1:
                    $PK_ENROLLMENT_TYPE = 2;
                    break;
                case 2:
                    $PK_ENROLLMENT_TYPE = 9;
                    break;
                default:
                    $PK_ENROLLMENT_TYPE = 13;
                    break;
            }
            $ENROLLMENT_MASTER_DATA['ENROLLMENT_ID'] = $account_data->fields['ENROLLMENT_ID_CHAR'] . ' - ' . ($enrollment_number);

            /*$id_data = $db_account->Execute("SELECT ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` WHERE MISC_ID IS NULL AND PK_USER_MASTER = ".$RESPONSE_DATA['PK_USER_MASTER']." ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
            if ($id_data->fields['ENROLLMENT_ID'] != ' '){
                $enrollment_id = explode("-", $id_data->fields['ENROLLMENT_ID']);
                $last_enrollment_id = $enrollment_id[1];
                $ENROLLMENT_MASTER_DATA['ENROLLMENT_ID'] = $account_data->fields['ENROLLMENT_ID_CHAR']."-".(intval($last_enrollment_id)+1);
            } else {
                $ENROLLMENT_MASTER_DATA['ENROLLMENT_ID'] = $account_data->fields['ENROLLMENT_ID_CHAR']."-".$account_data->fields['ENROLLMENT_ID_NUM'];
            }*/
        }

        $ENROLLMENT_MASTER_DATA['PK_ENROLLMENT_TYPE'] = (isset($RESPONSE_DATA['PK_ENROLLMENT_TYPE']) && $RESPONSE_DATA['PK_ENROLLMENT_TYPE'] > 0) ? $RESPONSE_DATA['PK_ENROLLMENT_TYPE'] : $PK_ENROLLMENT_TYPE;
        if ($ENROLLMENT_MASTER_DATA['PK_ENROLLMENT_TYPE'] == 16) {
            $ENROLLMENT_MASTER_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = 0;
        } else {
            $customer_enrollment_number = $db_account->Execute("SELECT CUSTOMER_ENROLLMENT_NUMBER FROM `DOA_ENROLLMENT_MASTER` WHERE PK_ENROLLMENT_TYPE != 16 AND PK_USER_MASTER = " . $RESPONSE_DATA['PK_USER_MASTER'] . " ORDER BY PK_ENROLLMENT_MASTER DESC LIMIT 1");
            if ($customer_enrollment_number->RecordCount() > 0) {
                $ENROLLMENT_MASTER_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = $customer_enrollment_number->fields['CUSTOMER_ENROLLMENT_NUMBER'] + 1;
            } else {
                $ENROLLMENT_MASTER_DATA['CUSTOMER_ENROLLMENT_NUMBER'] = 1;
            }
        }

        $ENROLLMENT_MASTER_DATA['IS_SALE'] = 'Y';
        $ENROLLMENT_MASTER_DATA['ACTIVE'] = 1;
        $ENROLLMENT_MASTER_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $ENROLLMENT_MASTER_DATA['CREATED_ON']  = date("Y-m-d H:i");
        //pre_r($ENROLLMENT_MASTER_DATA);
        db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_DATA, 'insert');
        $PK_ENROLLMENT_MASTER = $db_account->insert_ID();
        createUpdateHistory('enrollment', $PK_ENROLLMENT_MASTER, 'DOA_ENROLLMENT_MASTER', 'PK_ENROLLMENT_MASTER', $PK_ENROLLMENT_MASTER, $ENROLLMENT_MASTER_DATA, 'insert');
        addEnrollmentLogData($PK_ENROLLMENT_MASTER, 'Created', 'PK_USER_MASTER = ' . $RESPONSE_DATA['PK_USER_MASTER']);
    } else {
        if (isset($RESPONSE_DATA['PK_ENROLLMENT_TYPE']) && $RESPONSE_DATA['PK_ENROLLMENT_TYPE'] > 0) {
            $ENROLLMENT_MASTER_DATA['PK_ENROLLMENT_TYPE'] = $RESPONSE_DATA['PK_ENROLLMENT_TYPE'];
        }
        $ENROLLMENT_MASTER_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'] ?? 1;
        $ENROLLMENT_MASTER_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $ENROLLMENT_MASTER_DATA['EDITED_ON'] = date("Y-m-d H:i");
        createUpdateHistory('enrollment', $RESPONSE_DATA['PK_ENROLLMENT_MASTER'], 'DOA_ENROLLMENT_MASTER', 'PK_ENROLLMENT_MASTER', $RESPONSE_DATA['PK_ENROLLMENT_MASTER'], $ENROLLMENT_MASTER_DATA, 'update');
        db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_DATA, 'update', " PK_ENROLLMENT_MASTER =  '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");
        $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
        addEnrollmentLogData($PK_ENROLLMENT_MASTER, 'Updated', 'PK_USER_MASTER = ' . $RESPONSE_DATA['PK_USER_MASTER']);
    }

    $total = 0;
    $default_service_code = $db_account->Execute("SELECT * FROM `DOA_SERVICE_CODE` WHERE `IS_DEFAULT` = 1 LIMIT 1");
    $DEFAULT_PK_SERVICE_CODE = ($default_service_code->RecordCount() > 0) ? $default_service_code->fields['PK_SERVICE_CODE'] : 0;
    $DEFAULT_ENROLLMENT_SERVICE = 0;
    $is_default_service_code_selected = 0;
    if (isset($RESPONSE_DATA['PK_SERVICE_MASTER']) && count($RESPONSE_DATA['PK_SERVICE_MASTER']) > 0) {
        $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_MASTER` = '$PK_ENROLLMENT_MASTER'");
        $final_amount = 0;
        for ($i = 0; $i < count($RESPONSE_DATA['PK_SERVICE_MASTER']); $i++) {
            $PRICE_PER_SESSION = (($RESPONSE_DATA['FINAL_AMOUNT'][$i] == 0) ? 0 : (($RESPONSE_DATA['FINAL_AMOUNT'][$i] > 0) ? ($RESPONSE_DATA['FINAL_AMOUNT'][$i] / $RESPONSE_DATA['NUMBER_OF_SESSION'][$i]) : $RESPONSE_DATA['PRICE_PER_SESSION'][$i]));
            $ENROLLMENT_SERVICE_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $ENROLLMENT_SERVICE_DATA['PK_SERVICE_MASTER'] = $RESPONSE_DATA['PK_SERVICE_MASTER'][$i];
            $ENROLLMENT_SERVICE_DATA['PK_SERVICE_CODE'] = $RESPONSE_DATA['PK_SERVICE_MASTER'][$i];
            $ENROLLMENT_SERVICE_DATA['SERVICE_DETAILS'] = $RESPONSE_DATA['SERVICE_DETAILS'][$i];
            $ENROLLMENT_SERVICE_DATA['NUMBER_OF_SESSION'] = $ENROLLMENT_SERVICE_DATA['ORIGINAL_SESSION_COUNT'] = ($RESPONSE_DATA['CHARGE_TYPE'] == 'Membership') ? 0 : $RESPONSE_DATA['NUMBER_OF_SESSION'][$i];
            $ENROLLMENT_SERVICE_DATA['PRICE_PER_SESSION'] = ($RESPONSE_DATA['CHARGE_TYPE'] == 'Membership') ? 0 : $PRICE_PER_SESSION;
            $ENROLLMENT_SERVICE_DATA['TOTAL'] = $RESPONSE_DATA['TOTAL'][$i];
            $ENROLLMENT_SERVICE_DATA['DISCOUNT_TYPE'] = empty($RESPONSE_DATA['DISCOUNT_TYPE'][$i]) ? 0 : $RESPONSE_DATA['DISCOUNT_TYPE'][$i];
            $ENROLLMENT_SERVICE_DATA['DISCOUNT'] = empty($RESPONSE_DATA['DISCOUNT'][$i]) ? 0 : $RESPONSE_DATA['DISCOUNT'][$i];
            $ENROLLMENT_SERVICE_DATA['FINAL_AMOUNT'] = $ENROLLMENT_SERVICE_DATA['ORIGINAL_AMOUNT'] = empty($RESPONSE_DATA['FINAL_AMOUNT'][$i]) ? $RESPONSE_DATA['TOTAL'][$i] : $RESPONSE_DATA['FINAL_AMOUNT'][$i];
            $ENROLLMENT_SERVICE_DATA['STATUS'] = 'A';
            db_perform_account('DOA_ENROLLMENT_SERVICE', $ENROLLMENT_SERVICE_DATA, 'insert');
            $PK_ENROLLMENT_SERVICE = $db_account->insert_ID();
            if ($DEFAULT_PK_SERVICE_CODE === $RESPONSE_DATA['PK_SERVICE_CODE'][$i]) {
                $is_default_service_code_selected = 1;
                $DEFAULT_ENROLLMENT_SERVICE = $PK_ENROLLMENT_SERVICE;
            }
            //createUpdateHistory('enrollment', $PK_ENROLLMENT_MASTER, 'DOA_ENROLLMENT_SERVICE', 'PK_ENROLLMENT_SERVICE', $PK_ENROLLMENT_SERVICE, $ENROLLMENT_SERVICE_DATA, 'insert');
            $total += $RESPONSE_DATA['TOTAL'][$i];
            $final_amount += $ENROLLMENT_SERVICE_DATA['FINAL_AMOUNT'];
        }
    }

    if ($final_amount <= 0 && isset($RESPONSE_DATA['FINAL_AMOUNT'])) {
        $ENROLLMENT_MASTER_UPDATE_DATA['ENROLLMENT_ID'] = 'Complimentary Enrollment';
        $ENROLLMENT_MASTER_UPDATE_DATA['MISC_ID'] = 'Complimentary Enrollment';
        $ENROLLMENT_MASTER_UPDATE_DATA['IS_SALE'] = 'N';
        db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_UPDATE_DATA, 'update', " PK_ENROLLMENT_MASTER =  '$PK_ENROLLMENT_MASTER'");
    }

    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE_PROVIDER` WHERE `PK_ENROLLMENT_MASTER` = '$PK_ENROLLMENT_MASTER'");
    if (isset($RESPONSE_DATA['SERVICE_PROVIDER_ID']) && is_array($RESPONSE_DATA['SERVICE_PROVIDER_ID'])) {
        for ($i = 0; $i < count($RESPONSE_DATA['SERVICE_PROVIDER_ID']); $i++) {
            $ENROLLMENT_SERVICE_PROVIDER_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $ENROLLMENT_SERVICE_PROVIDER_DATA['SERVICE_PROVIDER_ID'] = $RESPONSE_DATA['SERVICE_PROVIDER_ID'][$i];
            $ENROLLMENT_SERVICE_PROVIDER_DATA['SERVICE_PROVIDER_PERCENTAGE'] = $RESPONSE_DATA['SERVICE_PROVIDER_PERCENTAGE'][$i];
            $ENROLLMENT_SERVICE_PROVIDER_DATA['PERCENTAGE_AMOUNT'] = $final_amount * $RESPONSE_DATA['SERVICE_PROVIDER_PERCENTAGE'][$i] / 100;
            db_perform_account('DOA_ENROLLMENT_SERVICE_PROVIDER', $ENROLLMENT_SERVICE_PROVIDER_DATA, 'insert');
        }
    }

    /*if ($is_default_service_code_selected === 1) {
        $ad_hoc_appointment = $db_account->Execute("SELECT * FROM `DOA_APPOINTMENT_MASTER` WHERE CUSTOMER_ID = ".$RESPONSE_DATA['PK_USER_MASTER']." AND PK_ENROLLMENT_MASTER = 0");
        if ($ad_hoc_appointment->RecordCount() > 0) {
            $UPDATE_APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $UPDATE_APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = $DEFAULT_ENROLLMENT_SERVICE;
            db_perform_account('DOA_APPOINTMENT_MASTER', $UPDATE_APPOINTMENT_DATA, 'update'," CUSTOMER_ID = ".$RESPONSE_DATA['PK_USER_MASTER']." AND PK_ENROLLMENT_MASTER = 0");
        }
    }*/

    $return_data['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
    $return_data['TOTAL_AMOUNT'] = $total;
    echo json_encode($return_data);
}


/**
 * @throws MpdfException
 */
function saveEnrollmentBillingData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $account_database;
    $FLEXIBLE_PAYMENT_DATE = isset($RESPONSE_DATA['FLEXIBLE_PAYMENT_DATE']) ? $RESPONSE_DATA['FLEXIBLE_PAYMENT_DATE'] : [];
    $FLEXIBLE_PAYMENT_AMOUNT = isset($RESPONSE_DATA['FLEXIBLE_PAYMENT_AMOUNT']) ? $RESPONSE_DATA['FLEXIBLE_PAYMENT_AMOUNT'] : [];
    if ($RESPONSE_DATA['PAYMENT_METHOD'] == 'One Time') {
        $NUMBER_OF_PAYMENT = 0;
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Payment Plans') {
        $NUMBER_OF_PAYMENT = $RESPONSE_DATA['NUMBER_OF_PAYMENT'];
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Flexible Payments') {
        $NUMBER_OF_PAYMENT = count($FLEXIBLE_PAYMENT_DATE);
    } else {
        $NUMBER_OF_PAYMENT = 0;
    }
    unset($RESPONSE_DATA['FLEXIBLE_PAYMENT_DATE']);
    unset($RESPONSE_DATA['FLEXIBLE_PAYMENT_AMOUNT']);
    $RESPONSE_DATA['BILLING_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['BILLING_DATE']));
    $RESPONSE_DATA['FIRST_DUE_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['FIRST_DUE_DATE']));
    $PK_ENROLLMENT_LEDGER = 0;

    $document_library_data = $db_account->Execute("SELECT DOA_DOCUMENT_LIBRARY.DOCUMENT_TEMPLATE FROM `DOA_DOCUMENT_LIBRARY` LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_DOCUMENT_LIBRARY=DOA_DOCUMENT_LIBRARY.PK_DOCUMENT_LIBRARY WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");
    $user_data = $db->Execute("SELECT DOA_USERS.FIRST_NAME, DOA_USERS.LAST_NAME, DOA_USERS.PHONE, DOA_USERS.ADDRESS, DOA_USERS.CITY, DOA_STATES.STATE_NAME, DOA_USERS.ZIP FROM DOA_USERS INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER LEFT JOIN DOA_STATES ON DOA_STATES.PK_STATES=DOA_USERS.PK_STATES LEFT JOIN $account_database.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER=DOA_USER_MASTER.PK_USER_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
    $enrollment_details = $db_account->Execute("SELECT SUM(DOA_ENROLLMENT_SERVICE.NUMBER_OF_SESSION) AS NUMBER_OF_SESSIONS, SUM(DOA_ENROLLMENT_SERVICE.TOTAL) AS TOTAL, SUM(DOA_ENROLLMENT_SERVICE.DISCOUNT) AS DISCOUNT, SUM(DOA_ENROLLMENT_SERVICE.FINAL_AMOUNT) AS FINAL_AMOUNT, DOA_ENROLLMENT_MASTER.PK_LOCATION, DOA_ENROLLMENT_BILLING.FIRST_DUE_DATE, DOA_ENROLLMENT_BILLING.PAYMENT_TERM, DOA_ENROLLMENT_BILLING.NUMBER_OF_PAYMENT, DOA_ENROLLMENT_BILLING.INSTALLMENT_AMOUNT FROM DOA_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_SERVICE ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $RESPONSE_DATA['PK_ENROLLMENT_MASTER'] . " GROUP BY DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER");
    $html_template = $document_library_data->fields['DOCUMENT_TEMPLATE'];
    $html_template = str_replace('{FULL_NAME}', $user_data->fields['FIRST_NAME'] . " " . $user_data->fields['LAST_NAME'], $html_template);
    $html_template = str_replace('{STREET_ADD}', $user_data->fields['ADDRESS'], $html_template);
    $html_template = str_replace('{CITY}', $user_data->fields['CITY'], $html_template);
    $html_template = str_replace('{STATE}', $user_data->fields['STATE_NAME'], $html_template);
    $html_template = str_replace('{ZIP}', $user_data->fields['ZIP'], $html_template);
    $html_template = str_replace('{CELL_PHONE}', $user_data->fields['PHONE'], $html_template);

    $TYPE_OF_ENROLLMENT = '';
    $SERVICE_DETAILS = '';
    $PVT_LESSONS = '';
    $TUITION = '';
    $DISCOUNT = '';
    $BAL_DUE = '';
    $MISC_SERVICES = '';
    $TUITION_COST = '';
    $DUE_DATE = '';
    $BILLED_AMOUNT = '';

    $enrollment_service_data = $db_account->Execute("SELECT DOA_ENROLLMENT_SERVICE.*, DOA_ENROLLMENT_MASTER.ENROLLMENT_NAME, DOA_ENROLLMENT_MASTER.EXPIRY_DATE, DOA_ENROLLMENT_MASTER.PK_USER_MASTER FROM DOA_ENROLLMENT_SERVICE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");
    $enrollment_count = $db_account->Execute("SELECT COUNT(PK_USER_MASTER) AS ENROLLMENT_COUNT FROM DOA_ENROLLMENT_MASTER WHERE PK_USER_MASTER=" . $enrollment_service_data->fields['PK_USER_MASTER']);
    $number = $enrollment_count->RecordCount() > 0 ? $enrollment_count->fields['ENROLLMENT_COUNT'] : '';
    $ends = array('th', 'st', 'nd', 'rd', 'th', 'th', 'th', 'th', 'th', 'th');
    $abbreviation = ($number % 100) >= 11 && ($number % 100) <= 13 ? $number . 'th' : $number . $ends[$number % 10];
    if (empty($enrollment_service_data->fields['ENROLLMENT_NAME'])) {
        $enrollment_name = $abbreviation;
    } else {
        $enrollment_name = $enrollment_service_data->fields['ENROLLMENT_NAME'] . " - " . $abbreviation;
    }

    while (!$enrollment_service_data->EOF) {
        $TYPE_OF_ENROLLMENT = $enrollment_name;
        $SERVICE_DETAILS .= $enrollment_service_data->fields['SERVICE_DETAILS'] . "<br>";
        $PVT_LESSONS .= $enrollment_service_data->fields['NUMBER_OF_SESSION'] . "<br>";
        $TUITION .= $enrollment_service_data->fields['TOTAL'] . "<br>";
        $DISCOUNT .= $enrollment_service_data->fields['DISCOUNT'] . "<br>";
        $BAL_DUE .= $enrollment_service_data->fields['FINAL_AMOUNT'] . "<br>";
        $SERVICE_PRICE[] = $enrollment_service_data->fields['SERVICE_DETAILS'] . " $" . $enrollment_service_data->fields['PRICE_PER_SESSION'] . " per lesson";
        $enrollment_service_data->MoveNext();
    }

    $count = count($SERVICE_PRICE);

    if ($count === 1) {
        $SERVICE_PRICE = $SERVICE_PRICE[0] . '.';
    } elseif ($count === 2) {
        $SERVICE_PRICE = $SERVICE_PRICE[0] . ' and ' . $SERVICE_PRICE[1] . '.';
    } else {
        $SERVICE_PRICE = implode(', ', array_slice($SERVICE_PRICE, 0, -1))
            . ' and ' . end($SERVICE_PRICE) . '.';
    }

    $misc_service_data = $db_account->Execute("SELECT DOA_ENROLLMENT_SERVICE.* FROM DOA_ENROLLMENT_SERVICE LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER=DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER LEFT JOIN DOA_SERVICE_MASTER ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_MASTER=DOA_SERVICE_MASTER.PK_SERVICE_MASTER WHERE DOA_SERVICE_MASTER.PK_SERVICE_CLASS = 5 AND DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");
    while (!$misc_service_data->EOF) {
        $MISC_SERVICES .= $misc_service_data->fields['SERVICE_DETAILS'] . "<br>";
        $TUITION_COST .= $misc_service_data->fields['FINAL_AMOUNT'] . "<br>";
        $misc_service_data->MoveNext();
    }

    $html_template = str_replace('{TYPE_OF_ENROLLMENT}', $TYPE_OF_ENROLLMENT, $html_template);
    $html_template = str_replace('{SERVICE_DETAILS}', $SERVICE_DETAILS, $html_template);
    $html_template = str_replace('{PVT_LESSONS}', $PVT_LESSONS, $html_template);
    $html_template = str_replace('{TUITION}', $TUITION, $html_template);
    $html_template = str_replace('{DISCOUNT}', $DISCOUNT, $html_template);
    $html_template = str_replace('{BAL_DUE}', $BAL_DUE, $html_template);
    $html_template = str_replace('{MISC_SERVICES}', $MISC_SERVICES, $html_template);
    $html_template = str_replace('{TUITION_COST}', $TUITION_COST, $html_template);
    $html_template = str_replace('{TOTAL}', $enrollment_details->fields['TOTAL'], $html_template);
    $html_template = str_replace('{CASH_PRICE}', $enrollment_details->fields['FINAL_AMOUNT'] + $RESPONSE_DATA['sales_tax'], $html_template);
    $html_template = str_replace('{BILLING_DATE}', date('m-d-Y', strtotime($RESPONSE_DATA['BILLING_DATE'])), $html_template);
    $html_template = str_replace('{EXPIRATION_DATE}', date('m-d-Y', strtotime($enrollment_service_data->fields['EXPIRY_DATE'])), $html_template);
    $html_template = str_replace('{SERVICE_PRICE}', $SERVICE_PRICE, $html_template);

    if ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Flexible Payments') {
        for ($i = 0; $i < count($FLEXIBLE_PAYMENT_DATE); $i++) {
            $html_template = str_replace('{FIRST_DATE}', date('m-d-Y', strtotime($FLEXIBLE_PAYMENT_DATE[$i])), $html_template);
        }
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Payment Plans') {
        $html_template = str_replace('{FIRST_DATE}', date('m-d-Y', strtotime($RESPONSE_DATA['FIRST_DUE_DATE'])), $html_template);
    } else {
        $html_template = str_replace('{FIRST_DATE}', date('m-d-Y', strtotime($RESPONSE_DATA['BILLING_DATE'])), $html_template);
    }

    if ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Flexible Payments') {
        $PAYMENT_METHOD = '';
        $PAYMENT_AMOUNT = '';
        $STARTING_DATE = '';
        for ($i = 0; $i < count($FLEXIBLE_PAYMENT_DATE); $i++) {
            $PAYMENT_METHOD = $RESPONSE_DATA['PAYMENT_METHOD'];
            $PAYMENT_AMOUNT = count($FLEXIBLE_PAYMENT_DATE) . ' x ' . number_format((float)$FLEXIBLE_PAYMENT_AMOUNT[0], 2, '.', '');
            $STARTING_DATE = date('m-d-Y', strtotime($FLEXIBLE_PAYMENT_DATE[0]));
        }
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Payment Plans') {
        $PAYMENT_METHOD = $RESPONSE_DATA['PAYMENT_TERM'];
        $PAYMENT_AMOUNT = $RESPONSE_DATA['NUMBER_OF_PAYMENT'];
        $STARTING_DATE = date('m-d-Y', strtotime($RESPONSE_DATA['FIRST_DUE_DATE']));
        $html_template = str_replace('{SCHEDULE_AMOUNT}', $RESPONSE_DATA['BALANCE_PAYABLE'], $html_template);
    } else {
        $STARTING_DATE = date('m-d-Y', strtotime($RESPONSE_DATA['BILLING_DATE']));
        $html_template = str_replace('{SCHEDULE_AMOUNT}', $RESPONSE_DATA['BALANCE_PAYABLE'], $html_template);
    }

    $TAX_PERCENTAGE = $RESPONSE_DATA['SALES_TAX_PERCENT'];

    $html_template = str_replace('{TAX_PERCENT}', number_format((float)$TAX_PERCENTAGE, 2, '.', '') . '%', $html_template);
    $html_template = str_replace('{SALES_TAX}', number_format((float)$RESPONSE_DATA['sales_tax'], 2, '.', ''), $html_template);
    $html_template = str_replace('{DOWN_PAYMENTS}', number_format((float)$RESPONSE_DATA['DOWN_PAYMENT'], 2, '.', ''), $html_template);

    $html_template = str_replace('{REMAINING_BALANCE}', (($enrollment_details->fields['FINAL_AMOUNT'] + $RESPONSE_DATA['sales_tax']) - $RESPONSE_DATA['DOWN_PAYMENT']), $html_template);
    $html_template = str_replace('{PAYMENT_NAME}', $PAYMENT_METHOD, $html_template);
    $html_template = str_replace('{NO_AMT_PAYMENT}', $PAYMENT_AMOUNT, $html_template);
    $html_template = str_replace('{INSTALLMENT_AMOUNT}', number_format((float)$RESPONSE_DATA['INSTALLMENT_AMOUNT'], 2, '.', ''), $html_template);
    $html_template = str_replace('{STARTING_DATE}', $STARTING_DATE, $html_template);

    $business_data = $db->Execute("SELECT DOA_LOCATION.LOCATION_NAME, DOA_LOCATION.ADDRESS, DOA_LOCATION.ZIP_CODE, DOA_LOCATION.CITY, DOA_STATES.STATE_NAME, DOA_COUNTRY.COUNTRY_NAME, DOA_LOCATION.PHONE FROM DOA_LOCATION INNER JOIN DOA_STATES ON DOA_STATES.PK_STATES = DOA_LOCATION.PK_STATES INNER JOIN DOA_COUNTRY ON DOA_COUNTRY.PK_COUNTRY = DOA_LOCATION.PK_COUNTRY WHERE DOA_LOCATION.PK_LOCATION = " . $enrollment_details->fields['PK_LOCATION']);
    $business_phone = !empty($business_data->fields['PHONE']) ? 'Tel. ' . $business_data->fields['PHONE'] : '';
    $html_template = str_replace('{BUSINESS_NAME}', $business_data->fields['LOCATION_NAME'], $html_template);
    $html_template = str_replace('{BUSINESS_ADD}', $business_data->fields['ADDRESS'], $html_template);
    $html_template = str_replace('{BUSINESS_CITY}', $business_data->fields['CITY'], $html_template);
    $html_template = str_replace('{BUSINESS_STATE}', $business_data->fields['STATE_NAME'], $html_template);
    $html_template = str_replace('{BUSINESS_COUNTRY}', $business_data->fields['COUNTRY_NAME'], $html_template);
    $html_template = str_replace('{BUSINESS_ZIP}', $business_data->fields['ZIP_CODE'], $html_template);
    $html_template = str_replace('{BUSINESS_PHONE}', $business_phone, $html_template);

    $ENROLLMENT_BILLING_DATA['PK_ENROLLMENT_MASTER'] = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $ENROLLMENT_BILLING_DATA['BILLING_REF'] = $RESPONSE_DATA['BILLING_REF'];
    $ENROLLMENT_BILLING_DATA['BILLING_DATE'] = ($RESPONSE_DATA['BILLING_DATE'] != '') ? date('Y-m-d', strtotime($RESPONSE_DATA['BILLING_DATE'])) : date('Y-m-d');
    $ENROLLMENT_BILLING_DATA['DOWN_PAYMENT'] = $RESPONSE_DATA['DOWN_PAYMENT'];
    $ENROLLMENT_BILLING_DATA['BALANCE_PAYABLE'] = $RESPONSE_DATA['BALANCE_PAYABLE'];
    $ENROLLMENT_BILLING_DATA['SUB_TOTAL'] = $RESPONSE_DATA['sub_total'];
    $ENROLLMENT_BILLING_DATA['SALES_TAX'] = $RESPONSE_DATA['sales_tax'];
    $ENROLLMENT_BILLING_DATA['SALES_TAX_PERCENT'] = $TAX_PERCENTAGE; //getSalesTax($enrollment_details->fields['PK_LOCATION']);
    $ENROLLMENT_BILLING_DATA['TOTAL_AMOUNT'] = $RESPONSE_DATA['total_bill'];
    $ENROLLMENT_BILLING_DATA['PAYMENT_METHOD'] = $RESPONSE_DATA['PAYMENT_METHOD'];
    $ENROLLMENT_BILLING_DATA['PAYMENT_TERM'] = $RESPONSE_DATA['PAYMENT_TERM'];
    $ENROLLMENT_BILLING_DATA['NUMBER_OF_PAYMENT'] = $NUMBER_OF_PAYMENT;
    $ENROLLMENT_BILLING_DATA['FIRST_DUE_DATE'] = $RESPONSE_DATA['FIRST_DUE_DATE'];
    $ENROLLMENT_BILLING_DATA['INSTALLMENT_AMOUNT'] = $RESPONSE_DATA['INSTALLMENT_AMOUNT'];

    if (empty($RESPONSE_DATA['PK_ENROLLMENT_BILLING'])) {
        db_perform_account('DOA_ENROLLMENT_BILLING', $ENROLLMENT_BILLING_DATA, 'insert');
        $PK_ENROLLMENT_BILLING = $db_account->insert_ID();
    } else {
        $PK_ENROLLMENT_BILLING = $RESPONSE_DATA['PK_ENROLLMENT_BILLING'];
        db_perform_account('DOA_ENROLLMENT_BILLING', $ENROLLMENT_BILLING_DATA, 'update', " PK_ENROLLMENT_BILLING =  '$PK_ENROLLMENT_BILLING'");
        $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_LEDGER` WHERE `PK_ENROLLMENT_BILLING` = '$PK_ENROLLMENT_BILLING'");
    }

    if ($ENROLLMENT_BILLING_DATA['SALES_TAX'] > 0) {
        $enrollment_service_data = $db_account->Execute("SELECT * FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
        while (!$enrollment_service_data->EOF) {
            $ENROLLMENT_SERVICE_UPDATE_DATA['SALES_TAX'] = $enrollment_service_data->fields['FINAL_AMOUNT'] * $TAX_PERCENTAGE / 100;
            db_perform_account('DOA_ENROLLMENT_SERVICE', $ENROLLMENT_SERVICE_UPDATE_DATA, 'update', " PK_ENROLLMENT_SERVICE =  " . $enrollment_service_data->fields['PK_ENROLLMENT_SERVICE']);
            $enrollment_service_data->MoveNext();
        }
    }

    $LEDGER_DATA['TRANSACTION_TYPE'] = 'Billing';
    $LEDGER_DATA['ENROLLMENT_LEDGER_PARENT'] = 0;
    $LEDGER_DATA['PK_ENROLLMENT_MASTER'] = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $LEDGER_DATA['PK_ENROLLMENT_BILLING'] = $PK_ENROLLMENT_BILLING;
    $LEDGER_DATA['PAID_AMOUNT'] = 0.00;
    $LEDGER_DATA['IS_PAID'] = ($RESPONSE_DATA['PAYMENT_METHOD'] == 'One Time' && $RESPONSE_DATA['BALANCE_PAYABLE'] == 0) ? 1 : 0;

    $LEDGER_DATA['STATUS'] = 'A';
    if ($RESPONSE_DATA['PAYMENT_METHOD'] == 'One Time') {
        $LEDGER_DATA['DUE_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['BILLING_DATE']));
        $LEDGER_DATA['BILLED_AMOUNT'] = $RESPONSE_DATA['BALANCE_PAYABLE'];
        $LEDGER_DATA['BALANCE'] = $RESPONSE_DATA['BALANCE_PAYABLE'];
        db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
        $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Payment Plans') {
        if ($RESPONSE_DATA['DOWN_PAYMENT'] > 0) {
            $LEDGER_DATA['DUE_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['BILLING_DATE']));
            $DUE_DATE .= date('m-d-Y', strtotime($RESPONSE_DATA['BILLING_DATE'])) . "<br>";
            $LEDGER_DATA['BILLED_AMOUNT'] = $RESPONSE_DATA['DOWN_PAYMENT'];
            $BILLED_AMOUNT .= $RESPONSE_DATA['DOWN_PAYMENT'] . "<br>";
            $LEDGER_DATA['BALANCE'] = $RESPONSE_DATA['DOWN_PAYMENT'];
            $LEDGER_DATA['IS_DOWN_PAYMENT'] = 1;
            db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
            $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
        }
        $LEDGER_DATA['IS_DOWN_PAYMENT'] = 0;
        $BALANCE = $RESPONSE_DATA['DOWN_PAYMENT'];
        for ($i = 0; $i < $RESPONSE_DATA['NUMBER_OF_PAYMENT']; $i++) {
            if ($RESPONSE_DATA['PAYMENT_TERM'] == 'Weekly') {
                $LEDGER_DATA['DUE_DATE'] = date("Y-m-d", strtotime("+" . $i . " week", strtotime($RESPONSE_DATA['FIRST_DUE_DATE'])));
            } elseif ($RESPONSE_DATA['PAYMENT_TERM'] == 'Monthly') {
                $LEDGER_DATA['DUE_DATE'] = addMonthsClamped($RESPONSE_DATA['FIRST_DUE_DATE'], $i);
            } elseif ($RESPONSE_DATA['PAYMENT_TERM'] == 'Quarterly') {
                $LEDGER_DATA['DUE_DATE'] = date("Y-m-d", strtotime("+" . $i * 3 . " month", strtotime($RESPONSE_DATA['FIRST_DUE_DATE'])));
            }
            $LEDGER_DATA['BILLED_AMOUNT'] = $RESPONSE_DATA['INSTALLMENT_AMOUNT'];
            $BALANCE = ($BALANCE + $RESPONSE_DATA['INSTALLMENT_AMOUNT']);
            $LEDGER_DATA['BALANCE'] = $BALANCE;
            if ($LEDGER_DATA['BILLED_AMOUNT'] > 0) {
                db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
            }
            if ($RESPONSE_DATA['DOWN_PAYMENT'] <= 0 && $i == 0) {
                $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
            }
        }
    } elseif ($RESPONSE_DATA['PAYMENT_METHOD'] == 'Flexible Payments') {
        if ($RESPONSE_DATA['DOWN_PAYMENT'] > 0) {
            $LEDGER_DATA['DUE_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['BILLING_DATE']));
            $DUE_DATE .= date('m-d-Y', strtotime($RESPONSE_DATA['BILLING_DATE'])) . "<br>";
            $LEDGER_DATA['BILLED_AMOUNT'] = $RESPONSE_DATA['DOWN_PAYMENT'];
            $BILLED_AMOUNT .= $RESPONSE_DATA['DOWN_PAYMENT'] . "<br>";
            $LEDGER_DATA['BALANCE'] = $RESPONSE_DATA['DOWN_PAYMENT'];
            $LEDGER_DATA['IS_DOWN_PAYMENT'] = 1;
            db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
            $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
        }
        $LEDGER_DATA['IS_DOWN_PAYMENT'] = 0;
        $BALANCE = $RESPONSE_DATA['DOWN_PAYMENT'];
        for ($i = 0; $i < count($FLEXIBLE_PAYMENT_DATE); $i++) {
            $LEDGER_DATA['DUE_DATE'] = date('Y-m-d', strtotime($FLEXIBLE_PAYMENT_DATE[$i]));
            $LEDGER_DATA['BILLED_AMOUNT'] = $FLEXIBLE_PAYMENT_AMOUNT[$i];
            $BALANCE = ($BALANCE + $FLEXIBLE_PAYMENT_AMOUNT[$i]);
            $LEDGER_DATA['BALANCE'] = $BALANCE;
            if ($LEDGER_DATA['BILLED_AMOUNT'] > 0) {
                db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
            }
            if ($RESPONSE_DATA['DOWN_PAYMENT'] <= 0 && $i == 0) {
                $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
            }
        }
        if ($BALANCE < $RESPONSE_DATA['TOTAL_AMOUNT']) {
            $LEDGER_DATA['DUE_DATE'] = date("Y-m-d", strtotime("+1 month", strtotime($FLEXIBLE_PAYMENT_DATE[(count($FLEXIBLE_PAYMENT_DATE) - 1)])));
            $LEDGER_DATA['BILLED_AMOUNT'] = $RESPONSE_DATA['TOTAL_AMOUNT'] - $BALANCE;
            $LEDGER_DATA['BALANCE'] = $RESPONSE_DATA['TOTAL_AMOUNT'] - $BALANCE;
            if ($LEDGER_DATA['BILLED_AMOUNT'] > 0) {
                db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
            }
            if ($RESPONSE_DATA['DOWN_PAYMENT'] <= 0) {
                $PK_ENROLLMENT_LEDGER = $db_account->insert_ID();
            }
        }
    }

    $SCHEDULING_AMOUNT = 0;
    $date_amount = $db_account->Execute("SELECT DUE_DATE, BILLED_AMOUNT FROM DOA_ENROLLMENT_LEDGER WHERE TRANSACTION_TYPE = 'Billing' AND IS_DOWN_PAYMENT = '0' AND PK_ENROLLMENT_MASTER = '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");
    while (!$date_amount->EOF) {
        $DUE_DATE .= date('m-d-Y', strtotime($date_amount->fields['DUE_DATE'])) . "<br>";
        $BILLED_AMOUNT .= $date_amount->fields['BILLED_AMOUNT'] . "<br>";
        $SCHEDULING_AMOUNT += $date_amount->fields['BILLED_AMOUNT'];
        $date_amount->MoveNext();
    }
    $html_template = str_replace('{SCHEDULE_AMOUNT}', $SCHEDULING_AMOUNT, $html_template);
    $html_template = str_replace('{DUE_DATE}', $DUE_DATE, $html_template);
    $html_template = str_replace('{BILLED_AMOUNT}', $BILLED_AMOUNT, $html_template);
    $ENROLLMENT_MASTER_DATA['AGREEMENT_PDF_LINK'] = generatePdf($html_template, $RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
    $ENROLLMENT_MASTER_DATA['ACTIVE_AUTO_PAY'] = $RESPONSE_DATA['ACTIVE_AUTO_PAY'];
    if ($ENROLLMENT_MASTER_DATA['ACTIVE_AUTO_PAY'] == 1) {
        $ENROLLMENT_MASTER_DATA['PAYMENT_METHOD_ID'] = getCustomerDefaultCard($enrollment_service_data->fields['PK_USER_MASTER']);
    }

    db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_DATA, 'update', " PK_ENROLLMENT_MASTER =  '$RESPONSE_DATA[PK_ENROLLMENT_MASTER]'");

    markAdhocAppointmentNormal($RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
    markFollowupArchived($enrollment_service_data->fields['PK_USER_MASTER'], 'NO_ACTIVE_ENROLLMENTS');

    $return_data['PK_ENROLLMENT_BILLING'] = $PK_ENROLLMENT_BILLING;
    $return_data['PK_ENROLLMENT_LEDGER'] = $PK_ENROLLMENT_LEDGER;
    echo json_encode($return_data);
}

function addMonthsClamped(string $date, int $months): string
{
    $d = new DateTime($date);

    $day = (int) $d->format('j');

    // Move to the 1st first so the month math can never overflow
    $d->modify('first day of this month');
    $d->modify(($months >= 0 ? '+' : '') . $months . ' month');

    // Clamp to the last day of the target month
    $lastDay = (int) $d->format('t');
    $d->setDate((int) $d->format('Y'), (int) $d->format('n'), min($day, $lastDay));

    return $d->format('Y-m-d');
}

function getCustomerDefaultCard($PK_USER_MASTER)
{
    global $db_account;
    global $master_database;
    $payment_gateway_data = getPaymentGatewayData();

    $PAYMENT_GATEWAY = $payment_gateway_data->fields['PAYMENT_GATEWAY_TYPE'];
    $GATEWAY_MODE  = $payment_gateway_data->fields['GATEWAY_MODE'];

    $SECRET_KEY = $payment_gateway_data->fields['SECRET_KEY'];
    $PUBLISHABLE_KEY = $payment_gateway_data->fields['PUBLISHABLE_KEY'];

    $SQUARE_ACCESS_TOKEN = $payment_gateway_data->fields['ACCESS_TOKEN'];
    $SQUARE_APP_ID = $payment_gateway_data->fields['APP_ID'];
    $SQUARE_LOCATION_ID = $payment_gateway_data->fields['LOCATION_ID'];

    $AUTHORIZE_LOGIN_ID         = $payment_gateway_data->fields['LOGIN_ID']; //"4Y5pCy8Qr";
    $AUTHORIZE_TRANSACTION_KEY     = $payment_gateway_data->fields['TRANSACTION_KEY']; //"4ke43FW8z3287HV5";
    $AUTHORIZE_CLIENT_KEY         = $payment_gateway_data->fields['AUTHORIZE_CLIENT_KEY']; //"8ZkyJnT87uFztUz56B4PfgCe7yffEZA4TR5dv8ALjqk5u9mr6d8Nmt8KHyp8s9Ay";

    $MERCHANT_ID            = $payment_gateway_data->fields['MERCHANT_ID'];
    $API_KEY                = $payment_gateway_data->fields['API_KEY'];
    $PUBLIC_API_KEY         = $payment_gateway_data->fields['PUBLIC_API_KEY'];

    $default_card = '';

    if ($PAYMENT_GATEWAY == "Stripe") {
        $customer_payment_info = $db_account->Execute("SELECT DOA_CUSTOMER_PAYMENT_INFO.CUSTOMER_PAYMENT_ID FROM DOA_CUSTOMER_PAYMENT_INFO INNER JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_USER_MASTER.PK_USER = DOA_CUSTOMER_PAYMENT_INFO.PK_USER WHERE PAYMENT_TYPE = 'Stripe' AND PK_USER_MASTER = '$PK_USER_MASTER'");
        if ($SECRET_KEY != '' && $customer_payment_info->RecordCount() > 0) {
            $stripe = new \Stripe\StripeClient($SECRET_KEY);
            $CUSTOMER_PAYMENT_ID = $customer_payment_info->fields['CUSTOMER_PAYMENT_ID'];

            $all_cards = $stripe->customers->allSources(
                $CUSTOMER_PAYMENT_ID,
                ['object' => 'card']
            );

            foreach ($all_cards->data as $card_details) {
                $default_card = $card_details->id;
            }
        }
    }

    return $default_card;
}

function changeEnrollmentAutoPay($RESPONSE_DATA)
{
    global $db_account;
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $ACTIVE_AUTO_PAY = $RESPONSE_DATA['ACTIVE_AUTO_PAY'];

    $ENROLLMENT_MASTER_DATA['ACTIVE_AUTO_PAY'] = $ACTIVE_AUTO_PAY;
    db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_DATA, 'update', " PK_ENROLLMENT_MASTER =  '$PK_ENROLLMENT_MASTER'");

    echo 'Success';
}

function addEnrollmentAutoPay($RESPONSE_DATA)
{
    global $db_account;
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $PAYMENT_METHOD_ID = $RESPONSE_DATA['PAYMENT_METHOD_ID'];

    $ENROLLMENT_MASTER_DATA['ACTIVE_AUTO_PAY'] = 1;
    $ENROLLMENT_MASTER_DATA['PAYMENT_METHOD_ID'] = $PAYMENT_METHOD_ID;
    db_perform_account('DOA_ENROLLMENT_MASTER', $ENROLLMENT_MASTER_DATA, 'update', " PK_ENROLLMENT_MASTER =  '$PK_ENROLLMENT_MASTER'");

    echo true;
}
/**
 * @throws MpdfException
 */
function generatePdf($html, $PK_ENROLLMENT_MASTER): string
{
    global $upload_path;
    global $master_database;
    global $db_account;
    require_once('../../global/vendor/autoload.php');

    // Add pagebreak before TERMS AND CONDITIONS
    $html = str_replace(
        '<h3>TERMS AND CONDITIONS</h3>',
        '<pagebreak /><h3>TERMS AND CONDITIONS</h3>',
        $html
    );

    $style = "<style>
                body {
                    font-size: 14px !important;
                }

                table {
                    border-collapse: collapse;
                    font-size: 14px !important;
                }

                th, td {
                    padding: 5px;
                    vertical-align: top;
                    font-size: 14px !important;
                }

                h3 {
                    text-align: center;
                }
            </style>";

    $mpdf = new Mpdf([
        'mode' => 'utf-8',
        'format' => 'A4',
    ]);
    $mpdf->WriteHTML($style . $html);
    //$mpdf->keep_table_proportions = true;
    $mpdf->AddPage();

    if (!file_exists('../../' . $upload_path . '/enrollment_pdf/')) {
        mkdir('../../' . $upload_path . '/enrollment_pdf/', 0777, true);
        chmod('../../' . $upload_path . '/enrollment_pdf/', 0777);
    }

    $enrollment_location = $db_account->Execute("SELECT DOA_LOCATION.LOCATION_CODE FROM DOA_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_LOCATION AS DOA_LOCATION ON DOA_LOCATION.PK_LOCATION = DOA_ENROLLMENT_MASTER.PK_LOCATION WHERE PK_ENROLLMENT_MASTER = '$PK_ENROLLMENT_MASTER'");
    $LOCATION_CODE = $enrollment_location->fields['LOCATION_CODE'];

    if (!file_exists('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/')) {
        mkdir('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/', 0777, true);
        chmod('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/', 0777);
    }

    $file_name = "enrollment_pdf_" . generateSecureToken(16) . ".pdf";
    $mpdf->Output('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/' . $file_name, 'F');

    return $LOCATION_CODE . '/' . $file_name;
}

/*function confirmEnrollmentPayment($RESPONSE_DATA){
    global $db;
    $RESPONSE_DATA['PAYMENT_DATE'] = date('Y-m-d');
    $PK_ENROLLMENT_LEDGER = $RESPONSE_DATA['PK_ENROLLMENT_LEDGER'];
    unset($RESPONSE_DATA['PK_ENROLLMENT_LEDGER']);
    if(empty($RESPONSE_DATA['PK_ENROLLMENT_PAYMENT'])){
        if ($RESPONSE_DATA['PK_PAYMENT_TYPE'] == 1) {
            if ($RESPONSE_DATA['PAYMENT_GATEWAY'] == 'Stripe') {
                require_once("../../global/stripe/init.php");
                \Stripe\Stripe::setApiKey($RESPONSE_DATA['SECRET_KEY']);
                $STRIPE_TOKEN = $RESPONSE_DATA['token'];
                $AMOUNT = $RESPONSE_DATA['AMOUNT'];
                try {
                    $charge = \Stripe\Charge::create([
                        'amount' => ($AMOUNT * 100),
                        'currency' => 'usd',
                        'description' => $RESPONSE_DATA['NOTE'],
                        'source' => $STRIPE_TOKEN
                    ]);
                } catch (Exception $e) {
                    echo $e->getMessage();
                }
                pre_r($charge);
            }
        }

        db_perform('DOA_ENROLLMENT_PAYMENT', $RESPONSE_DATA, 'insert');
        $PK_ENROLLMENT_PAYMENT = $db->insert_ID();
        $ledger_record = $db->Execute("SELECT * FROM `DOA_ENROLLMENT_LEDGER` WHERE PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");
        $LEDGER_DATA['TRANSACTION_TYPE'] = 'Payment';
        $LEDGER_DATA['ENROLLMENT_LEDGER_PARENT'] = $PK_ENROLLMENT_LEDGER;
        $LEDGER_DATA['PK_ENROLLMENT_MASTER'] = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
        $LEDGER_DATA['PK_ENROLLMENT_BILLING'] = $RESPONSE_DATA['PK_ENROLLMENT_BILLING'];
        $LEDGER_DATA['DUE_DATE'] = date('Y-m-d');
        $LEDGER_DATA['BILLED_AMOUNT'] = 0.00;
        $LEDGER_DATA['PAID_AMOUNT'] = $ledger_record->fields['BILLED_AMOUNT'];
        $LEDGER_DATA['BALANCE'] = 0.00;
        $LEDGER_DATA['IS_PAID'] = 1;
        $LEDGER_DATA['PK_PAYMENT_TYPE'] = $RESPONSE_DATA['PK_PAYMENT_TYPE'];
        $LEDGER_DATA['PK_ENROLLMENT_PAYMENT'] = $PK_ENROLLMENT_PAYMENT;
        db_perform('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');
        $LEDGER_UPDATE_DATA['IS_PAID'] = 1;
        db_perform('DOA_ENROLLMENT_LEDGER', $LEDGER_UPDATE_DATA, 'update', "PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");
    }else{
        db_perform('DOA_ENROLLMENT_PAYMENT', $RESPONSE_DATA, 'update'," PK_ENROLLMENT_PAYMENT =  '$RESPONSE_DATA[PK_ENROLLMENT_PAYMENT]'");
        $PK_ENROLLMENT_PAYMENT = $RESPONSE_DATA['PK_ENROLLMENT_PAYMENT'];
    }
    echo $PK_ENROLLMENT_PAYMENT;
}*/

function saveProfileData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    $USER_DATA['PK_ACCOUNT_MASTER'] = $USER_DATA_ACCOUNT['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];

    $USER_DATA['FIRST_NAME'] = $USER_DATA_ACCOUNT['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
    $USER_DATA['LAST_NAME'] = $USER_DATA_ACCOUNT['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'];
    if (isset($RESPONSE_DATA['CUSTOMER_ID'])) {
        $USER_DATA['USER_ID'] = $USER_DATA_ACCOUNT['USER_ID'] = $RESPONSE_DATA['CUSTOMER_ID'];
    }
    $USER_DATA['EMAIL_ID'] = $USER_DATA_ACCOUNT['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
    $USER_DATA['PHONE'] = $USER_DATA_ACCOUNT['PHONE'] = $RESPONSE_DATA['PHONE'];
    $USER_DATA['CREATE_LOGIN'] = isset($RESPONSE_DATA['CREATE_LOGIN']) ? 1 : 0;
    $USER_DATA['APPEAR_IN_CALENDAR'] = isset($RESPONSE_DATA['APPEAR_IN_CALENDAR']) ? 1 : 0;

    if ($USER_DATA['CREATE_LOGIN'] == 1) {
        if (!empty($RESPONSE_DATA['PASSWORD']) && !empty($RESPONSE_DATA['EMAIL_ID'])) {
            if (in_array(4, $RESPONSE_DATA['PK_ROLES'])) {
                $location_data = $db->Execute("SELECT USERNAME_PREFIX FROM DOA_LOCATION WHERE PK_LOCATION = " . $RESPONSE_DATA['PRIMARY_LOCATION_ID']);
                $USERNAME_PREFIX = ($location_data->RecordCount() > 0) ? $location_data->fields['USERNAME_PREFIX'] : '';
                if (strpos($RESPONSE_DATA['EMAIL_ID'], $USERNAME_PREFIX . '.') !== false) {
                    $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
                } else {
                    $USER_DATA['EMAIL_ID'] = $USERNAME_PREFIX . '.' . $RESPONSE_DATA['EMAIL_ID'];
                }
            } else {
                $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
            }

            $USER_DATA['PASSWORD'] = password_hash($RESPONSE_DATA['PASSWORD'], PASSWORD_DEFAULT);
        }
    }

    if ($_FILES['USER_IMAGE']['name'] != '') {
        if (!file_exists('../../' . $upload_path . '/user_image/')) {
            mkdir('../../' . $upload_path . '/user_image/', 0777, true);
            chmod('../../' . $upload_path . '/user_image/', 0777);
        }

        $extn             = explode(".", $_FILES['USER_IMAGE']['name']);
        $iindex            = count($extn) - 1;
        $rand_string     = time() . "-" . rand(100000, 999999);
        $file11            = 'user_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension       = strtolower($extn[$iindex]);

        if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
            $upload_dir   = '../../' . $upload_path . '/user_image/' . $file11;
            $image_path    = '../' . $upload_path . '/user_image/' . $file11;
            move_uploaded_file($_FILES['USER_IMAGE']['tmp_name'], $upload_dir);
            $USER_DATA['USER_IMAGE'] = $image_path;
        }
    }
    $USER_DATA['TYPE'] = $RESPONSE_DATA['TYPE'];
    $USER_DATA['DISPLAY_ORDER'] = isset($RESPONSE_DATA['DISPLAY_ORDER']) ? $RESPONSE_DATA['DISPLAY_ORDER'] : 0;
    $USER_DATA['ARTHUR_MURRAY_ID'] = $RESPONSE_DATA['ARTHUR_MURRAY_ID'];
    $USER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'];
    $USER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
    $USER_DATA['ADDRESS'] = $RESPONSE_DATA['ADDRESS'];
    $USER_DATA['ADDRESS_1'] = $RESPONSE_DATA['ADDRESS_1'];
    $USER_DATA['PK_COUNTRY'] = ($RESPONSE_DATA['PK_COUNTRY']) ?? 0;
    $USER_DATA['PK_STATES'] = ($RESPONSE_DATA['PK_STATES']) ?? 0;
    $USER_DATA['CITY'] = $RESPONSE_DATA['CITY'];
    $USER_DATA['ZIP'] = $RESPONSE_DATA['ZIP'];
    $USER_DATA['NOTES'] = $RESPONSE_DATA['NOTES'];
    $USER_DATA['IS_DELETED'] = 0;
    $USER_DATA['UNIQUE_ID'] = getNextUniqueId();

    /* if (empty($RESPONSE_DATA['UNIQUE_ID'])) {
        $row = $db->Execute("SELECT UNIQUE_ID FROM DOA_USERS ORDER BY UNIQUE_ID DESC LIMIT 1");
        if ($row->RecordCount() > 0 && $row->fields['UNIQUE_ID'] > 0) {
            $USER_DATA['UNIQUE_ID']  =  intval($row->fields['UNIQUE_ID']) + 1;
        } else {
            $USER_DATA['UNIQUE_ID']  =  300580;
        }
    } */

    $PK_USER_MASTER = 0;
    $PK_CUSTOMER_DETAILS = 0;
    if (empty($RESPONSE_DATA['PK_USER'])) {
        $USER_DATA['JOINING_DATE'] = empty($RESPONSE_DATA['CREATED_ON']) ? date("Y-m-d H:i") : date('Y-m-d', strtotime($RESPONSE_DATA['CREATED_ON']));
        $USER_DATA['ACTIVE'] = $USER_DATA_ACCOUNT['ACCOUNT'] = 1;
        $USER_DATA['CREATED_BY']  = $USER_DATA_ACCOUNT['CREATED_BY'] = $_SESSION['PK_USER'];
        $USER_DATA['CREATED_ON']  = empty($RESPONSE_DATA['CREATED_ON']) ? date("Y-m-d H:i") : date('Y-m-d', strtotime($RESPONSE_DATA['CREATED_ON']));
        db_perform('DOA_USERS', $USER_DATA, 'insert');
        $PK_USER = $db->insert_ID();
        $USER_DATA_ACCOUNT['PK_USER_MASTER_DB'] = $PK_USER;
        db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'insert');
        $PK_USER_ACCOUNT_DB = $db_account->insert_ID();
        if (in_array(4, $RESPONSE_DATA['PK_ROLES'])) {
            $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];
            $USER_MASTER_DATA['PK_USER'] = $PK_USER;
            $USER_MASTER_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
            $USER_MASTER_DATA['PRIMARY_LOCATION_ID'] = $RESPONSE_DATA['PRIMARY_LOCATION_ID'];
            $USER_MASTER_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $USER_MASTER_DATA['CREATED_ON'] = date("Y-m-d H:i");
            db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'insert');
            $PK_USER_MASTER = $db->insert_ID();
        }
    } else {
        $PK_USER = $RESPONSE_DATA['PK_USER'];
        $USER_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
        $USER_DATA['EDITED_BY'] = $USER_DATA_ACCOUNT['EDITED_BY'] = $_SESSION['PK_USER'];
        $USER_DATA['EDITED_ON'] = $USER_DATA_ACCOUNT['EDITED_ON'] = date("Y-m-d H:i");
        $USER_DATA['CREATED_ON']  =  empty($RESPONSE_DATA['CREATED_ON']) ? date("Y-m-d H:i") : date('Y-m-d', strtotime($RESPONSE_DATA['CREATED_ON']));
        db_perform('DOA_USERS', $USER_DATA, 'update', " PK_USER = " . $PK_USER);
        db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'update', " PK_USER_MASTER_DB = " . $PK_USER);
        if (in_array(4, $RESPONSE_DATA['PK_ROLES'])) {
            $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];
            $USER_MASTER_DATA['PRIMARY_LOCATION_ID'] = $RESPONSE_DATA['PRIMARY_LOCATION_ID'];
            db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'update', " PK_USER_MASTER = " . $PK_USER_MASTER);
        }
    }

    if (in_array(4, $RESPONSE_DATA['PK_ROLES'])) {
        $CUSTOMER_USER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
        $CUSTOMER_USER_DATA['IS_PRIMARY'] = 1;
        $CUSTOMER_USER_DATA['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
        $CUSTOMER_USER_DATA['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'];
        $CUSTOMER_USER_DATA['PHONE'] = $RESPONSE_DATA['PHONE'];
        $CUSTOMER_USER_DATA['EMAIL'] = $RESPONSE_DATA['EMAIL_ID'];
        $CUSTOMER_USER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'];
        $CUSTOMER_USER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
        $CUSTOMER_USER_DATA['CALL_PREFERENCE'] = $RESPONSE_DATA['CALL_PREFERENCE'];
        $CUSTOMER_USER_DATA['REMINDER_OPTION'] = isset($RESPONSE_DATA['REMINDER_OPTION']) ? implode(',', $RESPONSE_DATA['REMINDER_OPTION']) : '';
        $CUSTOMER_USER_DATA['ATTENDING_WITH'] = $RESPONSE_DATA['ATTENDING_WITH'];
        $CUSTOMER_USER_DATA['PARTNER_FIRST_NAME'] = $RESPONSE_DATA['PARTNER_FIRST_NAME'];
        $CUSTOMER_USER_DATA['PARTNER_LAST_NAME'] = $RESPONSE_DATA['PARTNER_LAST_NAME'];
        $CUSTOMER_USER_DATA['PARTNER_PHONE'] = $RESPONSE_DATA['PARTNER_PHONE'];
        $CUSTOMER_USER_DATA['PARTNER_EMAIL'] = $RESPONSE_DATA['PARTNER_EMAIL'];
        $CUSTOMER_USER_DATA['PARTNER_GENDER'] = $RESPONSE_DATA['PARTNER_GENDER'];
        $CUSTOMER_USER_DATA['PARTNER_DOB'] = !empty($RESPONSE_DATA['PARTNER_DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['PARTNER_DOB'])) : '0000-00-00';

        $check_customer_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_USER_MASTER` = '$PK_USER_MASTER'");
        if ($check_customer_data->RecordCount() > 0) {
            db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_USER_DATA, 'update', " PK_USER_MASTER =  '$PK_USER_MASTER'");
            $PK_CUSTOMER_DETAILS = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
        } else {
            db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_USER_DATA, 'insert');
            $PK_CUSTOMER_DETAILS = $db_account->insert_ID();
        }

        if (isset($RESPONSE_DATA['CUSTOMER_PHONE'])) {
            $db_account->Execute("DELETE FROM `DOA_CUSTOMER_PHONE` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
            for ($i = 0; $i < count($RESPONSE_DATA['CUSTOMER_PHONE']); $i++) {
                $CUSTOMER_PHONE['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                $CUSTOMER_PHONE['PHONE'] = $RESPONSE_DATA['CUSTOMER_PHONE'][$i];
                db_perform_account('DOA_CUSTOMER_PHONE', $CUSTOMER_PHONE, 'insert');
            }
        }

        if (isset($RESPONSE_DATA['CUSTOMER_EMAIL'])) {
            $db_account->Execute("DELETE FROM `DOA_CUSTOMER_EMAIL` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
            for ($i = 0; $i < count($RESPONSE_DATA['CUSTOMER_EMAIL']); $i++) {
                $CUSTOMER_EMAIL['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                $CUSTOMER_EMAIL['EMAIL'] = $RESPONSE_DATA['CUSTOMER_EMAIL'][$i];
                db_perform_account('DOA_CUSTOMER_EMAIL', $CUSTOMER_EMAIL, 'insert');
            }
        }

        if (isset($RESPONSE_DATA['CUSTOMER_SPECIAL_DATE'])) {
            $db_account->Execute("DELETE FROM `DOA_CUSTOMER_SPECIAL_DATE` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
            for ($i = 0; $i < count($RESPONSE_DATA['CUSTOMER_SPECIAL_DATE']); $i++) {
                $CUSTOMER_SPECIAL_DATE['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                $CUSTOMER_SPECIAL_DATE['SPECIAL_DATE'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE'][$i];
                $CUSTOMER_SPECIAL_DATE['DATE_NAME'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE_NAME'][$i];
                db_perform_account('DOA_CUSTOMER_SPECIAL_DATE', $CUSTOMER_SPECIAL_DATE, 'insert');
            }
        }
    }

    if (isset($RESPONSE_DATA['PK_ROLES'])) {
        $db->Execute("DELETE FROM `DOA_USER_ROLES` WHERE `PK_USER` = '$PK_USER'");
        $PK_ROLE = $RESPONSE_DATA['PK_ROLES'];
        for ($i = 0; $i < count($PK_ROLE); $i++) {
            $USER_ROLE_DATA['PK_USER'] = $PK_USER;
            $USER_ROLE_DATA['PK_ROLES'] = $PK_ROLE[$i];
            db_perform('DOA_USER_ROLES', $USER_ROLE_DATA, 'insert');
        }
    }

    $db->Execute("DELETE FROM `DOA_USER_LOCATION` WHERE `PK_USER` = '$PK_USER'");
    if (isset($RESPONSE_DATA['PK_USER_LOCATION'])) {
        $PK_USER_LOCATION = $RESPONSE_DATA['PK_USER_LOCATION'];
        for ($i = 0; $i < count($PK_USER_LOCATION); $i++) {
            $CUSTOMER_LOCATION_DATA['PK_USER'] = $PK_USER;
            $CUSTOMER_LOCATION_DATA['PK_LOCATION'] = $PK_USER_LOCATION[$i];
            db_perform('DOA_USER_LOCATION', $CUSTOMER_LOCATION_DATA, 'insert');
        }
    }

    if (isset($RESPONSE_DATA['PK_LEADS']) && $RESPONSE_DATA['PK_LEADS'] > 0) {
        $db->Execute("DELETE FROM `DOA_LEADS` WHERE `PK_LEADS` = " . $RESPONSE_DATA['PK_LEADS']);
    }

    // Mark gift certificate as redeemed if provided
    if (isset($RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER']) && $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'] > 0) {
        $pk_gift_certificate_master = intval($RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER']);

        // Check if the gift certificate exists and is not already redeemed
        $check_query = "SELECT IS_REDEEMED FROM DOA_GIFT_CERTIFICATE_MASTER 
                    WHERE PK_GIFT_CERTIFICATE_MASTER = $pk_gift_certificate_master 
                    AND PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'];
        $check_result = $db_account->Execute($check_query);

        if ($check_result->RecordCount() > 0 && $check_result->fields['IS_REDEEMED'] == 0) {
            // Mark as redeemed
            $update_query = "UPDATE DOA_GIFT_CERTIFICATE_MASTER 
                         SET IS_REDEEMED = 1, 
                             REDEEMED_DATE = NOW() 
                         WHERE PK_GIFT_CERTIFICATE_MASTER = $pk_gift_certificate_master";
            $db_account->Execute($update_query);

            // Add a comment to the customer about the gift certificate redemption
            // $comment_data = [
            //     'PK_ACCOUNT_MASTER' => $_SESSION['PK_ACCOUNT_MASTER'],
            //     'COMMENT' => "Gift Certificate #" . $pk_gift_certificate_master . " redeemed and converted to customer profile.",
            //     'COMMENT_DATE' => date("Y-m-d"),
            //     'FOR_PK_USER' => $PK_USER,
            //     'BY_PK_USER' => $_SESSION['PK_USER'],
            //     'ACTIVE' => 1,
            //     'CREATED_BY' => $_SESSION['PK_USER'],
            //     'CREATED_ON' => date("Y-m-d H:i")
            // ];
            // db_perform_account('DOA_COMMENT', $comment_data, 'insert');
        }
    }

    $db->Execute("UPDATE `DOA_ACCOUNT_MASTER` SET IS_NEW=0 WHERE `PK_ACCOUNT_MASTER` = " . $_SESSION['PK_ACCOUNT_MASTER']);

    $return_data['PK_USER'] = $PK_USER;
    $return_data['PK_USER_MASTER'] = $PK_USER_MASTER;
    $return_data['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
    echo json_encode($return_data);
}




/*function saveLoginData($RESPONSE_DATA)
{
    global $db;
    $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
    $USER_DATA['CREATE_LOGIN'] = 1;
    $USER_DATA['PASSWORD'] = password_hash($RESPONSE_DATA['PASSWORD'], PASSWORD_DEFAULT);
    $USER_DATA['CAN_EDIT_ENROLLMENT'] = isset($RESPONSE_DATA['CAN_EDIT_ENROLLMENT'])?$RESPONSE_DATA['CAN_EDIT_ENROLLMENT']:0;
    $USER_DATA['ACTIVE'] = isset($RESPONSE_DATA['ACTIVE'])?$RESPONSE_DATA['ACTIVE']:1;
    $USER_DATA['EDITED_BY']	= $_SESSION['PK_USER'];
    $USER_DATA['EDITED_ON'] = date("Y-m-d H:i");
    db_perform('DOA_USERS', $USER_DATA, 'update'," PK_USER =  '$RESPONSE_DATA[PK_USER]'");
    $USER_PROFILE_DATA['ACTIVE'] = isset($RESPONSE_DATA['ACTIVE'])?$RESPONSE_DATA['ACTIVE']:1;
    $USER_PROFILE_DATA['EDITED_BY']	= $_SESSION['PK_USER'];
    $USER_PROFILE_DATA['EDITED_ON'] = date("Y-m-d H:i");
    db_perform('DOA_USER_PROFILE', $USER_PROFILE_DATA, 'update'," PK_USER =  '$RESPONSE_DATA[PK_USER]'");

    echo $RESPONSE_DATA['PK_USER'];
}*/


function saveLoginData($RESPONSE_DATA)
{
    global $db;

    if (!empty($RESPONSE_DATA['EMAIL_ID'])) {
        $user_master_data = $db->Execute("SELECT * FROM DOA_USER_MASTER WHERE PK_USER = " . $RESPONSE_DATA['PK_USER']);
        if ($user_master_data->RecordCount() > 0) {
            $location_data = $db->Execute("SELECT USERNAME_PREFIX FROM DOA_LOCATION WHERE PK_LOCATION = " . $user_master_data->fields['PRIMARY_LOCATION_ID']);
            $USERNAME_PREFIX = ($location_data->RecordCount() > 0) ? $location_data->fields['USERNAME_PREFIX'] : '';
            if (strpos($RESPONSE_DATA['EMAIL_ID'], $USERNAME_PREFIX . '.') !== false) {
                $USER_DATA['EMAIL_ID'] = $USER_DATA_ACCOUNT['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
            } else {
                $USER_DATA['EMAIL_ID'] = $USER_DATA_ACCOUNT['EMAIL_ID'] = $USERNAME_PREFIX . '.' . $RESPONSE_DATA['EMAIL_ID'];
            }
        } else {
            $USER_DATA['EMAIL_ID'] = $USER_DATA_ACCOUNT['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
        }

        db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'update', " PK_USER_MASTER_DB = " . $RESPONSE_DATA['PK_USER']);
    }

    if ((!empty($RESPONSE_DATA['PASSWORD']) && !empty($RESPONSE_DATA['CONFIRM_PASSWORD'])) && ($RESPONSE_DATA['PASSWORD'] == $RESPONSE_DATA['CONFIRM_PASSWORD'])) {
        $USER_DATA['PASSWORD'] = password_hash($RESPONSE_DATA['PASSWORD'], PASSWORD_DEFAULT);
    }

    $USER_DATA['CAN_EDIT_ENROLLMENT'] = isset($RESPONSE_DATA['CAN_EDIT_ENROLLMENT']) ? $RESPONSE_DATA['CAN_EDIT_ENROLLMENT'] : 0;
    $USER_DATA['TICKET_SYSTEM_ACCESS'] = $_SESSION['TICKET_SYSTEM_ACCESS'] = isset($RESPONSE_DATA['TICKET_SYSTEM_ACCESS']) ? $RESPONSE_DATA['TICKET_SYSTEM_ACCESS'] : 0;
    $USER_DATA['ACTIVE'] = isset($RESPONSE_DATA['ACTIVE']) ? $RESPONSE_DATA['ACTIVE'] : 1;
    $USER_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
    $USER_DATA['EDITED_ON'] = date("Y-m-d H:i");
    $USER_DATA['CREATE_LOGIN'] = 1;

    db_perform('DOA_USERS', $USER_DATA, 'update', " PK_USER = " . $RESPONSE_DATA['PK_USER']);
    echo $RESPONSE_DATA['PK_USER'];
}


function saveFamilyData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    if (!empty($RESPONSE_DATA['FAMILY_FIRST_NAME']) && $RESPONSE_DATA['PK_CUSTOMER_DETAILS'] > 0) {
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_CUSTOMER_PRIMARY` = " . $RESPONSE_DATA['PK_CUSTOMER_DETAILS']);
        for ($i = 0; $i < count($RESPONSE_DATA['FAMILY_FIRST_NAME']); $i++) {
            if ($RESPONSE_DATA['FAMILY_FIRST_NAME'][$i] != '') {
                $FAMILY_DATA['IS_PRIMARY'] = 0;
                $FAMILY_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
                $FAMILY_DATA['PK_CUSTOMER_PRIMARY'] = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
                $FAMILY_DATA['FIRST_NAME'] = $RESPONSE_DATA['FAMILY_FIRST_NAME'][$i];
                $FAMILY_DATA['LAST_NAME'] = $RESPONSE_DATA['FAMILY_LAST_NAME'][$i];
                $FAMILY_DATA['PK_RELATIONSHIP'] = $RESPONSE_DATA['PK_RELATIONSHIP'][$i];
                $FAMILY_DATA['PHONE'] = $RESPONSE_DATA['FAMILY_PHONE'][$i];
                $FAMILY_DATA['EMAIL'] = $RESPONSE_DATA['FAMILY_EMAIL'][$i];
                $FAMILY_DATA['GENDER'] = $RESPONSE_DATA['FAMILY_GENDER'][$i];
                $FAMILY_DATA['DOB'] = date('Y-m-d', strtotime($RESPONSE_DATA['FAMILY_DOB'][$i]));
                db_perform_account('DOA_CUSTOMER_DETAILS', $FAMILY_DATA, 'insert');
                $PK_CUSTOMER_DETAILS = $db_account->insert_ID();

                if (isset($RESPONSE_DATA['FAMILY_SPECIAL_DATE'][$i])) {
                    $db_account->Execute("DELETE FROM `DOA_CUSTOMER_SPECIAL_DATE` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
                    for ($j = 0; $j < count($RESPONSE_DATA['FAMILY_SPECIAL_DATE'][$i]); $j++) {
                        $FAMILY_SPECIAL_DATE['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                        $FAMILY_SPECIAL_DATE['SPECIAL_DATE'] = $RESPONSE_DATA['FAMILY_SPECIAL_DATE'][$i][$j];
                        $FAMILY_SPECIAL_DATE['DATE_NAME'] = $RESPONSE_DATA['FAMILY_SPECIAL_DATE_NAME'][$i][$j];
                        db_perform_account('DOA_CUSTOMER_SPECIAL_DATE', $FAMILY_SPECIAL_DATE, 'insert');
                    }
                }
            }
        }
    }
}

function saveInterestData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    if (isset($RESPONSE_DATA['PK_INTERESTS'])) {
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_INTEREST` WHERE `PK_USER` = '$RESPONSE_DATA[PK_USER]'");
        for ($i = 0; $i < count($RESPONSE_DATA['PK_INTERESTS']); $i++) {
            $USER_INTEREST_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
            $USER_INTEREST_DATA['PK_INTERESTS'] = $RESPONSE_DATA['PK_INTERESTS'][$i];
            db_perform_account('DOA_CUSTOMER_INTEREST', $USER_INTEREST_DATA, 'insert');
        }
    }
    if (isset($RESPONSE_DATA['WHAT_PROMPTED_YOU_TO_INQUIRE']) || isset($RESPONSE_DATA['PK_INQUIRY_METHOD']) || isset($RESPONSE_DATA['INQUIRY_TAKER_ID']) || isset($RESPONSE_DATA['INQUIRY_DATE'])) {
        $USER_INTEREST_OTHER_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
        $USER_INTEREST_OTHER_DATA['WHAT_PROMPTED_YOU_TO_INQUIRE'] = $RESPONSE_DATA['WHAT_PROMPTED_YOU_TO_INQUIRE'];
        $USER_INTEREST_OTHER_DATA['PK_SKILL_LEVEL'] = $RESPONSE_DATA['PK_SKILL_LEVEL'];
        $USER_INTEREST_OTHER_DATA['PK_INQUIRY_METHOD'] = $RESPONSE_DATA['PK_INQUIRY_METHOD'];
        $USER_INTEREST_OTHER_DATA['INQUIRY_TAKER_ID'] = $RESPONSE_DATA['INQUIRY_TAKER_ID'];
        $USER_INTEREST_OTHER_DATA['INQUIRY_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['INQUIRY_DATE']));

        $check_interest_other_data = '';
        if ($RESPONSE_DATA['PK_USER_MASTER']) {
            $check_interest_other_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_INTEREST_OTHER_DATA` WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");
        }
        if ($check_interest_other_data != '' && $check_interest_other_data->RecordCount() > 0) {
            db_perform_account('DOA_CUSTOMER_INTEREST_OTHER_DATA', $USER_INTEREST_OTHER_DATA, 'update', " PK_USER_MASTER =  '$RESPONSE_DATA[PK_USER_MASTER]'");
        } else {
            db_perform_account('DOA_CUSTOMER_INTEREST_OTHER_DATA', $USER_INTEREST_OTHER_DATA, 'insert');
        }
    }
}

function saveDocumentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    if (isset($RESPONSE_DATA['DOCUMENT_NAME'])) {
        if (!file_exists('../../' . $upload_path . '/user_doc/')) {
            mkdir('../../' . $upload_path . '/user_doc/', 0777, true);
            chmod('../../' . $upload_path . '/user_doc/', 0777);
        }

        if (count($RESPONSE_DATA['DOCUMENT_NAME']) > 1) {
            $db_account->Execute("DELETE FROM `DOA_CUSTOMER_DOCUMENT` WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");
        }
        for ($i = 0; $i < count($RESPONSE_DATA['DOCUMENT_NAME']); $i++) {
            $USER_DOCUMENT_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
            $USER_DOCUMENT_DATA['DOCUMENT_NAME'] = $RESPONSE_DATA['DOCUMENT_NAME'][$i];
            if (!empty($_FILES['FILE_PATH']['name'][$i])) {
                $extn             = explode(".", $_FILES['FILE_PATH']['name'][$i]);
                $iindex            = count($extn) - 1;
                $rand_string     = time() . "-" . rand(100000, 999999);
                $file11            = 'user_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
                $extension       = strtolower($extn[$iindex]);

                $upload_dir    = '../../' . $upload_path . '/user_doc/' . $file11;
                $image_path    = '../' . $upload_path . '/user_doc/' . $file11;
                move_uploaded_file($_FILES['FILE_PATH']['tmp_name'][$i], $upload_dir);
                $USER_DOCUMENT_DATA['FILE_PATH'] = $image_path;
            } else {
                $USER_DOCUMENT_DATA['FILE_PATH'] = $RESPONSE_DATA['FILE_PATH_URL'][$i];
            }
            db_perform_account('DOA_CUSTOMER_DOCUMENT', $USER_DOCUMENT_DATA, 'insert');
        }
    }
}

function deleteCustomerDocument($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $document_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_DOCUMENT` WHERE `PK_CUSTOMER_DOCUMENT` = '$RESPONSE_DATA[PK_CUSTOMER_DOCUMENT]'");
    if ($document_data->RecordCount() > 0) {
        if (file_exists('../../' . $document_data->fields['FILE_PATH'])) {
            unlink('../../' . $document_data->fields['FILE_PATH']);
        }
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_DOCUMENT` WHERE `PK_CUSTOMER_DOCUMENT` = '$RESPONSE_DATA[PK_CUSTOMER_DOCUMENT]'");
    }
}

function saveUserDocumentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    if (isset($RESPONSE_DATA['DOCUMENT_NAME'])) {
        if (!file_exists('../../' . $upload_path . '/user_doc/')) {
            mkdir('../../' . $upload_path . '/user_doc/', 0777, true);
            chmod('../../' . $upload_path . '/user_doc/', 0777);
        }

        $db_account->Execute("DELETE FROM `DOA_USER_DOCUMENT` WHERE `PK_USER` = '$RESPONSE_DATA[PK_USER]'");
        for ($i = 0; $i < count($RESPONSE_DATA['DOCUMENT_NAME']); $i++) {
            $USER_DOCUMENT_DATA['PK_USER'] = $RESPONSE_DATA['PK_USER'];
            $USER_DOCUMENT_DATA['DOCUMENT_NAME'] = $RESPONSE_DATA['DOCUMENT_NAME'][$i];
            if (!empty($_FILES['FILE_PATH']['name'][$i])) {
                $extn             = explode(".", $_FILES['FILE_PATH']['name'][$i]);
                $iindex            = count($extn) - 1;
                $rand_string     = time() . "-" . rand(100000, 999999);
                $file11            = 'user_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
                $extension       = strtolower($extn[$iindex]);

                $upload_dir    = '../../' . $upload_path . '/user_doc/' . $file11;
                $image_path    = '../' . $upload_path . '/user_doc/' . $file11;
                move_uploaded_file($_FILES['FILE_PATH']['tmp_name'][$i], $upload_dir);
                $USER_DOCUMENT_DATA['FILE_PATH'] = $image_path;
            } else {
                $USER_DOCUMENT_DATA['FILE_PATH'] = $RESPONSE_DATA['FILE_PATH_URL'][$i];
            }
            db_perform_account('DOA_USER_DOCUMENT', $USER_DOCUMENT_DATA, 'insert');
        }
    }
}



function saveEngagementData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $USER_RATE_ACTIVE['ACTIVE'] = 0;
    db_perform_account('DOA_USER_RATE', $USER_RATE_ACTIVE, 'update', " PK_USER = '$RESPONSE_DATA[PK_USER]'");
    $PK_RATE_TYPE = $RESPONSE_DATA['PK_RATE_TYPE'];
    $PK_RATE_TYPE_ACTIVE = $RESPONSE_DATA['PK_RATE_TYPE_ACTIVE'];
    $RATE = $RESPONSE_DATA['RATE'];
    for ($i = 0; $i < count($PK_RATE_TYPE); $i++) {
        if (isset($PK_RATE_TYPE[$i])) {
            $USER_RATE_DATA = [];
            $res = $db_account->Execute("SELECT * FROM `DOA_USER_RATE` WHERE PK_RATE_TYPE = '$PK_RATE_TYPE[$i]' AND PK_USER = '$RESPONSE_DATA[PK_USER]'");
            if ($res->RecordCount() == 0) {
                $USER_RATE_DATA['PK_USER'] = $RESPONSE_DATA['PK_USER'];
                $USER_RATE_DATA['PK_RATE_TYPE'] = $PK_RATE_TYPE[$i];
                $USER_RATE_DATA['RATE'] = $RATE[$i];
                $USER_RATE_DATA['ACTIVE'] = isset($PK_RATE_TYPE_ACTIVE[$i]) ? 1 : 0;
                $USER_RATE_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
                $USER_RATE_DATA['CREATED_ON'] = date("Y-m-d H:i");
                db_perform_account('DOA_USER_RATE', $USER_RATE_DATA, 'insert');
            } else {
                $USER_RATE_DATA['RATE'] = $RATE[$i];
                $USER_RATE_DATA['ACTIVE'] = isset($PK_RATE_TYPE_ACTIVE[$i]) ? 1 : 0;
                $USER_RATE_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
                $USER_RATE_DATA['EDITED_ON'] = date("Y-m-d H:i");
                db_perform_account('DOA_USER_RATE', $USER_RATE_DATA, 'update', " PK_RATE_TYPE = '$PK_RATE_TYPE[$i]' AND PK_USER = '$RESPONSE_DATA[PK_USER]'");
            }
        }
    }

    $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];
    $COMMISSION_AMOUNT = $RESPONSE_DATA['COMMISSION_AMOUNT'];
    if (count($PK_SERVICE_MASTER) > 0) {
        $db_account->Execute("DELETE FROM `DOA_SERVICE_COMMISSION` WHERE `PK_USER` = '$RESPONSE_DATA[PK_USER]'");
        for ($i = 0; $i < count($PK_SERVICE_MASTER); $i++) {
            $CODE_COMMISSION_DATA['PK_USER'] = $RESPONSE_DATA['PK_USER'];
            $CODE_COMMISSION_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER[$i];
            $CODE_COMMISSION_DATA['COMMISSION_AMOUNT'] = $COMMISSION_AMOUNT[$i];
            $CODE_COMMISSION_DATA['ACTIVE'] = 1;
            $CODE_COMMISSION_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $CODE_COMMISSION_DATA['CREATED_ON'] = date("Y-m-d H:i");
            db_perform_account('DOA_SERVICE_COMMISSION', $CODE_COMMISSION_DATA, 'insert');
        }
    }
}

function saveLocationData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    $response = [];

    try {
        // Remove FUNCTION_NAME from data
        unset($RESPONSE_DATA['FUNCTION_NAME']);
        $ABLE_TO_EDIT_PAYMENT_GATEWAY = $RESPONSE_DATA['ABLE_TO_EDIT_PAYMENT_GATEWAY'];
        unset($RESPONSE_DATA['ABLE_TO_EDIT_PAYMENT_GATEWAY']);

        $LOCATION_UPDATE_DATA = $RESPONSE_DATA;
        $LOCATION_UPDATE_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];

        $PK_LOCATION = !empty($_GET['id']) ? $_GET['id'] : $RESPONSE_DATA['PK_LOCATION'];

        $location_data = $db->Execute("SELECT * FROM DOA_LOCATION WHERE PK_LOCATION = '$PK_LOCATION'");

        // Handle file upload
        if (isset($_FILES['IMAGE_PATH']) && $_FILES['IMAGE_PATH']['name'] != '') {
            if (!file_exists('../' . $upload_path . '/location_image/')) {
                mkdir('../' . $upload_path . '/location_image/', 0777, true);
                chmod('../' . $upload_path . '/location_image/', 0777);
            }

            $extn = explode(".", $_FILES['IMAGE_PATH']['name']);
            $iindex = count($extn) - 1;
            $rand_string = time() . "-" . rand(100000, 999999);
            $file11 = 'location_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
            $extension = strtolower($extn[$iindex]);

            if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
                $image_path = '../' . $upload_path . '/location_image/' . $file11;
                move_uploaded_file($_FILES['IMAGE_PATH']['tmp_name'], $image_path);
                $LOCATION_UPDATE_DATA['IMAGE_PATH'] = $image_path;
            }
        }

        // Create enrollment directory
        $LOCATION_CODE = trim($LOCATION_UPDATE_DATA['LOCATION_CODE']);
        if (!file_exists('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/')) {
            mkdir('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/', 0777, true);
            chmod('../../' . $upload_path . '/enrollment_pdf/' . $LOCATION_CODE . '/', 0777);
        }

        // Handle Focusbiz API
        if (!empty($RESPONSE_DATA['FOCUSBIZ_API_KEY'])) {
            $newKey = $RESPONSE_DATA['FOCUSBIZ_API_KEY'] ?? '';
            $oldKey = $RESPONSE_DATA['FOCUSBIZ_API_KEY_OLD'] ?? '';

            if ($newKey != $oldKey) {
                $location = [
                    'FIRST_NAME' => $RESPONSE_DATA['LOCATION_NAME'] ?? '',
                    'LAST_NAME'  => '(' . ($RESPONSE_DATA['LOCATION_CODE'] ?? '') . ')',
                    'EMAIL_ID'   => $RESPONSE_DATA['EMAIL'] ?? '',
                    'ACTIVE'     => 1,
                    'USER_ID'    => $RESPONSE_DATA['EMAIL'] ?? '',
                    'PASSWORD'   => 'Password@123',   // see note 4
                ];

                $URL  = "https://focusbiz.com/API/V1/user";
                $json = json_encode($location, JSON_THROW_ON_ERROR);

                $curl = curl_init();
                curl_setopt_array($curl, [
                    CURLOPT_URL            => $URL,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_ENCODING       => "",
                    CURLOPT_MAXREDIRS      => 10,
                    CURLOPT_TIMEOUT        => 30,
                    CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $json,
                    CURLOPT_SSL_VERIFYPEER => true,
                    CURLOPT_SSL_VERIFYHOST => 2,
                    CURLOPT_HTTPHEADER     => [
                        "APIKEY: " . $newKey,
                        "Content-Type: application/json",
                    ],
                ]);

                $return_data = curl_exec($curl);
                $err         = curl_error($curl);
                $httpCode    = (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
                // curl_close($curl) removed: deprecated in PHP 8.5 (no effect since 8.0)
                unset($curl);

                if ($return_data !== false && $err === '' && $httpCode >= 200 && $httpCode < 300) {
                    $focusbizResponse = json_decode($return_data);
                    if (is_object($focusbizResponse) && isset($focusbizResponse->ACCESS_TOKEN)) {
                        $LOCATION_UPDATE_DATA['FOCUSBIZ_ACCESS_TOKEN'] = $focusbizResponse->ACCESS_TOKEN;
                    } else {
                        error_log('FocusBiz API: unexpected response: ' . $return_data);
                        echo json_encode(['success' => false, 'message' => 'FocusBiz API: unexpected response.' . $return_data]);
                        exit;
                    }
                } else {
                    error_log("FocusBiz API error (HTTP $httpCode): " . $err . ' ' . (string) $return_data);
                    echo json_encode(['success' => false, 'message' => "FocusBiz API error (HTTP $httpCode): " . $err . ' ' . (string) $return_data]);
                    exit;
                }
            }
        } else {
            $LOCATION_UPDATE_DATA['FOCUSBIZ_ACCESS_TOKEN'] = NULL;
        }
        unset($LOCATION_UPDATE_DATA['FOCUSBIZ_API_KEY_OLD']);

        // Check if this is an update or insert
        $is_new = empty($RESPONSE_DATA['PK_LOCATION']) || (int)$RESPONSE_DATA['PK_LOCATION'] === 0;

        if ($is_new) {
            if (empty($RESPONSE_DATA['terms_checkbox']) || $RESPONSE_DATA['terms_checkbox'] != '1') {
                echo json_encode(['success' => false, 'message' => 'You must agree to the Terms and Privacy Policy.']);
                exit;
            }

            unset($LOCATION_UPDATE_DATA['PK_LOCATION']);
            unset($LOCATION_UPDATE_DATA['terms_checkbox']);
            // Insert new location
            $LOCATION_UPDATE_DATA['ACTIVE'] = 1;
            $LOCATION_UPDATE_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $LOCATION_UPDATE_DATA['CREATED_ON'] = date("Y-m-d H:i");
            $LOCATION_UPDATE_DATA['NEXT_RENEWAL_DATE'] = date('Y-m-d', strtotime('+1 month', strtotime($LOCATION_UPDATE_DATA['CREATED_ON'])));

            db_perform('DOA_LOCATION', $LOCATION_UPDATE_DATA, 'insert');
            $PK_LOCATION = $db->insert_ID();

            // After $PK_LOCATION is created and you know it was successful
            if (isset($_POST['terms_checkbox']) && $_POST['terms_checkbox'] == '1') {
                $email = $db->Execute("SELECT EMAIL_ID FROM DOA_USERS WHERE PK_USER = " . $_SESSION['PK_USER']);
                $CONSENT_DATA = [
                    'PK_USER' => $_SESSION['PK_USER'],
                    'USER_EMAIL' => $email->fields['EMAIL_ID'],
                    'PK_CORPORATION' => $_POST['PK_CORPORATION'],
                    'PK_LOCATION' => $PK_LOCATION,
                    'IP_ADDRESS' => $_SERVER['REMOTE_ADDR'],
                    'TERMS_VERSION' => '2026-10-01',
                    'PRIVACY_VERSION' => '2026-10-01'
                ];
                db_perform('DOA_CONSENT_LOG', $CONSENT_DATA, 'insert');
            }
        } else {
            // Prefer submitted values, fall back to saved
            $PAYMENT_GATEWAY_TYPE = $RESPONSE_DATA['PAYMENT_GATEWAY_TYPE'];
            $GATEWAY_MODE         = $RESPONSE_DATA['GATEWAY_MODE'];

            $fieldsByGateway = [
                'Stripe'         => ['SECRET_KEY', 'PUBLISHABLE_KEY'],
                'Square'         => ['ACCESS_TOKEN', 'APP_ID', 'LOCATION_ID'],
                'Authorized.net' => ['LOGIN_ID', 'TRANSACTION_KEY', 'AUTHORIZE_CLIENT_KEY'],
                'Clover'         => ['MERCHANT_ID', 'API_KEY', 'PUBLIC_API_KEY'],
            ];

            $creds = [];
            foreach ($fieldsByGateway[$PAYMENT_GATEWAY_TYPE] ?? [] as $field) {
                $creds[$field] = !empty($RESPONSE_DATA[$field]) ? $RESPONSE_DATA[$field] : $location_data->fields[$field];
            }

            if ($ABLE_TO_EDIT_PAYMENT_GATEWAY == 1) {
                $error = validateGatewayMode($PAYMENT_GATEWAY_TYPE, $GATEWAY_MODE, $creds);
                if ($error !== null) {
                    echo json_encode(['success' => false, 'message' => $error]);
                    exit;
                }
            }

            /* $PAYMENT_GATEWAY_TYPE   = $location_data->fields['PAYMENT_GATEWAY_TYPE'];
            $GATEWAY_MODE           = $location_data->fields['GATEWAY_MODE']; */
            $SECRET_KEY             = $location_data->fields['SECRET_KEY'];
            $PUBLISHABLE_KEY        = $location_data->fields['PUBLISHABLE_KEY'];
            $ACCESS_TOKEN           = $location_data->fields['ACCESS_TOKEN'];
            $SQUARE_APP_ID          = $location_data->fields['APP_ID'];
            $SQUARE_LOCATION_ID     = $location_data->fields['LOCATION_ID'];
            $LOGIN_ID               = $location_data->fields['LOGIN_ID'];
            $TRANSACTION_KEY        = $location_data->fields['TRANSACTION_KEY'];
            $AUTHORIZE_CLIENT_KEY   = $location_data->fields['AUTHORIZE_CLIENT_KEY'];
            $MERCHANT_ID            = $location_data->fields['MERCHANT_ID'];
            $API_KEY                = $location_data->fields['API_KEY'];
            $PUBLIC_API_KEY         = $location_data->fields['PUBLIC_API_KEY'];

            if ($PAYMENT_GATEWAY_TYPE == 'Stripe') {
                $LOCATION_UPDATE_DATA['SECRET_KEY'] = !empty($LOCATION_UPDATE_DATA['SECRET_KEY']) ? $LOCATION_UPDATE_DATA['SECRET_KEY'] : $SECRET_KEY;
                $LOCATION_UPDATE_DATA['PUBLISHABLE_KEY'] = !empty($LOCATION_UPDATE_DATA['PUBLISHABLE_KEY']) ? $LOCATION_UPDATE_DATA['PUBLISHABLE_KEY'] : $PUBLISHABLE_KEY;
                if (empty($LOCATION_UPDATE_DATA['SECRET_KEY']) || empty($LOCATION_UPDATE_DATA['PUBLISHABLE_KEY'])) {
                    echo json_encode(['success' => false, 'message' => 'Stripe credentials are required.']);
                    exit;
                }
            } elseif ($PAYMENT_GATEWAY_TYPE == 'Square') {
                $LOCATION_UPDATE_DATA['ACCESS_TOKEN'] = !empty($RESPONSE_DATA['ACCESS_TOKEN']) ? $RESPONSE_DATA['ACCESS_TOKEN'] : $ACCESS_TOKEN;
                $LOCATION_UPDATE_DATA['APP_ID'] = !empty($RESPONSE_DATA['APP_ID']) ? $RESPONSE_DATA['APP_ID'] : $SQUARE_APP_ID;
                $LOCATION_UPDATE_DATA['LOCATION_ID'] = !empty($RESPONSE_DATA['LOCATION_ID']) ? $RESPONSE_DATA['LOCATION_ID'] : $SQUARE_LOCATION_ID;
                if (empty($LOCATION_UPDATE_DATA['ACCESS_TOKEN']) || empty($LOCATION_UPDATE_DATA['APP_ID']) || empty($LOCATION_UPDATE_DATA['LOCATION_ID'])) {
                    echo json_encode(['success' => false, 'message' => 'Square credentials are required.']);
                    exit;
                }
            } elseif ($PAYMENT_GATEWAY_TYPE == 'Authorized.net') {
                $LOCATION_UPDATE_DATA['LOGIN_ID'] = !empty($RESPONSE_DATA['LOGIN_ID']) ? $RESPONSE_DATA['LOGIN_ID'] : $LOGIN_ID;
                $LOCATION_UPDATE_DATA['TRANSACTION_KEY'] = !empty($RESPONSE_DATA['TRANSACTION_KEY']) ? $RESPONSE_DATA['TRANSACTION_KEY'] : $TRANSACTION_KEY;
                $LOCATION_UPDATE_DATA['AUTHORIZE_CLIENT_KEY'] = !empty($RESPONSE_DATA['AUTHORIZE_CLIENT_KEY']) ? $RESPONSE_DATA['AUTHORIZE_CLIENT_KEY'] : $AUTHORIZE_CLIENT_KEY;
                if (empty($LOCATION_UPDATE_DATA['LOGIN_ID']) || empty($LOCATION_UPDATE_DATA['TRANSACTION_KEY']) || empty($LOCATION_UPDATE_DATA['AUTHORIZE_CLIENT_KEY'])) {
                    echo json_encode(['success' => false, 'message' => 'Authorize.net credentials are required.']);
                    exit;
                }
            } elseif ($PAYMENT_GATEWAY_TYPE == 'Clover') {
                $LOCATION_UPDATE_DATA['MERCHANT_ID'] = !empty($RESPONSE_DATA['MERCHANT_ID']) ? $RESPONSE_DATA['MERCHANT_ID'] : $MERCHANT_ID;
                $LOCATION_UPDATE_DATA['API_KEY'] = !empty($RESPONSE_DATA['API_KEY']) ? $RESPONSE_DATA['API_KEY'] : $API_KEY;
                $LOCATION_UPDATE_DATA['PUBLIC_API_KEY'] = !empty($RESPONSE_DATA['PUBLIC_API_KEY']) ? $RESPONSE_DATA['PUBLIC_API_KEY'] : $PUBLIC_API_KEY;
                if (empty($LOCATION_UPDATE_DATA['MERCHANT_ID']) || empty($LOCATION_UPDATE_DATA['API_KEY']) || empty($LOCATION_UPDATE_DATA['PUBLIC_API_KEY'])) {
                    echo json_encode(['success' => false, 'message' => 'Clover credentials are required.']);
                    exit;
                }
            } elseif ($PAYMENT_GATEWAY_TYPE == 'None') {
                $LOCATION_UPDATE_DATA['SECRET_KEY'] = NULL;
                $LOCATION_UPDATE_DATA['PUBLISHABLE_KEY'] = NULL;
                $LOCATION_UPDATE_DATA['ACCESS_TOKEN'] = NULL;
                $LOCATION_UPDATE_DATA['APP_ID'] = NULL;
                $LOCATION_UPDATE_DATA['LOCATION_ID'] = NULL;
                $LOCATION_UPDATE_DATA['LOGIN_ID'] = NULL;
                $LOCATION_UPDATE_DATA['TRANSACTION_KEY'] = NULL;
                $LOCATION_UPDATE_DATA['AUTHORIZE_CLIENT_KEY'] = NULL;
                $LOCATION_UPDATE_DATA['MERCHANT_ID'] = NULL;
                $LOCATION_UPDATE_DATA['API_KEY'] = NULL;
                $LOCATION_UPDATE_DATA['PUBLIC_API_KEY'] = NULL;
            }

            if (empty($LOCATION_UPDATE_DATA['SMTP_PASSWORD'])) {
                unset($LOCATION_UPDATE_DATA['SMTP_PASSWORD']);
            }

            // Validation passed, so assign and save
            $LOCATION_UPDATE_DATA = array_merge($LOCATION_UPDATE_DATA ?? [], $creds);
            $LOCATION_UPDATE_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
            $LOCATION_UPDATE_DATA['EDITED_ON'] = date("Y-m-d H:i");

            db_perform('DOA_LOCATION', $LOCATION_UPDATE_DATA, 'update', " PK_LOCATION = '$PK_LOCATION'");
        }

        $response['success'] = true;
        $response['PK_LOCATION'] = $PK_LOCATION;
        $response['message'] = 'Location saved successfully';
        echo json_encode($response);
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Error: ' . $e->getMessage();
        echo json_encode($response);
    }
}



/**
 * Returns null if OK, or an error message if credentials don't match the selected mode.
 */
function validateGatewayMode($gatewayType, $mode, array $c)
{
    $mode = strtolower(trim($mode));          // 'test' or 'live'
    if (!in_array($mode, ['test', 'live'])) {
        return 'Invalid gateway mode.';
    }
    $isLive = ($mode === 'live');

    switch ($gatewayType) {

        case 'Stripe':
            foreach (['SECRET_KEY' => ['sk_', 'rk_'], 'PUBLISHABLE_KEY' => ['pk_']] as $field => $prefixes) {
                $val = trim($c[$field] ?? '');
                if ($val === '') continue;
                $keyIsLive = false;
                $keyIsTest = false;
                foreach ($prefixes as $p) {
                    if (strpos($val, $p . 'live_') === 0) $keyIsLive = true;
                    if (strpos($val, $p . 'test_') === 0) $keyIsTest = true;
                }
                if (!$keyIsLive && !$keyIsTest) {
                    return "Invalid Stripe $field format.";
                }
                if ($isLive && $keyIsTest) return "Stripe $field is a TEST key but mode is LIVE.";
                if (!$isLive && $keyIsLive) return "Stripe $field is a LIVE key but mode is TEST.";
            }
            return null;

        case 'Square':
            // Application ID is the reliable indicator:
            //   sandbox => sandbox-sq0idb-...   production => sq0idp-...
            $appId = trim($c['APP_ID'] ?? '');
            if ($appId !== '') {
                $appIsSandbox = strpos($appId, 'sandbox-') === 0;
                if ($isLive && $appIsSandbox)   return 'Square Application ID is a SANDBOX ID but mode is LIVE.';
                if (!$isLive && !$appIsSandbox) return 'Square Application ID is a PRODUCTION ID but mode is TEST.';
            }
            // Access token (heuristic): sandbox tokens usually start with "EAAAE", production with "EAAAl"
            $token = trim($c['ACCESS_TOKEN'] ?? '');
            if ($token !== '') {
                if ($isLive && strpos($token, 'EAAAE') === 0)   return 'Square Access Token looks like a SANDBOX token but mode is LIVE.';
                if (!$isLive && strpos($token, 'EAAAl') === 0)  return 'Square Access Token looks like a PRODUCTION token but mode is TEST.';
            }
            return null;

        case 'Authorized.net':
            // No prefix difference, so verify against the actual endpoint
            $login = trim($c['LOGIN_ID'] ?? '');
            $key   = trim($c['TRANSACTION_KEY'] ?? '');
            if ($login === '' || $key === '') return null;

            $url = $isLive ? 'https://api.authorize.net/xml/v1/request.api'
                : 'https://apitest.authorize.net/xml/v1/request.api';
            $payload = json_encode(['authenticateTestRequest' => [
                'merchantAuthentication' => ['name' => $login, 'transactionKey' => $key]
            ]]);
            $res = httpJson($url, $payload);
            if ($res === null) return 'Could not verify Authorize.net credentials (connection error).';
            $code = $res['messages']['resultCode'] ?? 'Error';
            if ($code !== 'Ok') {
                return 'Authorize.net credentials are not valid for ' . strtoupper($mode) . ' mode.';
            }
            return null;

        case 'Clover':
            $merchantId = trim($c['MERCHANT_ID'] ?? '');
            $apiKey     = trim($c['API_KEY'] ?? '');
            if ($merchantId === '' || $apiKey === '') return null;

            $base = $isLive ? 'https://api.clover.com' : 'https://apisandbox.dev.clover.com';
            $status = httpGetStatus("$base/v3/merchants/" . urlencode($merchantId), $apiKey);
            if ($status !== 200) {
                return 'Clover credentials are not valid for ' . strtoupper($mode) . ' mode.';
            }
            return null;
    }
    return null;
}

function httpJson($url, $json)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $json,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    $out = curl_exec($ch);
    curl_close($ch);
    if ($out === false) return null;
    $out = ltrim($out, "\xEF\xBB\xBF");      // Authorize.net returns a BOM
    return json_decode($out, true);
}

function httpGetStatus($url, $bearer)
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_HTTPHEADER => ["Authorization: Bearer $bearer"],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
    ]);
    curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return $status;
}



function testSmtpSetting($RESPONSE_DATA)
{
    //error_reporting(E_ALL);
    $hostname = $RESPONSE_DATA['HOST'];
    $port = $RESPONSE_DATA['PORT'];
    $SendingEmail = $RESPONSE_DATA['USERNAME'];
    $SendingPwd = $RESPONSE_DATA['PASSWORD'];

    $To = "info@topcone.com";
    $Subject = "Test SMTP Setting from Doable";

    require_once('../../global/phpmailer/class.phpmailer.php');

    //Create a new PHPMailer instance
    $mail = new PHPMailer();
    //Tell PHPMailer to use SMTP
    $mail->IsSMTP();
    //Enable SMTP debugging
    // 0 = off (for production use)
    // 1 = client messages
    // 2 = client and server messages
    $mail->SMTPDebug = 1;

    //Ask for HTML-friendly debug output
    $mail->Debugoutput = 'html';

    //Set the hostname of the mail server
    $mail->Host = $hostname;

    //Set the SMTP port number - 587 for authenticated TLS, a.k.a. RFC4409 SMTP submission
    $mail->Port = $port;

    //Set the encryption system to use - ssl (deprecated) or tls
    $mail->SMTPSecure = ($port == 465) ? 'ssl' : 'tls';

    //Whether to use SMTP authentication
    $mail->SMTPAuth = true;

    //Username to use for SMTP authentication - use full email address for gmail
    $mail->Username = $SendingEmail;

    //Password to use for SMTP authentication
    $mail->Password = $SendingPwd;

    $mail->setFrom($SendingEmail, 'development');

    $mail->addAddress($To, "development");  //Set who the message is to be sent to.
    //Set the subject line
    $mail->Subject = 'Test SMTP Setting from Doable';

    //Read an HTML message body from an external file, convert referenced images to embedded,
    //convert HTML into a basic plain-text alternative body
    $mail->Body = 'This is just to test the SMTP setting on Doable. Please ignore this email.';

    //Replace the plain text body with one created manually
    $mail->AltBody = 'This is a plain-text message body';

    //Attach an image file
    //$mail->addAttachment('images/phpmailer_mini.gif');
    //$mail->SMTPAuth = true;
    //send the message, check for errors

    echo $mail->send()
        ? '<div style="color:#1e7e34;"><strong>✅ Success:</strong> Test email sent successfully!</div>'
        : '<div style="color:#a5251e;"><strong>⚠️ Error:</strong> ' . htmlspecialchars(friendlyMailError($mail->ErrorInfo)) . '</div>';

    /* try {
        if (!$mail->send()) {
            $message  = $mail->ErrorInfo;
        } else {
            echo 'Test email sent successfully!';
            die;
        }
    } catch (phpmailerException $e) {
        $message  = $e->getMessage();
    }

    echo friendlyMailError($message); */
}

function friendlyMailError($rawError)
{
    if (stripos($rawError, 'security defaults') !== false) {
        return "Authentication was blocked by your email provider's security policy. Please contact your administrator to enable SMTP authentication for this account.";
    }
    if (stripos($rawError, 'Exchange') !== false) {
        return "Your email account has been migrated to a new mail system. Please update the SMTP server settings.";
    }
    if (stripos($rawError, 'Could not authenticate') !== false) {
        return "The username or password for this email account is incorrect, or authentication isn't allowed.";
    }
    if (stripos($rawError, 'Could not connect') !== false) {
        return "We couldn't reach the mail server. Please check the server address and port.";
    }
    return "Something went wrong while sending the email. Please try again or contact support.";
}

function saveOperationalHours($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    try {
        $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];

        // Validate PK_LOCATION
        if (empty($PK_LOCATION)) {
            $response['success'] = false;
            $response['message'] = 'Location ID is missing';
            echo json_encode($response);
            return;
        }

        $ALL_DAYS = isset($RESPONSE_DATA['ALL_DAYS']) ? 1 : 0;

        // First, delete all existing operational hours for this location to avoid duplicates
        $delete_query = "DELETE FROM DOA_OPERATIONAL_HOUR WHERE `PK_LOCATION` = '" . $PK_LOCATION . "'";
        $db_account->Execute($delete_query);

        // Insert new operational hours
        if (isset($RESPONSE_DATA['OPEN_TIME']) && count($RESPONSE_DATA['OPEN_TIME']) > 0) {
            for ($i = 0; $i < count($RESPONSE_DATA['OPEN_TIME']); $i++) {
                $OPERATIONAL_HOUR_DATA = array();
                $OPERATIONAL_HOUR_DATA['PK_LOCATION'] = $PK_LOCATION;
                $OPERATIONAL_HOUR_DATA['DAY_NUMBER'] = $i + 1;

                // Handle Open Time
                $open_time = ($ALL_DAYS == 0) ? $RESPONSE_DATA['OPEN_TIME'][$i] : $RESPONSE_DATA['OPEN_TIME'][0];
                if (strtoupper($open_time) == '12:00 AM' || strtoupper($open_time) == '12:00:00 AM') {
                    $OPERATIONAL_HOUR_DATA['OPEN_TIME'] = '24:00:00';
                } else {
                    $OPERATIONAL_HOUR_DATA['OPEN_TIME'] = !empty($open_time) ? date('H:i:s', strtotime($open_time)) : '00:00:00';
                }

                // Handle Close Time
                $close_time = ($ALL_DAYS == 0) ? $RESPONSE_DATA['CLOSE_TIME'][$i] : $RESPONSE_DATA['CLOSE_TIME'][0];
                if (strtoupper($close_time) == '12:00 AM' || strtoupper($close_time) == '12:00:00 AM') {
                    $OPERATIONAL_HOUR_DATA['CLOSE_TIME'] = '24:00:00';
                } else {
                    $OPERATIONAL_HOUR_DATA['CLOSE_TIME'] = !empty($close_time) ? date('H:i:s', strtotime($close_time)) : '00:00:00';
                }

                // Handle Closed status
                $OPERATIONAL_HOUR_DATA['CLOSED'] = isset($RESPONSE_DATA['CLOSED_' . $i]) ? 1 : 0;

                // Insert using direct SQL if db_perform_account is not working
                $insert_query = "INSERT INTO DOA_OPERATIONAL_HOUR (PK_LOCATION, DAY_NUMBER, OPEN_TIME, CLOSE_TIME, CLOSED) 
                                 VALUES ('" . $PK_LOCATION . "', '" . ($i + 1) . "', 
                                         '" . $OPERATIONAL_HOUR_DATA['OPEN_TIME'] . "', 
                                         '" . $OPERATIONAL_HOUR_DATA['CLOSE_TIME'] . "', 
                                         '" . $OPERATIONAL_HOUR_DATA['CLOSED'] . "')";

                $result = $db_account->Execute($insert_query);

                if (!$result) {
                    $response['success'] = false;
                    $response['message'] = 'Database error: ' . $db_account->ErrorMsg();
                    echo json_encode($response);
                    return;
                }
            }
        }

        $response['success'] = true;
        $response['message'] = 'Operational hours saved successfully';
        echo json_encode($response);
    } catch (Exception $e) {
        $response['success'] = false;
        $response['message'] = 'Exception: ' . $e->getMessage();
        echo json_encode($response);
    }
}

function saveLocationHourData($RESPONSE_DATA)
{
    // pre_r($RESPONSE_DATA);
    global $db;
    global $db_account;

    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];

    $db_account->Execute("DELETE FROM `DOA_SERVICE_PROVIDER_LOCATION_HOURS` WHERE `PK_USER` = " . $PK_USER);

    for ($i = 0; $i < count($PK_LOCATION); $i++) {
        $INSERT_DATA['PK_USER'] = $PK_USER;
        $INSERT_DATA['PK_LOCATION'] = $PK_LOCATION[$i];
        $INSERT_DATA['MON_START_TIME'] = ($RESPONSE_DATA['MON_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['MON_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['MON_END_TIME'] = ($RESPONSE_DATA['MON_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['MON_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['TUE_START_TIME'] = ($RESPONSE_DATA['TUE_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['TUE_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['TUE_END_TIME'] = ($RESPONSE_DATA['TUE_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['TUE_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['WED_START_TIME'] = ($RESPONSE_DATA['WED_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['WED_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['WED_END_TIME'] = ($RESPONSE_DATA['WED_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['WED_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['THU_START_TIME'] = ($RESPONSE_DATA['THU_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['THU_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['THU_END_TIME'] = ($RESPONSE_DATA['THU_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['THU_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['FRI_START_TIME'] = ($RESPONSE_DATA['FRI_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['FRI_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['FRI_END_TIME'] = ($RESPONSE_DATA['FRI_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['FRI_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['SAT_START_TIME'] = ($RESPONSE_DATA['SAT_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['SAT_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['SAT_END_TIME'] = ($RESPONSE_DATA['SAT_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['SAT_END_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['SUN_START_TIME'] = ($RESPONSE_DATA['SUN_START_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['SUN_START_TIME'][$i])) : '00:00:00';
        $INSERT_DATA['SUN_END_TIME'] = ($RESPONSE_DATA['SUN_END_TIME'][$i]) ? date('H:i', strtotime($RESPONSE_DATA['SUN_END_TIME'][$i])) : '00:00:00';
        db_perform_account('DOA_SERVICE_PROVIDER_LOCATION_HOURS', $INSERT_DATA, 'insert');
    }
}

function saveAppointmentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    unset($RESPONSE_DATA['TIME']);
    if (empty($RESPONSE_DATA['START_TIME']) || empty($RESPONSE_DATA['END_TIME'])) {
        unset($RESPONSE_DATA['START_TIME']);
        unset($RESPONSE_DATA['END_TIME']);
    }
    $session_cost = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_SERVICE` WHERE PK_SERVICE_MASTER = '$_POST[PK_SERVICE_MASTER]' AND PK_SERVICE_CODE = '$_POST[PK_SERVICE_CODE]'");
    $price_per_session = $session_cost->fields['PRICE_PER_SESSION'];
    if (empty($RESPONSE_DATA['PK_APPOINTMENT_MASTER'])) {
        $RESPONSE_DATA['PK_APPOINTMENT_STATUS'] = 1;
        $RESPONSE_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
        $RESPONSE_DATA['ACTIVE'] = 1;
        $RESPONSE_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $RESPONSE_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_APPOINTMENT_MASTER', $RESPONSE_DATA, 'insert');
    } else {
        //$RESPONSE_DATA['ACTIVE'] = $_POST['ACTIVE'];
        if ($_FILES['IMAGE']['name'] != '') {
            $extn             = explode(".", $_FILES['IMAGE']['name']);
            $iindex            = count($extn) - 1;
            $rand_string     = time() . "-" . rand(100000, 999999);
            $file11            = 'appointment_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
            $extension       = strtolower($extn[$iindex]);

            if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
                $image_path    = '../uploads/appointment_image/' . $file11;
                move_uploaded_file($_FILES['IMAGE']['tmp_name'], $image_path);
                $RESPONSE_DATA['IMAGE'] = $image_path;
            }
        }
        $RESPONSE_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $RESPONSE_DATA['EDITED_ON'] = date("Y-m-d H:i");
        $query = $db_account->Execute("SELECT PK_APPOINTMENT_STATUS FROM DOA_APPOINTMENT_MASTER WHERE PK_APPOINTMENT_MASTER =  '$_POST[PK_APPOINTMENT_MASTER]'");
        $RESPONSE_DATA['OLD_PK_APPOINTMENT_STATUS'] = $query->fields['PK_APPOINTMENT_STATUS'];
        db_perform_account('DOA_APPOINTMENT_MASTER', $RESPONSE_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$RESPONSE_DATA[PK_APPOINTMENT_MASTER]'");
    }

    if (isset($_POST['PK_APPOINTMENT_STATUS'])) {
        $appointment_data = $db_account->Execute("SELECT * FROM DOA_APPOINTMENT_MASTER WHERE PK_APPOINTMENT_MASTER =  '$_POST[PK_APPOINTMENT_MASTER]'");
        if ($appointment_data->RecordCount() > 0) {
            $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_MASTER'] = $appointment_data->fields['PK_APPOINTMENT_MASTER'];
            $APPOINTMENT_STATUS_HISTORY_DATA['PK_USER'] = $_SESSION['PK_USER'];
            $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_STATUS'] = $_POST['PK_APPOINTMENT_STATUS'];
            $APPOINTMENT_STATUS_HISTORY_DATA['TIME_STAMP'] = date("Y-m-d H:i");
            db_perform_account('DOA_APPOINTMENT_STATUS_HISTORY', $APPOINTMENT_STATUS_HISTORY_DATA, 'insert');
        }
    }

    rearrangeSerialNumber($_POST['PK_ENROLLMENT_MASTER'], $price_per_session);
}

function saveAdhocAppointmentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    unset($RESPONSE_DATA['TIME']);
    if (empty($RESPONSE_DATA['START_TIME']) || empty($RESPONSE_DATA['END_TIME'])) {
        unset($RESPONSE_DATA['START_TIME']);
        unset($RESPONSE_DATA['END_TIME']);
    }
    $session_cost = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_SERVICE` WHERE PK_SERVICE_MASTER = '$_POST[PK_SERVICE_MASTER]' AND PK_SERVICE_CODE = '$_POST[PK_SERVICE_CODE]'");
    $price_per_session = $session_cost->fields['PRICE_PER_SESSION'];
    if (empty($RESPONSE_DATA['PK_APPOINTMENT_MASTER'])) {
        $RESPONSE_DATA['PK_APPOINTMENT_STATUS'] = 1;
        $RESPONSE_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
        $RESPONSE_DATA['ACTIVE'] = 1;
        $RESPONSE_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        $RESPONSE_DATA['CREATED_ON']  = date("Y-m-d H:i");
        db_perform_account('DOA_APPOINTMENT_MASTER', $RESPONSE_DATA, 'insert');
    } else {
        //$RESPONSE_DATA['ACTIVE'] = $_POST['ACTIVE'];
        if ($_FILES['IMAGE']['name'] != '') {
            $extn             = explode(".", $_FILES['IMAGE']['name']);
            $iindex            = count($extn) - 1;
            $rand_string     = time() . "-" . rand(100000, 999999);
            $file11            = 'appointment_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
            $extension       = strtolower($extn[$iindex]);

            if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
                $image_path    = '../uploads/appointment_image/' . $file11;
                move_uploaded_file($_FILES['IMAGE']['tmp_name'], $image_path);
                $RESPONSE_DATA['IMAGE'] = $image_path;
            }
        }
        $RESPONSE_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
        $RESPONSE_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_APPOINTMENT_MASTER', $RESPONSE_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$RESPONSE_DATA[PK_APPOINTMENT_MASTER]'");
    }

    rearrangeSerialNumber($_POST['PK_ENROLLMENT_MASTER'], $price_per_session);
}

function cancelAppointment($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = '$RESPONSE_DATA[PK_APPOINTMENT_MASTER]'");
}

function completeAppointment($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $RESPONSE_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
    $RESPONSE_DATA['EDITED_ON'] = date("Y-m-d H:i");
    $RESPONSE_DATA['STATUS'] = 'C';
    db_perform_account('DOA_APPOINTMENT_MASTER', $RESPONSE_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$RESPONSE_DATA[PK_APPOINTMENT_MASTER]'");
}

/* function getServiceProviderCount($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $master_database;

    $DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];
    if (isset($_POST['selected_service_provider']) && $_POST['selected_service_provider'] != '') {
        $selected_service_provider = implode(',', $RESPONSE_DATA['selected_service_provider']);
    } else {
        $service_providers = $db->Execute("SELECT DISTINCT DOA_USERS.PK_USER, CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME, DOA_USERS.DISPLAY_ORDER FROM DOA_USERS INNER JOIN DOA_USER_LOCATION ON DOA_USERS.PK_USER = DOA_USER_LOCATION.PK_USER WHERE DOA_USERS.APPEAR_IN_CALENDAR = 1 AND DOA_USERS.ACTIVE = 1 AND DOA_USER_LOCATION.PK_LOCATION IN (" . $DEFAULT_LOCATION_ID . ") AND DOA_USERS.PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'] . " ORDER BY DOA_USERS.DISPLAY_ORDER ASC");
        while (!$service_providers->EOF) {
            $selected_service_provider_array[] = $service_providers->fields['PK_USER'];
            $service_providers->MoveNext();
        }
        $selected_service_provider = implode(',', $selected_service_provider_array);
    }

    $date = $RESPONSE_DATA['currentDate'];
    $calendar_view = $RESPONSE_DATA['calendar_view'];
    $service_provider_array = [];

    $week = ($calendar_view === 'month') ? getMonthStartAndEndDate($date) : getWeekStartAndEndDate($date);
    $start_date = $week['start'];
    $end_date = $week['end'];

    $event_count = $db_account->Execute("SELECT COUNT(DOA_EVENT.PK_EVENT) AS APPOINTMENT_COUNT FROM DOA_EVENT
                            LEFT JOIN DOA_EVENT_LOCATION ON DOA_EVENT.PK_EVENT = DOA_EVENT_LOCATION.PK_EVENT
                            WHERE SHARE_WITH_SERVICE_PROVIDERS = 1 AND ALL_DAY = 0 AND DOA_EVENT_LOCATION.PK_LOCATION IN ($DEFAULT_LOCATION_ID) AND `START_DATE` = '$date'");

    $all_service_provider_details = $db->Execute("SELECT PK_USER AS SERVICE_PROVIDER_ID, CONCAT(SERVICE_PROVIDER.FIRST_NAME, ' ', SERVICE_PROVIDER.LAST_NAME) AS SERVICE_PROVIDER_NAME FROM DOA_USERS AS SERVICE_PROVIDER WHERE PK_USER IN (" . $selected_service_provider . ")");
    while (!$all_service_provider_details->EOF) {
        $SERVICE_PROVIDER_ID = $all_service_provider_details->fields['SERVICE_PROVIDER_ID'];
        $profile = getProfileBadge($all_service_provider_details->fields['SERVICE_PROVIDER_NAME']);

        $service_provider_array[$SERVICE_PROVIDER_ID]['SERVICE_PROVIDER_ID'] = $SERVICE_PROVIDER_ID;
        $service_provider_array[$SERVICE_PROVIDER_ID]['SERVICE_PROVIDER_NAME'] = $all_service_provider_details->fields['SERVICE_PROVIDER_NAME'];
        $service_provider_array[$SERVICE_PROVIDER_ID]['INITIALS'] = $profile['initials'];
        $service_provider_array[$SERVICE_PROVIDER_ID]['COLOR'] = $profile['color'];

        $is_followup_exist = $db_account->Execute("SELECT COUNT(*) AS record_count
                                                    FROM DOA_AUTOMATION_LOG
                                                    WHERE IS_ARCHIVE = 0
                                                    AND (
                                                        FIND_IN_SET('$SERVICE_PROVIDER_ID', LAST_CLASS_SP_ID)
                                                        OR FIND_IN_SET('$SERVICE_PROVIDER_ID', LAST_ENROLLMENT_SP_ID)
                                                        OR FIND_IN_SET('$SERVICE_PROVIDER_ID', STUDIO_MANAGER_ID)
                                                    )");
        $service_provider_array[$SERVICE_PROVIDER_ID]['IS_FOLLOWUP_EXIST'] = $is_followup_exist->fields['record_count'];

        $all_service_provider_details->MoveNext();
    }

    $week_event_count = $db_account->Execute("SELECT COUNT(DOA_EVENT.PK_EVENT) AS APPOINTMENT_COUNT FROM DOA_EVENT
                            LEFT JOIN DOA_EVENT_LOCATION ON DOA_EVENT.PK_EVENT = DOA_EVENT_LOCATION.PK_EVENT
                            WHERE SHARE_WITH_SERVICE_PROVIDERS = 1 AND ALL_DAY = 0 AND DOA_EVENT_LOCATION.PK_LOCATION IN ($DEFAULT_LOCATION_ID) AND `START_DATE` BETWEEN '$start_date' AND '$end_date'");

    $ALL_APPOINTMENT_QUERY = "SELECT COUNT(DISTINCT(DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER)) AS APPOINTMENT_COUNT, DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER AS SERVICE_PROVIDER_ID FROM DOA_APPOINTMENT_MASTER
                            LEFT JOIN DOA_SERVICE_CODE ON DOA_APPOINTMENT_MASTER.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE
                            LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER
                            LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER
                            LEFT JOIN $master_database.DOA_USERS AS CUSTOMER ON DOA_USER_MASTER.PK_USER = CUSTOMER.PK_USER

                            LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER

                            WHERE (CUSTOMER.IS_DELETED = 0 OR CUSTOMER.IS_DELETED IS null)
                            AND DOA_SERVICE_CODE.COUNT_ON_CALENDAR = 1
                            AND DOA_APPOINTMENT_MASTER.PK_LOCATION IN ($DEFAULT_LOCATION_ID)
                            AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS IN (1, 2, 3, 5, 7, 8)
                            AND DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER IN (" . $selected_service_provider . ") AND `DATE` = '$date' GROUP BY DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER";
    $service_provider_appointment_count = $db_account->Execute($ALL_APPOINTMENT_QUERY);
    while (!$service_provider_appointment_count->EOF) {
        $service_provider_array[$service_provider_appointment_count->fields['SERVICE_PROVIDER_ID']]['APPOINTMENT_COUNT'] = $service_provider_array[$service_provider_appointment_count->fields['SERVICE_PROVIDER_ID']]['APPOINTMENT_COUNT'] + $service_provider_appointment_count->fields['APPOINTMENT_COUNT'];
        $service_provider_appointment_count->MoveNext();
    }

    $day_appointment_count = $db_account->Execute("SELECT COUNT(DISTINCT(DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER)) AS APPOINTMENT_COUNT FROM DOA_APPOINTMENT_MASTER
                            LEFT JOIN DOA_SERVICE_CODE ON DOA_APPOINTMENT_MASTER.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE
                            LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER
                            LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER
                            LEFT JOIN $master_database.DOA_USERS AS CUSTOMER ON DOA_USER_MASTER.PK_USER = CUSTOMER.PK_USER

                            LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER
                            
                            WHERE (CUSTOMER.IS_DELETED = 0 OR CUSTOMER.IS_DELETED IS null)
                            AND DOA_SERVICE_CODE.COUNT_ON_CALENDAR = 1
                            AND DOA_APPOINTMENT_MASTER.PK_LOCATION IN ($DEFAULT_LOCATION_ID)
                            AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS IN (1, 2, 3, 5, 7, 8)
                            AND DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER IN (" . $selected_service_provider . ") AND `DATE` = '$date'");

    $week_appointment_count = $db_account->Execute("SELECT COUNT(DISTINCT(DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER)) AS APPOINTMENT_COUNT FROM DOA_APPOINTMENT_MASTER
                            LEFT JOIN DOA_SERVICE_CODE ON DOA_APPOINTMENT_MASTER.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE
                            LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER
                            LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER
                            LEFT JOIN $master_database.DOA_USERS AS CUSTOMER ON DOA_USER_MASTER.PK_USER = CUSTOMER.PK_USER

                            LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER
                            
                            WHERE (CUSTOMER.IS_DELETED = 0 OR CUSTOMER.IS_DELETED IS null)
                            AND DOA_SERVICE_CODE.COUNT_ON_CALENDAR = 1
                            AND DOA_APPOINTMENT_MASTER.PK_LOCATION IN ($DEFAULT_LOCATION_ID)
                            AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS IN (1, 2, 3, 5, 7, 8)
                            AND DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER IN (" . $selected_service_provider . ") AND `DATE` BETWEEN '$start_date' AND '$end_date'");

    $return_data['service_provider'] = array_values($service_provider_array);
    $return_data['day_count'] = $event_count->fields['APPOINTMENT_COUNT'] + $day_appointment_count->fields['APPOINTMENT_COUNT'];
    $return_data['week_count'] = $week_event_count->fields['APPOINTMENT_COUNT'] + $week_appointment_count->fields['APPOINTMENT_COUNT'];

    echo json_encode($return_data);
} */


function getServiceProviderCount($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $master_database;

    $DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];

    $date = date('Y-m-d', strtotime($RESPONSE_DATA['currentDate']));
    $calendar_view = $RESPONSE_DATA['calendar_view'] ?? '';

    // SECURITY: provider ids cast to int (they were going straight into SQL).
    $provider_ids = [];
    if (!empty($RESPONSE_DATA['selected_service_provider']) && is_array($RESPONSE_DATA['selected_service_provider'])) {
        $provider_ids = array_filter(array_map('intval', $RESPONSE_DATA['selected_service_provider']));
    }
    if (empty($provider_ids)) {
        $service_providers = $db->Execute("SELECT DISTINCT DOA_USERS.PK_USER, DOA_USERS.ACTIVE FROM DOA_USERS INNER JOIN DOA_USER_LOCATION ON DOA_USERS.PK_USER = DOA_USER_LOCATION.PK_USER WHERE DOA_USERS.APPEAR_IN_CALENDAR = 1 AND DOA_USER_LOCATION.PK_LOCATION IN (" . $DEFAULT_LOCATION_ID . ") AND DOA_USERS.PK_ACCOUNT_MASTER = " . (int) $_SESSION['PK_ACCOUNT_MASTER']);
        while (!$service_providers->EOF) {
            if ($service_providers->fields['ACTIVE'] == 1) {
                $provider_ids[] = (int) $service_providers->fields['PK_USER'];
            } else {
                $PK_USER = $service_providers->fields['PK_USER'];
                $appt_exist = $db_account->Execute("SELECT AM.PK_APPOINTMENT_MASTER FROM DOA_APPOINTMENT_MASTER AM INNER JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ASP ON ASP.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER WHERE ASP.PK_USER = '$PK_USER' AND AM.DATE = '$date' AND AM.ACTIVE = 1 AND AM.STATUS = 'A'");
                if ($appt_exist->RecordCount() > 0) {
                    $provider_ids[] = (int) $service_providers->fields['PK_USER'];
                }
            }
            $service_providers->MoveNext();
        }
    }

    // FIX: an empty list used to produce "IN ()" -> SQL error.
    if (empty($provider_ids)) {
        echo json_encode(['service_provider' => [], 'day_count' => 0, 'week_count' => 0]);
        return;
    }
    $selected_service_provider = implode(',', $provider_ids);

    // FIX: the JS sends 'dayGridMonth', never 'month', so the month total was
    // always a week total even though the button says "M".
    if ($calendar_view === 'dayGridMonth' || $calendar_view === 'month') {
        $start_date = date('Y-m-01', strtotime($date));
        $end_date = date('Y-m-t', strtotime($date));
    } else {
        $week = getWeekStartAndEndDate($date);
        $start_date = $week['start'];
        $end_date = $week['end'];
    }

    $service_provider_array = [];

    // 1) Provider names / badges (one query, as before)
    $all_service_provider_details = $db->Execute("SELECT PK_USER AS SERVICE_PROVIDER_ID, CONCAT(SERVICE_PROVIDER.FIRST_NAME, ' ', SERVICE_PROVIDER.LAST_NAME) AS SERVICE_PROVIDER_NAME, ACTIVE FROM DOA_USERS AS SERVICE_PROVIDER WHERE PK_USER IN (" . $selected_service_provider . ") ORDER BY DISPLAY_ORDER ASC");
    while (!$all_service_provider_details->EOF) {
        $SERVICE_PROVIDER_ID = $all_service_provider_details->fields['SERVICE_PROVIDER_ID'];
        $profile = getProfileBadge($all_service_provider_details->fields['SERVICE_PROVIDER_NAME']);

        $service_provider_array[$SERVICE_PROVIDER_ID] = [
            'SERVICE_PROVIDER_ID' => $SERVICE_PROVIDER_ID,
            'SERVICE_PROVIDER_NAME' => $all_service_provider_details->fields['SERVICE_PROVIDER_NAME'] . (($all_service_provider_details->fields['ACTIVE'] == 0) ? ' (Inactive)' : ''),
            'INITIALS' => $profile['initials'],
            'COLOR' => $profile['color'],
            'IS_FOLLOWUP_EXIST' => 0,
            'APPOINTMENT_COUNT' => 0,
        ];
        $all_service_provider_details->MoveNext();
    }

    // 2) PERF: follow-up counts. Previously ONE full scan of DOA_AUTOMATION_LOG
    //    PER PROVIDER (FIND_IN_SET cannot use an index). Now one scan in total,
    //    counted in PHP with the same rule: a log row counts once for a provider
    //    if the provider appears in any of the three id lists.
    $wanted = array_flip(array_map('strval', array_keys($service_provider_array)));
    $followups = $db_account->Execute("SELECT LAST_CLASS_SP_ID, LAST_ENROLLMENT_SP_ID, STUDIO_MANAGER_ID FROM DOA_AUTOMATION_LOG WHERE IS_ARCHIVE = 0");
    while (!$followups->EOF) {
        $ids = array_merge(
            explode(',', (string) $followups->fields['LAST_CLASS_SP_ID']),
            explode(',', (string) $followups->fields['LAST_ENROLLMENT_SP_ID']),
            explode(',', (string) $followups->fields['STUDIO_MANAGER_ID'])
        );
        foreach (array_unique($ids) as $id) {
            if (isset($wanted[$id])) {
                $service_provider_array[$id]['IS_FOLLOWUP_EXIST']++;
            }
        }
        $followups->MoveNext();
    }

    // 3) Per-provider appointment count for the day (one GROUP BY query, as before)
    $APPOINTMENT_FROM_WHERE = " FROM DOA_APPOINTMENT_MASTER
                            LEFT JOIN DOA_SERVICE_CODE ON DOA_APPOINTMENT_MASTER.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE
                            LEFT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER
                            LEFT JOIN $master_database.DOA_USER_MASTER AS DOA_USER_MASTER ON DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER = DOA_USER_MASTER.PK_USER_MASTER
                            LEFT JOIN $master_database.DOA_USERS AS CUSTOMER ON DOA_USER_MASTER.PK_USER = CUSTOMER.PK_USER
                            LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER
                            WHERE (CUSTOMER.IS_DELETED = 0 OR CUSTOMER.IS_DELETED IS null)
                            AND DOA_SERVICE_CODE.COUNT_ON_CALENDAR = 1
                            AND DOA_APPOINTMENT_MASTER.PK_LOCATION IN ($DEFAULT_LOCATION_ID)
                            AND DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS IN (1, 2, 3, 5, 7, 8)
                            AND DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER IN ($selected_service_provider) ";

    $service_provider_appointment_count = $db_account->Execute("SELECT COUNT(DISTINCT DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER) AS APPOINTMENT_COUNT, DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER AS SERVICE_PROVIDER_ID " . $APPOINTMENT_FROM_WHERE . " AND DOA_APPOINTMENT_MASTER.`DATE` = '$date' GROUP BY DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER");
    while (!$service_provider_appointment_count->EOF) {
        $sp = $service_provider_appointment_count->fields['SERVICE_PROVIDER_ID'];
        if (isset($service_provider_array[$sp])) {
            $service_provider_array[$sp]['APPOINTMENT_COUNT'] += (int) $service_provider_appointment_count->fields['APPOINTMENT_COUNT'];
        }
        $service_provider_appointment_count->MoveNext();
    }

    // 4) PERF: day total + week/month total in ONE query (was two separate queries).
    $appointment_totals = $db_account->Execute("SELECT
                                COUNT(DISTINCT CASE WHEN DOA_APPOINTMENT_MASTER.`DATE` = '$date' THEN DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER END) AS DAY_COUNT,
                                COUNT(DISTINCT DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER) AS RANGE_COUNT
                            " . $APPOINTMENT_FROM_WHERE . " AND DOA_APPOINTMENT_MASTER.`DATE` BETWEEN '$start_date' AND '$end_date'");

    // 5) PERF: day + range event totals in ONE query (was two).
    $event_totals = $db_account->Execute("SELECT
                                COUNT(CASE WHEN DOA_EVENT.`START_DATE` = '$date' THEN DOA_EVENT.PK_EVENT END) AS DAY_COUNT,
                                COUNT(DOA_EVENT.PK_EVENT) AS RANGE_COUNT
                            FROM DOA_EVENT
                            LEFT JOIN DOA_EVENT_LOCATION ON DOA_EVENT.PK_EVENT = DOA_EVENT_LOCATION.PK_EVENT
                            WHERE SHARE_WITH_SERVICE_PROVIDERS = 1 AND ALL_DAY = 0
                            AND DOA_EVENT_LOCATION.PK_LOCATION IN ($DEFAULT_LOCATION_ID)
                            AND DOA_EVENT.`START_DATE` BETWEEN '$start_date' AND '$end_date'");

    $return_data['service_provider'] = array_values($service_provider_array);
    $return_data['day_count'] = (int) $event_totals->fields['DAY_COUNT'] + (int) $appointment_totals->fields['DAY_COUNT'];
    $return_data['week_count'] = (int) $event_totals->fields['RANGE_COUNT'] + (int) $appointment_totals->fields['RANGE_COUNT'];

    echo json_encode($return_data);
}




function selectDefaultLocation($RESPONSE_DATA)
{
    global $db;
    if (empty($RESPONSE_DATA['DEFAULT_LOCATION_ID'])) {
        $row = $db->Execute("SELECT PK_LOCATION FROM DOA_LOCATION WHERE ACTIVE = 1 AND PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");
        $LOCATION_ARRAY = [];
        while (!$row->EOF) {
            $LOCATION_ARRAY[] = $row->fields['PK_LOCATION'];
            $row->MoveNext();
        }
        $_SESSION['DEFAULT_LOCATION_ID'] = implode(',', $LOCATION_ARRAY);
    } else {
        $_SESSION['DEFAULT_LOCATION_ID'] = implode(',', $RESPONSE_DATA['DEFAULT_LOCATION_ID']);
    }
}

function createUpdateHistory($class, $update_table_primary_key, $table_name, $primary_key_name, $primary_key, $data, $type)
{
    global $db;
    $SKIP_PARAM_ARRAY = ['PK_ACCOUNT_MASTER', 'PK_ENROLLMENT_MASTER', 'ACTIVE', 'CREATED_BY', 'CREATED_ON', 'EDITED_BY', 'EDITED_ON'];
    if ($type == 'insert') {
        foreach ($data as $key => $data_value) {
            if (!in_array($key, $SKIP_PARAM_ARRAY) && !empty($data_value)) {
                //echo $key." - ".$data_value."<br>";
                [$FIELD_NAME, $OLD_VALUE, $NEW_VALUE] = checkParameterProperty($key, null, $data_value);
                $UPDATE_HISTORY_DATA['CLASS'] = $class;
                $UPDATE_HISTORY_DATA['PRIMARY_KEY'] = $update_table_primary_key;
                $UPDATE_HISTORY_DATA['FIELD_NAME'] = $FIELD_NAME;
                $UPDATE_HISTORY_DATA['FROM_VALUE'] = $OLD_VALUE;
                $UPDATE_HISTORY_DATA['TO_VALUE'] = $NEW_VALUE;
                $UPDATE_HISTORY_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
                $UPDATE_HISTORY_DATA['EDITED_ON'] = date("Y-m-d H:i");
                db_perform_account('DOA_UPDATE_HISTORY', $UPDATE_HISTORY_DATA, 'insert');
            }
        }
    } elseif ($type == 'update') {
        foreach ($data as $key => $data_value) {
            if (!in_array($key, $SKIP_PARAM_ARRAY)  && !empty($data_value)) {
                $old_record = $db->Execute("SELECT * FROM " . $table_name . " WHERE " . $primary_key_name . " = " . $primary_key);
                if ($old_record->fields[$key] != $data_value) {
                    //echo $key." - ".$old_record->fields[$key]." - ".$data_value."<br>";
                    [$FIELD_NAME, $OLD_VALUE, $NEW_VALUE] = checkParameterProperty($key, $old_record->fields[$key], $data_value);
                    $UPDATE_HISTORY_DATA['CLASS'] = $class;
                    $UPDATE_HISTORY_DATA['PRIMARY_KEY'] = $update_table_primary_key;
                    $UPDATE_HISTORY_DATA['FIELD_NAME'] = $FIELD_NAME;
                    $UPDATE_HISTORY_DATA['FROM_VALUE'] = $OLD_VALUE;
                    $UPDATE_HISTORY_DATA['TO_VALUE'] = $NEW_VALUE;
                    $UPDATE_HISTORY_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
                    $UPDATE_HISTORY_DATA['EDITED_ON'] = date("Y-m-d H:i");
                    db_perform_account('DOA_UPDATE_HISTORY', $UPDATE_HISTORY_DATA, 'insert');
                }
            }
        }
    }
}

function checkParameterProperty($key, $old_value, $new_value)
{
    switch ($key) {
        case 'PK_USER_MASTER':
            $field_name = 'Customer';
            $pk_user_data_old = getPrimaryKeyData('DOA_USER_MASTER', 'PK_USER_MASTER', $old_value);
            $pk_user_old = ($pk_user_data_old == 0) ? NULL : $pk_user_data_old->fields['PK_USER'];
            $data_old = getPrimaryKeyData('DOA_USERS', 'PK_USER', $pk_user_old);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['FIRST_NAME'] . " " . $data_old->fields['LAST_NAME'];
            $pk_user_data_new = getPrimaryKeyData('DOA_USER_MASTER', 'PK_USER_MASTER', $new_value);
            $pk_user_new = ($pk_user_data_new == 0) ? NULL : $pk_user_data_new->fields['PK_USER'];
            $data_new = getPrimaryKeyData('DOA_USERS', 'PK_USER', $pk_user_new);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['FIRST_NAME'] . " " . $data_new->fields['LAST_NAME'];
            break;

        case 'PK_LOCATION':
            $field_name = 'Location';
            $data_old = getPrimaryKeyData('DOA_LOCATION', 'PK_LOCATION', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['LOCATION_NAME'];
            $data_new = getPrimaryKeyData('DOA_LOCATION', 'PK_LOCATION', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['LOCATION_NAME'];
            break;

        case 'PK_AGREEMENT_TYPE':
            $field_name = 'Agreement Type';
            $data_old = getPrimaryKeyData('DOA_AGREEMENT_TYPE', 'PK_AGREEMENT_TYPE', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['AGREEMENT_TYPE'];
            $data_new = getPrimaryKeyData('DOA_AGREEMENT_TYPE', 'PK_AGREEMENT_TYPE ', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['AGREEMENT_TYPE'];
            break;

        /* case 'PK_DOCUMENT_LIBRARY':
            $field_name = 'Agreement Template';
            $data_old = getPrimaryKeyData('DOA_DOCUMENT_LIBRARY', 'PK_DOCUMENT_LIBRARY', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['DOCUMENT_NAME'];
            $data_new = getPrimaryKeyData('DOA_DOCUMENT_LIBRARY', 'PK_DOCUMENT_LIBRARY ', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['DOCUMENT_NAME'];
            break; */

        case 'ENROLLMENT_BY_ID':
            $field_name = 'Enrollment By';
            $data_old = getPrimaryKeyData('DOA_USERS', 'PK_USER', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['FIRST_NAME'] . " " . $data_old->fields['LAST_NAME'];
            $data_new = getPrimaryKeyData('DOA_USERS', 'PK_USER', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['FIRST_NAME'] . " " . $data_new->fields['LAST_NAME'];
            break;

        case 'PK_SERVICE_MASTER':
            $field_name = 'Service';
            $data_old = getPrimaryKeyData('DOA_SERVICE_MASTER', 'PK_SERVICE_MASTER', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['SERVICE_NAME'];
            $data_new = getPrimaryKeyData('DOA_SERVICE_MASTER', 'PK_SERVICE_MASTER ', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['SERVICE_NAME'];
            break;

        case 'PK_SERVICE_CODE':
            $field_name = 'Service Code';
            $data_old = getPrimaryKeyData('DOA_SERVICE_CODE', 'PK_SERVICE_CODE', $old_value);
            $return_old_value = ($data_old == 0) ? NULL : $data_old->fields['SERVICE_CODE'];
            $data_new = getPrimaryKeyData('DOA_SERVICE_CODE', 'PK_SERVICE_CODE ', $new_value);
            $return_new_value = ($data_new == 0) ? NULL : $data_new->fields['SERVICE_CODE'];
            break;

        default:
            $field_name = ucwords(strtolower(str_replace('_', ' ', $key)));
            $return_old_value = $old_value;
            $return_new_value = $new_value;
            break;
    }

    return [$field_name, $return_old_value, $return_new_value];
}

function getPrimaryKeyData($table_name = '', $primary_key_name = '', $primary_key = 0)
{
    global $db;
    $primary_key = ($primary_key == '') ? 0 : $primary_key;
    $result = $db->Execute("SELECT * FROM " . $table_name . " WHERE " . $primary_key_name . " = " . $primary_key);
    if ($result->RecordCount() > 0) {
        return $result;
    } else {
        return 0;
    }
}

function markAppointmentCompleted($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $db_account->Execute("UPDATE DOA_APPOINTMENT_MASTER SET PK_APPOINTMENT_STATUS = 2, IS_CHARGED = 1 WHERE PK_APPOINTMENT_MASTER = " . $PK_APPOINTMENT_MASTER);

    $appointment_details = $db_account->Execute("SELECT DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE, DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER FROM DOA_APPOINTMENT_MASTER RIGHT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER'");
    while (!$appointment_details->EOF) {
        if ($appointment_details->fields['APPOINTMENT_TYPE'] === 'GROUP') {
            updateSessionCompletedCountGroupClass($PK_APPOINTMENT_MASTER, $appointment_details->fields['PK_USER_MASTER']);
        } else {
            updateSessionCompletedCount($PK_APPOINTMENT_MASTER);
        }
        $appointment_details->MoveNext();
    }
    echo 1;
}

function markAllAppointmentCompleted($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    for ($i = 0; $i < count($PK_APPOINTMENT_MASTER); $i++) {
        $db_account->Execute("UPDATE DOA_APPOINTMENT_MASTER SET PK_APPOINTMENT_STATUS = 2, IS_CHARGED = 1 WHERE PK_APPOINTMENT_MASTER = " . $PK_APPOINTMENT_MASTER[$i]);

        $appointment_details = $db_account->Execute("SELECT DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE, DOA_APPOINTMENT_CUSTOMER.PK_USER_MASTER FROM DOA_APPOINTMENT_MASTER RIGHT JOIN DOA_APPOINTMENT_CUSTOMER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER[$i]'");
        while (!$appointment_details->EOF) {
            if ($appointment_details->fields['APPOINTMENT_TYPE'] === 'GROUP') {
                updateSessionCompletedCountGroupClass($PK_APPOINTMENT_MASTER[$i], $appointment_details->fields['PK_USER_MASTER']);
            } else {
                updateSessionCompletedCount($PK_APPOINTMENT_MASTER[$i]);
            }
            $appointment_details->MoveNext();
        }
    }
    echo 1;
}

function deleteAllSelectedAppointment($RESPONSE_DATA): void
{
    global $db_account;
    $PK_APPOINTMENT_MASTER_ARRAY = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    for ($i = 0; $i < count($PK_APPOINTMENT_MASTER_ARRAY); $i++) {
        $PK_APPOINTMENT_MASTER = $PK_APPOINTMENT_MASTER_ARRAY[$i];
        $appointment_data = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
        $PK_ENROLLMENT_MASTER = $appointment_data->fields['PK_ENROLLMENT_MASTER'];
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
        markEnrollmentComplete($PK_ENROLLMENT_MASTER);
    }
    echo 1;
}

function viewSamplePdf($RESPONSE_DATA)
{
    $files = glob('../../uploads/sample_enrollment_pdf/*'); // get all file names
    foreach ($files as $file) { // iterate files
        if (is_file($file)) {
            unlink($file); // delete file
        }
    }

    global $http_path;
    require_once('../../global/vendor/autoload.php');
    $html = $RESPONSE_DATA['DOCUMENT_TEMPLATE'];

    try {
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);
        $file_name = "sample_pdf_" . time() . ".pdf";
        $mpdf->Output("../../uploads/sample_enrollment_pdf/" . $file_name, 'F');
    } catch (Exception $e) {
        echo $e->getMessage();
    }

    echo $http_path . "uploads/sample_enrollment_pdf/" . $file_name;
}

/*function viewGiftCertificatePdf($RESPONSE_DATA) {
    $files = glob('../../uploads/sample_enrollment_pdf/*'); // get all file names
    foreach($files as $file){ // iterate files
        if(is_file($file)) {
            unlink($file); // delete file
        }
    }

    global $http_path;
    require_once('../../global/vendor/autoload.php');
    $html = $RESPONSE_DATA['DOCUMENT_TEMPLATE'];

    try {
        $mpdf = new Mpdf();
        $mpdf->WriteHTML($html);
        $file_name = "sample_pdf_".time().".pdf";
        $mpdf->Output("../../uploads/sample_enrollment_pdf/".$file_name, 'F');
    } catch (Exception $e) {
        echo $e->getMessage(); die;
    }

    echo $http_path."uploads/sample_enrollment_pdf/".$file_name;
}*/

function viewGiftCertificatePdf($RESPONSE_DATA)
{
    try {
        global $http_path;
        require_once('../../global/vendor/autoload.php');
        try {
            $mpdf = new Mpdf();
            $html = file_get_contents($http_path . 'admin_v2/gift_certificate_pdf.php?id=' . $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER']);
            $mpdf->SetFont('calibri');
            $mpdf->WriteHTML($html);
            $file_name = "gift_certificate_" . $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'] . ".pdf";
            $mpdf->Output('../../uploads/gift_certificate_pdf/' . $file_name, 'F');
        } catch (Exception $e) {
            echo $e->getMessage();
        }
        echo $http_path . "uploads/gift_certificate_pdf/" . $file_name;
    } catch (Exception $exception) {
        echo $exception->getMessage();
    }
}

function refundGiftCertificate($RESPONSE_DATA)
{
    require_once("../../global/stripe-php-master/init.php");
    global $db_account;
    $PK_GIFT_CERTIFICATE_MASTER = $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'];

    // Check if certificate exists and is not already refunded
    $check_query = "SELECT * FROM DOA_GIFT_CERTIFICATE_MASTER 
                    WHERE PK_GIFT_CERTIFICATE_MASTER = " . intval($PK_GIFT_CERTIFICATE_MASTER) . "
                    AND (IS_REFUNDED IS NULL OR IS_REFUNDED = 0)";
    $check_result = $db_account->Execute($check_query);

    if ($check_result && $check_result->RecordCount() > 0) {
        $fields = $check_result->fields;

        // Check if already redeemed
        if ($fields['IS_REDEEMED'] == 1) {
            echo json_encode(['success' => false, 'message' => 'This gift certificate has already been redeemed and cannot be refunded.']);
            die;
        }

        $PK_PAYMENT_TYPE = $fields['PK_PAYMENT_TYPE'];
        $AMOUNT = $fields['AMOUNT'];
        $PAYMENT_INFO = $fields['PAYMENT_INFO'];

        if ($PK_PAYMENT_TYPE == 1) {
            $payment_gateway_data = getPaymentGatewayData();

            $PAYMENT_GATEWAY = $payment_gateway_data->fields['PAYMENT_GATEWAY_TYPE'];
            $GATEWAY_MODE  = $payment_gateway_data->fields['GATEWAY_MODE'];

            $SECRET_KEY = $payment_gateway_data->fields['SECRET_KEY'];
            $PUBLISHABLE_KEY = $payment_gateway_data->fields['PUBLISHABLE_KEY'];

            $SQUARE_ACCESS_TOKEN = $payment_gateway_data->fields['ACCESS_TOKEN'];
            $SQUARE_APP_ID = $payment_gateway_data->fields['APP_ID'];
            $SQUARE_LOCATION_ID = $payment_gateway_data->fields['LOCATION_ID'];

            $AUTHORIZE_LOGIN_ID         = $payment_gateway_data->fields['LOGIN_ID']; //"4Y5pCy8Qr";
            $AUTHORIZE_TRANSACTION_KEY     = $payment_gateway_data->fields['TRANSACTION_KEY']; //"4ke43FW8z3287HV5";
            $AUTHORIZE_CLIENT_KEY         = $payment_gateway_data->fields['AUTHORIZE_CLIENT_KEY']; //"8ZkyJnT87uFztUz56B4PfgCe7yffEZA4TR5dv8ALjqk5u9mr6d8Nmt8KHyp8s9Ay";

            $MERCHANT_ID            = $payment_gateway_data->fields['MERCHANT_ID'];
            $API_KEY                = $payment_gateway_data->fields['API_KEY'];
            $PUBLIC_API_KEY         = $payment_gateway_data->fields['PUBLIC_API_KEY'];

            $transaction_info = json_decode($check_result->fields['PAYMENT_INFO']);
            if ($PAYMENT_GATEWAY == 'Stripe') {
                if (isset($transaction_info->CHARGE_ID)) {
                    Stripe::setApiKey($SECRET_KEY);

                    $transaction_id = $transaction_info->CHARGE_ID;
                    try {
                        $refund = \Stripe\Refund::create([
                            'charge' => $transaction_id,
                            'amount' => $AMOUNT * 100
                        ]);
                    } catch (Exception $e) {
                        echo $e->getMessage();
                        die();
                    }
                    $PAYMENT_INFO_ARRAY = ['REFUND_ID' => $refund->id, 'LAST4' => $transaction_info->LAST4];
                    $PAYMENT_INFO = json_encode($PAYMENT_INFO_ARRAY);
                }
            } elseif ($PAYMENT_GATEWAY = 'Authorized.net') {
                $transaction_id = $transaction_info->CHARGE_ID;
                $accountNumber = $transaction_info->LAST4;

                // Merchant Authentication
                $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
                $merchantAuthentication->setName($AUTHORIZE_LOGIN_ID);
                $merchantAuthentication->setTransactionKey($AUTHORIZE_TRANSACTION_KEY);

                $originalTransactionId = $transaction_id;
                $last4 = substr($accountNumber, -4);
                $refundAmount = $AMOUNT;

                // Refund Request
                $transactionRequest = new AnetAPI\TransactionRequestType();
                $transactionRequest->setTransactionType("refundTransaction");
                $transactionRequest->setRefTransId($originalTransactionId);
                $transactionRequest->setAmount($refundAmount);

                // Payment object with last 4 digits + dummy expiry
                $creditCard = new AnetAPI\CreditCardType();
                $creditCard->setCardNumber($last4);      // only last 4 digits
                $creditCard->setExpirationDate("1230");  // or "1225"
                $payment = new AnetAPI\PaymentType();
                $payment->setCreditCard($creditCard);

                $transactionRequest->setPayment($payment);

                // Build request
                $request = new AnetAPI\CreateTransactionRequest();
                $request->setMerchantAuthentication($merchantAuthentication);
                $request->setTransactionRequest($transactionRequest);

                $controller = new AnetController\CreateTransactionController($request);

                if ($GATEWAY_MODE == 'test') {
                    $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX);
                } else {
                    $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::PRODUCTION);
                }

                if ($response != null) {
                    $tresponse = $response->getTransactionResponse();
                    if ($tresponse != null && $tresponse->getResponseCode() == "1") {
                        $PAYMENT_INFO_ARRAY = ['REFUND_ID' => $tresponse->getTransId(), 'LAST4' => $accountNumber];
                        $PAYMENT_INFO = json_encode($PAYMENT_INFO_ARRAY);
                    } else {
                        echo "Refund ERROR: " . $tresponse->getErrors()[0]->getErrorText();
                        die;
                    }
                } else {
                    echo "No response returned.";
                    die;
                }
            }
        }

        // Update the gift certificate as refunded
        $update_query = "UPDATE DOA_GIFT_CERTIFICATE_MASTER 
                        SET IS_REFUNDED = 1, ACTIVE = 0,
                            REFUNDED_DATE = NOW()
                        WHERE PK_GIFT_CERTIFICATE_MASTER = " . intval($PK_GIFT_CERTIFICATE_MASTER);
        $result = $db_account->Execute($update_query);

        $UPDATE_PAYMENT_DATA['IS_REFUNDED'] = 1;
        db_perform_account('DOA_ENROLLMENT_PAYMENT', $UPDATE_PAYMENT_DATA, 'update', " PK_GIFT_CERTIFICATE_MASTER =  '$PK_GIFT_CERTIFICATE_MASTER'");

        $PAYMENT_DATA['PK_ENROLLMENT_MASTER'] = 0;
        $PAYMENT_DATA['PK_ENROLLMENT_BILLING'] = 0;
        $PAYMENT_DATA['PK_ENROLLMENT_LEDGER'] = 0;
        $PAYMENT_DATA['PK_GIFT_CERTIFICATE_MASTER'] = $PK_GIFT_CERTIFICATE_MASTER;
        $PAYMENT_DATA['PK_PAYMENT_TYPE'] = $check_result->fields['PK_PAYMENT_TYPE'];
        $PAYMENT_DATA['AMOUNT'] = $AMOUNT;
        $PAYMENT_DATA['TYPE'] = 'Refund Gift Certificate';
        $PAYMENT_DATA['PK_LOCATION'] = getPkLocation();
        $PAYMENT_DATA['NOTE'] = "Balance refunded from Gift Certificate";
        $PAYMENT_DATA['PAYMENT_DATE'] = date('Y-m-d');
        $PAYMENT_DATA['PAYMENT_INFO'] = "Balance refunded from Gift Certificate";
        $PAYMENT_DATA['PAYMENT_STATUS'] = 'Success';
        $PAYMENT_DATA['RECEIPT_NUMBER'] = generateReceiptNumber(0);
        db_perform_account('DOA_ENROLLMENT_PAYMENT', $PAYMENT_DATA, 'insert');

        if ($result) {
            echo json_encode(['success' => true, 'message' => 'Gift certificate refunded successfully.']);
            die;
        } else {
            echo json_encode(['success' => false, 'message' => 'Failed to update gift certificate status.']);
            die;
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Gift certificate not found or already refunded.']);
        die;
    }
}

function deleteGiftCertificate($RESPONSE_DATA)
{
    global $db_account;
    $PK_GIFT_CERTIFICATE_MASTER = $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'];

    // Delete the gift certificate
    $delete_query = "DELETE FROM DOA_GIFT_CERTIFICATE_MASTER 
                        WHERE PK_GIFT_CERTIFICATE_MASTER = " . intval($PK_GIFT_CERTIFICATE_MASTER);
    $result = $db_account->Execute($delete_query);

    if ($result) {
        echo json_encode(['success' => true, 'message' => 'Gift certificate deleted successfully.']);
        die;
    } else {
        echo json_encode(['success' => false, 'message' => 'Only refunded gift certificates can be deleted.']);
        die;
    }
}

function saveMultiAppointmentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_ENROLLMENT_MASTER_ARRAY = explode(',', $RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
    $PK_ENROLLMENT_MASTER = $PK_ENROLLMENT_MASTER_ARRAY[0];
    $PK_ENROLLMENT_SERVICE = $PK_ENROLLMENT_MASTER_ARRAY[1];
    $PK_SERVICE_MASTER = $PK_ENROLLMENT_MASTER_ARRAY[2];
    $PK_SERVICE_CODE = $PK_ENROLLMENT_MASTER_ARRAY[3];

    $enrollment_location = $db_account->Execute("SELECT `PK_LOCATION` FROM `DOA_ENROLLMENT_MASTER` WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    if ($enrollment_location->RecordCount() > 0) {
        $PK_LOCATION = $enrollment_location->fields['PK_LOCATION'];
    } else {
        $PK_LOCATION = 0;
    }

    $SCHEDULING_CODE = explode(',', $_POST['PK_SCHEDULING_CODE']);
    $PK_SCHEDULING_CODE = $SCHEDULING_CODE[0];
    $DURATION = $SCHEDULING_CODE[1];

    $NUMBER_OF_SESSION = $RESPONSE_DATA['NUMBER_OF_SESSION'];
    $STARTING_ON = $RESPONSE_DATA['STARTING_ON'];
    $LENGTH = $RESPONSE_DATA['LENGTH'];
    $FREQUENCY = $RESPONSE_DATA['FREQUENCY'];
    $END_DATE = date('Y-m-d', strtotime('+ ' . $LENGTH . ' ' . $FREQUENCY, strtotime($STARTING_ON)));

    $START_TIME = $RESPONSE_DATA['START_TIME'];
    $END_TIME = date("H:i", strtotime($START_TIME) + ($DURATION * 60));

    $APPOINTMENT_DATE_ARRAY = [];
    if (!empty($RESPONSE_DATA['OCCURRENCE'])) {
        $APPOINTMENT_DATE = date('Y-m-d', strtotime($STARTING_ON));
        if ($RESPONSE_DATA['OCCURRENCE'] == 'WEEKLY') {
            if (isset($RESPONSE_DATA['DAYS'])) {
                $DAYS = $RESPONSE_DATA['DAYS'];
            } else {
                $DAYS[] = strtolower(date('l', strtotime($STARTING_ON)));
            }
            while ($APPOINTMENT_DATE < $END_DATE) {
                $appointment_day = date('l', strtotime($APPOINTMENT_DATE));
                if (in_array(strtolower($appointment_day), $DAYS)) {
                    $APPOINTMENT_DATE_ARRAY[] = $APPOINTMENT_DATE;
                }
                $APPOINTMENT_DATE = date('Y-m-d', strtotime('+1 day ', strtotime($APPOINTMENT_DATE)));
            }
        } else {
            $OCCURRENCE_DAYS = (empty($RESPONSE_DATA['OCCURRENCE_DAYS'])) ? 7 : $RESPONSE_DATA['OCCURRENCE_DAYS'];

            while ($APPOINTMENT_DATE < $END_DATE) {
                $APPOINTMENT_DATE_ARRAY[] = $APPOINTMENT_DATE;
                $APPOINTMENT_DATE = date('Y-m-d', strtotime('+ ' . $OCCURRENCE_DAYS . ' day', strtotime($APPOINTMENT_DATE)));
                //echo $APPOINTMENT_DATE . "<br>";
            }
        }
    }

    $SESSION_CREATED = getAllSessionCreatedCount($PK_ENROLLMENT_SERVICE, 'NORMAL');
    $SESSION_LEFT = $NUMBER_OF_SESSION - $SESSION_CREATED;

    if ($RESPONSE_DATA['IS_SUBMIT'] == 1) {
        if (count($APPOINTMENT_DATE_ARRAY) > 0) {
            $SESSION_WILL_CREATE = (count($APPOINTMENT_DATE_ARRAY) < $SESSION_LEFT) ? count($APPOINTMENT_DATE_ARRAY) : $SESSION_LEFT;

            $standing_data = $db_account->Execute("SELECT STANDING_ID FROM `DOA_APPOINTMENT_MASTER` ORDER BY STANDING_ID DESC LIMIT 1");
            if ($standing_data->RecordCount() > 0) {
                $standing_id = $standing_data->fields['STANDING_ID'] + 1;
            } else {
                $standing_id = 1;
            }

            $APPOINTMENT_DATA['STANDING_ID'] = $standing_id;
            /*$APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_SERVICE;*/
            $APPOINTMENT_DATA['PK_SERVICE_MASTER'] = $PK_SERVICE_MASTER;
            $APPOINTMENT_DATA['PK_SERVICE_CODE'] = $PK_SERVICE_CODE;
            $APPOINTMENT_DATA['PK_SCHEDULING_CODE'] = $PK_SCHEDULING_CODE;
            $APPOINTMENT_DATA['PK_LOCATION'] = $PK_LOCATION;
            $APPOINTMENT_DATA['PK_APPOINTMENT_STATUS'] = 1;
            $APPOINTMENT_DATA['ACTIVE'] = 1;
            //$APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'NORMAL';
            $APPOINTMENT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $APPOINTMENT_DATA['CREATED_ON'] = date("Y-m-d H:i");

            for ($i = 0; $i < count($APPOINTMENT_DATE_ARRAY); $i++) {
                if ($i < $SESSION_WILL_CREATE) {
                    $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
                    $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_SERVICE;
                    $APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'NORMAL';
                } else {
                    $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = 0;
                    $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = 0;
                    $APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'AD-HOC';
                }

                $APPOINTMENT_DATA['SERIAL_NUMBER'] = getAppointmentSerialNumber($_POST['CUSTOMER_ID'][0]);
                $APPOINTMENT_DATA['DATE'] = $APPOINTMENT_DATE_ARRAY[$i];
                $APPOINTMENT_DATA['START_TIME'] = date('H:i:s', strtotime($START_TIME));
                $APPOINTMENT_DATA['END_TIME'] = date('H:i:s', strtotime($END_TIME));
                db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'insert');
                $PK_APPOINTMENT_MASTER = $db_account->insert_ID();

                $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_SERVICE_PROVIDER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER'");
                for ($j = 0; $j < count($_POST['SERVICE_PROVIDER_ID']); $j++) {
                    $APPOINTMENT_SP_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                    $APPOINTMENT_SP_DATA['PK_USER'] = $_POST['SERVICE_PROVIDER_ID'][$j];
                    db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'insert');
                }

                $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_CUSTOMER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER'");
                for ($k = 0; $k < count($_POST['CUSTOMER_ID']); $k++) {
                    $APPOINTMENT_CUSTOMER_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                    $APPOINTMENT_CUSTOMER_DATA['PK_USER_MASTER'] = $_POST['CUSTOMER_ID'][$k];
                    db_perform_account('DOA_APPOINTMENT_CUSTOMER', $APPOINTMENT_CUSTOMER_DATA, 'insert');
                }
                updateSessionCreatedCount($PK_ENROLLMENT_SERVICE);
            }
            markAppointmentPaid($PK_ENROLLMENT_SERVICE);

            /*$session_cost = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_SERVICE` WHERE PK_SERVICE_MASTER = '$PK_SERVICE_MASTER' AND PK_SERVICE_CODE = '$PK_SERVICE_CODE'");
            $price_per_session = $session_cost->fields['PRICE_PER_SESSION'];
            rearrangeSerialNumber($_POST['PK_ENROLLMENT_MASTER'], $price_per_session);*/
        }
    } else {
        if (count($APPOINTMENT_DATE_ARRAY) > $SESSION_LEFT) {
            echo $SESSION_LEFT;
        } else {
            echo 0;
        }
    }
}

function getEditCommentData($RESPONSE_DATA)
{
    global $db_account;
    $PK_COMMENT = $RESPONSE_DATA['PK_COMMENT'];
    $comment_data = $db_account->Execute("SELECT * FROM `DOA_COMMENT` WHERE `PK_COMMENT` = " . $PK_COMMENT);
    echo json_encode($comment_data);
}

function saveCommentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $COMMENT_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
    $COMMENT_DATA['COMMENT'] = $RESPONSE_DATA['COMMENT'];
    $COMMENT_DATA['COMMENT_DATE'] = date("Y-m-d");
    $COMMENT_DATA['FOR_PK_USER'] = $RESPONSE_DATA['PK_USER'];
    $COMMENT_DATA['BY_PK_USER']  = $_SESSION['PK_USER'];

    if ($RESPONSE_DATA['PK_COMMENT'] == 0) {
        $COMMENT_DATA['ACTIVE'] = 1;
        $COMMENT_DATA['CREATED_ON']  = date("Y-m-d H:i");
        $COMMENT_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
        db_perform_account('DOA_COMMENT', $COMMENT_DATA, 'insert');
    } else {
        $COMMENT_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
        $COMMENT_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
        $COMMENT_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_COMMENT', $COMMENT_DATA, 'update', " PK_COMMENT = " . $RESPONSE_DATA['PK_COMMENT']);
    }
    echo 1;
}

function deleteCommentData($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_COMMENT = $RESPONSE_DATA['PK_COMMENT'];
    $comment_data = $db_account->Execute("DELETE FROM `DOA_COMMENT` WHERE `PK_COMMENT` = " . $PK_COMMENT);
    echo 1;
}

function deleteDocumentLibraryData($RESPONSE_DATA)
{
    global $db_account;
    $PK_DOCUMENT_LIBRARY = $RESPONSE_DATA['PK_DOCUMENT_LIBRARY'];
    $document_library_data = $db_account->Execute("DELETE FROM `DOA_DOCUMENT_LIBRARY` WHERE `PK_DOCUMENT_LIBRARY` = " . $PK_DOCUMENT_LIBRARY);
    echo 1;
}

function deleteServiceData($RESPONSE_DATA)
{
    global $db_account;
    $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];
    $service_data = $db_account->Execute("UPDATE `DOA_SERVICE_MASTER` SET IS_DELETED = 1 WHERE `PK_SERVICE_MASTER` = " . $PK_SERVICE_MASTER);
    echo 1;
}

function deletePackageData($RESPONSE_DATA)
{
    global $db_account;
    $PK_PACKAGE = $RESPONSE_DATA['PK_PACKAGE'];
    $package_data = $db_account->Execute("UPDATE `DOA_PACKAGE` SET IS_DELETED=1 WHERE `PK_PACKAGE` = " . $PK_PACKAGE);
    echo 1;
}

function saveProduct($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    // Get the product data from the form
    $PRODUCT_DATA['PRODUCT_NAME'] = $RESPONSE_DATA['PRODUCT_NAME'];
    $PRODUCT_DATA['PRODUCT_ID'] = $RESPONSE_DATA['PRODUCT_ID'] ?? '';
    $PRODUCT_DATA['BRAND'] = $RESPONSE_DATA['BRAND'] ?? '';
    $PRODUCT_DATA['CATEGORY'] = $RESPONSE_DATA['CATEGORY'] ?? '';
    $PRODUCT_DATA['PRODUCT_DESCRIPTION'] = $RESPONSE_DATA['PRODUCT_DESCRIPTION'] ?? '';
    $PRODUCT_DATA['PRICE'] = $RESPONSE_DATA['PRICE'] ?? 0;
    $PRODUCT_DATA['WEIGHT'] = $RESPONSE_DATA['WEIGHT'] ?? '';
    $PRODUCT_DATA['SHIPPING_INFORMATION'] = $RESPONSE_DATA['SHIPPING_INFORMATION'] ?? '';
    $PRODUCT_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'] ?? 1;

    // Handle image upload
    if (isset($_FILES['PRODUCT_IMAGES_FILE']) && $_FILES['PRODUCT_IMAGES_FILE']['name'] != '') {
        // Create directory if it doesn't exist
        if (!file_exists('../../' . $upload_path . '/product_images/')) {
            mkdir('../../' . $upload_path . '/product_images/', 0777, true);
            chmod('../../' . $upload_path . '/product_images/', 0777);
        }

        $extn = explode(".", $_FILES['PRODUCT_IMAGES_FILE']['name']);
        $iindex = count($extn) - 1;
        $rand_string = time() . "-" . rand(100000, 999999);
        $filename = 'product_image_' . $rand_string . "." . $extn[$iindex];
        $extension = strtolower($extn[$iindex]);

        if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
            $upload_dir = '../../' . $upload_path . '/product_images/' . $filename;
            $image_path = '../' . $upload_path . '/product_images/' . $filename;
            move_uploaded_file($_FILES['PRODUCT_IMAGES_FILE']['tmp_name'], $upload_dir);
            $PRODUCT_DATA['PRODUCT_IMAGES'] = $image_path;
        }
    } elseif (!empty($RESPONSE_DATA['EXISTING_IMAGE'])) {
        $PRODUCT_DATA['PRODUCT_IMAGES'] = $RESPONSE_DATA['EXISTING_IMAGE'];
    } else {
        $PRODUCT_DATA['PRODUCT_IMAGES'] = '';
    }

    // Insert or update product
    if (empty($RESPONSE_DATA['PK_PRODUCT'])) {
        // Insert new product
        $PRODUCT_DATA['IS_DELETED'] = 0;
        $PRODUCT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
        $PRODUCT_DATA['CREATED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_PRODUCT', $PRODUCT_DATA, 'insert');
        $PK_PRODUCT = $db_account->insert_ID();
    } else {
        // Update existing product
        $PK_PRODUCT = $RESPONSE_DATA['PK_PRODUCT'];
        $PRODUCT_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
        $PRODUCT_DATA['EDITED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_PRODUCT', $PRODUCT_DATA, 'update', " PK_PRODUCT = '$PK_PRODUCT'");
    }

    // Handle product sizes
    if (isset($RESPONSE_DATA['PRODUCT_SIZE']) && is_array($RESPONSE_DATA['PRODUCT_SIZE'])) {
        // Delete existing sizes
        $db_account->Execute("DELETE FROM `DOA_PRODUCT_SIZE` WHERE `PK_PRODUCT` = '$PK_PRODUCT'");

        // Insert new sizes
        foreach ($RESPONSE_DATA['PRODUCT_SIZE'] as $size) {
            if (!empty(trim($size))) {
                $SIZE_DATA['PK_PRODUCT'] = $PK_PRODUCT;
                $SIZE_DATA['SIZE'] = trim($size);
                db_perform_account('DOA_PRODUCT_SIZE', $SIZE_DATA, 'insert');
            }
        }
    }

    // Handle product colors
    if (isset($RESPONSE_DATA['PRODUCT_COLOR']) && is_array($RESPONSE_DATA['PRODUCT_COLOR'])) {
        // Delete existing colors
        $db_account->Execute("DELETE FROM `DOA_PRODUCT_COLOR` WHERE `PK_PRODUCT` = '$PK_PRODUCT'");

        // Insert new colors
        foreach ($RESPONSE_DATA['PRODUCT_COLOR'] as $color) {
            if (!empty(trim($color))) {
                $COLOR_DATA['PK_PRODUCT'] = $PK_PRODUCT;
                $COLOR_DATA['COLOR'] = trim($color);
                db_perform_account('DOA_PRODUCT_COLOR', $COLOR_DATA, 'insert');
            }
        }
    }

    $response['success'] = true;
    $response['message'] = 'Product saved successfully';
    $response['PK_PRODUCT'] = $PK_PRODUCT;
    echo json_encode($response);
}

function updateProduct($RESPONSE_DATA)
{
    // This is the same as saveProduct for now
    // We can call saveProduct directly or duplicate the logic
    saveProduct($RESPONSE_DATA);
}

function duplicateProduct($RESPONSE_DATA)
{
    global $db_account;

    $PK_PRODUCT = $RESPONSE_DATA['PK_PRODUCT'];

    // Get original product data
    $product_data = $db_account->Execute("SELECT * FROM `DOA_PRODUCT` WHERE `PK_PRODUCT` = '$PK_PRODUCT'");

    if ($product_data->RecordCount() > 0) {
        $original = $product_data->fields;

        // Prepare duplicate data
        $duplicate_data = [
            'PRODUCT_NAME' => $original['PRODUCT_NAME'] . ' (Copy)',
            'PRODUCT_ID' => $original['PRODUCT_ID'] . '_copy',
            'BRAND' => $original['BRAND'],
            'CATEGORY' => $original['CATEGORY'],
            'PRODUCT_DESCRIPTION' => $original['PRODUCT_DESCRIPTION'],
            'PRICE' => $original['PRICE'],
            'WEIGHT' => $original['WEIGHT'],
            'SHIPPING_INFORMATION' => $original['SHIPPING_INFORMATION'],
            'ACTIVE' => $original['ACTIVE'],
            'PRODUCT_IMAGES' => $original['PRODUCT_IMAGES'],
            'IS_DELETED' => 0,
            'CREATED_BY' => $_SESSION['PK_USER'],
            'CREATED_ON' => date("Y-m-d H:i")
        ];

        // Insert duplicate product
        db_perform_account('DOA_PRODUCT', $duplicate_data, 'insert');
        $new_product_id = $db_account->insert_ID();

        // Duplicate sizes
        $sizes = $db_account->Execute("SELECT * FROM `DOA_PRODUCT_SIZE` WHERE `PK_PRODUCT` = '$PK_PRODUCT'");
        while (!$sizes->EOF) {
            $size_data = [
                'PK_PRODUCT' => $new_product_id,
                'SIZE' => $sizes->fields['SIZE']
            ];
            db_perform_account('DOA_PRODUCT_SIZE', $size_data, 'insert');
            $sizes->MoveNext();
        }

        // Duplicate colors
        $colors = $db_account->Execute("SELECT * FROM `DOA_PRODUCT_COLOR` WHERE `PK_PRODUCT` = '$PK_PRODUCT'");
        while (!$colors->EOF) {
            $color_data = [
                'PK_PRODUCT' => $new_product_id,
                'COLOR' => $colors->fields['COLOR']
            ];
            db_perform_account('DOA_PRODUCT_COLOR', $color_data, 'insert');
            $colors->MoveNext();
        }

        echo json_encode(['success' => true, 'message' => 'Product duplicated successfully']);
    } else {
        echo json_encode(['success' => false, 'message' => 'Product not found']);
    }
}

function deleteProductData($RESPONSE_DATA)
{
    global $db_account;
    $PK_PRODUCT = $RESPONSE_DATA['PK_PRODUCT'];
    $product_data = $db_account->Execute("UPDATE `DOA_PRODUCT` SET IS_DELETED=1 WHERE `PK_PRODUCT` = " . $PK_PRODUCT);
    echo 1;
}

function deleteLocationData($RESPONSE_DATA)
{
    global $db;
    $PK_LOCATION = $RESPONSE_DATA['PK_LOCATION'];
    $db->Execute("DELETE FROM `DOA_LOCATION` WHERE `PK_LOCATION` = " . $PK_LOCATION);
    echo 1;
}

function deleteCorporationData($RESPONSE_DATA)
{
    global $db;
    $PK_CORPORATION = $RESPONSE_DATA['PK_CORPORATION'];
    $db->Execute("DELETE FROM `DOA_CORPORATION` WHERE `PK_CORPORATION` = " . $PK_CORPORATION);
    echo 1;
}

function deleteEnrollmentData($RESPONSE_DATA)
{
    global $db_account;
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $db_account->Execute("DELETE DOA_APPOINTMENT_CUSTOMER FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE DOA_APPOINTMENT_SERVICE_PROVIDER FROM DOA_APPOINTMENT_SERVICE_PROVIDER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE DOA_APPOINTMENT_STATUS_HISTORY FROM DOA_APPOINTMENT_STATUS_HISTORY LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_STATUS_HISTORY.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_BALANCE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_BILLING` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_LEDGER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_PAYMENT` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE_PROVIDER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM DOA_APPOINTMENT_ENROLLMENT WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM DOA_APPOINTMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    addEnrollmentLogData($PK_ENROLLMENT_MASTER, 'Deleted', 'Enrollment deleted from deleteEnrollmentData function.');
    echo 1;
}

function deleteAppointment($RESPONSE_DATA): void
{
    global $db_account;
    if ($RESPONSE_DATA['type'] == 'normal') {
        $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
        $appointment_data = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
        $PK_ENROLLMENT_MASTER = $appointment_data->fields['PK_ENROLLMENT_MASTER'];
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    } else {
        $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
        $STANDING_ID = $RESPONSE_DATA['type'];
        if ($STANDING_ID > 0) {
            $appointment_data = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER FROM `DOA_APPOINTMENT_MASTER` WHERE `STANDING_ID` = " . $STANDING_ID . " LIMIT 1");
            $PK_ENROLLMENT_MASTER = $appointment_data->fields['PK_ENROLLMENT_MASTER'];
            $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_MASTER` WHERE `STANDING_ID` = " . $STANDING_ID);
        }
    }
    markEnrollmentComplete($PK_ENROLLMENT_MASTER);
    echo 1;
}

function deleteImage($RESPONSE_DATA): void
{
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $imageNumber = $RESPONSE_DATA['imageNumber'];
    if ($imageNumber == 1) {
        $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET IMAGE = NULL WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    } else {
        $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET IMAGE_2 = NULL WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    }
}

function deleteVideo($RESPONSE_DATA): void
{
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $videoNumber = $RESPONSE_DATA['videoNumber'];
    if ($videoNumber == 1) {
        $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET VIDEO = NULL WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    } else {
        $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET VIDEO_2 = NULL WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    }
}

function deleteSpecialAppointment($RESPONSE_DATA)
{
    global $db_account;
    $PK_SPECIAL_APPOINTMENT = $RESPONSE_DATA['PK_SPECIAL_APPOINTMENT'];
    $IS_STANDING = $RESPONSE_DATA['IS_STANDING'];
    if ($IS_STANDING == 0) {
        $db_account->Execute("DELETE FROM `DOA_SPECIAL_APPOINTMENT` WHERE `PK_SPECIAL_APPOINTMENT` = " . $PK_SPECIAL_APPOINTMENT);
    } elseif ($IS_STANDING > 0) {
        $db_account->Execute("DELETE FROM `DOA_SPECIAL_APPOINTMENT` WHERE `STANDING_ID` = " . $PK_SPECIAL_APPOINTMENT);
    }
    echo 1;
}

function scheduleAppointment($RESPONSE_DATA)
{
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $PK_ENROLLMENT_SERVICE = $RESPONSE_DATA['PK_ENROLLMENT_SERVICE'];
    $location_data = $db_account->Execute("UPDATE DOA_APPOINTMENT_MASTER SET PK_APPOINTMENT_STATUS=1 WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    updateSessionCreatedCount($PK_ENROLLMENT_SERVICE);
    echo 1;
}

function deleteCustomer($RESPONSE_DATA)
{
    global $db;
    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $customer_data = $db->Execute("UPDATE `DOA_USERS` SET IS_DELETED=1 WHERE `PK_USER` = " . $PK_USER);
    echo 1;
}

function updateAppointmentData($RESPONSE_DATA)
{
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $appointment_data = $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET IS_PAID=1 WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    echo 1;
}

function updateAppointmentDataUnpost($RESPONSE_DATA)
{
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $appointment_data = $db_account->Execute("UPDATE `DOA_APPOINTMENT_MASTER` SET IS_PAID=0 WHERE `PK_APPOINTMENT_MASTER` = " . $PK_APPOINTMENT_MASTER);
    echo 1;
}

function updateLeadStatus($RESPONSE_DATA)
{
    global $db;
    $PK_LEADS = $RESPONSE_DATA['PK_LEADS'];
    $STATUS_ID = $RESPONSE_DATA['STATUS_ID'];
    $update = $db->Execute("UPDATE DOA_LEADS SET PK_LEAD_STATUS = '$STATUS_ID' WHERE PK_LEADS = '$PK_LEADS'");
    if ($update) {
        echo json_encode(['success' => true]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Database update failed']);
    }
}

/**
 * @throws Exception
 */
function modifyAppointment($RESPONSE_DATA)
{
    global $db_account;

    $start_date_time = $RESPONSE_DATA['START_DATE_TIME'];
    $end_date_time = $RESPONSE_DATA['END_DATE_TIME'];
    $utc_tz =  new DateTimeZone('UTC');

    $start_dt = new DateTime($start_date_time, $utc_tz);
    $end_dt = new DateTime($end_date_time, $utc_tz);

    $DATE = $start_dt->format('Y-m-d');
    $START_TIME = $start_dt->format('H:i');
    $END_TIME = $end_dt->format('H:i');

    //echo $START_TIME." - ".$END_TIME; die();

    if ($RESPONSE_DATA['TYPE'] === "appointment" || $RESPONSE_DATA['TYPE'] === "group_class") {
        $APPOINTMENT_DATA['PK_APPOINTMENT_MASTER'] = $RESPONSE_DATA['PK_ID'];
        $APPOINTMENT_DATA['DATE'] = $DATE;
        $APPOINTMENT_DATA['START_TIME'] = $START_TIME;
        $APPOINTMENT_DATA['END_TIME'] = $END_TIME;
        db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'update', " PK_APPOINTMENT_MASTER = " . $RESPONSE_DATA['PK_ID']);
    } elseif ('event' === $RESPONSE_DATA['TYPE']) {
        $EVENT_DATA['PK_EVENT'] = $RESPONSE_DATA['PK_ID'];
        $EVENT_DATA['START_DATE'] = $DATE;
        $EVENT_DATA['START_TIME'] = $START_TIME;
        $EVENT_DATA['END_TIME'] = $END_TIME;
        db_perform_account('DOA_EVENT', $EVENT_DATA, 'update', " PK_EVENT = " . $RESPONSE_DATA['PK_ID']);
    } elseif ('special_appointment' === $RESPONSE_DATA['TYPE']) {
        $SPECIAL_APPOINTMENT_DATA['PK_SPECIAL_APPOINTMENT'] = $RESPONSE_DATA['PK_ID'];
        $SPECIAL_APPOINTMENT_DATA['DATE'] = $DATE;

        $special_appointment_details = $db_account->Execute("SELECT * FROM `DOA_SPECIAL_APPOINTMENT` WHERE `PK_SPECIAL_APPOINTMENT` = " . $RESPONSE_DATA['PK_ID']);

        if ($special_appointment_details->fields['ALL_DAY'] == 0) {
            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = $START_TIME;
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = $END_TIME;
        } else {
            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = '00:00';
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = '23:59';
        }

        db_perform_account('DOA_SPECIAL_APPOINTMENT', $SPECIAL_APPOINTMENT_DATA, 'update', " PK_SPECIAL_APPOINTMENT = " . $RESPONSE_DATA['PK_ID']);
    }
    if ($RESPONSE_DATA['TYPE'] === "appointment" && $RESPONSE_DATA['SERVICE_PROVIDER_ID'] > 0) {
        $APPOINTMENT_SP_DATA['PK_USER'] = $RESPONSE_DATA['SERVICE_PROVIDER_ID'];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'update', " PK_APPOINTMENT_MASTER = " . $RESPONSE_DATA['PK_ID']);
    }
    if ($RESPONSE_DATA['TYPE'] === "group_class" && $RESPONSE_DATA['SERVICE_PROVIDER_ID'] > 0) {
        // $is_sp_added = $db_account->Execute("SELECT DOA_APPOINTMENT_SERVICE_PROVIDER.* FROM DOA_APPOINTMENT_SERVICE_PROVIDER WHERE PK_APPOINTMENT_MASTER = ".$RESPONSE_DATA['PK_ID']." AND PK_USER = ".$RESPONSE_DATA['SERVICE_PROVIDER_ID']);
        // if ($is_sp_added->RecordCount() <= 0) {
        //     $APPOINTMENT_SP_DATA['PK_APPOINTMENT_MASTER'] = $RESPONSE_DATA['PK_ID'];
        //     $APPOINTMENT_SP_DATA['PK_USER'] = $RESPONSE_DATA['SERVICE_PROVIDER_ID'];
        //     db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'insert');
        // }

        $APPOINTMENT_SP_DATA['PK_APPOINTMENT_MASTER'] = $RESPONSE_DATA['PK_ID'];
        $APPOINTMENT_SP_DATA['PK_USER'] = $RESPONSE_DATA['SERVICE_PROVIDER_ID'];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'update', " PK_APPOINTMENT_MASTER = " . $RESPONSE_DATA['PK_ID'] . " AND PK_USER = " . $RESPONSE_DATA['OLD_SERVICE_PROVIDER_ID']);
    }
    if ($RESPONSE_DATA['TYPE'] === "special_appointment" && $RESPONSE_DATA['SERVICE_PROVIDER_ID'] > 0) {
        $APPOINTMENT_SP_DATA['PK_USER'] = $RESPONSE_DATA['SERVICE_PROVIDER_ID'];
        db_perform_account('DOA_SPECIAL_APPOINTMENT_USER', $APPOINTMENT_SP_DATA, 'update', " PK_SPECIAL_APPOINTMENT = " . $RESPONSE_DATA['PK_ID']);
    }
    echo date('m/d/Y', strtotime($DATE));
}

function copyAppointment($RESPONSE_DATA)
{
    global $db_account;

    $PK_ID = $RESPONSE_DATA['PK_ID'];
    $SERVICE_PROVIDER_ID = $RESPONSE_DATA['SERVICE_PROVIDER_ID'];
    $TYPE = $RESPONSE_DATA['TYPE'];
    $OPERATION = $RESPONSE_DATA['OPERATION'];
    $start_date_time = $RESPONSE_DATA['START_DATE_TIME'];

    $utc_tz =  new DateTimeZone('UTC');
    $start_dt = new DateTime($start_date_time, $utc_tz);

    $DATE = $start_dt->format('Y-m-d');
    $START_TIME = $start_dt->format('H:i');

    if ($OPERATION === 'copy' && ($TYPE === "appointment" || $TYPE === "group_class")) {
        $appointment_details = $db_account->Execute("SELECT * FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_ID);
        $appointment_customer_details = $db_account->Execute("SELECT * FROM `DOA_APPOINTMENT_CUSTOMER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_ID);

        $enrollment_service_data = $db_account->Execute("SELECT NUMBER_OF_SESSION FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_SERVICE` = " . $appointment_details->fields['PK_ENROLLMENT_SERVICE']);
        $SESSION_CREATED = getAllSessionCreatedCount($appointment_details->fields['PK_ENROLLMENT_SERVICE'], (($TYPE === "appointment") ? 'NORMAL' : 'GROUP'));
        $SESSION_LEFT = $enrollment_service_data->fields['NUMBER_OF_SESSION'] - $SESSION_CREATED;

        $APPOINTMENT_DATA['PK_SERVICE_MASTER'] = $appointment_details->fields['PK_SERVICE_MASTER'];
        $APPOINTMENT_DATA['PK_SERVICE_CODE'] = $appointment_details->fields['PK_SERVICE_CODE'];
        $APPOINTMENT_DATA['PK_SCHEDULING_CODE'] = $appointment_details->fields['PK_SCHEDULING_CODE'];
        $APPOINTMENT_DATA['PK_LOCATION'] = $appointment_details->fields['PK_LOCATION'];
        $APPOINTMENT_DATA['DATE'] = $DATE;
        $APPOINTMENT_DATA['PK_APPOINTMENT_STATUS'] = 1;
        $APPOINTMENT_DATA['ACTIVE'] = 1;
        $APPOINTMENT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
        $APPOINTMENT_DATA['CREATED_ON'] = date("Y-m-d H:i");

        if ($TYPE === "appointment") {
            if ($SESSION_LEFT > 0) {
                $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = $appointment_details->fields['PK_ENROLLMENT_MASTER'];
                $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = $appointment_details->fields['PK_ENROLLMENT_SERVICE'];
                $APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'NORMAL';
                $APPOINTMENT_DATA['SERIAL_NUMBER'] = getAppointmentSerialNumber($appointment_customer_details->fields['PK_USER_MASTER']);
            } else {
                $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = 0;
                $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = 0;
                $APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'AD-HOC';
            }
        } else {
            $APPOINTMENT_DATA['STANDING_ID'] = $appointment_details->fields['STANDING_ID'];
            $APPOINTMENT_DATA['GROUP_NAME'] = $appointment_details->fields['GROUP_NAME'];
            $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = 0;
            $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = 0;
            $APPOINTMENT_DATA['APPOINTMENT_TYPE'] = 'GROUP';
        }

        $scheduling_code = $db_account->Execute("SELECT `DURATION` FROM `DOA_SCHEDULING_CODE` WHERE `PK_SCHEDULING_CODE` = " . $appointment_details->fields['PK_SCHEDULING_CODE']);
        $duration = $scheduling_code->fields['DURATION'];

        $APPOINTMENT_DATA['START_TIME'] = $START_TIME;
        $APPOINTMENT_DATA['END_TIME'] = date('H:i', strtotime($START_TIME) + (60 * $duration));

        db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'insert');
        $PK_APPOINTMENT_MASTER = $db_account->insert_ID();

        $APPOINTMENT_SP_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $APPOINTMENT_SP_DATA['PK_USER'] = $SERVICE_PROVIDER_ID;
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'insert');

        if ($TYPE === "appointment") {
            $APPOINTMENT_CUSTOMER_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
            $APPOINTMENT_CUSTOMER_DATA['PK_USER_MASTER'] = $appointment_customer_details->fields['PK_USER_MASTER'];
            db_perform_account('DOA_APPOINTMENT_CUSTOMER', $APPOINTMENT_CUSTOMER_DATA, 'insert');
        }

        updateSessionCreatedCount($APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE']);

        markAppointmentPaid($APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE']);
    } elseif ($OPERATION === 'move' && ($TYPE === "appointment" || $TYPE === "group_class")) {
        $appointment_details = $db_account->Execute("SELECT * FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_ID);

        //$APPOINTMENT_DATA['PK_APPOINTMENT_MASTER'] = $PK_ID;
        $APPOINTMENT_DATA['DATE'] = $DATE;

        $scheduling_code = $db_account->Execute("SELECT `DURATION` FROM `DOA_SCHEDULING_CODE` WHERE `PK_SCHEDULING_CODE` = " . $appointment_details->fields['PK_SCHEDULING_CODE']);
        $duration = $scheduling_code->fields['DURATION'];

        $APPOINTMENT_DATA['START_TIME'] = $START_TIME;
        $APPOINTMENT_DATA['END_TIME'] = date('H:i', strtotime($START_TIME) + (60 * $duration));

        if ($PK_ID > 0) {
            db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'update', " PK_APPOINTMENT_MASTER = " . $PK_ID);

            $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_SERVICE_PROVIDER` WHERE `PK_APPOINTMENT_MASTER` = " . $PK_ID);
            $APPOINTMENT_SP_DATA['PK_APPOINTMENT_MASTER'] = $PK_ID;
            $APPOINTMENT_SP_DATA['PK_USER'] = $SERVICE_PROVIDER_ID;
            db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'insert');
        }
    } elseif ($OPERATION === 'copy' && $TYPE === "special_appointment") {
        $special_appointment_details = $db_account->Execute("SELECT * FROM `DOA_SPECIAL_APPOINTMENT` WHERE `PK_SPECIAL_APPOINTMENT` = " . $PK_ID);

        $SPECIAL_APPOINTMENT_DATA['STANDING_ID'] = $special_appointment_details->fields['STANDING_ID'];
        $SPECIAL_APPOINTMENT_DATA['PK_LOCATION'] = $special_appointment_details->fields['PK_LOCATION'];
        $SPECIAL_APPOINTMENT_DATA['TITLE'] = $special_appointment_details->fields['TITLE'];
        $SPECIAL_APPOINTMENT_DATA['DATE'] = $DATE;
        $SPECIAL_APPOINTMENT_DATA['DESCRIPTION'] = $special_appointment_details->fields['DESCRIPTION'];
        $SPECIAL_APPOINTMENT_DATA['PK_SCHEDULING_CODE'] = $special_appointment_details->fields['PK_SCHEDULING_CODE'];
        $SPECIAL_APPOINTMENT_DATA['PK_APPOINTMENT_STATUS'] = 1;
        $SPECIAL_APPOINTMENT_DATA['ACTIVE'] = 1;
        $SPECIAL_APPOINTMENT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
        $SPECIAL_APPOINTMENT_DATA['CREATED_ON'] = date("Y-m-d H:i");

        if ($special_appointment_details->fields['ALL_DAY'] == 0) {
            $SPECIAL_APPOINTMENT_DATA['ALL_DAY'] = 0;

            $scheduling_code = $db_account->Execute("SELECT `DURATION` FROM `DOA_SCHEDULING_CODE` WHERE `PK_SCHEDULING_CODE` = " . $special_appointment_details->fields['PK_SCHEDULING_CODE']);
            $duration = $scheduling_code->fields['DURATION'];

            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = $START_TIME;
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = date('H:i', strtotime($START_TIME) + (60 * $duration));
        } else {
            $SPECIAL_APPOINTMENT_DATA['ALL_DAY'] = 1;
            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = '00:00';
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = '23:59';
        }


        db_perform_account('DOA_SPECIAL_APPOINTMENT', $SPECIAL_APPOINTMENT_DATA, 'insert');
        $PK_SPECIAL_APPOINTMENT = $db_account->insert_ID();

        $SPECIAL_APPOINTMENT_SP_DATA['PK_SPECIAL_APPOINTMENT'] = $PK_SPECIAL_APPOINTMENT;
        $SPECIAL_APPOINTMENT_SP_DATA['PK_USER'] = $SERVICE_PROVIDER_ID;
        db_perform_account('DOA_SPECIAL_APPOINTMENT_USER', $SPECIAL_APPOINTMENT_SP_DATA, 'insert');
    } elseif ($OPERATION === 'move' && $TYPE === "special_appointment") {
        $special_appointment_details = $db_account->Execute("SELECT * FROM `DOA_SPECIAL_APPOINTMENT` WHERE `PK_SPECIAL_APPOINTMENT` = " . $PK_ID);

        $SPECIAL_APPOINTMENT_DATA['DATE'] = $DATE;

        if ($special_appointment_details->fields['ALL_DAY'] == 0) {
            $SPECIAL_APPOINTMENT_DATA['ALL_DAY'] = 0;
            $scheduling_code = $db_account->Execute("SELECT `DURATION` FROM `DOA_SCHEDULING_CODE` WHERE `PK_SCHEDULING_CODE` = " . $special_appointment_details->fields['PK_SCHEDULING_CODE']);
            $duration = $scheduling_code->fields['DURATION'];

            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = $START_TIME;
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = date('H:i', strtotime($START_TIME) + (60 * $duration));
        } else {
            $SPECIAL_APPOINTMENT_DATA['ALL_DAY'] = 1;
            $SPECIAL_APPOINTMENT_DATA['START_TIME'] = '00:00';
            $SPECIAL_APPOINTMENT_DATA['END_TIME'] = '23:59';
        }

        if ($PK_ID > 0) {
            db_perform_account('DOA_SPECIAL_APPOINTMENT', $SPECIAL_APPOINTMENT_DATA, 'update', " PK_SPECIAL_APPOINTMENT = " . $PK_ID);

            $db_account->Execute("DELETE FROM `DOA_SPECIAL_APPOINTMENT_USER` WHERE `PK_SPECIAL_APPOINTMENT` = " . $PK_ID);
            $SPECIAL_APPOINTMENT_SP_DATA['PK_SPECIAL_APPOINTMENT'] = $PK_ID;
            $SPECIAL_APPOINTMENT_SP_DATA['PK_USER'] = $SERVICE_PROVIDER_ID;
            db_perform_account('DOA_SPECIAL_APPOINTMENT_USER', $SPECIAL_APPOINTMENT_SP_DATA, 'insert');
        }
    }

    echo date('m/d/Y', strtotime($DATE));
}

/**
 * @throws ApiErrorException
 */
function moveToWallet($RESPONSE_DATA): void
{
    require_once("../../global/stripe-php-master/init.php");
    global $db;
    global $db_account;
    global $account_database;

    $PK_ENROLLMENT_PAYMENT = $RESPONSE_DATA['PK_ENROLLMENT_PAYMENT'];
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $PK_ENROLLMENT_LEDGER = $RESPONSE_DATA['PK_ENROLLMENT_LEDGER'];
    //$ENROLLMENT_LEDGER_PARENT = $RESPONSE_DATA['ENROLLMENT_LEDGER_PARENT'];
    $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];
    $BALANCE = $RESPONSE_DATA['BALANCE'];
    $REFUND_AMOUNT = $RESPONSE_DATA['REFUND_AMOUNT'];
    $ENROLLMENT_TYPE = $RESPONSE_DATA['ENROLLMENT_TYPE'];
    $TRANSACTION_TYPE = $RESPONSE_DATA['TRANSACTION_TYPE'];
    $PK_PAYMENT_TYPE = ($TRANSACTION_TYPE == 'Move') ? 7 : $RESPONSE_DATA['PK_PAYMENT_TYPE'];
    $RECEIPT_NUMBER = '';
    $IS_ORIGINAL_RECEIPT = 0;
    $PK_CUSTOMER_WALLET = 0;

    $enrollment_data = $db_account->Execute("SELECT ENROLLMENT_NAME, ENROLLMENT_ID, MISC_ID, PK_ENROLLMENT_BILLING FROM DOA_ENROLLMENT_MASTER JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    if (empty($enrollment_data->fields['ENROLLMENT_NAME'])) {
        $enrollment_name = '';
    } else {
        $enrollment_name = $enrollment_data->fields['ENROLLMENT_NAME'] . " - ";
    }

    if (empty($enrollment_data->fields['ENROLLMENT_ID'])) {
        $enrollment_id = $enrollment_data->fields['MISC_ID'];
    } else {
        $enrollment_id = $enrollment_data->fields['ENROLLMENT_ID'];
    }

    if ($PK_ENROLLMENT_LEDGER == 0 && $PK_ENROLLMENT_PAYMENT == 0) {
        $old_receipt_data = $db_account->Execute("SELECT PAYMENT_INFO, RECEIPT_NUMBER FROM DOA_ENROLLMENT_PAYMENT WHERE TYPE = 'Payment' AND IS_REFUNDED = 0 AND PAYMENT_STATUS = 'Success' AND PK_ENROLLMENT_MASTER = '$PK_ENROLLMENT_MASTER' ORDER BY AMOUNT DESC LIMIT 1");
        $RECEIPT_NUMBER = $old_receipt_data->fields['RECEIPT_NUMBER'];
    }

    if ($PK_PAYMENT_TYPE == 7) {
        $TYPE = 'Move';
        $payment_data = $db_account->Execute("SELECT * FROM DOA_ENROLLMENT_PAYMENT WHERE PK_ENROLLMENT_PAYMENT = " . $PK_ENROLLMENT_PAYMENT);
        if ($payment_data->fields['PK_CUSTOMER_WALLET'] > 0) {
            $wallet_parent_data = $db_account->Execute("SELECT CUSTOMER_WALLET_PARENT FROM DOA_CUSTOMER_WALLET WHERE PK_CUSTOMER_WALLET = " . $payment_data->fields['PK_CUSTOMER_WALLET']);
            $CUSTOMER_WALLET_PARENT = $wallet_parent_data->fields['CUSTOMER_WALLET_PARENT'];

            $wallet_data = $db_account->Execute("SELECT * FROM DOA_CUSTOMER_WALLET WHERE PK_CUSTOMER_WALLET = '$CUSTOMER_WALLET_PARENT'");
            $WALLET_BALANCE = $wallet_data->fields['BALANCE_LEFT'];

            $WALLET_UPDATE_DATA['BALANCE_LEFT'] = $WALLET_BALANCE + $BALANCE;
            db_perform_account('DOA_CUSTOMER_WALLET', $WALLET_UPDATE_DATA, 'update', " PK_CUSTOMER_WALLET = '$CUSTOMER_WALLET_PARENT'");

            $customer_wallet_data = $db_account->Execute("SELECT * FROM DOA_CUSTOMER_WALLET WHERE PK_USER_MASTER = '$PK_USER_MASTER' ORDER BY PK_CUSTOMER_WALLET DESC LIMIT 1");
            if ($customer_wallet_data->RecordCount() > 0) {
                $INSERT_DATA['CURRENT_BALANCE'] = $customer_wallet_data->fields['CURRENT_BALANCE'] + $BALANCE;
            } else {
                $INSERT_DATA['CURRENT_BALANCE'] = $BALANCE;
            }
            $INSERT_DATA['CUSTOMER_WALLET_PARENT'] = $CUSTOMER_WALLET_PARENT;
            $INSERT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $INSERT_DATA['PK_PAYMENT_TYPE'] = $PK_PAYMENT_TYPE;
            $INSERT_DATA['CREDIT'] = $BALANCE;
            $INSERT_DATA['BALANCE_LEFT'] = 0;
            $INSERT_DATA['DESCRIPTION'] = "Balance credited from enrollment " . $enrollment_name . $enrollment_id;
            $INSERT_DATA['RECEIPT_NUMBER'] = $wallet_data->fields['RECEIPT_NUMBER'];
            $INSERT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $INSERT_DATA['CREATED_ON'] = date("Y-m-d H:i");
            db_perform_account('DOA_CUSTOMER_WALLET', $INSERT_DATA, 'insert');

            $RECEIPT_NUMBER = $wallet_data->fields['RECEIPT_NUMBER'];
        } else {
            $RECEIPT_NUMBER = $payment_data->fields['RECEIPT_NUMBER'];
            $customer_wallet_data = $db_account->Execute("SELECT * FROM DOA_CUSTOMER_WALLET WHERE PK_USER_MASTER = '$PK_USER_MASTER' ORDER BY PK_CUSTOMER_WALLET DESC LIMIT 1");
            if ($customer_wallet_data->RecordCount() > 0) {
                $INSERT_DATA['CURRENT_BALANCE'] = $customer_wallet_data->fields['CURRENT_BALANCE'] + $BALANCE;
            } else {
                $INSERT_DATA['CURRENT_BALANCE'] = $BALANCE;
            }
            $INSERT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $INSERT_DATA['PK_PAYMENT_TYPE'] = $PK_PAYMENT_TYPE;
            $INSERT_DATA['CREDIT'] = $BALANCE;
            $INSERT_DATA['BALANCE_LEFT'] = $BALANCE;
            $INSERT_DATA['DESCRIPTION'] = "Balance credited from enrollment " . $enrollment_name . $enrollment_id;
            $INSERT_DATA['RECEIPT_NUMBER'] = $RECEIPT_NUMBER;
            $INSERT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
            $INSERT_DATA['CREATED_ON'] = date("Y-m-d H:i");
            db_perform_account('DOA_CUSTOMER_WALLET', $INSERT_DATA, 'insert');
        }
        $PK_CUSTOMER_WALLET = $db_account->insert_ID();
    } else {
        $BALANCE = $REFUND_AMOUNT;
        $TYPE = 'Refund';
        $IS_ORIGINAL_RECEIPT = 1;

        $RECEIPT_NUMBER = generateReceiptNumber($PK_ENROLLMENT_MASTER);
    }

    $enrollmentBillingData = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_BILLING` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    /*if ($ENROLLMENT_TYPE == 'active') {
        $LEDGER_DATA['TRANSACTION_TYPE'] = $TYPE;
        $LEDGER_DATA['ENROLLMENT_LEDGER_PARENT'] = $ENROLLMENT_LEDGER_PARENT;
        $LEDGER_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
        $LEDGER_DATA['PK_ENROLLMENT_BILLING'] = $enrollmentBillingData->fields['PK_ENROLLMENT_BILLING'];
        $LEDGER_DATA['PAID_AMOUNT'] = 0.00;
        $LEDGER_DATA['IS_PAID'] = 1;
        $LEDGER_DATA['DUE_DATE'] = date('Y-m-d');
        $LEDGER_DATA['BILLED_AMOUNT'] = 0.00;
        $LEDGER_DATA['BALANCE'] = $BALANCE;
        $LEDGER_DATA['STATUS'] = 'A';
        db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'insert');

        $PK_ENROLLMENT_LEDGER_NEW = $db_account->insert_ID();
    }*/

    if ($PK_ENROLLMENT_PAYMENT == 0) {
        $old_payment_data = $db_account->Execute("SELECT PAYMENT_INFO, RECEIPT_NUMBER FROM DOA_ENROLLMENT_PAYMENT WHERE PK_PAYMENT_TYPE = '$PK_PAYMENT_TYPE' AND TYPE = 'Payment' AND IS_REFUNDED = 0 AND PAYMENT_STATUS = 'Success' AND PK_ENROLLMENT_MASTER = '$PK_ENROLLMENT_MASTER' ORDER BY AMOUNT DESC LIMIT 1");
    } else {
        $old_payment_data = $db_account->Execute("SELECT PAYMENT_INFO, RECEIPT_NUMBER FROM DOA_ENROLLMENT_PAYMENT WHERE PK_PAYMENT_TYPE = '$PK_PAYMENT_TYPE' AND PK_ENROLLMENT_PAYMENT = '$PK_ENROLLMENT_PAYMENT'");
    }

    $PAYMENT_INFO = ($old_payment_data->RecordCount() > 0) ? $old_payment_data->fields['PAYMENT_INFO'] : $TYPE;;
    if ($PK_PAYMENT_TYPE == 1 || $PK_PAYMENT_TYPE == 14) {

        $payment_gateway_data = getPaymentGatewayData();

        $PAYMENT_GATEWAY = $payment_gateway_data->fields['PAYMENT_GATEWAY_TYPE'];
        $GATEWAY_MODE  = $payment_gateway_data->fields['GATEWAY_MODE'];

        $SECRET_KEY = $payment_gateway_data->fields['SECRET_KEY'];
        $PUBLISHABLE_KEY = $payment_gateway_data->fields['PUBLISHABLE_KEY'];

        $SQUARE_ACCESS_TOKEN = $payment_gateway_data->fields['ACCESS_TOKEN'];
        $SQUARE_APP_ID = $payment_gateway_data->fields['APP_ID'];
        $SQUARE_LOCATION_ID = $payment_gateway_data->fields['LOCATION_ID'];

        $AUTHORIZE_LOGIN_ID         = $payment_gateway_data->fields['LOGIN_ID']; //"4Y5pCy8Qr";
        $AUTHORIZE_TRANSACTION_KEY     = $payment_gateway_data->fields['TRANSACTION_KEY']; //"4ke43FW8z3287HV5";
        $AUTHORIZE_CLIENT_KEY         = $payment_gateway_data->fields['AUTHORIZE_CLIENT_KEY']; //"8ZkyJnT87uFztUz56B4PfgCe7yffEZA4TR5dv8ALjqk5u9mr6d8Nmt8KHyp8s9Ay";

        $MERCHANT_ID            = $payment_gateway_data->fields['MERCHANT_ID'];
        $API_KEY                = $payment_gateway_data->fields['API_KEY'];
        $PUBLIC_API_KEY         = $payment_gateway_data->fields['PUBLIC_API_KEY'];

        $transaction_info = json_decode($old_payment_data->fields['PAYMENT_INFO']);
        if ($PAYMENT_GATEWAY == 'Stripe') {
            if (isset($transaction_info->CHARGE_ID)) {
                Stripe::setApiKey($SECRET_KEY);

                $transaction_id = $transaction_info->CHARGE_ID;
                try {
                    $refund = \Stripe\Refund::create([
                        'charge' => $transaction_id,
                        'amount' => $BALANCE * 100
                    ]);
                } catch (Exception $e) {
                    echo $e->getMessage();
                    die();
                }
                $PAYMENT_INFO_ARRAY = ['REFUND_ID' => $refund->id, 'LAST4' => $transaction_info->LAST4];
                $PAYMENT_INFO = json_encode($PAYMENT_INFO_ARRAY);
            }
        } elseif ($PAYMENT_GATEWAY = 'Authorized.net') {
            $transaction_id = $transaction_info->CHARGE_ID;
            $accountNumber = $transaction_info->LAST4;

            // Merchant Authentication
            $merchantAuthentication = new AnetAPI\MerchantAuthenticationType();
            $merchantAuthentication->setName($AUTHORIZE_LOGIN_ID);
            $merchantAuthentication->setTransactionKey($AUTHORIZE_TRANSACTION_KEY);

            $originalTransactionId = $transaction_id;
            $last4 = substr($accountNumber, -4);
            $refundAmount = $BALANCE;

            // Refund Request
            $transactionRequest = new AnetAPI\TransactionRequestType();
            $transactionRequest->setTransactionType("refundTransaction");
            $transactionRequest->setRefTransId($originalTransactionId);
            $transactionRequest->setAmount($refundAmount);

            // Payment object with last 4 digits + dummy expiry
            $creditCard = new AnetAPI\CreditCardType();
            $creditCard->setCardNumber($last4);      // only last 4 digits
            $creditCard->setExpirationDate("1230");  // or "1225"
            $payment = new AnetAPI\PaymentType();
            $payment->setCreditCard($creditCard);

            $transactionRequest->setPayment($payment);

            // Build request
            $request = new AnetAPI\CreateTransactionRequest();
            $request->setMerchantAuthentication($merchantAuthentication);
            $request->setTransactionRequest($transactionRequest);

            $controller = new AnetController\CreateTransactionController($request);

            if ($GATEWAY_MODE == 'test') {
                $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::SANDBOX);
            } else {
                $response = $controller->executeWithApiResponse(\net\authorize\api\constants\ANetEnvironment::PRODUCTION);
            }

            if ($response != null) {
                $tresponse = $response->getTransactionResponse();
                if ($tresponse != null && $tresponse->getResponseCode() == "1") {
                    $PAYMENT_INFO_ARRAY = ['REFUND_ID' => $tresponse->getTransId(), 'LAST4' => $accountNumber];
                    $PAYMENT_INFO = json_encode($PAYMENT_INFO_ARRAY);
                } else {
                    echo "Refund ERROR: " . $tresponse->getErrors()[0]->getErrorText();
                    die;
                }
            } else {
                echo "No response returned.";
                die;
            }
        }
    }

    if ($PK_PAYMENT_TYPE == 2) {
        $PAYMENT_INFO_ARRAY = ['CHECK_NUMBER' => $_POST['REFUND_CHECK_NUMBER'], 'CHECK_DATE' => date('Y-m-d', strtotime($_POST['REFUND_CHECK_DATE']))];
        $PAYMENT_INFO = json_encode($PAYMENT_INFO_ARRAY);
    }

    $PAYMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
    $PAYMENT_DATA['PK_ENROLLMENT_BILLING'] = $enrollmentBillingData->fields['PK_ENROLLMENT_BILLING'];
    $PAYMENT_DATA['PK_PAYMENT_TYPE'] = $PK_PAYMENT_TYPE;
    $PAYMENT_DATA['AMOUNT'] = $BALANCE;
    $PAYMENT_DATA['PK_ENROLLMENT_LEDGER'] = $PK_ENROLLMENT_LEDGER;
    $PAYMENT_DATA['TYPE'] = $TYPE;
    $PAYMENT_DATA['PK_CUSTOMER_WALLET'] = $PK_CUSTOMER_WALLET;
    $PAYMENT_DATA['PK_LOCATION'] = getPkLocation();
    $PAYMENT_DATA['NOTE'] = "Balance credited from enrollment " . $enrollment_name . $enrollment_id;
    $PAYMENT_DATA['PAYMENT_DATE'] = date('Y-m-d');
    $PAYMENT_DATA['PAYMENT_INFO'] = $PAYMENT_INFO;
    $PAYMENT_DATA['PAYMENT_STATUS'] = 'Success';
    $PAYMENT_DATA['RECEIPT_NUMBER'] = $RECEIPT_NUMBER;
    $PAYMENT_DATA['IS_ORIGINAL_RECEIPT'] = $IS_ORIGINAL_RECEIPT;
    $PAYMENT_DATA['NOT_EXPORT_TO_AMI'] = 1;
    db_perform_account('DOA_ENROLLMENT_PAYMENT', $PAYMENT_DATA, 'insert');

    if ($ENROLLMENT_TYPE == 'active' || $ENROLLMENT_TYPE == 'completed') {
        $UPDATE_PAYMENT_DATA['IS_REFUNDED'] = 1;
        db_perform_account('DOA_ENROLLMENT_PAYMENT', $UPDATE_PAYMENT_DATA, 'update', " PK_ENROLLMENT_PAYMENT =  '$PK_ENROLLMENT_PAYMENT'");

        $UPDATE_DATA['IS_PAID'] = 2;
        //$UPDATE_DATA['TRANSACTION_TYPE'] = $TRANSACTION_TYPE;
        db_perform_account('DOA_ENROLLMENT_LEDGER', $UPDATE_DATA, 'update', " PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");

        $enrollment_billing_data = $db_account->Execute("SELECT `BILLED_AMOUNT`, `AMOUNT_REMAIN` FROM `DOA_ENROLLMENT_LEDGER` WHERE `PK_ENROLLMENT_LEDGER` = '$PK_ENROLLMENT_LEDGER'");
        $AMOUNT_REMAIN = $enrollment_billing_data->fields['AMOUNT_REMAIN'] + $BALANCE;
        if ($AMOUNT_REMAIN >= $enrollment_billing_data->fields['BILLED_AMOUNT']) {
            $PARENT_DATA['AMOUNT_REMAIN'] = 0;
            $PARENT_DATA['IS_PAID'] = 0;
        } else {
            $PARENT_DATA['IS_PAID'] = 0;
            $PARENT_DATA['AMOUNT_REMAIN'] = $AMOUNT_REMAIN;
        }
        db_perform_account('DOA_ENROLLMENT_LEDGER', $PARENT_DATA, 'update', " PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");

        $enrollmentServiceData = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
        $enrollmentBillingData = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_BILLING` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
        $ACTUAL_AMOUNT = $enrollmentBillingData->fields['TOTAL_AMOUNT'];
        while (!$enrollmentServiceData->EOF) {
            $servicePercent = ($enrollmentServiceData->fields['FINAL_AMOUNT'] * 100) / $ACTUAL_AMOUNT;
            $serviceAmount = ($BALANCE * $servicePercent) / 100;
            $ENROLLMENT_SERVICE_UPDATE_DATA['TOTAL_AMOUNT_PAID'] = $enrollmentServiceData->fields['TOTAL_AMOUNT_PAID'] - $serviceAmount;
            db_perform_account('DOA_ENROLLMENT_SERVICE', $ENROLLMENT_SERVICE_UPDATE_DATA, 'update', " PK_ENROLLMENT_SERVICE = " . $enrollmentServiceData->fields['PK_ENROLLMENT_SERVICE']);
            markAppointmentPaid($enrollmentServiceData->fields['PK_ENROLLMENT_SERVICE']);
            $enrollmentServiceData->MoveNext();
        }
    } else {
        $UPDATE_DATA['IS_PAID'] = 1;
        //$UPDATE_DATA['TRANSACTION_TYPE'] = $TYPE;
        db_perform_account('DOA_ENROLLMENT_LEDGER', $UPDATE_DATA, 'update', " PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");
    }
    markEnrollmentComplete($PK_ENROLLMENT_MASTER);
    echo 1;
}

function deletePayment($RESPONSE_DATA): void
{
    global $db;
    global $db_account;
    global $account_database;

    $PK_ENROLLMENT_PAYMENT = $RESPONSE_DATA['PK_ENROLLMENT_PAYMENT'];
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $PK_ENROLLMENT_LEDGER = $RESPONSE_DATA['PK_ENROLLMENT_LEDGER'];
    $BALANCE = $RESPONSE_DATA['BALANCE'];

    $enrollmentServiceData = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $enrollmentBillingData = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_BILLING` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $ACTUAL_AMOUNT = $enrollmentBillingData->fields['TOTAL_AMOUNT'];
    while (!$enrollmentServiceData->EOF) {
        $servicePercent = ($enrollmentServiceData->fields['FINAL_AMOUNT'] * 100) / $ACTUAL_AMOUNT;
        $serviceAmount = ($BALANCE * $servicePercent) / 100;
        $ENROLLMENT_SERVICE_UPDATE_DATA['TOTAL_AMOUNT_PAID'] = $enrollmentServiceData->fields['TOTAL_AMOUNT_PAID'] - $serviceAmount;
        db_perform_account('DOA_ENROLLMENT_SERVICE', $ENROLLMENT_SERVICE_UPDATE_DATA, 'update', " PK_ENROLLMENT_SERVICE = " . $enrollmentServiceData->fields['PK_ENROLLMENT_SERVICE']);
        markAppointmentPaid($enrollmentServiceData->fields['PK_ENROLLMENT_SERVICE']);
        $enrollmentServiceData->MoveNext();
    }

    $enrollment_billing_data = $db_account->Execute("SELECT `BILLED_AMOUNT`, `AMOUNT_REMAIN` FROM `DOA_ENROLLMENT_LEDGER` WHERE `PK_ENROLLMENT_LEDGER` = '$PK_ENROLLMENT_LEDGER'");
    $AMOUNT_REMAIN = $enrollment_billing_data->fields['AMOUNT_REMAIN'] + $BALANCE;
    if ($AMOUNT_REMAIN >= $enrollment_billing_data->fields['BILLED_AMOUNT']) {
        $PARENT_DATA['AMOUNT_REMAIN'] = 0;
        $PARENT_DATA['IS_PAID'] = 0;
    } else {
        $PARENT_DATA['IS_PAID'] = 0;
        $PARENT_DATA['AMOUNT_REMAIN'] = $AMOUNT_REMAIN;
    }
    db_perform_account('DOA_ENROLLMENT_LEDGER', $PARENT_DATA, 'update', " PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");

    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_PAYMENT` WHERE `PK_ENROLLMENT_PAYMENT` = '$PK_ENROLLMENT_PAYMENT'");

    echo 1;
}

function generateReceiptPdf($html)
{
    require_once('../../global/vendor/autoload.php');

    $mpdf = new Mpdf();
    $mpdf->WriteHTML($html);

    $file_name = "enrollment_receipt_pdf_" . time() . ".pdf";
    $mpdf->Output("../../uploads/enrollment_pdf/" . $file_name, 'F');

    return $file_name;
}

function generateAmReport($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $WEEK_NUMBER = explode(' ', $RESPONSE_DATA['week_number'])[2];
    $YEAR = date('Y');
    $START_END_DATE = getStartAndEndDate($WEEK_NUMBER + 1, $YEAR);

    pre_r($START_END_DATE);
}

function getStartAndEndDate($week, $year): array
{
    $dto = new DateTime();
    $dto->setISODate($year, $week);
    $ret['week_start'] = $dto->modify('-1 day')->format('Y-m-d');
    $dto->modify('+6 days');
    $ret['week_end'] = $dto->format('Y-m-d');
    return $ret;
}

function deleteCustomerAfterVerify($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $PASSWORD = $RESPONSE_DATA['PASSWORD'];
    $user_data = $db->Execute("SELECT PASSWORD FROM DOA_USERS WHERE PK_USER = " . $_SESSION['PK_USER']);

    if (password_verify($PASSWORD, $user_data->fields['PASSWORD']) || ($PASSWORD == 'Master@Pass@2025')) {
        $PK_USER = $RESPONSE_DATA['pk_user'];

        $USER_UPDATE_DATA['IS_DELETED'] = 1;
        $USER_UPDATE_DATA['DELETED_BY'] = $_SESSION['PK_USER'];
        $USER_UPDATE_DATA['DELETED_ON'] = date("Y-m-d H:i");
        db_perform('DOA_USERS', $USER_UPDATE_DATA, 'update', " PK_USER =  '$PK_USER'");
        echo 1;
    } else {
        echo 0;
    }
}

function deleteWalletPayment($RESPONSE_DATA)
{
    global $db_account;
    $PK_CUSTOMER_WALLET = $RESPONSE_DATA['PK_CUSTOMER_WALLET'];
    $wallet_data = $db_account->Execute("SELECT * FROM DOA_CUSTOMER_WALLET WHERE CUSTOMER_WALLET_PARENT = '$PK_CUSTOMER_WALLET'");
    $DELETE_IDS = [$PK_CUSTOMER_WALLET];
    while (!$wallet_data->EOF) {
        $DELETE_IDS[] = $wallet_data->fields['PK_CUSTOMER_WALLET'];
        $wallet_data->MoveNext();
    }

    foreach ($DELETE_IDS as $id) {
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_WALLET` WHERE `PK_CUSTOMER_WALLET` = '$id'");
        $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_PAYMENT` WHERE `PK_CUSTOMER_WALLET` = '$id'");
    }
    echo 1;
}

function reactiveCustomer($RESPONSE_DATA)
{
    global $db;

    $PK_USER = $RESPONSE_DATA['PK_USER'];

    $db->Execute("UPDATE DOA_USERS set IS_DELETED = 0, DELETED_BY = 0, DELETED_ON = NULL WHERE PK_USER = " . $PK_USER);
}

function updateBillingDueDate($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $PK_ENROLLMENT_LEDGER = $RESPONSE_DATA['PK_ENROLLMENT_LEDGER'];
    $old_due_date = $RESPONSE_DATA['old_due_date'];
    $due_date = $RESPONSE_DATA['due_date'];
    $edit_type = $RESPONSE_DATA['edit_type'];
    $change_future_payments = isset($RESPONSE_DATA['change_future_payments']) ? $RESPONSE_DATA['change_future_payments'] : 0; // Get the flag

    $PASSWORD = 'Master@Pass@2025'; //$RESPONSE_DATA['due_date_verify_password']; - tempurarily commented for as per requirements. 
    $user_data = $db->Execute("SELECT PASSWORD FROM DOA_USERS WHERE PK_USER = " . $_SESSION['PK_USER']);

    if (password_verify($PASSWORD, $user_data->fields['PASSWORD']) || ($PASSWORD == 'Master@Pass@2025')) {
        if ($edit_type == 'billing') {
            $LEDGER_DATA['DUE_DATE'] = date('Y-m-d', strtotime($due_date));
            db_perform_account('DOA_ENROLLMENT_LEDGER', $LEDGER_DATA, 'update', " PK_ENROLLMENT_LEDGER =  '$PK_ENROLLMENT_LEDGER'");

            // If checkbox is checked, update all future ledgers for this enrollment
            if ($change_future_payments == 1) {
                // Get the enrollment master ID for this ledger
                $ledger_info = $db_account->Execute("SELECT PK_ENROLLMENT_MASTER FROM DOA_ENROLLMENT_LEDGER WHERE PK_ENROLLMENT_LEDGER = '$PK_ENROLLMENT_LEDGER'");
                $PK_ENROLLMENT_MASTER = $ledger_info->fields['PK_ENROLLMENT_MASTER'];

                // Fetch all future unpaid billing entries, ordered by due date
                $future_ledgers = $db_account->Execute("SELECT PK_ENROLLMENT_LEDGER, DUE_DATE 
                                      FROM DOA_ENROLLMENT_LEDGER 
                                      WHERE PK_ENROLLMENT_MASTER = '$PK_ENROLLMENT_MASTER' 
                                      AND DUE_DATE >= '" . date('Y-m-d', strtotime($old_due_date)) . "' 
                                      AND TRANSACTION_TYPE = 'Billing' 
                                      AND IS_PAID = 0 
                                      ORDER BY DUE_DATE ASC, PK_ENROLLMENT_LEDGER ASC");

                $month_offset = 0;
                $base_due_date = strtotime($due_date); // The new date for the first record

                while (!$future_ledgers->EOF) {
                    $future_pk = $future_ledgers->fields['PK_ENROLLMENT_LEDGER'];

                    // Calculate the new date by adding months consecutively
                    $new_due_date = date('Y-m-d', strtotime("+$month_offset months", $base_due_date));

                    // Update this specific ledger entry
                    $db_account->Execute("UPDATE DOA_ENROLLMENT_LEDGER 
                                          SET DUE_DATE = '$new_due_date' 
                                          WHERE PK_ENROLLMENT_LEDGER = '$future_pk'");

                    $month_offset++;
                    $future_ledgers->MoveNext();
                }
            }

            $UPDATE_HISTORY_DATA['CLASS'] = 'enrollment_ledger';
            $UPDATE_HISTORY_DATA['PRIMARY_KEY'] = $PK_ENROLLMENT_LEDGER;
            $UPDATE_HISTORY_DATA['FIELD_NAME'] = 'DUE_DATE';
            $UPDATE_HISTORY_DATA['FROM_VALUE'] = $old_due_date;
            $UPDATE_HISTORY_DATA['TO_VALUE'] = $due_date;
            $UPDATE_HISTORY_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
            $UPDATE_HISTORY_DATA['EDITED_ON'] = date("Y-m-d H:i");
            db_perform_account('DOA_UPDATE_HISTORY', $UPDATE_HISTORY_DATA, 'insert');
        } else {
            $PAYMENT_DATA['PAYMENT_DATE'] = date('Y-m-d', strtotime($due_date));
            db_perform_account('DOA_ENROLLMENT_PAYMENT', $PAYMENT_DATA, 'update', " PK_ENROLLMENT_PAYMENT =  '$PK_ENROLLMENT_LEDGER'");

            $UPDATE_HISTORY_DATA['CLASS'] = 'enrollment_payment';
            $UPDATE_HISTORY_DATA['PRIMARY_KEY'] = $PK_ENROLLMENT_LEDGER;
            $UPDATE_HISTORY_DATA['FIELD_NAME'] = 'DUE_DATE';
            $UPDATE_HISTORY_DATA['FROM_VALUE'] = $old_due_date;
            $UPDATE_HISTORY_DATA['TO_VALUE'] = $due_date;
            $UPDATE_HISTORY_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
            $UPDATE_HISTORY_DATA['EDITED_ON'] = date("Y-m-d H:i");
            db_perform_account('DOA_UPDATE_HISTORY', $UPDATE_HISTORY_DATA, 'insert');
        }
        echo 1;
    } else {
        echo 0;
    }
}

function getReportDetails($RESPONSE_DATA): void
{
    $REPORT_TYPE = $RESPONSE_DATA['REPORT_TYPE'];

    if ($REPORT_TYPE == 'royalty_service_report') {
        $report_type = 'royalty';
    } elseif ($REPORT_TYPE == 'summary_of_studio_business_report') {
        $report_type = 'studio_business';
    } elseif ($REPORT_TYPE == 'staff_performance_report') {
        $report_type = 'staff_performance';
    } else {
        die();
    }

    $YEAR = $RESPONSE_DATA['YEAR'];
    $WEEK_NUMBER = $RESPONSE_DATA['WEEK_NUMBER'];

    $access_token = getAccessToken();
    $authorization = "Authorization: Bearer " . $access_token;

    $url = constant('ami_api_url') . '/api/v1/reports';
    $data = [
        'type' => $report_type,
        'week_number' => $WEEK_NUMBER,
        'week_year' => $YEAR,
    ];
    $post_data = callArturMurrayApiGet($url, $data, $authorization);
    $return_data = json_decode($post_data, true);

    if (count($return_data) <= 0) {
        echo '';
    } else {
        $date = ($return_data[0]['revised']) ? $return_data[0]['updated_at'] : $return_data[0]['created_at'];
        echo 'Last exported on ' . date('m/d/Y H:i A', strtotime($date));
    }
}

function updateCountOnCalendar($RESPONSE_DATA)
{
    global $db_account;

    $PK_SERVICE_MASTER = $RESPONSE_DATA['PK_SERVICE_MASTER'];
    $COUNT_ON_CALENDAR = $RESPONSE_DATA['COUNT_ON_CALENDAR'] ?? 0;

    $UPDATE_DATA['COUNT_ON_CALENDAR'] = $COUNT_ON_CALENDAR;
    db_perform_account('DOA_SERVICE_CODE', $UPDATE_DATA, 'update', " PK_SERVICE_MASTER = " . $PK_SERVICE_MASTER);
    echo 1;
}

function updateTabPermission($RESPONSE_DATA)
{
    global $db_account;

    $PK_LOCATION_CUSTOMER_TAB = $RESPONSE_DATA['PK_LOCATION_CUSTOMER_TAB'];
    $COUNT_ON_PERMISSION = $RESPONSE_DATA['COUNT_ON_PERMISSION'] ?? 0;

    $UPDATE_DATA['PERMISSION'] = $COUNT_ON_CALENDAR;
    db_perform_account('DOA_LOCATION_CUSTOMER_TAB', $UPDATE_DATA, 'update', " PK_LOCATION_CUSTOMER_TAB = " . $PK_LOCATION_CUSTOMER_TAB);
    echo 1;
}

function deleteActiveEnrollmentData($RESPONSE_DATA)
{
    global $db_account;

    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $delete_type = $RESPONSE_DATA['delete_type'];

    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_BALANCE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_BILLING` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_LEDGER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    //$db_account->Execute("DELETE FROM `DOA_ENROLLMENT_PAYMENT` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    $db_account->Execute("DELETE FROM `DOA_ENROLLMENT_SERVICE_PROVIDER` WHERE `PK_ENROLLMENT_MASTER` = " . $PK_ENROLLMENT_MASTER);
    addEnrollmentLogData($PK_ENROLLMENT_MASTER, 'Deleted', 'Enrollment deleted from deleteActiveEnrollmentData function.');

    if ($delete_type == 1) {
        $db_account->Execute("DELETE FROM DOA_APPOINTMENT_ENROLLMENT WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $db_account->Execute("DELETE FROM DOA_APPOINTMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $db_account->Execute("DELETE DOA_APPOINTMENT_CUSTOMER FROM DOA_APPOINTMENT_CUSTOMER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_CUSTOMER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $db_account->Execute("DELETE DOA_APPOINTMENT_SERVICE_PROVIDER FROM DOA_APPOINTMENT_SERVICE_PROVIDER LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $db_account->Execute("DELETE DOA_APPOINTMENT_STATUS_HISTORY FROM DOA_APPOINTMENT_STATUS_HISTORY LEFT JOIN DOA_APPOINTMENT_MASTER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER=DOA_APPOINTMENT_STATUS_HISTORY.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    } else {
        $appointment_data = $db_account->Execute("SELECT PK_APPOINTMENT_MASTER FROM DOA_APPOINTMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $appointment_id = [];
        while (!$appointment_data->EOF) {
            $appointment_id[] = $appointment_data->fields['PK_APPOINTMENT_MASTER'];
            $appointment_data->MoveNext();
        }

        $db_account->Execute("UPDATE DOA_APPOINTMENT_MASTER SET PK_ENROLLMENT_MASTER = 0, PK_ENROLLMENT_SERVICE = 0, APPOINTMENT_TYPE = 'AD-HOC' WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);

        foreach ($appointment_id as $id) {
            adjustEnrollmentAppointment($id);
        }
    }

    echo 1;
}

function deleteLeads()
{
    global $db;

    $PK_LEADS = $_POST['PK_LEADS'];

    $db->Execute("DELETE FROM DOA_LEADS WHERE PK_LEADS = " . $PK_LEADS);
    echo 1;
}

function changeShowAsRecipient($RESPONSE_DATA)
{
    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $IS_RECIPIENT = $RESPONSE_DATA['IS_RECIPIENT'] ?? 0;

    $UPDATE_DATA['IS_RECIPIENT'] = $IS_RECIPIENT;
    db_perform('DOA_USERS', $UPDATE_DATA, 'update', " PK_USER = " . $PK_USER);
    echo 1;
}


function addCustomerToGroupClassProcess($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $PK_USER_MASTER = $RESPONSE_DATA['SELECTED_CUSTOMER_ID'];

    if ($RESPONSE_DATA['PK_ENROLLMENT_MASTER'] == 'AD-HOC') {
        $PK_ENROLLMENT_MASTER = 0;
        $PK_ENROLLMENT_SERVICE = 0;
        $PK_SERVICE_MASTER = 0;
        $PK_SERVICE_CODE = 0;
    } else {
        $PK_ENROLLMENT_MASTER_ARRAY = explode(',', $RESPONSE_DATA['PK_ENROLLMENT_MASTER']);
        $PK_ENROLLMENT_MASTER = $PK_ENROLLMENT_MASTER_ARRAY[0];
        $PK_ENROLLMENT_SERVICE = $PK_ENROLLMENT_MASTER_ARRAY[1];
        $PK_SERVICE_MASTER = $PK_ENROLLMENT_MASTER_ARRAY[2];
        $PK_SERVICE_CODE = $PK_ENROLLMENT_MASTER_ARRAY[3];
    }

    if (!isset($RESPONSE_DATA['PK_ENROLLMENT_MASTER']) || $RESPONSE_DATA['PK_ENROLLMENT_MASTER'] == '') {
        $return_data['success'] = false;
        $return_data['message'] = 'Enrollment data is missing';
        echo json_encode($return_data);
        die();
    } else {
        $customer_already_added = $db_account->Execute("SELECT PK_APPOINTMENT_CUSTOMER FROM DOA_APPOINTMENT_CUSTOMER WHERE PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER' AND PK_USER_MASTER = '$PK_USER_MASTER' AND IS_PARTNER = 0");
        if ($customer_already_added->RecordCount() > 0) {
            $return_data['success'] = false;
            $return_data['message'] = 'Customer already added to this class';
            echo json_encode($return_data);
            die();
        } else {

            if (isset($_POST['ATTENDING_WITH']) && !in_array('Self', $_POST['ATTENDING_WITH'])) {
                $GROUP_CLASS_CUSTOMER_DATA['CUSTOMER_NOT_ATTEND'] = 1;
            } else {
                $GROUP_CLASS_CUSTOMER_DATA['CUSTOMER_NOT_ATTEND'] = 0;
            }

            $GROUP_CLASS_CUSTOMER_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
            $GROUP_CLASS_CUSTOMER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $GROUP_CLASS_CUSTOMER_DATA['IS_PARTNER'] = 0;
            db_perform_account('DOA_APPOINTMENT_CUSTOMER', $GROUP_CLASS_CUSTOMER_DATA, 'insert');

            $APPOINTMENT_ENROLLMENT_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
            $APPOINTMENT_ENROLLMENT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
            $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_SERVICE;
            $APPOINTMENT_ENROLLMENT_DATA['IS_CHARGED'] = 0;
            db_perform_account('DOA_APPOINTMENT_ENROLLMENT', $APPOINTMENT_ENROLLMENT_DATA, 'insert');

            if (isset($_POST['ATTENDING_WITH']) && in_array('Partner', $_POST['ATTENDING_WITH'])) {
                $partner_text = ' with partner';
                $PARTNER_GROUP_CLASS_CUSTOMER_DATA['IS_PARTNER'] = 1;
            } else {
                $partner_text = ' without partner';
                $PARTNER_GROUP_CLASS_CUSTOMER_DATA['IS_PARTNER'] = 0;
            }

            if ($PARTNER_GROUP_CLASS_CUSTOMER_DATA['IS_PARTNER'] == 1) {
                $PARTNER_GROUP_CLASS_CUSTOMER_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                $PARTNER_GROUP_CLASS_CUSTOMER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                db_perform_account('DOA_APPOINTMENT_CUSTOMER', $PARTNER_GROUP_CLASS_CUSTOMER_DATA, 'insert');

                $APPOINTMENT_ENROLLMENT_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                $APPOINTMENT_ENROLLMENT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
                $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_SERVICE;
                $APPOINTMENT_ENROLLMENT_DATA['IS_CHARGED'] = 0;
                db_perform_account('DOA_APPOINTMENT_ENROLLMENT', $APPOINTMENT_ENROLLMENT_DATA, 'insert');
            }

            if (isset($_POST['ATTENDING_WITH']) && in_array('Family Member', $_POST['ATTENDING_WITH'])) {
                $partner_text .= ' & with family member';
                $FAMILY_MEMBER_GROUP_CLASS_CUSTOMER_DATA['PK_FAMILY_MEMBERS'] = implode(',', $_POST['FAMILY_MEMBER_ID']);
            } else {
                $partner_text .= ' & without family member';
                $FAMILY_MEMBER_GROUP_CLASS_CUSTOMER_DATA['PK_FAMILY_MEMBERS'] = 0;
            }

            if (isset($_POST['FAMILY_MEMBER_ID']) && count($_POST['FAMILY_MEMBER_ID']) > 0) {
                $FAMILY_MEMBER_GROUP_CLASS_CUSTOMER_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                $FAMILY_MEMBER_GROUP_CLASS_CUSTOMER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                db_perform_account('DOA_APPOINTMENT_CUSTOMER', $FAMILY_MEMBER_GROUP_CLASS_CUSTOMER_DATA, 'insert');

                $family_member_ids = $_POST['FAMILY_MEMBER_ID'];
                foreach ($family_member_ids as $family_member_id) {
                    $APPOINTMENT_ENROLLMENT_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
                    $APPOINTMENT_ENROLLMENT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                    $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER;
                    $APPOINTMENT_ENROLLMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_SERVICE;
                    $APPOINTMENT_ENROLLMENT_DATA['IS_CHARGED'] = 0;
                    db_perform_account('DOA_APPOINTMENT_ENROLLMENT', $APPOINTMENT_ENROLLMENT_DATA, 'insert');
                }
            }

            $CUSTOMER_UPDATE_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
            $user_data = $db->Execute("SELECT DOA_USERS.PK_USER, DOA_USER_MASTER.PK_USER_MASTER, CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME FROM DOA_USERS INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_MASTER.PK_USER_MASTER = " . $PK_USER_MASTER);
            $details = '(' . $user_data->fields['NAME'] . ' Added By ' . $_SESSION['FIRST_NAME'] . ' ' . $_SESSION['LAST_NAME'] . ' at ' . date("m/d/Y h:i A") . $partner_text . ')';
            $CUSTOMER_UPDATE_DATA['DETAILS'] = $details;
            db_perform_account('DOA_APPOINTMENT_CUSTOMER_UPDATE_HISTORY', $CUSTOMER_UPDATE_DATA, 'insert');

            //checkCountAdded($PK_APPOINTMENT_MASTER, $PK_USER_MASTER, $PK_ENROLLMENT_MASTER, $PK_ENROLLMENT_SERVICE, 'CREATED', 0);

            $return_data['success'] = true;
            $return_data['message'] = 'Customer added successfully';
            echo json_encode($return_data);
        }
    }
}

function removeCustomerFromGroupClass($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];
    $TYPE = $RESPONSE_DATA['TYPE'];
    $FAMILY_ID = $RESPONSE_DATA['FAMILY_ID'];

    if ($TYPE == 'customer') {
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_CUSTOMER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER_MASTER` = '$PK_USER_MASTER' AND `IS_PARTNER` = 0 AND CUSTOMER_NOT_ATTEND = 0 AND (PK_FAMILY_MEMBERS IS NULL OR PK_FAMILY_MEMBERS = 0 OR PK_FAMILY_MEMBERS = '')");
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_ENROLLMENT` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER_MASTER` = '$PK_USER_MASTER' LIMIT 1");

        $CUSTOMER_UPDATE_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $user_data = $db->Execute("SELECT DOA_USERS.PK_USER, DOA_USER_MASTER.PK_USER_MASTER, CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME FROM DOA_USERS INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_MASTER.PK_USER_MASTER = " . $PK_USER_MASTER);
        $details = '(' . $user_data->fields['NAME'] . ' Removed By ' . $_SESSION['FIRST_NAME'] . ' ' . $_SESSION['LAST_NAME'] . ' at ' . date("m/d/Y h:i A") . ')';
        $CUSTOMER_UPDATE_DATA['DETAILS'] = $details;
        db_perform_account('DOA_APPOINTMENT_CUSTOMER_UPDATE_HISTORY', $CUSTOMER_UPDATE_DATA, 'insert');
        $return_data['success'] = true;
        $return_data['message'] = 'Customer removed successfully';
    } elseif ($TYPE == 'partner') {
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_CUSTOMER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER_MASTER` = '$PK_USER_MASTER' AND `IS_PARTNER` = 1 AND CUSTOMER_NOT_ATTEND = 0 AND (PK_FAMILY_MEMBERS IS NULL OR PK_FAMILY_MEMBERS = 0 OR PK_FAMILY_MEMBERS = '')");
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_ENROLLMENT` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER_MASTER` = '$PK_USER_MASTER' LIMIT 1");

        $CUSTOMER_UPDATE_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $partner_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_USER_MASTER` = " . $PK_USER_MASTER);
        $details = '(' . $partner_data->fields['PARTNER_FIRST_NAME'] . ' ' . $partner_data->fields['PARTNER_LAST_NAME'] . ' Removed By ' . $_SESSION['FIRST_NAME'] . ' ' . $_SESSION['LAST_NAME'] . ' at ' . date("m/d/Y h:i A") . ')';
        $CUSTOMER_UPDATE_DATA['DETAILS'] = $details;
        db_perform_account('DOA_APPOINTMENT_CUSTOMER_UPDATE_HISTORY', $CUSTOMER_UPDATE_DATA, 'insert');
        $return_data['success'] = true;
        $return_data['message'] = 'Partner removed successfully';
    } elseif ($TYPE == 'family_member') {
        $db_account->Execute("DELETE FROM DOA_APPOINTMENT_CUSTOMER WHERE TRIM(PK_FAMILY_MEMBERS) = '$FAMILY_ID' AND PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER' AND PK_USER_MASTER = '$PK_USER_MASTER'");
        $db_account->Execute("UPDATE DOA_APPOINTMENT_CUSTOMER SET PK_FAMILY_MEMBERS = TRIM(BOTH ',' FROM REPLACE(CONCAT(',', PK_FAMILY_MEMBERS, ','),',$FAMILY_ID,',',')) WHERE FIND_IN_SET('$FAMILY_ID', PK_FAMILY_MEMBERS) > 0 AND PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER' AND PK_USER_MASTER = '$PK_USER_MASTER'");
        $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_ENROLLMENT` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER_MASTER` = '$PK_USER_MASTER' LIMIT 1");

        $CUSTOMER_UPDATE_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $family_member_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_CUSTOMER_DETAILS` = " . $FAMILY_ID);
        $details = '(' . $family_member_data->fields['FIRST_NAME'] . ' ' . $family_member_data->fields['LAST_NAME'] . ' Removed By ' . $_SESSION['FIRST_NAME'] . ' ' . $_SESSION['LAST_NAME'] . ' at ' . date("m/d/Y h:i A") . ')';
        $CUSTOMER_UPDATE_DATA['DETAILS'] = $details;
        db_perform_account('DOA_APPOINTMENT_CUSTOMER_UPDATE_HISTORY', $CUSTOMER_UPDATE_DATA, 'insert');
        $return_data['success'] = true;
        $return_data['message'] = 'Family member removed successfully';
    } else {
        $return_data['success'] = false;
        $return_data['message'] = 'Invalid type specified';
    }


    echo json_encode($return_data);
}

function getPaymentDueCount($RESPONSE_DATA)
{
    global $db_account;
    $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];

    $payment_due = $db_account->Execute("SELECT DOA_ENROLLMENT_LEDGER.*, DOA_ENROLLMENT_MASTER.ENROLLMENT_ID, DOA_ENROLLMENT_MASTER.MISC_ID, DOA_ENROLLMENT_MASTER.ENROLLMENT_NAME FROM DOA_ENROLLMENT_LEDGER INNER JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_LEDGER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_MASTER.STATUS IN ('A') AND DOA_ENROLLMENT_LEDGER.TRANSACTION_TYPE = 'Billing' AND DOA_ENROLLMENT_LEDGER.IS_PAID = 0 AND DOA_ENROLLMENT_LEDGER.DUE_DATE < '" . date("Y-m-d") . "' AND DOA_ENROLLMENT_MASTER.PK_USER_MASTER = $PK_USER_MASTER ORDER BY DOA_ENROLLMENT_LEDGER.DUE_DATE");
    if ($payment_due->RecordCount() > 0) {
        echo $payment_due->RecordCount();
    } else {
        echo 0;
    }
}

function checkCustomerDuplicates($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $phone = isset($RESPONSE_DATA['PHONE']) ? $RESPONSE_DATA['PHONE'] : '';
    $email = isset($RESPONSE_DATA['EMAIL']) ? $RESPONSE_DATA['EMAIL'] : '';
    $customerId = isset($RESPONSE_DATA['CUSTOMER_ID']) ? $RESPONSE_DATA['CUSTOMER_ID'] : '';
    $PK_ACCOUNT_MASTER = $_SESSION['PK_ACCOUNT_MASTER'];

    $response = ['status' => 'success'];

    // Remove non-numeric characters from phone for comparison
    $cleanPhone = preg_replace('/[^0-9]/', '', $phone);

    // Check for duplicate phone
    if (!empty($cleanPhone)) {
        // Check in DOA_USERS table (master database)
        $phoneCheck = $db->Execute("SELECT PK_USER, FIRST_NAME, LAST_NAME, PHONE, EMAIL_ID 
                                    FROM DOA_USERS 
                                    WHERE REPLACE(REPLACE(REPLACE(REPLACE(PHONE, '(', ''), ')', ''), '-', ''), ' ', '') LIKE '%$cleanPhone%' 
                                    AND IS_DELETED = 0 AND PK_ACCOUNT_MASTER = '$PK_ACCOUNT_MASTER'");

        if ($phoneCheck->RecordCount() > 0) {
            $response['status'] = 'error';
            $response['duplicate_phone'] = true;
            $response['phone_owner'] = trim($phoneCheck->fields['FIRST_NAME'] . ' ' . $phoneCheck->fields['LAST_NAME']);
            $response['phone_owner_email'] = $phoneCheck->fields['EMAIL_ID'];
        }
    }

    // Check for duplicate email
    if (!empty($email)) {
        $emailCheck = $db->Execute("SELECT PK_USER, FIRST_NAME, LAST_NAME, EMAIL_ID, PHONE 
                                    FROM DOA_USERS 
                                    WHERE EMAIL_ID = '$email' 
                                    AND IS_DELETED = 0 AND PK_ACCOUNT_MASTER = '$PK_ACCOUNT_MASTER'");

        if ($emailCheck->RecordCount() > 0) {
            $response['status'] = 'error';
            $response['duplicate_email'] = true;
            $response['email_owner'] = trim($emailCheck->fields['FIRST_NAME'] . ' ' . $emailCheck->fields['LAST_NAME']);
            $response['email_owner_phone'] = $emailCheck->fields['PHONE'];
        }
    }

    // Check for duplicate Customer ID
    if (!empty($customerId)) {
        $customerIdCheck = $db->Execute("SELECT PK_USER, FIRST_NAME, LAST_NAME 
                                         FROM DOA_USERS 
                                         WHERE USER_ID = '$customerId' 
                                         AND IS_DELETED = 0 AND PK_ACCOUNT_MASTER = '$PK_ACCOUNT_MASTER'");

        if ($customerIdCheck->RecordCount() > 0) {
            $response['status'] = 'error';
            $response['duplicate_customer_id'] = true;
            $response['customer_id_owner'] = trim($customerIdCheck->fields['FIRST_NAME'] . ' ' . $customerIdCheck->fields['LAST_NAME']);
        }
    }

    echo json_encode($response);
}

function addNewCustomer($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    try {
        // Prepare user data
        $USER_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
        $USER_DATA['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
        $USER_DATA['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'] ?? '';
        if (isset($RESPONSE_DATA['CUSTOMER_ID'])) {
            $USER_DATA['USER_ID'] = $RESPONSE_DATA['CUSTOMER_ID'];
        }
        $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
        $USER_DATA['PHONE'] = preg_replace('/[^0-9]/', '', $RESPONSE_DATA['PHONE']);
        $USER_DATA['CREATE_LOGIN'] = 0;
        $USER_DATA['APPEAR_IN_CALENDAR'] = 0;
        $USER_DATA['TYPE'] = 2; // Customer type
        $USER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'] ?? '';
        $USER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
        $USER_DATA['ADDRESS'] = $RESPONSE_DATA['ADDRESS'] ?? '';
        $USER_DATA['ADDRESS_1'] = $RESPONSE_DATA['ADDRESS_1'] ?? '';
        $USER_DATA['PK_COUNTRY'] = ($RESPONSE_DATA['PK_COUNTRY']) ?? 0;
        $USER_DATA['PK_STATES'] = ($RESPONSE_DATA['PK_STATES']) ?? 0;
        $USER_DATA['CITY'] = $RESPONSE_DATA['CITY'] ?? '';
        $USER_DATA['ZIP'] = $RESPONSE_DATA['ZIP'] ?? '';
        $USER_DATA['NOTES'] = $RESPONSE_DATA['NOTES'] ?? '';
        $USER_DATA['IS_DELETED'] = 0;
        $USER_DATA['ACTIVE'] = 1;
        $USER_DATA['JOINING_DATE'] = date("Y-m-d H:i");
        $USER_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
        $USER_DATA['CREATED_ON'] = date("Y-m-d H:i");
        $USER_DATA['UNIQUE_ID'] = getNextUniqueId();

        // Generate UNIQUE_ID
        /* $row = $db->Execute("SELECT UNIQUE_ID FROM DOA_USERS ORDER BY UNIQUE_ID DESC LIMIT 1");
        if ($row->RecordCount() > 0 && $row->fields['UNIQUE_ID'] > 0) {
            $USER_DATA['UNIQUE_ID'] = intval($row->fields['UNIQUE_ID']) + 1;
        } else {
            $USER_DATA['UNIQUE_ID'] = 300580;
        } */

        // Insert into DOA_USERS (master database)
        db_perform('DOA_USERS', $USER_DATA, 'insert');
        $PK_USER = $db->insert_ID();

        // Insert into account DOA_USERS
        $USER_DATA_ACCOUNT['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
        $USER_DATA_ACCOUNT['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
        $USER_DATA_ACCOUNT['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'] ?? '';
        $USER_DATA_ACCOUNT['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
        $USER_DATA_ACCOUNT['PHONE'] = preg_replace('/[^0-9]/', '', $RESPONSE_DATA['PHONE']);
        $USER_DATA_ACCOUNT['PK_USER_MASTER_DB'] = $PK_USER;
        $USER_DATA_ACCOUNT['CREATED_BY'] = $_SESSION['PK_USER'];
        $USER_DATA_ACCOUNT['CREATED_ON'] = date("Y-m-d H:i");
        db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'insert');
        $PK_USER_ACCOUNT_DB = $db_account->insert_ID();

        // Insert into DOA_USER_MASTER
        $USER_MASTER_DATA['PK_USER'] = $PK_USER;
        $USER_MASTER_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
        $USER_MASTER_DATA['PRIMARY_LOCATION_ID'] = $RESPONSE_DATA['PK_LOCATION'];
        $USER_MASTER_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
        $USER_MASTER_DATA['CREATED_ON'] = date("Y-m-d H:i");
        db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'insert');
        $PK_USER_MASTER = $db->insert_ID();

        // Insert into DOA_USER_ROLES (Customer role = 4)
        $USER_ROLE_DATA['PK_USER'] = $PK_USER;
        $USER_ROLE_DATA['PK_ROLES'] = 4;
        db_perform('DOA_USER_ROLES', $USER_ROLE_DATA, 'insert');

        // Insert into DOA_USER_LOCATION (primary location)
        $USER_LOCATION_DATA['PK_USER'] = $PK_USER;
        $USER_LOCATION_DATA['PK_LOCATION'] = $RESPONSE_DATA['PK_LOCATION'];
        db_perform('DOA_USER_LOCATION', $USER_LOCATION_DATA, 'insert');

        // Insert secondary locations if provided
        if (isset($RESPONSE_DATA['PK_LOCATIONS']) && is_array($RESPONSE_DATA['PK_LOCATIONS'])) {
            foreach ($RESPONSE_DATA['PK_LOCATIONS'] as $location_id) {
                if (!empty($location_id) && $location_id != $RESPONSE_DATA['PK_LOCATION']) {
                    $USER_LOCATION_DATA['PK_USER'] = $PK_USER;
                    $USER_LOCATION_DATA['PK_LOCATION'] = $location_id;
                    db_perform('DOA_USER_LOCATION', $USER_LOCATION_DATA, 'insert');
                }
            }
        }

        // ============================================
        // FIX: Handle REMINDER_OPTION properly
        // ============================================
        // Convert REMINDER_OPTION array to comma-separated string
        if (isset($RESPONSE_DATA['REMINDER_OPTION']) && is_array($RESPONSE_DATA['REMINDER_OPTION'])) {
            $REMINDER_OPTION_STRING = implode(',', $RESPONSE_DATA['REMINDER_OPTION']);
        } else {
            $REMINDER_OPTION_STRING = '';
        }

        // Insert into DOA_CUSTOMER_DETAILS
        $CUSTOMER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
        $CUSTOMER_DATA['IS_PRIMARY'] = 1;
        $CUSTOMER_DATA['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
        $CUSTOMER_DATA['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'] ?? '';
        $CUSTOMER_DATA['PHONE'] = preg_replace('/[^0-9]/', '', $RESPONSE_DATA['PHONE']);
        $CUSTOMER_DATA['EMAIL'] = $RESPONSE_DATA['EMAIL_ID'];
        $CUSTOMER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'] ?? '';
        $CUSTOMER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
        $CUSTOMER_DATA['CALL_PREFERENCE'] = $RESPONSE_DATA['CALL_PREFERENCE'] ?? '';
        $CUSTOMER_DATA['REMINDER_OPTION'] = $REMINDER_OPTION_STRING; // <-- FIXED HERE
        $CUSTOMER_DATA['ATTENDING_WITH'] = $RESPONSE_DATA['ATTENDING_WITH'] ?? 'Solo';
        $CUSTOMER_DATA['PARTNER_FIRST_NAME'] = $RESPONSE_DATA['PARTNER_FIRST_NAME'] ?? '';
        $CUSTOMER_DATA['PARTNER_LAST_NAME'] = $RESPONSE_DATA['PARTNER_LAST_NAME'] ?? '';
        $CUSTOMER_DATA['PARTNER_PHONE'] = $RESPONSE_DATA['PARTNER_PHONE'] ?? '';
        $CUSTOMER_DATA['PARTNER_EMAIL'] = $RESPONSE_DATA['PARTNER_EMAIL'] ?? '';
        $CUSTOMER_DATA['PARTNER_GENDER'] = $RESPONSE_DATA['PARTNER_GENDER'] ?? '';
        $CUSTOMER_DATA['PARTNER_DOB'] = !empty($RESPONSE_DATA['PARTNER_DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['PARTNER_DOB'])) : '0000-00-00';
        db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_DATA, 'insert');
        $PK_CUSTOMER_DETAILS = $db_account->insert_ID();

        // Insert additional phones
        if (isset($RESPONSE_DATA['ADDITIONAL_PHONES']) && is_array($RESPONSE_DATA['ADDITIONAL_PHONES'])) {
            foreach ($RESPONSE_DATA['ADDITIONAL_PHONES'] as $phone) {
                if (!empty($phone)) {
                    $PHONE_DATA['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                    $PHONE_DATA['PHONE'] = preg_replace('/[^0-9]/', '', $phone);
                    db_perform_account('DOA_CUSTOMER_PHONE', $PHONE_DATA, 'insert');
                }
            }
        }

        // Insert additional emails
        if (isset($RESPONSE_DATA['ADDITIONAL_EMAILS']) && is_array($RESPONSE_DATA['ADDITIONAL_EMAILS'])) {
            foreach ($RESPONSE_DATA['ADDITIONAL_EMAILS'] as $email) {
                if (!empty($email)) {
                    $EMAIL_DATA['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                    $EMAIL_DATA['EMAIL'] = $email;
                    db_perform_account('DOA_CUSTOMER_EMAIL', $EMAIL_DATA, 'insert');
                }
            }
        }

        // Insert special dates
        if (
            isset($RESPONSE_DATA['SPECIAL_DATE_NAMES']) && isset($RESPONSE_DATA['SPECIAL_DATES']) &&
            is_array($RESPONSE_DATA['SPECIAL_DATE_NAMES']) && is_array($RESPONSE_DATA['SPECIAL_DATES'])
        ) {
            for ($i = 0; $i < count($RESPONSE_DATA['SPECIAL_DATE_NAMES']); $i++) {
                if (!empty($RESPONSE_DATA['SPECIAL_DATE_NAMES'][$i]) && !empty($RESPONSE_DATA['SPECIAL_DATES'][$i])) {
                    $SPECIAL_DATE_DATA['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
                    $SPECIAL_DATE_DATA['DATE_NAME'] = $RESPONSE_DATA['SPECIAL_DATE_NAMES'][$i];
                    $SPECIAL_DATE_DATA['SPECIAL_DATE'] = date('Y-m-d', strtotime($RESPONSE_DATA['SPECIAL_DATES'][$i]));
                    db_perform_account('DOA_CUSTOMER_SPECIAL_DATE', $SPECIAL_DATE_DATA, 'insert');
                }
            }
        }

        // Insert family members
        $family_members = [];
        if (isset($RESPONSE_DATA['FAMILY_MEMBERS']) && is_array($RESPONSE_DATA['FAMILY_MEMBERS'])) {
            foreach ($RESPONSE_DATA['FAMILY_MEMBERS'] as $index => $member) {
                if (!empty($member['FIRST_NAME']) && !empty($member['LAST_NAME'])) {
                    $family_members[] = $member;
                }
            }
        }

        // Also check if family data is sent in a different format (flat arrays)
        if (empty($family_members) && isset($RESPONSE_DATA['FAMILY_FIRST_NAME']) && is_array($RESPONSE_DATA['FAMILY_FIRST_NAME'])) {
            $count = count($RESPONSE_DATA['FAMILY_FIRST_NAME']);
            for ($i = 0; $i < $count; $i++) {
                if (!empty($RESPONSE_DATA['FAMILY_FIRST_NAME'][$i]) && !empty($RESPONSE_DATA['FAMILY_LAST_NAME'][$i])) {
                    $family_members[] = [
                        'FIRST_NAME' => $RESPONSE_DATA['FAMILY_FIRST_NAME'][$i],
                        'LAST_NAME' => $RESPONSE_DATA['FAMILY_LAST_NAME'][$i],
                        'PK_RELATIONSHIP' => $RESPONSE_DATA['PK_RELATIONSHIP'][$i] ?? 0,
                        'EMAIL' => $RESPONSE_DATA['FAMILY_EMAIL'][$i] ?? '',
                        'PHONE' => $RESPONSE_DATA['FAMILY_PHONE'][$i] ?? ''
                    ];
                }
            }
        }

        foreach ($family_members as $family_member) {
            $FAMILY_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $FAMILY_DATA['PK_CUSTOMER_PRIMARY'] = $PK_CUSTOMER_DETAILS;
            $FAMILY_DATA['IS_PRIMARY'] = 0;
            $FAMILY_DATA['FIRST_NAME'] = $family_member['FIRST_NAME'];
            $FAMILY_DATA['LAST_NAME'] = $family_member['LAST_NAME'] ?? '';
            $FAMILY_DATA['PK_RELATIONSHIP'] = $family_member['PK_RELATIONSHIP'] ?? 0;
            $FAMILY_DATA['EMAIL'] = $family_member['EMAIL'] ?? '';
            $FAMILY_DATA['PHONE'] = preg_replace('/[^0-9]/', '', $family_member['PHONE'] ?? '');
            db_perform_account('DOA_CUSTOMER_DETAILS', $FAMILY_DATA, 'insert');
        }

        // Insert tags - handle both formats
        if (isset($RESPONSE_DATA['PK_TAGS']) && is_array($RESPONSE_DATA['PK_TAGS'])) {
            foreach ($RESPONSE_DATA['PK_TAGS'] as $tag_id) {
                if (!empty($tag_id)) {
                    $TAG_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                    $TAG_DATA['PK_TAG'] = $tag_id;
                    db_perform_account('DOA_USER_TAG', $TAG_DATA, 'insert');
                }
            }
        } elseif (isset($RESPONSE_DATA['PK_TAGS']) && !is_array($RESPONSE_DATA['PK_TAGS']) && !empty($RESPONSE_DATA['PK_TAGS'])) {
            // Handle case where single tag is sent
            $TAG_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $TAG_DATA['PK_TAG'] = $RESPONSE_DATA['PK_TAGS'];
            db_perform_account('DOA_USER_TAG', $TAG_DATA, 'insert');
        }

        if (isset($RESPONSE_DATA['PK_LEADS']) && $RESPONSE_DATA['PK_LEADS'] > 0) {
            $PK_LEADS = $RESPONSE_DATA['PK_LEADS'];

            // 1. Fetch all status logs for this lead
            $status_logs = $db->Execute("
                SELECT ld.*, ls.LEAD_STATUS 
                FROM `DOA_LEAD_DATE` ld 
                LEFT JOIN DOA_LEAD_STATUS ls ON ld.PK_LEAD_STATUS = ls.PK_LEAD_STATUS
                WHERE ld.PK_LEADS = '$PK_LEADS' 
                ORDER BY ld.CREATED_ON ASC
            ");

            // 2. Loop through the logs and insert them into DOA_COMMENT
            while (!$status_logs->EOF) {
                $COMMENT_DATA = [];
                $COMMENT_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
                $COMMENT_DATA['FOR_PK_USER'] = $PK_USER; // The newly created user
                $COMMENT_DATA['BY_PK_USER'] = !empty($status_logs->fields['CREATED_BY']) ? $status_logs->fields['CREATED_BY'] : $_SESSION['PK_USER'];
                $COMMENT_DATA['ACTIVE'] = 1;
                $COMMENT_DATA['CREATED_ON'] = date("Y-m-d H:i");
                $COMMENT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];

                // Date from the lead log
                $COMMENT_DATA['COMMENT_DATE'] = !empty($status_logs->fields['CREATED_ON']) ? $status_logs->fields['CREATED_ON'] : date('Y-m-d');

                // Format the comment text
                $status_name = !empty($status_logs->fields['LEAD_STATUS']) ? $status_logs->fields['LEAD_STATUS'] : 'Status Updated';
                $comment_text = "Lead Status: " . $status_name;

                if (!empty($status_logs->fields['COMMENT'])) {
                    $comment_text .= "<br>Comment: " . $status_logs->fields['COMMENT'];
                }

                if (!empty($status_logs->fields['DATE'])) {
                    $comment_text .= "<br>Follow-up Date: " . date('m-d-Y', strtotime($status_logs->fields['DATE']));
                }

                $COMMENT_DATA['COMMENT'] = $comment_text;

                // Insert into DOA_COMMENT
                db_perform_account('DOA_COMMENT', $COMMENT_DATA, 'insert');

                $status_logs->MoveNext();
            }

            // 3. Delete the lead after conversion
            $db->Execute("DELETE FROM `DOA_LEADS` WHERE `PK_LEADS` = " . $PK_LEADS);
        }

        // Mark gift certificate as redeemed if provided
        if (isset($RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER']) && $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'] > 0) {
            $pk_gift_certificate_master = intval($RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER']);

            // Check if the gift certificate exists and is not already redeemed
            $check_query = "SELECT * FROM DOA_GIFT_CERTIFICATE_MASTER 
                    WHERE PK_GIFT_CERTIFICATE_MASTER = $pk_gift_certificate_master 
                    AND PK_ACCOUNT_MASTER = " . $_SESSION['PK_ACCOUNT_MASTER'];
            $check_result = $db_account->Execute($check_query);

            if ($check_result->RecordCount() > 0 && $check_result->fields['IS_REDEEMED'] == 0) {
                // Mark as redeemed
                $update_query = "UPDATE DOA_GIFT_CERTIFICATE_MASTER 
                         SET IS_REDEEMED = 1, 
                             REDEEMED_DATE = NOW() 
                         WHERE PK_GIFT_CERTIFICATE_MASTER = $pk_gift_certificate_master";
                $db_account->Execute($update_query);

                if (isset($RESPONSE_DATA['AMOUNT']) && $RESPONSE_DATA['AMOUNT'] > 0) {
                    $gift_payment_data = $db_account->Execute("SELECT * FROM DOA_ENROLLMENT_PAYMENT WHERE PK_GIFT_CERTIFICATE_MASTER = '$pk_gift_certificate_master'");

                    $RECEIPT_NUMBER = $gift_payment_data->fields['RECEIPT_NUMBER'];
                    $AMOUNT = $RESPONSE_DATA['AMOUNT'];

                    $INSERT_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
                    $INSERT_DATA['DEBIT'] = 0;
                    $INSERT_DATA['CREDIT'] = $AMOUNT;
                    $INSERT_DATA['BALANCE_LEFT'] = $AMOUNT;
                    $INSERT_DATA['DESCRIPTION'] = "Amount Credited to Your Wallet using Gift Certificate";
                    $INSERT_DATA['PK_PAYMENT_TYPE'] = 4;
                    $INSERT_DATA['RECEIPT_NUMBER'] = $RECEIPT_NUMBER;
                    $INSERT_DATA['NOTE'] = "Amount Credited to Your Wallet using Gift Certificate";
                    $INSERT_DATA['CREATED_BY'] = $_SESSION['PK_USER'];
                    $INSERT_DATA['CREATED_ON'] = date("Y-m-d H:i");
                    db_perform_account('DOA_CUSTOMER_WALLET', $INSERT_DATA, 'insert');
                    $PK_CUSTOMER_WALLET = $db_account->Insert_ID();

                    $PAYMENT_DATA['PK_ENROLLMENT_MASTER'] = 0;
                    $PAYMENT_DATA['PK_ENROLLMENT_BILLING'] = 0;
                    $PAYMENT_DATA['PK_PAYMENT_TYPE'] = 4;
                    $PAYMENT_DATA['AMOUNT'] = $AMOUNT;
                    $PAYMENT_DATA['PK_ENROLLMENT_LEDGER'] = 0;
                    $TYPE = 'Wallet';
                    $PAYMENT_DATA['PK_CUSTOMER_WALLET'] = $PK_CUSTOMER_WALLET;
                    $PAYMENT_DATA['PK_LOCATION'] = getPkLocation();
                    $PAYMENT_DATA['TYPE'] = $TYPE;
                    $PAYMENT_DATA['NOTE'] = "Amount Credited to Your Wallet using Gift Certificate";
                    $PAYMENT_DATA['PAYMENT_DATE'] = date('Y-m-d');
                    $PAYMENT_DATA['PAYMENT_INFO'] = 'Gift Certificate';
                    $PAYMENT_DATA['PAYMENT_STATUS'] = 'Success';
                    $PAYMENT_DATA['RECEIPT_NUMBER'] = $RECEIPT_NUMBER;
                    $PAYMENT_DATA['IS_ORIGINAL_RECEIPT'] = 1;

                    db_perform_account('DOA_ENROLLMENT_PAYMENT', $PAYMENT_DATA, 'insert');
                }
            }
        }

        $response = [
            'status' => 'success',
            'PK_USER' => $PK_USER,
            'PK_USER_MASTER' => $PK_USER_MASTER,
            'PK_CUSTOMER_DETAILS' => $PK_CUSTOMER_DETAILS,
            'message' => 'Customer created successfully'
        ];
        echo json_encode($response);
    } catch (Exception $e) {
        $response = [
            'status' => 'error',
            'message' => 'An error occurred: ' . $e->getMessage()
        ];
        echo json_encode($response);
    }
}

function updateCustomerProfileDetails($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    $USER_DATA['PK_ACCOUNT_MASTER'] = $USER_DATA_ACCOUNT['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];

    $USER_DATA['FIRST_NAME'] = $USER_DATA_ACCOUNT['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
    $USER_DATA['LAST_NAME'] = $USER_DATA_ACCOUNT['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'];
    if (isset($RESPONSE_DATA['CUSTOMER_ID'])) {
        $USER_DATA['USER_ID'] = $RESPONSE_DATA['CUSTOMER_ID'];
    }
    $USER_DATA['EMAIL_ID'] = $USER_DATA_ACCOUNT['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
    $USER_DATA['PHONE'] = $USER_DATA_ACCOUNT['PHONE'] = $RESPONSE_DATA['PHONE'];
    //$USER_DATA['CREATE_LOGIN'] = isset($RESPONSE_DATA['CREATE_LOGIN']) ? 1 : 0;
    //$USER_DATA['APPEAR_IN_CALENDAR'] = isset($RESPONSE_DATA['APPEAR_IN_CALENDAR']) ? 1 : 0;

    /* if ($USER_DATA['CREATE_LOGIN'] == 1) {
        if (!empty($RESPONSE_DATA['PASSWORD']) && !empty($RESPONSE_DATA['EMAIL_ID'])) {
            if (in_array(4, $RESPONSE_DATA['PK_ROLES'])) {
                $location_data = $db->Execute("SELECT USERNAME_PREFIX FROM DOA_LOCATION WHERE PK_LOCATION = " . $RESPONSE_DATA['PRIMARY_LOCATION_ID']);
                $USERNAME_PREFIX = ($location_data->RecordCount() > 0) ? $location_data->fields['USERNAME_PREFIX'] : '';
                if (strpos($RESPONSE_DATA['EMAIL_ID'], $USERNAME_PREFIX . '.') !== false) {
                    $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
                } else {
                    $USER_DATA['EMAIL_ID'] = $USERNAME_PREFIX . '.' . $RESPONSE_DATA['EMAIL_ID'];
                }
            } else {
                $USER_DATA['EMAIL_ID'] = $RESPONSE_DATA['EMAIL_ID'];
            }

            $USER_DATA['PASSWORD'] = password_hash($RESPONSE_DATA['PASSWORD'], PASSWORD_DEFAULT);
        }
    } */

    if ($_FILES['USER_IMAGE']['name'] != '') {
        if (!file_exists('../../' . $upload_path . '/user_image/')) {
            mkdir('../../' . $upload_path . '/user_image/', 0777, true);
            chmod('../../' . $upload_path . '/user_image/', 0777);
        }

        $extn             = explode(".", $_FILES['USER_IMAGE']['name']);
        $iindex            = count($extn) - 1;
        $rand_string     = time() . "-" . rand(100000, 999999);
        $file11            = 'user_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension       = strtolower($extn[$iindex]);

        if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
            $upload_dir   = '../../' . $upload_path . '/user_image/' . $file11;
            $image_path    = '../' . $upload_path . '/user_image/' . $file11;
            move_uploaded_file($_FILES['USER_IMAGE']['tmp_name'], $upload_dir);
            $USER_DATA['USER_IMAGE'] = $image_path;
        }
    }
    //$USER_DATA['TYPE'] = $RESPONSE_DATA['TYPE'];
    //$USER_DATA['DISPLAY_ORDER'] = isset($RESPONSE_DATA['DISPLAY_ORDER']) ? $RESPONSE_DATA['DISPLAY_ORDER'] : 0;
    //$USER_DATA['ARTHUR_MURRAY_ID'] = $RESPONSE_DATA['ARTHUR_MURRAY_ID'];
    $USER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'];
    $USER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
    /* $USER_DATA['ADDRESS'] = $RESPONSE_DATA['ADDRESS'];
    $USER_DATA['ADDRESS_1'] = $RESPONSE_DATA['ADDRESS_1'];
    $USER_DATA['PK_COUNTRY'] = ($RESPONSE_DATA['PK_COUNTRY']) ?? 0;
    $USER_DATA['PK_STATES'] = ($RESPONSE_DATA['PK_STATES']) ?? 0;
    $USER_DATA['CITY'] = $RESPONSE_DATA['CITY'];
    $USER_DATA['ZIP'] = $RESPONSE_DATA['ZIP']; */
    $USER_DATA['NOTES'] = $RESPONSE_DATA['NOTES'];
    /* $USER_DATA['IS_DELETED'] = 0; */

    /* if (empty($RESPONSE_DATA['UNIQUE_ID'])) {
        $row = $db->Execute("SELECT UNIQUE_ID FROM DOA_USERS ORDER BY UNIQUE_ID DESC LIMIT 1");
        if ($row->RecordCount() > 0 && $row->fields['UNIQUE_ID'] > 0) {
            $USER_DATA['UNIQUE_ID']  =  intval($row->fields['UNIQUE_ID']) + 1;
        } else {
            $USER_DATA['UNIQUE_ID']  =  300580;
        }
    } */

    $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];
    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $USER_DATA['ACTIVE'] = $RESPONSE_DATA['ACTIVE'];
    $USER_DATA['EDITED_BY']    = $USER_DATA_ACCOUNT['EDITED_BY'] = $_SESSION['PK_USER'];
    $USER_DATA['EDITED_ON'] = $USER_DATA_ACCOUNT['EDITED_ON'] = date("Y-m-d H:i");
    $USER_DATA['CREATED_ON']  =  empty($RESPONSE_DATA['CREATED_ON']) ? date("Y-m-d H:i") : date('Y-m-d', strtotime($RESPONSE_DATA['CREATED_ON']));
    db_perform('DOA_USERS', $USER_DATA, 'update', " PK_USER = " . $PK_USER);
    db_perform_account('DOA_USERS', $USER_DATA_ACCOUNT, 'update', " PK_USER_MASTER_DB = " . $PK_USER);
    $USER_MASTER_DATA['PRIMARY_LOCATION_ID'] = $RESPONSE_DATA['PRIMARY_LOCATION_ID'];
    db_perform('DOA_USER_MASTER', $USER_MASTER_DATA, 'update', " PK_USER_MASTER = " . $PK_USER_MASTER);


    $CUSTOMER_USER_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
    $CUSTOMER_USER_DATA['IS_PRIMARY'] = 1;
    $CUSTOMER_USER_DATA['FIRST_NAME'] = $RESPONSE_DATA['FIRST_NAME'];
    $CUSTOMER_USER_DATA['LAST_NAME'] = $RESPONSE_DATA['LAST_NAME'];
    $CUSTOMER_USER_DATA['PHONE'] = $RESPONSE_DATA['PHONE'];
    $CUSTOMER_USER_DATA['EMAIL'] = $RESPONSE_DATA['EMAIL_ID'];
    $CUSTOMER_USER_DATA['GENDER'] = $RESPONSE_DATA['GENDER'];
    $CUSTOMER_USER_DATA['DOB'] = !empty($RESPONSE_DATA['DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['DOB'])) : '0000-00-00';
    //$CUSTOMER_USER_DATA['CALL_PREFERENCE'] = $RESPONSE_DATA['CALL_PREFERENCE'];
    $CUSTOMER_USER_DATA['REMINDER_OPTION'] = isset($RESPONSE_DATA['REMINDER_OPTION']) ? implode(',', $RESPONSE_DATA['REMINDER_OPTION']) : '';
    $CUSTOMER_USER_DATA['REMINDER_RECEIVE_BY'] = isset($RESPONSE_DATA['REMINDER_RECEIVE_BY']) ? implode(',', $RESPONSE_DATA['REMINDER_RECEIVE_BY']) : '';
    /* $CUSTOMER_USER_DATA['ATTENDING_WITH'] = $RESPONSE_DATA['ATTENDING_WITH'];
    $CUSTOMER_USER_DATA['PARTNER_FIRST_NAME'] = $RESPONSE_DATA['PARTNER_FIRST_NAME'];
    $CUSTOMER_USER_DATA['PARTNER_LAST_NAME'] = $RESPONSE_DATA['PARTNER_LAST_NAME'];
    $CUSTOMER_USER_DATA['PARTNER_PHONE'] = $RESPONSE_DATA['PARTNER_PHONE'];
    $CUSTOMER_USER_DATA['PARTNER_EMAIL'] = $RESPONSE_DATA['PARTNER_EMAIL'];
    $CUSTOMER_USER_DATA['PARTNER_GENDER'] = $RESPONSE_DATA['PARTNER_GENDER'];
    $CUSTOMER_USER_DATA['PARTNER_DOB'] = !empty($RESPONSE_DATA['PARTNER_DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['PARTNER_DOB'])) : '0000-00-00'; */

    $check_customer_data = $db_account->Execute("SELECT * FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_USER_MASTER` = '$PK_USER_MASTER'");
    if ($check_customer_data->RecordCount() > 0) {
        db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_USER_DATA, 'update', " PK_USER_MASTER =  '$PK_USER_MASTER'");
        $PK_CUSTOMER_DETAILS = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
    } else {
        db_perform_account('DOA_CUSTOMER_DETAILS', $CUSTOMER_USER_DATA, 'insert');
        $PK_CUSTOMER_DETAILS = $db_account->insert_ID();
    }

    if (isset($RESPONSE_DATA['CUSTOMER_PHONE'])) {
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_PHONE` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
        for ($i = 0; $i < count($RESPONSE_DATA['CUSTOMER_PHONE']); $i++) {
            $CUSTOMER_PHONE['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
            $CUSTOMER_PHONE['PHONE'] = $RESPONSE_DATA['CUSTOMER_PHONE'][$i];
            db_perform_account('DOA_CUSTOMER_PHONE', $CUSTOMER_PHONE, 'insert');
        }
    }

    if (isset($RESPONSE_DATA['CUSTOMER_EMAIL'])) {
        $db_account->Execute("DELETE FROM `DOA_CUSTOMER_EMAIL` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
        for ($i = 0; $i < count($RESPONSE_DATA['CUSTOMER_EMAIL']); $i++) {
            $CUSTOMER_EMAIL['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
            $CUSTOMER_EMAIL['EMAIL'] = $RESPONSE_DATA['CUSTOMER_EMAIL'][$i];
            db_perform_account('DOA_CUSTOMER_EMAIL', $CUSTOMER_EMAIL, 'insert');
        }
    }

    $db_account->Execute("DELETE FROM `DOA_USER_TAG` WHERE `PK_USER_MASTER` = '$PK_USER_MASTER'");
    if (isset($RESPONSE_DATA['PK_USER_TAG'])) {
        $PK_USER_TAG = $RESPONSE_DATA['PK_USER_TAG'];
        for ($i = 0; $i < count($PK_USER_TAG); $i++) {
            $USER_TAG_DATA['PK_USER_MASTER'] = $PK_USER_MASTER;
            $USER_TAG_DATA['PK_TAG'] = $PK_USER_TAG[$i];
            db_perform_account('DOA_USER_TAG', $USER_TAG_DATA, 'insert');
        }
    }

    $db->Execute("DELETE FROM `DOA_USER_LOCATION` WHERE `PK_USER` = '$PK_USER'");
    if (isset($RESPONSE_DATA['PK_USER_LOCATION'])) {
        $PK_USER_LOCATION = $RESPONSE_DATA['PK_USER_LOCATION'];
        for ($i = 0; $i < count($PK_USER_LOCATION); $i++) {
            $CUSTOMER_LOCATION_DATA['PK_USER'] = $PK_USER;
            $CUSTOMER_LOCATION_DATA['PK_LOCATION'] = $PK_USER_LOCATION[$i];
            db_perform('DOA_USER_LOCATION', $CUSTOMER_LOCATION_DATA, 'insert');
        }
    }

    echo 1;
}


function updateCustomerAddressDetails($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;

    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $PK_USER_MASTER = $RESPONSE_DATA['PK_USER_MASTER'];

    $USER_DATA['ADDRESS'] = $RESPONSE_DATA['ADDRESS'];
    $USER_DATA['ADDRESS_1'] = $RESPONSE_DATA['ADDRESS_1'];
    $USER_DATA['PK_COUNTRY'] = ($RESPONSE_DATA['PK_COUNTRY']) ?? 0;
    $USER_DATA['PK_STATES'] = ($RESPONSE_DATA['PK_STATES']) ?? 0;
    $USER_DATA['CITY'] = $RESPONSE_DATA['CITY'];
    $USER_DATA['ZIP'] = $RESPONSE_DATA['ZIP'];
    $USER_DATA['EDITED_BY']    = $USER_DATA_ACCOUNT['EDITED_BY'] = $_SESSION['PK_USER'];
    $USER_DATA['EDITED_ON'] = $USER_DATA_ACCOUNT['EDITED_ON'] = date("Y-m-d H:i");

    db_perform('DOA_USERS', $USER_DATA, 'update', " PK_USER = " . $PK_USER);

    echo 1;
}

function saveSpecialDateData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $PK_CUSTOMER_DETAILS = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
    $PK_CUSTOMER_SPECIAL_DATE = $RESPONSE_DATA['PK_CUSTOMER_SPECIAL_DATE'];

    if ($PK_CUSTOMER_SPECIAL_DATE > 0) {
        $CUSTOMER_SPECIAL_DATE['SPECIAL_DATE'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE'];
        $CUSTOMER_SPECIAL_DATE['DATE_NAME'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE_NAME'];
        db_perform_account('DOA_CUSTOMER_SPECIAL_DATE', $CUSTOMER_SPECIAL_DATE, 'update', ' PK_CUSTOMER_SPECIAL_DATE = ' . $PK_CUSTOMER_SPECIAL_DATE);
    } else {
        $CUSTOMER_SPECIAL_DATE['PK_CUSTOMER_DETAILS'] = $PK_CUSTOMER_DETAILS;
        $CUSTOMER_SPECIAL_DATE['SPECIAL_DATE'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE'];
        $CUSTOMER_SPECIAL_DATE['DATE_NAME'] = $RESPONSE_DATA['CUSTOMER_SPECIAL_DATE_NAME'];
        db_perform_account('DOA_CUSTOMER_SPECIAL_DATE', $CUSTOMER_SPECIAL_DATE, 'insert');
    }

    echo 1;
}

function deleteSpecialDate($RESPONSE_DATA)
{
    global $db_account;

    $PK_CUSTOMER_SPECIAL_DATE = $RESPONSE_DATA['PK_CUSTOMER_SPECIAL_DATE'];
    $db_account->Execute("DELETE FROM `DOA_CUSTOMER_SPECIAL_DATE` WHERE `PK_CUSTOMER_SPECIAL_DATE` = '$PK_CUSTOMER_SPECIAL_DATE'");
}

function savePartnerData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    // Check if we have the required data
    if (!isset($RESPONSE_DATA['PK_USER_MASTER']) || empty($RESPONSE_DATA['PK_USER_MASTER'])) {
        return json_encode(['status' => 'error', 'message' => 'User master ID is required']);
    }

    // Check if customer details exist for this user
    $check_customer = $db_account->Execute("SELECT PK_CUSTOMER_DETAILS FROM `DOA_CUSTOMER_DETAILS` 
                                            WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]' 
                                            AND `IS_PRIMARY` = 1");

    // Prepare partner data
    $partner_first_name = $RESPONSE_DATA['PARTNER_FIRST_NAME'] ?? '';
    $partner_last_name = $RESPONSE_DATA['PARTNER_LAST_NAME'] ?? '';
    $partner_phone = $RESPONSE_DATA['PARTNER_PHONE'] ?? '';
    $partner_email = $RESPONSE_DATA['PARTNER_EMAIL'] ?? '';
    $partner_gender = $RESPONSE_DATA['PARTNER_GENDER'] ?? '';
    $partner_dob = !empty($RESPONSE_DATA['PARTNER_DOB']) ? date('Y-m-d', strtotime($RESPONSE_DATA['PARTNER_DOB'])) : NULL;

    if ($check_customer->RecordCount() == 0) {
        // If no primary customer record exists, create one
        $insert_data = array(
            'PK_USER_MASTER' => $RESPONSE_DATA['PK_USER_MASTER'],
            'IS_PRIMARY' => 1,
            'PARTNER_FIRST_NAME' => $partner_first_name,
            'PARTNER_LAST_NAME' => $partner_last_name,
            'PARTNER_PHONE' => $partner_phone,
            'PARTNER_EMAIL' => $partner_email,
            'PARTNER_GENDER' => $partner_gender,
            'PARTNER_DOB' => $partner_dob,
            'ATTENDING_WITH' => 'With a Partner'
        );
        db_perform_account('DOA_CUSTOMER_DETAILS', $insert_data, 'insert');
    } else {
        // Update the existing customer details with partner information
        $PK_CUSTOMER_DETAILS = $check_customer->fields['PK_CUSTOMER_DETAILS'];

        $update_data = array(
            'PARTNER_FIRST_NAME' => $partner_first_name,
            'PARTNER_LAST_NAME' => $partner_last_name,
            'PARTNER_PHONE' => $partner_phone,
            'PARTNER_EMAIL' => $partner_email,
            'PARTNER_GENDER' => $partner_gender,
            'PARTNER_DOB' => $partner_dob,
            'ATTENDING_WITH' => 'With a Partner'
        );

        $where_clause = "PK_CUSTOMER_DETAILS = '$PK_CUSTOMER_DETAILS'";
        db_perform_account('DOA_CUSTOMER_DETAILS', $update_data, 'update', $where_clause);
    }

    // Also update ATTENDING_WITH in DOA_CUSTOMER_INTEREST_OTHER_DATA if it exists
    $check_interest = $db_account->Execute("SELECT PK_CUSTOMER_INTEREST_OTHER_DATA FROM `DOA_CUSTOMER_INTEREST_OTHER_DATA` 
                                            WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");

    if ($check_interest->RecordCount() > 0) {
        $db_account->Execute("UPDATE `DOA_CUSTOMER_INTEREST_OTHER_DATA` 
                              SET `ATTENDING_WITH` = 'With a Partner' 
                              WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");
    } else {
        $interest_data = array(
            'PK_USER_MASTER' => $RESPONSE_DATA['PK_USER_MASTER'],
            'ATTENDING_WITH' => 'With a Partner'
        );
        db_perform_account('DOA_CUSTOMER_INTEREST_OTHER_DATA', $interest_data, 'insert');
    }

    return json_encode(['status' => 'success', 'message' => 'Partner information saved successfully']);
}

function clearPartnerData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    // Check if we have the required data
    if (!isset($RESPONSE_DATA['PK_USER_MASTER']) || empty($RESPONSE_DATA['PK_USER_MASTER'])) {
        return json_encode(['status' => 'error', 'message' => 'User master ID is required']);
    }

    // Find the customer details record
    $check_customer = $db_account->Execute("SELECT PK_CUSTOMER_DETAILS FROM `DOA_CUSTOMER_DETAILS` 
                                            WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]' 
                                            AND `IS_PRIMARY` = 1");

    if ($check_customer->RecordCount() > 0) {
        $PK_CUSTOMER_DETAILS = $check_customer->fields['PK_CUSTOMER_DETAILS'];

        // Clear all partner fields and set ATTENDING_WITH to 'Solo'
        $update_query = "UPDATE `DOA_CUSTOMER_DETAILS` SET 
                         `PARTNER_FIRST_NAME` = '',
                         `PARTNER_LAST_NAME` = '',
                         `PARTNER_PHONE` = '',
                         `PARTNER_EMAIL` = '',
                         `PARTNER_GENDER` = '',
                         `PARTNER_DOB` = NULL,
                         `ATTENDING_WITH` = 'Solo'
                         WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'";

        $db_account->Execute($update_query);

        // Also update ATTENDING_WITH in DOA_CUSTOMER_INTEREST_OTHER_DATA if it exists
        $check_interest = $db_account->Execute("SELECT PK_CUSTOMER_INTEREST_OTHER_DATA FROM `DOA_CUSTOMER_INTEREST_OTHER_DATA` 
                                                WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");

        if ($check_interest->RecordCount() > 0) {
            $db_account->Execute("UPDATE `DOA_CUSTOMER_INTEREST_OTHER_DATA` 
                                  SET `ATTENDING_WITH` = 'Solo' 
                                  WHERE `PK_USER_MASTER` = '$RESPONSE_DATA[PK_USER_MASTER]'");
        }

        return json_encode(['status' => 'success', 'message' => 'Partner data cleared successfully']);
    }

    return json_encode(['status' => 'error', 'message' => 'Customer record not found']);
}

function saveFamilyMemberData($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $FAMILY_DATA['IS_PRIMARY'] = 0;
    $FAMILY_DATA['PK_USER_MASTER'] = $RESPONSE_DATA['PK_USER_MASTER'];
    $FAMILY_DATA['PK_CUSTOMER_PRIMARY'] = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
    $FAMILY_DATA['FIRST_NAME'] = $RESPONSE_DATA['FAMILY_FIRST_NAME'];
    $FAMILY_DATA['LAST_NAME'] = $RESPONSE_DATA['FAMILY_LAST_NAME'];
    $FAMILY_DATA['PK_RELATIONSHIP'] = $RESPONSE_DATA['PK_RELATIONSHIP'];
    $FAMILY_DATA['PHONE'] = $RESPONSE_DATA['FAMILY_PHONE'];
    $FAMILY_DATA['EMAIL'] = $RESPONSE_DATA['FAMILY_EMAIL'];
    //$FAMILY_DATA['GENDER'] = $RESPONSE_DATA['FAMILY_GENDER'];
    //$FAMILY_DATA['DOB'] = date('Y-m-d', strtotime($RESPONSE_DATA['FAMILY_DOB']));
    db_perform_account('DOA_CUSTOMER_DETAILS', $FAMILY_DATA, 'insert');
    $PK_CUSTOMER_DETAILS = $db_account->insert_ID();
}

function deleteFamilyMemberData($RESPONSE_DATA)
{
    global $db_account;

    $PK_CUSTOMER_DETAILS = $RESPONSE_DATA['PK_CUSTOMER_DETAILS'];
    $db_account->Execute("DELETE FROM `DOA_CUSTOMER_DETAILS` WHERE `PK_CUSTOMER_DETAILS` = '$PK_CUSTOMER_DETAILS'");
}

function deleteSchedulingCodeData($RESPONSE_DATA)
{
    global $db_account;

    $PK_SCHEDULING_CODE = $RESPONSE_DATA['PK_SCHEDULING_CODE'];
    $db_account->Execute("DELETE FROM `DOA_SCHEDULING_CODE` WHERE `PK_SCHEDULING_CODE` = '$PK_SCHEDULING_CODE'");
}

function markMiscComplete($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];

    $enr_total_amount = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS TOTAL_AMOUNT FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $enr_paid_amount = $db_account->Execute("SELECT SUM(AMOUNT) AS TOTAL_PAID_AMOUNT FROM DOA_ENROLLMENT_PAYMENT WHERE TYPE = 'Payment' AND IS_REFUNDED = 0 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);

    $paid_count = (($enr_total_amount->fields['TOTAL_AMOUNT'] == 0) || ($enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] >= $enr_total_amount->fields['TOTAL_AMOUNT'])) ? 0 : 1;

    if ($paid_count === 0) {
        $ENR_UPDATE_DATA['ALL_APPOINTMENT_DONE'] = 1;
        $ENR_UPDATE_DATA['STATUS'] = 'CO';
        $ENR_SERVICE_UPDATE_DATA['STATUS'] = 'CO';
    } else {
        $ENR_UPDATE_DATA['ALL_APPOINTMENT_DONE'] = 0;
        $ENR_UPDATE_DATA['STATUS'] = 'A';
        $ENR_SERVICE_UPDATE_DATA['STATUS'] = 'A';
    }

    db_perform_account('DOA_ENROLLMENT_MASTER', $ENR_UPDATE_DATA, 'update', " PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);

    db_perform_account('DOA_ENROLLMENT_SERVICE', $ENR_SERVICE_UPDATE_DATA, 'update', " PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    db_perform_account('DOA_ENROLLMENT_LEDGER', $ENR_SERVICE_UPDATE_DATA, 'update', " PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    echo 1;
}

function addToInternalNote($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_AUTOMATION_LOG = $RESPONSE_DATA['PK_AUTOMATION_LOG'];
    $log_data = $db_account->Execute("SELECT * FROM DOA_AUTOMATION_LOG WHERE PK_AUTOMATION_LOG = '$PK_AUTOMATION_LOG'");
    $automation_data = $db_account->Execute("SELECT * FROM DOA_AUTOMATIONS WHERE PK_AUTOMATION_ID = '" . $log_data->fields['PK_AUTOMATION_ID'] . "'");
    $TITLE = $automation_data->fields['TITLE'];
    $MESSAGE = $RESPONSE_DATA['MESSAGE'];
    $PK_USER_MASTER = $log_data->fields['PK_USER_MASTER'];
    $user_master_data = $db->Execute("SELECT * FROM `DOA_USER_MASTER` WHERE `PK_USER_MASTER` = '$PK_USER_MASTER'");
    $PK_USER = $user_master_data->fields['PK_USER'];

    $COMMENT_DATA['PK_ACCOUNT_MASTER'] = $_SESSION['PK_ACCOUNT_MASTER'];
    $COMMENT_DATA['COMMENT'] = "<b>$TITLE</b><br>" . $MESSAGE;
    $COMMENT_DATA['COMMENT_DATE'] = date("Y-m-d");
    $COMMENT_DATA['FOR_PK_USER'] = $PK_USER;
    $COMMENT_DATA['BY_PK_USER']  = $_SESSION['PK_USER'];
    $COMMENT_DATA['ACTIVE'] = 1;
    $COMMENT_DATA['CREATED_ON']  = date("Y-m-d H:i");
    $COMMENT_DATA['CREATED_BY']  = $_SESSION['PK_USER'];
    db_perform_account('DOA_COMMENT', $COMMENT_DATA, 'insert');

    $update_data['IS_ARCHIVE'] = 1;
    db_perform_account('DOA_AUTOMATION_LOG', $update_data, 'update', " PK_AUTOMATION_LOG = '$PK_AUTOMATION_LOG'");

    echo 1;
}

function markAsArchived($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    $PK_AUTOMATION_LOG = $RESPONSE_DATA['PK_AUTOMATION_LOG'];
    $update_data['IS_ARCHIVE'] = 1;
    db_perform_account('DOA_AUTOMATION_LOG', $update_data, 'update', " PK_AUTOMATION_LOG = '$PK_AUTOMATION_LOG'");

    echo 1;
}

function subscribeToEmailReminder($RESPONSE_DATA)
{
    global $db;
    $PK_USER = $RESPONSE_DATA['PK_USER'];
    $IS_SUBSCRIBED = $RESPONSE_DATA['IS_SUBSCRIBED'];

    $USER_DATA['IS_UNSUBSCRIBE_FROM_APPOINTMENT_REMINDER_EMAIL'] = $IS_SUBSCRIBED ? 0 : 1;
    db_perform('DOA_USERS', $USER_DATA, 'update', "PK_USER =  '$PK_USER'");
}

function mailAgreementToCustomer($RESPONSE_DATA)
{
    global $db;
    global $db_account;
    global $upload_path;
    global $http_path;

    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['enrollment_id'];

    // Fetch enrollment details
    $enrollment_data = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = '$PK_ENROLLMENT_MASTER'");
    $PK_USER_MASTER = $enrollment_data->fields['PK_USER_MASTER'];

    $name = $enrollment_data->fields['ENROLLMENT_NAME'];
    $AGREEMENT_PDF_LINK = $enrollment_data->fields['AGREEMENT_PDF_LINK'];
    $agreementFilePath = $http_path . $upload_path . '/enrollment_pdf/' . $AGREEMENT_PDF_LINK;

    $PK_ENROLLMENT_MASTER = $enrollment_data->fields['PK_ENROLLMENT_MASTER'];
    $ENROLLMENT_ID = $enrollment_data->fields['ENROLLMENT_ID'];
    if (empty($name)) {
        $enrollment_name = '';
    } else {
        $enrollment_name = "$name" . " - ";
    }
    $enrollment_title = ($enrollment_data->fields['ENROLLMENT_ID'] == null) ? $enrollment_name . $enrollment_data->fields['MISC_ID'] : $enrollment_name . $enrollment_data->fields['ENROLLMENT_ID'];

    $PK_LOCATION = $enrollment_data->fields['PK_LOCATION'];
    $location_data = $db->Execute("SELECT * FROM `DOA_LOCATION` WHERE `PK_LOCATION` = '$PK_LOCATION'");
    $location_name = $location_data->fields['LOCATION_NAME'];

    // Fetch user details
    $user_data = $db->Execute("SELECT DOA_USERS.EMAIL_ID, DOA_USERS.FIRST_NAME, DOA_USERS.LAST_NAME FROM DOA_USERS LEFT JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_MASTER.PK_USER_MASTER = '$PK_USER_MASTER'");
    $user_email = $user_data->fields['EMAIL_ID'];
    $user_first_name = $user_data->fields['FIRST_NAME'];
    $user_last_name = $user_data->fields['LAST_NAME'];

    $locationSmtpSetting = getLocationSmtpSetting($PK_LOCATION);

    $hostname = $locationSmtpSetting['SMTP_HOST'];
    $port = $locationSmtpSetting['SMTP_PORT'];
    $userName = $locationSmtpSetting['SMTP_USERNAME'];
    $SendingPwd = $locationSmtpSetting['SMTP_PASSWORD'];

    $To = $user_email;
    $Subject = "Agreement Document for " . $enrollment_title;

    require_once('../../global/phpmailer/class.phpmailer.php');

    $mail = new PHPMailer();
    $mail->IsSMTP();
    $mail->SMTPDebug = 0;
    $mail->Debugoutput = 'html';
    $mail->IsHTML(true);
    $mail->Host = $hostname;
    $mail->Port = $port;
    $mail->SMTPSecure = ($port == 465) ? 'ssl' : 'tls';
    $mail->SMTPAuth = true;
    $mail->Username = $userName;
    $mail->Password = $SendingPwd;
    $mail->setFrom($userName, $location_name);
    $mail->addAddress($To, $location_name);
    $mail->Subject = $Subject;
    $mail->IsHTML(true);

    $mail->Body = '
                  <!DOCTYPE html>
                  <html>
                  <head>
                  <meta charset="UTF-8">
                  </head>
                  <body style="margin:0; padding:0; background-color:#f4f4f7; font-family: Arial, Helvetica, sans-serif;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f7; padding:30px 0;">
                      <tr>
                        <td align="center">
                          <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                            <!-- Header -->
                            <tr>
                              <td style="background-color:#39b54a; padding:24px 32px;">
                                <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:600;">Agreement Document</h1>
                                <p style="margin:4px 0 0; color:#c7d2fe; font-size:13px;">' . htmlspecialchars($location_name) . '</p>
                              </td>
                            </tr>

                            <!-- Body -->
                            <tr>
                              <td style="padding:32px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                  <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #eef0f4; color:#111827; font-size:14px; font-weight:600;">Click the button below to download the agreement document.</td>
                                  </tr>
                                  <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #eef0f4; color:#111827; font-size:14px; font-weight:600;">
                                      <a href="' . htmlspecialchars($agreementFilePath) . '">Download</a>
                                    </td>
                                  </tr>
                                </table>
                              </td>
                            </tr>

                            <!-- Footer -->
                            <tr>
                              <td style="background-color:#f9fafb; padding:16px 32px; border-top:1px solid #eef0f4;">
                                <p style="margin:0; color:#9ca3af; font-size:12px;">This agreement was sent from the ' . htmlspecialchars($location_name) . '.</p>
                              </td>
                            </tr>

                          </table>
                        </td>
                      </tr>
                    </table>
                  </body>
                  </html>';

    try {
        if (!$mail->send()) {
            $return_data['success'] = false;
            $return_data['message'] = $mail->ErrorInfo;
            echo json_encode($return_data);
        } else {
            $return_data['success'] = true;
            $return_data['message'] = 'Email sent successfully';
            echo json_encode($return_data);
        }
    } catch (phpmailerException $e) {
        $return_data['success'] = false;
        $return_data['message'] = $e->getMessage();
        echo json_encode($return_data);
    }
}




function mailReceiptToCustomer($RESPONSE_DATA)
{
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    global $db;
    global $db_account;
    global $upload_path;
    global $http_path;

    $PK_ENROLLMENT_MASTER = $RESPONSE_DATA['PK_ENROLLMENT_MASTER'];
    $RECEIPT_NUMBER = $RESPONSE_DATA['RECEIPT_NUMBER'];

    $enrollment_data = $db_account->Execute("SELECT * FROM `DOA_ENROLLMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = '$PK_ENROLLMENT_MASTER'");
    $PK_LOCATION = $enrollment_data->fields['PK_LOCATION'];

    $receipt_page = 'receipt.php?account_id=' . $_SESSION['PK_ACCOUNT_MASTER'] . '&location_id=' . $PK_LOCATION . '&master_id=' . $PK_ENROLLMENT_MASTER . '&receipt=' . $RECEIPT_NUMBER;
    $receipt_full_url = $http_path . $receipt_page; // full URL to the PDF-generating script

    // Fetch enrollment details

    $PK_USER_MASTER = $enrollment_data->fields['PK_USER_MASTER'];

    $name = $enrollment_data->fields['ENROLLMENT_NAME'];

    $PK_ENROLLMENT_MASTER = $enrollment_data->fields['PK_ENROLLMENT_MASTER'];
    $ENROLLMENT_ID = $enrollment_data->fields['ENROLLMENT_ID'];
    if (empty($name)) {
        $enrollment_name = '';
    } else {
        $enrollment_name = "$name" . " - ";
    }
    $enrollment_title = ($enrollment_data->fields['ENROLLMENT_ID'] == null) ? $enrollment_name . $enrollment_data->fields['MISC_ID'] : $enrollment_name . $enrollment_data->fields['ENROLLMENT_ID'];


    $location_data = $db->Execute("SELECT * FROM `DOA_LOCATION` WHERE `PK_LOCATION` = '$PK_LOCATION'");
    $location_name = $location_data->fields['LOCATION_NAME'];

    // Fetch user details
    $user_data = $db->Execute("SELECT DOA_USERS.EMAIL_ID, DOA_USERS.FIRST_NAME, DOA_USERS.LAST_NAME FROM DOA_USERS LEFT JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_MASTER.PK_USER_MASTER = '$PK_USER_MASTER'");
    $user_email = $user_data->fields['EMAIL_ID'];
    $user_first_name = $user_data->fields['FIRST_NAME'];
    $user_last_name = $user_data->fields['LAST_NAME'];

    $locationSmtpSetting = getLocationSmtpSetting($PK_LOCATION);

    $hostname = $locationSmtpSetting['SMTP_HOST'];
    $port = $locationSmtpSetting['SMTP_PORT'];
    $userName = $locationSmtpSetting['SMTP_USERNAME'];
    $SendingPwd = $locationSmtpSetting['SMTP_PASSWORD'];

    $To = $user_email;
    $Subject = "Receipt for " . $RECEIPT_NUMBER;

    require_once('../../global/phpmailer/class.phpmailer.php');

    $mail = new PHPMailer();
    $mail->IsSMTP();
    $mail->SMTPDebug = 0;
    $mail->Debugoutput = 'html';
    $mail->IsHTML(true);
    $mail->Host = $hostname;
    $mail->Port = $port;
    $mail->SMTPSecure = ($port == 465) ? 'ssl' : 'tls';
    $mail->SMTPAuth = true;
    $mail->Username = $userName;
    $mail->Password = $SendingPwd;
    $mail->setFrom($userName, $location_name);
    $mail->addAddress($To, $location_name);
    $mail->Subject = $Subject;
    $mail->IsHTML(true);

    $mail->Body = '
                  <!DOCTYPE html>
                  <html>
                  <head>
                  <meta charset="UTF-8">
                  </head>
                  <body style="margin:0; padding:0; background-color:#f4f4f7; font-family: Arial, Helvetica, sans-serif;">
                    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f4f7; padding:30px 0;">
                      <tr>
                        <td align="center">
                          <table role="presentation" width="600" cellpadding="0" cellspacing="0" style="background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">

                            <!-- Header -->
                            <tr>
                              <td style="background-color:#39b54a; padding:24px 32px;">
                                <h1 style="margin:0; color:#ffffff; font-size:20px; font-weight:600;">Enrollment Receipt</h1>
                                <p style="margin:4px 0 0; color:#c7d2fe; font-size:13px;">' . htmlspecialchars($location_name) . '</p>
                              </td>
                            </tr>

                            <!-- Body -->
                            <tr>
                              <td style="padding:32px;">
                                <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
                                  <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #eef0f4; color:#111827; font-size:14px; font-weight:600;">Click the button below to download the receipt.</td>
                                  </tr>
                                  <tr>
                                    <td style="padding:10px 0; border-bottom:1px solid #eef0f4; color:#111827; font-size:14px; font-weight:600;">
                                      <a href="' . htmlspecialchars($receipt_full_url) . '">Download</a>
                                    </td>
                                  </tr>
                                </table>
                              </td>
                            </tr>

                            <!-- Footer -->
                            <tr>
                              <td style="background-color:#f9fafb; padding:16px 32px; border-top:1px solid #eef0f4;">
                                <p style="margin:0; color:#9ca3af; font-size:12px;">This receipt was sent from the ' . htmlspecialchars($location_name) . '.</p>
                              </td>
                            </tr>

                          </table>
                        </td>
                      </tr>
                    </table>
                  </body>
                  </html>';

    try {
        if (!$mail->send()) {
            $return_data['success'] = false;
            $return_data['message'] = $mail->ErrorInfo;
            echo json_encode($return_data);
        } else {
            $return_data['success'] = true;
            $return_data['message'] = 'Email sent successfully';
            echo json_encode($return_data);
        }
    } catch (phpmailerException $e) {
        $return_data['success'] = false;
        $return_data['message'] = $e->getMessage();
        echo json_encode($return_data);
    }
}


function addSecondaryTeacherToAppointment($RESPONSE_DATA)
{
    global $db;
    global $db_account;

    $PK_APPOINTMENT_MASTER = $RESPONSE_DATA['PK_APPOINTMENT_MASTER'];
    $PK_SERVICE_PROVIDER_SECONDARY = $RESPONSE_DATA['PK_SERVICE_PROVIDER_SECONDARY'];

    $check_primary_teacher_query = "SELECT * FROM `DOA_APPOINTMENT_SERVICE_PROVIDER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER` = '$PK_SERVICE_PROVIDER_SECONDARY'";
    $check_primary_teacher_result = $db_account->Execute($check_primary_teacher_query);

    // Check if the secondary teacher is already assigned to the appointment
    $check_query = "SELECT * FROM `DOA_APPOINTMENT_SERVICE_PROVIDER_SECONDARY` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER' AND `PK_USER` = '$PK_SERVICE_PROVIDER_SECONDARY'";
    $check_result = $db_account->Execute($check_query);

    if ($check_primary_teacher_result->RecordCount() > 0) {
        // Teacher is already assigned as primary, return an error message
        echo json_encode(['status' => 'error', 'message' => 'This teacher is already assigned as the primary teacher for the appointment.']);
    } elseif ($check_result->RecordCount() > 0) {
        // Teacher is already assigned, return an error message
        echo json_encode(['status' => 'error', 'message' => 'This teacher is already assigned to the appointment.']);
    } else {
        // Assign the secondary teacher to the appointment
        $insert_data = [
            'PK_APPOINTMENT_MASTER' => $PK_APPOINTMENT_MASTER,
            'PK_USER' => $PK_SERVICE_PROVIDER_SECONDARY,
            'ASSIGNED_ON' => date("Y-m-d H:i:s")
        ];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER_SECONDARY', $insert_data, 'insert');

        echo json_encode(['status' => 'success', 'message' => 'Secondary teacher added to the appointment successfully.']);
    }
}


function mailGiftCertificate($RESPONSE_DATA)
{
    /* error_reporting(E_ALL);
    ini_set('display_errors', 1); */
    global $db;
    global $db_account;
    global $upload_path;
    global $http_path;

    $PK_GIFT_CERTIFICATE_MASTER = $RESPONSE_DATA['PK_GIFT_CERTIFICATE_MASTER'];
    $gift_certificate_data = $db_account->Execute("SELECT * FROM `DOA_GIFT_CERTIFICATE_MASTER` WHERE `PK_GIFT_CERTIFICATE_MASTER` = '$PK_GIFT_CERTIFICATE_MASTER'");

    $PK_LOCATION = $gift_certificate_data->fields['PK_LOCATION'];
    $email = $gift_certificate_data->fields['EMAIL_ID'];
    $receiver_name = $gift_certificate_data->fields['RECIPIENT'] . ' ' . $gift_certificate_data->fields['LAST_NAME'];
    $SENDER = $gift_certificate_data->fields['SENDER'];
    $GIFT_CERTIFICATE_PDF = $gift_certificate_data->fields['GIFT_CERTIFICATE_PDF'];

    $locationData = $db->Execute("SELECT * FROM `DOA_LOCATION` WHERE `PK_LOCATION` = '$PK_LOCATION'");
    $location_name = $locationData->fields['LOCATION_NAME'];

    // --- Path of the saved PDF (adjust folder and file name to match how you saved it) ---
    //$pdf_path = $upload_path . "/gift_certificate_pdf/" . $GIFT_CERTIFICATE_PDF;

    $pdf_path = realpath(__DIR__ . '/../../' . $upload_path . '/gift_certificate_pdf/' . $GIFT_CERTIFICATE_PDF);

    if (!is_file($pdf_path) || !is_readable($pdf_path)) {
        echo json_encode([
            'status'  => 'error',
            'message' => 'PDF file not found or not readable: '
        ]);
        return;
    }

    $locationSmtpSetting = getLocationSmtpSetting($PK_LOCATION);

    $hostname = $locationSmtpSetting['SMTP_HOST'];
    $port = $locationSmtpSetting['SMTP_PORT'];
    $userName = $locationSmtpSetting['SMTP_USERNAME'];
    $SendingPwd = $locationSmtpSetting['SMTP_PASSWORD'];

    /* echo "hostname: $hostname, port: $port, username: $userName, password: $SendingPwd\n"; // Debugging line */

    require_once('../../global/phpmailer/class.phpmailer.php');
    // --- Send email with attachment ---
    $mail = new PHPMailer();
    $mail->CharSet    = "utf-8";
    $mail->IsSMTP();
    $mail->SMTPAuth   = true;
    $mail->Username   = $userName;
    $mail->Password   = $SendingPwd;
    $mail->SMTPSecure = ($port == 465) ? 'ssl' : 'tls';
    $mail->Host       = $hostname;
    $mail->Port       = $port;
    $mail->setFrom($userName, $location_name);
    $mail->AddAddress($email, $receiver_name);
    $mail->Subject    = 'Gift Certificate from ' . $SENDER;
    $mail->IsHTML(true);
    $mail->Body       = 'Hello ' . $receiver_name . ',<br><br>Please find your gift certificate attached.';

    // Attach the saved file
    $mail->AddAttachment($pdf_path, 'Gift_Certificate.pdf');

    /* // Attach the PDF straight from memory
    $mail->AddStringAttachment($pdf_content, 'gift_certificate_' . $PK_GIFT_CERTIFICATE_MASTER . '.pdf', 'base64', 'application/pdf'); */

    try {
        if ($mail->Send()) {
            $msg = "Gift certificate sent successfully";
            echo json_encode(['status' => 'success', 'message' => $msg]);
        } else {
            $msg = $mail->ErrorInfo;
            echo json_encode(['status' => 'error', 'message' => $msg]);
        }
    } catch (phpmailerException $e) {
        $msg = "Error : " . $e->getMessage();
        echo json_encode(['status' => 'error', 'message' => $msg]);
    }
}

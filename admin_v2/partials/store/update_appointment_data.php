<?php
require_once('../../../global/config.php');

global $db;
global $db_account;
global $upload_path;

$PK_APPOINTMENT_MASTER = $_POST['PK_APPOINTMENT_MASTER'];
$APPOINTMENT_TYPE = $_POST['APPOINTMENT_TYPE'];
$PK_USER_MASTER = $_POST['PK_USER_MASTER'];

if ($APPOINTMENT_TYPE == 'group_class') {
    $PK_APPOINTMENT_MASTER = $_POST['PK_APPOINTMENT_MASTER'];
    $time = $db_account->Execute("SELECT DURATION FROM DOA_SCHEDULING_CODE WHERE PK_SCHEDULING_CODE = " . $_POST['PK_SCHEDULING_CODE']);
    $duration = $time->fields['DURATION'];
    $startTime = date('H:i:s', strtotime($_POST['START_TIME']));
    if ($duration > 0) {
        $convertedTime = date('H:i:s', strtotime('+' . $duration . 'minutes', strtotime($startTime)));
    } else {
        $convertedTime = date('H:i:s', strtotime('+30 minutes', strtotime($startTime)));
    }
    $GROUP_CLASS_DATA['GROUP_NAME'] = $_POST['GROUP_NAME'];
    $GROUP_CLASS_DATA['START_TIME'] = date('H:i:s', strtotime($_POST['START_TIME']));
    $GROUP_CLASS_DATA['END_TIME'] = date('H:i:s', strtotime($_POST['END_TIME']));
    $GROUP_CLASS_DATA['PK_APPOINTMENT_STATUS'] = isset($_POST['PK_APPOINTMENT_STATUS_NEW']) ? $_POST['PK_APPOINTMENT_STATUS_NEW'] : $_POST['PK_APPOINTMENT_STATUS_OLD'];
    $GROUP_CLASS_DATA['PK_SCHEDULING_CODE'] = $_POST['PK_SCHEDULING_CODE'];
    $GROUP_CLASS_DATA['COMMENT'] = $_POST['COMMENT'];
    $GROUP_CLASS_DATA['INTERNAL_COMMENT'] = $_POST['INTERNAL_COMMENT'];

    $GROUP_CLASS_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
    $GROUP_CLASS_DATA['EDITED_ON'] = date("Y-m-d H:i");

    if (isset($_POST['STANDING_ID']) && ($_POST['STANDING_ID'] > 0)) {
        db_perform_account('DOA_APPOINTMENT_MASTER', $GROUP_CLASS_DATA, 'update', " STANDING_ID =  '$_POST[STANDING_ID]'");
    } else {
        $GROUP_CLASS_DATA['DATE'] = date('Y-m-d', strtotime($_POST['APPOINTMENT_DATE']));
        db_perform_account('DOA_APPOINTMENT_MASTER', $GROUP_CLASS_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$PK_APPOINTMENT_MASTER'");
    }

    $PK_SERVICE_PROVIDER = $_POST['SERVICE_PROVIDER_ID'];
    $db_account->Execute("DELETE FROM `DOA_APPOINTMENT_SERVICE_PROVIDER` WHERE `PK_APPOINTMENT_MASTER` = '$PK_APPOINTMENT_MASTER'");
    for ($k = 0; $k < count($PK_SERVICE_PROVIDER); $k++) {
        $GROUP_CLASS_SP_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $GROUP_CLASS_SP_DATA['PK_USER'] = $PK_SERVICE_PROVIDER[$k];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $GROUP_CLASS_SP_DATA, 'insert');
    }

    $group_class_customers = $db_account->Execute("SELECT PK_USER_MASTER FROM DOA_APPOINTMENT_CUSTOMER WHERE PK_APPOINTMENT_MASTER = '$PK_APPOINTMENT_MASTER'");
    while (!$group_class_customers->EOF) {
        $SELECTED_CUSTOMER = $group_class_customers->fields['PK_USER_MASTER'];
        if ($GROUP_CLASS_DATA['PK_APPOINTMENT_STATUS'] == 2) {
            updateSessionCompletedCountGroupClass($PK_APPOINTMENT_MASTER, $SELECTED_CUSTOMER);
        } else {
            updateSessionCreatedCountGroupClass($PK_APPOINTMENT_MASTER, $SELECTED_CUSTOMER);
        }
        $group_class_customers->MoveNext();
    }

    if (isset($_POST['PK_APPOINTMENT_STATUS_NEW']) && ($_POST['PK_APPOINTMENT_STATUS_OLD'] != $_POST['PK_APPOINTMENT_STATUS_NEW'])) {
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_USER'] = $_SESSION['PK_USER'];
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_STATUS'] = $_POST['PK_APPOINTMENT_STATUS_NEW'];
        $APPOINTMENT_STATUS_HISTORY_DATA['TIME_STAMP'] = date("Y-m-d H:i");
        db_perform_account('DOA_APPOINTMENT_STATUS_HISTORY', $APPOINTMENT_STATUS_HISTORY_DATA, 'insert');
    }

    header("location:../../calendar.php?date=" . $_POST['APPOINTMENT_DATE']);
} elseif ($APPOINTMENT_TYPE == 'special_appointment') {
    $PK_SPECIAL_APPOINTMENT = $_POST['PK_SPECIAL_APPOINTMENT'];

    $SPECIAL_APPOINTMENT_DATA['TITLE'] = $_POST['TITLE'];
    $SPECIAL_APPOINTMENT_DATA['PK_SCHEDULING_CODE'] = $_POST['PK_SCHEDULING_CODE'];
    $SPECIAL_APPOINTMENT_DATA['DATE'] = date('Y-m-d', strtotime($_POST['APPOINTMENT_DATE']));
    $SPECIAL_APPOINTMENT_DATA['ALL_DAY'] = (isset($_POST['ALL_DAY'])) ? 1 : 0;
    if ($SPECIAL_APPOINTMENT_DATA['ALL_DAY'] == 0) {
        $SPECIAL_APPOINTMENT_DATA['START_TIME'] = date('H:i:s', strtotime($_POST['START_TIME']));
        $SPECIAL_APPOINTMENT_DATA['END_TIME'] = date('H:i:s', strtotime($_POST['END_TIME']));
    } else {
        $SPECIAL_APPOINTMENT_DATA['START_TIME'] = '00:00';
        $SPECIAL_APPOINTMENT_DATA['END_TIME'] = '23:59';
    }
    $SPECIAL_APPOINTMENT_DATA['DESCRIPTION'] = $_POST['DESCRIPTION'];
    if (isset($_POST['PK_APPOINTMENT_STATUS_NEW'])) {
        $SPECIAL_APPOINTMENT_DATA['PK_APPOINTMENT_STATUS'] = $_POST['PK_APPOINTMENT_STATUS_NEW'];
    }
    $SPECIAL_APPOINTMENT_DATA['EDITED_BY']    = $_SESSION['PK_USER'];
    $SPECIAL_APPOINTMENT_DATA['EDITED_ON'] = date("Y-m-d H:i");

    db_perform_account('DOA_SPECIAL_APPOINTMENT', $SPECIAL_APPOINTMENT_DATA, 'update', " PK_SPECIAL_APPOINTMENT =  '$PK_SPECIAL_APPOINTMENT'");

    header("location:../../calendar.php?date=" . $_POST['APPOINTMENT_DATE']);
} else {
    if (isset($_POST['PK_ENROLLMENT_MASTER'])) {
        $PK_ENROLLMENT_MASTER_ARRAY = explode(',', $_POST['PK_ENROLLMENT_MASTER']);
        if ($PK_ENROLLMENT_MASTER_ARRAY[0] > 0) {
            $APPOINTMENT_DATA['PK_ENROLLMENT_MASTER'] = $PK_ENROLLMENT_MASTER_ARRAY[0];
        }
        if ($PK_ENROLLMENT_MASTER_ARRAY[1] > 0) {
            $APPOINTMENT_DATA['PK_ENROLLMENT_SERVICE'] = $PK_ENROLLMENT_MASTER_ARRAY[1];
        }
        if ($PK_ENROLLMENT_MASTER_ARRAY[2] > 0) {
            $APPOINTMENT_DATA['PK_SERVICE_MASTER'] = $PK_ENROLLMENT_MASTER_ARRAY[2];
        }
        if ($PK_ENROLLMENT_MASTER_ARRAY[3] > 0) {
            $APPOINTMENT_DATA['PK_SERVICE_CODE'] = $PK_ENROLLMENT_MASTER_ARRAY[3];
        }
    }

    $APPOINTMENT_DATE = date('Y-m-d', strtotime($_POST['APPOINTMENT_DATE']));
    $START_TIME = date('H:i:s', strtotime($_POST['START_TIME']));
    $END_TIME = date('H:i:s', strtotime($_POST['END_TIME']));
    $IS_CONFIRMATION = $_POST['IS_CONFIRMATION'] ?? 0;
    $PK_USER = $_POST['SERVICE_PROVIDER_ID'];

    if ($_POST['PK_APPOINTMENT_STATUS_OLD'] == 4 && $_POST['PK_APPOINTMENT_STATUS_NEW'] != 4 && $IS_CONFIRMATION == 0) {
        $is_other_appointment_exists = $db_account->Execute("SELECT
                                                                AM.PK_APPOINTMENT_MASTER,
                                                                AM.DATE,
                                                                AM.START_TIME,
                                                                AM.END_TIME,
                                                                ASP.PK_USER
                                                            FROM DOA_APPOINTMENT_MASTER AS AM
                                                            INNER JOIN DOA_APPOINTMENT_SERVICE_PROVIDER AS ASP
                                                                ON ASP.PK_APPOINTMENT_MASTER = AM.PK_APPOINTMENT_MASTER
                                                            WHERE AM.DATE = '$APPOINTMENT_DATE'
                                                            AND AM.PK_APPOINTMENT_MASTER != '$PK_APPOINTMENT_MASTER'
                                                            AND ASP.PK_USER = '$PK_USER'
                                                            AND AM.START_TIME < '$END_TIME'
                                                            AND AM.END_TIME > '$START_TIME'
                                                            AND AM.STATUS = 'A'
                                                            AND AM.ACTIVE = 1
                                                            AND AM.PK_APPOINTMENT_STATUS != 6");
        if ($is_other_appointment_exists->RecordCount() > 0) {
            $service_provider_data = $db->Execute("SELECT FIRST_NAME, LAST_NAME FROM DOA_USERS WHERE PK_USER = '$PK_USER'");
            $appointment_customer = $db_account->Execute("SELECT PK_USER_MASTER FROM DOA_APPOINTMENT_CUSTOMER WHERE PK_APPOINTMENT_MASTER = '" . $is_other_appointment_exists->fields['PK_APPOINTMENT_MASTER'] . "' LIMIT 1");
            $customer_data = $db->Execute("SELECT FIRST_NAME, LAST_NAME FROM DOA_USERS INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER WHERE DOA_USER_MASTER.PK_USER_MASTER = " . $appointment_customer->fields['PK_USER_MASTER']);
            $return_data = array(
                'status' => 'error',
                'message' => $service_provider_data->fields['FIRST_NAME'] . ' ' . $service_provider_data->fields['LAST_NAME'] . ' already has ' . $customer_data->fields['FIRST_NAME'] . ' ' . $customer_data->fields['LAST_NAME'] . '  at ' . date('g:i A', strtotime($is_other_appointment_exists->fields['START_TIME'])) . '-' . date('g:i A', strtotime($is_other_appointment_exists->fields['END_TIME'])) . '. Save anyway? '
            );
            echo json_encode($return_data);
            exit;
        }
    }

    $PK_APPOINTMENT_STATUS = $_POST['PK_APPOINTMENT_STATUS_NEW'] ?? $_POST['PK_APPOINTMENT_STATUS_OLD'];
    $START_TIME = $_POST['START_TIME'];

    if (isset($_FILES['IMAGE']['name']) && $_FILES['IMAGE']['name'] != '') {
        if (!file_exists('../../../' . $upload_path . '/appointment_image/')) {
            mkdir('../../../' . $upload_path . '/appointment_image/', 0777, true);
            chmod('../../../' . $upload_path . '/appointment_image/', 0777);
        }

        $extn = explode(".", $_FILES['IMAGE']['name']);
        $iindex = count($extn) - 1;
        $rand_string = time() . "-" . rand(100000, 999999);
        $file11 = 'appointment_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension = strtolower($extn[$iindex]);

        if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
            $upload_dir   = '../../../' . $upload_path . '/appointment_image/' . $file11;
            $image_path    = '../' . $upload_path . '/appointment_image/' . $file11;
            move_uploaded_file($_FILES['IMAGE']['tmp_name'], $upload_dir);
            $APPOINTMENT_DATA['IMAGE'] = $image_path;
        }
    }

    if (isset($_FILES['IMAGE_2']['name']) && $_FILES['IMAGE_2']['name'] != '') {
        if (!file_exists('../../../' . $upload_path . '/appointment_image/')) {
            mkdir('../../../' . $upload_path . '/appointment_image/', 0777, true);
            chmod('../../../' . $upload_path . '/appointment_image/', 0777);
        }

        $extn = explode(".", $_FILES['IMAGE_2']['name']);
        $iindex = count($extn) - 1;
        $rand_string = time() . "-" . rand(100000, 999999);
        $file11 = 'appointment_image_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension = strtolower($extn[$iindex]);

        if ($extension == "gif" || $extension == "jpeg" || $extension == "pjpeg" || $extension == "png" || $extension == "jpg") {
            $upload_dir   = '../../../' . $upload_path . '/appointment_image/' . $file11;
            $image_path    = '../' . $upload_path . '/appointment_image/' . $file11;
            move_uploaded_file($_FILES['IMAGE_2']['tmp_name'], $upload_dir);
            $APPOINTMENT_DATA['IMAGE_2'] = $image_path;
        }
    }

    if (isset($_FILES['VIDEO']['name']) && $_FILES['VIDEO']['name'] != '') {
        if (!file_exists('../../../' . $upload_path . '/appointment_video/')) {
            mkdir('../../../' . $upload_path . '/appointment_video/', 0777, true);
            chmod('../../../' . $upload_path . '/appointment_video/', 0777);
        }

        $extn = explode(".", $_FILES['VIDEO']['name']);
        $iindex = count($extn) - 1;
        $rand_string = time() . "-" . rand(100000, 999999);
        $file11 = 'appointment_video_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension = strtolower($extn[$iindex]);

        if ($extension == "mp4" || $extension == "avi" || $extension == "mov" || $extension == "wmv") {
            $upload_dir   = '../../../' . $upload_path . '/appointment_video/' . $file11;
            $video_path    = '../' . $upload_path . '/appointment_video/' . $file11;
            move_uploaded_file($_FILES['VIDEO']['tmp_name'], $upload_dir);
            $APPOINTMENT_DATA['VIDEO'] = $video_path;
        }
    }

    if (isset($_FILES['VIDEO_2']['name']) && $_FILES['VIDEO_2']['name'] != '') {
        if (!file_exists('../../../' . $upload_path . '/appointment_video/')) {
            mkdir('../../../' . $upload_path . '/appointment_video/', 0777, true);
            chmod('../../../' . $upload_path . '/appointment_video/', 0777);
        }

        $extn = explode(".", $_FILES['VIDEO_2']['name']);
        $iindex = count($extn) - 1;
        $rand_string = time() . "-" . rand(100000, 999999);
        $file11 = 'appointment_video_' . $_SESSION['PK_USER'] . $rand_string . "." . $extn[$iindex];
        $extension = strtolower($extn[$iindex]);

        if ($extension == "mp4" || $extension == "avi" || $extension == "mov" || $extension == "wmv") {
            $upload_dir   = '../../../' . $upload_path . '/appointment_video/' . $file11;
            $video_path    = '../' . $upload_path . '/appointment_video/' . $file11;
            move_uploaded_file($_FILES['VIDEO_2']['tmp_name'], $upload_dir);
            $APPOINTMENT_DATA['VIDEO_2'] = $video_path;
        }
    }

    /* $time = $db_account->Execute("SELECT DURATION FROM DOA_SCHEDULING_CODE WHERE PK_SCHEDULING_CODE = " . $_POST['PK_SCHEDULING_CODE']);
    $duration = $time->fields['DURATION'];
    $startTime = date('H:i:s', strtotime($START_TIME));
    if ($duration > 0) {
        $convertedTime = date('H:i:s', strtotime('+' . $duration . 'minutes', strtotime($startTime)));
    } else {
        $convertedTime = date('H:i:s', strtotime('+30 minutes', strtotime($startTime)));
    }
    $APPOINTMENT_DATA['START_TIME'] = date('H:i:s', strtotime($START_TIME));
    $APPOINTMENT_DATA['END_TIME'] = date('H:i:s', strtotime($convertedTime)); */

    $APPOINTMENT_DATA['DATE'] = date('Y-m-d', strtotime($_POST['APPOINTMENT_DATE']));

    if (isset($_POST['START_TIME']) && isset($_POST['END_TIME'])) {
        $APPOINTMENT_DATA['START_TIME'] = date('H:i:s', strtotime($_POST['START_TIME']));
        $APPOINTMENT_DATA['END_TIME'] = date('H:i:s', strtotime($_POST['END_TIME']));
    }

    $APPOINTMENT_DATA['PK_SCHEDULING_CODE'] = $_POST['PK_SCHEDULING_CODE'];
    $APPOINTMENT_DATA['PK_APPOINTMENT_STATUS'] = $PK_APPOINTMENT_STATUS;
    $APPOINTMENT_DATA['COMMENT'] = $_POST['COMMENT'];
    if (isset($_POST['NO_SHOW'])) {
        $APPOINTMENT_DATA['NO_SHOW'] = $_POST['NO_SHOW'];
    }
    if (isset($_POST['INTERNAL_COMMENT'])) {
        $APPOINTMENT_DATA['INTERNAL_COMMENT'] = $_POST['INTERNAL_COMMENT'];
    }
    $APPOINTMENT_DATA['IS_CHARGED'] = ($PK_APPOINTMENT_STATUS == 2) ? 1 : $_POST['IS_CHARGED'];
    $APPOINTMENT_DATA['EDITED_BY'] = $_SESSION['PK_USER'];
    $APPOINTMENT_DATA['EDITED_ON'] = date("Y-m-d H:i");

    if (isset($_POST['STANDING_ID']) && ($_POST['STANDING_ID'] > 0)) {
        db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'update', " STANDING_ID =  '$_POST[STANDING_ID]'");

        $appointment_id = [];
        $appointment_id_row = $db_account->Execute("SELECT `PK_APPOINTMENT_MASTER` FROM `DOA_APPOINTMENT_MASTER` WHERE `STANDING_ID` = '$_POST[STANDING_ID]'");
        while (!$appointment_id_row->EOF) {
            $appointment_id[] = $appointment_id_row->fields['PK_APPOINTMENT_MASTER'];
            $appointment_id_row->MoveNext();
        }

        $APPOINTMENT_SP_DATA['PK_USER'] = $_POST['SERVICE_PROVIDER_ID'];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'update', " PK_APPOINTMENT_MASTER IN (" . implode(',', $appointment_id) . ")");
    } else {
        if (isset($_POST['DATE'])) {
            $APPOINTMENT_DATA['DATE'] = date('Y-m-d', strtotime($_POST['DATE']));
        }
        db_perform_account('DOA_APPOINTMENT_MASTER', $APPOINTMENT_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$PK_APPOINTMENT_MASTER'");

        $APPOINTMENT_SP_DATA['PK_USER'] = $_POST['SERVICE_PROVIDER_ID'];
        db_perform_account('DOA_APPOINTMENT_SERVICE_PROVIDER', $APPOINTMENT_SP_DATA, 'update', " PK_APPOINTMENT_MASTER =  '$PK_APPOINTMENT_MASTER'");
    }

    if (isset($_POST['PK_APPOINTMENT_STATUS_NEW']) && ($_POST['PK_APPOINTMENT_STATUS_OLD'] != $_POST['PK_APPOINTMENT_STATUS_NEW'])) {
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_MASTER'] = $PK_APPOINTMENT_MASTER;
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_USER'] = $_SESSION['PK_USER'];
        $APPOINTMENT_STATUS_HISTORY_DATA['PK_APPOINTMENT_STATUS'] = $_POST['PK_APPOINTMENT_STATUS_NEW'];
        $APPOINTMENT_STATUS_HISTORY_DATA['TIME_STAMP'] = date("Y-m-d H:i");
        db_perform_account('DOA_APPOINTMENT_STATUS_HISTORY', $APPOINTMENT_STATUS_HISTORY_DATA, 'insert');
    }

    if ($PK_APPOINTMENT_STATUS == 6) {
        rearrangeSerialNumber($PK_USER_MASTER);
    }

    adjustEnrollmentAppointment($PK_APPOINTMENT_MASTER);

    $return_data = array(
        'status' => 'success',
        'message' => 'Appointment updated successfully.',
        'date' => date("m/d/Y", strtotime($APPOINTMENT_DATA['DATE'])),
    );
    echo json_encode($return_data);
}

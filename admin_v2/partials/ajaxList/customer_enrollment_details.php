<?php
require_once('../../../global/config.php');
global $db;
global $db_account;
global $master_database;
global $results_per_page;
global $service_provider_title;

$PK_USER = !empty($_GET['PK_USER']) ? $_GET['PK_USER'] : 0;
$PK_USER_MASTER = !empty($_GET['PK_USER_MASTER']) ? $_GET['PK_USER_MASTER'] : 0;
$PK_ENROLLMENT_MASTER = !empty($_GET['PK_ENROLLMENT_MASTER']) ? $_GET['PK_ENROLLMENT_MASTER'] : 0;
$ENROLLMENT_ID = !empty($_GET['ENROLLMENT_ID']) ? $_GET['ENROLLMENT_ID'] : 0;
$type = !empty($_GET['type']) ? $_GET['type'] : 0;

$DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];
$LOCATION_ARRAY = explode(',', $DEFAULT_LOCATION_ID);

$SALES_TAX_PERCENT = getSalesTax($LOCATION_ARRAY[0]);


if ($type == 'completed') {
    $ledger_condition = " (DOA_ENROLLMENT_LEDGER.STATUS = 'CO' || DOA_ENROLLMENT_LEDGER.STATUS = 'C') ";
} else {
    $ledger_condition = " (DOA_ENROLLMENT_LEDGER.STATUS = 'CA' || DOA_ENROLLMENT_LEDGER.STATUS = 'A') ";
}


$ALL_APPOINTMENT_QUERY = "SELECT
                            DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER,
                            DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_MASTER,
                            DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_SERVICE,
                            DOA_APPOINTMENT_MASTER.GROUP_NAME,
                            DOA_APPOINTMENT_MASTER.SERIAL_NUMBER,
                            DOA_APPOINTMENT_MASTER.DATE,
                            DOA_APPOINTMENT_MASTER.START_TIME,
                            DOA_APPOINTMENT_MASTER.END_TIME,
                            DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE,
                            DOA_APPOINTMENT_MASTER.IS_PAID,
                            DOA_SERVICE_MASTER.SERVICE_NAME,
                            DOA_SERVICE_CODE.PK_SERVICE_CODE,
                            DOA_SERVICE_CODE.SERVICE_CODE,
                            DOA_SCHEDULING_CODE.UNIT,
                            DOA_SCHEDULING_CODE.SCHEDULING_CODE,
                            DOA_SCHEDULING_CODE.COLOR_CODE,
                            DOA_APPOINTMENT_MASTER.IS_PAID,
                            DOA_APPOINTMENT_MASTER.IS_CHARGED,
                            DOA_APPOINTMENT_STATUS.STATUS_CODE,
                            DOA_APPOINTMENT_STATUS.COLOR_CODE AS STATUS_COLOR,
                            DOA_APPOINTMENT_STATUS.APPOINTMENT_STATUS,
                            CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME
                        FROM
                            DOA_APPOINTMENT_MASTER
                        LEFT JOIN DOA_SCHEDULING_CODE ON DOA_APPOINTMENT_MASTER.PK_SCHEDULING_CODE = DOA_SCHEDULING_CODE.PK_SCHEDULING_CODE
                        LEFT JOIN DOA_APPOINTMENT_ENROLLMENT ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_ENROLLMENT.PK_APPOINTMENT_MASTER
                        LEFT JOIN DOA_SERVICE_MASTER ON DOA_APPOINTMENT_MASTER.PK_SERVICE_MASTER = DOA_SERVICE_MASTER.PK_SERVICE_MASTER
                        LEFT JOIN $master_database.DOA_APPOINTMENT_STATUS AS DOA_APPOINTMENT_STATUS ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_STATUS = DOA_APPOINTMENT_STATUS.PK_APPOINTMENT_STATUS 
                        LEFT JOIN DOA_SERVICE_CODE ON DOA_APPOINTMENT_MASTER.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE
                        LEFT JOIN DOA_APPOINTMENT_SERVICE_PROVIDER ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER
                        LEFT JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_USERS.PK_USER = DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER
                        %s
                        /*AND DOA_APPOINTMENT_MASTER.STATUS = 'A'*/
                        GROUP BY DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER
                        ORDER BY DOA_APPOINTMENT_MASTER.DATE ASC, DOA_APPOINTMENT_MASTER.START_TIME ASC";

$details = $db_account->Execute("SELECT count(DOA_ENROLLMENT_LEDGER.IS_PAID) AS PAID FROM `DOA_ENROLLMENT_LEDGER` WHERE DOA_ENROLLMENT_LEDGER.IS_PAID = 0 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
$paid_count = $details->RecordCount() > 0 ? $details->fields['PAID'] : 0;

$serviceCodeData = $db_account->Execute("SELECT PK_ENROLLMENT_SERVICE FROM DOA_ENROLLMENT_SERVICE WHERE DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
$enrollment_service_array = [];
while (!$serviceCodeData->EOF) {
    $enrollment_service_array[] = $serviceCodeData->fields['PK_ENROLLMENT_SERVICE'];
    $serviceCodeData->MoveNext();
}
?>

<h6 class="mb-2" style="color: #f44336;">Enrollment Details</h6>
<table id="myTable" class="table billing_details">
    <thead style="cursor:pointer;" onclick="$(this).next().slideToggle();">
        <tr>
            <th style="text-align: left; padding-left: 32px;">Due Date</th>
            <th style="text-align: center;">Transaction Type</th>
            <th style="text-align: center;">Billed Amount</th>
            <th style="text-align: center;">Sales Tax</th>
            <th style="text-align: center;">Paid Amount</th>
            <th style="text-align: center;">Tip Amount</th>
            <th style="text-align: center;">Payment Type</th>
            <th style="text-align: center;">Balance</th>
            <th style="text-align: right;">
                <?php if ($paid_count > 0) { ?>
                    <input type="checkbox" class="pay_now_check" id="toggleEnrollment_<?= $PK_ENROLLMENT_MASTER ?>" onclick="toggleEnrollmentCheckboxes(<?= $PK_ENROLLMENT_MASTER ?>); event.stopPropagation();" style="margin-right: 10px;" />
                    <button type="button" class="btn btn-secondary pay_selected_btn" onclick="event.stopPropagation(); paySelected(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $ENROLLMENT_ID ?>')" disabled style="margin-right: 10px;"> Pay Selected</button>
                <?php } ?>
            </th>
        </tr>
    </thead>

    <tbody>
        <?php
        /*$payment_count = $billing_details = $db_account->Execute("SELECT * FROM DOA_ENROLLMENT_LEDGER WHERE PK_ENROLLMENT_MASTER = ".$PK_ENROLLMENT_MASTER." AND TRANSACTION_TYPE = 'Payment' AND IS_PAID = 1");
    $payment_counter = $payment_count->RecordCount();*/
        $b = 0;
        $p = 0;
        $billed_amount = 0;
        $balance = 0;
        $billing_details = $db_account->Execute("SELECT DOA_ENROLLMENT_LEDGER.*, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT FROM DOA_ENROLLMENT_LEDGER LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_LEDGER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE ((STATUS IN ('C','CA') AND IS_PAID = 1) OR STATUS IN ('A','CO')) AND " . $ledger_condition . " AND DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER . " AND ENROLLMENT_LEDGER_PARENT = 0 ORDER BY DUE_DATE ASC, PK_ENROLLMENT_LEDGER ASC");
        while (!$billing_details->EOF) {
            $billed_amount = $billing_details->fields['BILLED_AMOUNT'];
            $balance = ($billing_details->fields['BILLED_AMOUNT'] + $balance);
            $SALES_TAX_PERCENT = $billing_details->fields['SALES_TAX_PERCENT'];
        ?>
            <tr style="border-style: hidden; background-color: <?= (fmod($b, 2) == 0) ? '#ebeced' : '' ?>;">
                <td style="text-align: left; width:18%;">
                    <a href="javascript:" title="Edit Info" onmouseover="getEditHistory(this, <?= $billing_details->fields['PK_ENROLLMENT_LEDGER'] ?>, 'enrollment_ledger')"><i class="fa fa-info-circle" style="font-size: 17px; margin-right: 5px;"></i></a>
                    <?= date('m/d/Y', strtotime($billing_details->fields['DUE_DATE'])) ?>
                    <a href="javascript:" title="Edit Due Date" onclick="editBillingDueDate(this, <?= $billing_details->fields['PK_ENROLLMENT_LEDGER'] ?>, '<?= date('m/d/Y', strtotime($billing_details->fields['DUE_DATE'])) ?>', 'billing')"><i class="fa fa-pencil" style="font-size: 16px; margin-left: 5px;"></i></a>
                </td>
                <td style="text-align: center;"><?= $billing_details->fields['TRANSACTION_TYPE'] ?></td>
                <td style="text-align: right; padding-right: 45px;"><?= $billing_details->fields['BILLED_AMOUNT'] ?></td>
                <?php $subTotal = $billing_details->fields['BILLED_AMOUNT'] / (1 + ($SALES_TAX_PERCENT / 100)); ?>
                <td style="text-align: right; padding-right: 45px;"><?= number_format($billing_details->fields['BILLED_AMOUNT'] - $subTotal, 2) ?></td>
                <td style="text-align: center;"></td>
                <td style="text-align: center;"></td>
                <td style="text-align: center;"></td>
                <td style="text-align: right; padding-right: 45px;"></td>
                <td style="text-align: right; padding-right: 45px;">
                    <?php if ($billing_details->fields['IS_PAID'] == 0 && $billing_details->fields['STATUS'] == 'A') {
                        if ($billing_details->fields['AMOUNT_REMAIN'] > 0) { ?>
                            <button id="payNow" class="pay_now_button btn btn-secondary" onclick="payNow(<?= $PK_ENROLLMENT_MASTER ?>, <?= $billing_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $billing_details->fields['AMOUNT_REMAIN'] ?>, '<?= $ENROLLMENT_ID ?>');">Pay Now</button>
                        <?php } else { ?>
                            <label><input type="checkbox" name="PK_ENROLLMENT_LEDGER[]" class="pay_now_check PK_ENROLLMENT_LEDGER PAYMENT_CHECKBOX_<?= $PK_ENROLLMENT_MASTER ?>" data-billed_amount="<?= $billing_details->fields['BILLED_AMOUNT'] ?>" value="<?= $billing_details->fields['PK_ENROLLMENT_LEDGER'] ?>" style="margin-right: 10px;"></label>
                            <button id="payNow" class="pay_now_button btn btn-secondary" onclick="payNow(<?= $PK_ENROLLMENT_MASTER ?>, <?= $billing_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $billing_details->fields['BILLED_AMOUNT'] ?>, '<?= $ENROLLMENT_ID ?>');">Pay Now</button>
                    <?php }
                    } ?>
                </td>
            </tr>
            <?php
            $payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.*, DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE, DOA_PAYMENT_TYPE.PAYMENT_TYPE, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE PK_ENROLLMENT_LEDGER = " . $billing_details->fields['PK_ENROLLMENT_LEDGER'] . "");
            if ($payment_details->RecordCount() > 0) {
                $SALES_TAX_PERCENT = $payment_details->fields['SALES_TAX_PERCENT'];
                $p++;
                $balance = $billed_amount;
                $refund_balance = 0;
                while (!$payment_details->EOF) {
                    $PK_ENROLLMENT_MASTER = $payment_details->fields['PK_ENROLLMENT_MASTER'];
                    $PK_ENROLLMENT_LEDGER = $payment_details->fields['PK_ENROLLMENT_LEDGER'];
                    $PK_ENROLLMENT_PAYMENT = $payment_details->fields['PK_ENROLLMENT_PAYMENT'];

                    $tips_data = $db_account->Execute("SELECT TIP_AMOUNT FROM DOA_ENROLLMENT_TIP WHERE PK_ENROLLMENT_MASTER = $PK_ENROLLMENT_MASTER AND PK_ENROLLMENT_PAYMENT = $PK_ENROLLMENT_PAYMENT LIMIT 1");

                    if ($payment_details->fields['TYPE'] == 'Payment' && $payment_details->fields['IS_REFUNDED'] == 0) {
                        $balance -= $payment_details->fields['AMOUNT'];
                        $refund_balance = $payment_details->fields['AMOUNT'];;
                    } elseif ($payment_details->fields['TYPE'] == 'Payment' && $payment_details->fields['IS_REFUNDED'] == 1) {
                        $refund_balance = $payment_details->fields['AMOUNT'];;
                    } elseif ($payment_details->fields['TYPE'] == 'Refund') {
                        $refund_balance -= $payment_details->fields['AMOUNT'];
                    }

                    if ($payment_details->fields['TYPE'] == 'Move') {
                        $payment_type = 'Wallet';
                    } elseif ($payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                        $payment_info = json_decode($payment_details->fields['PAYMENT_INFO']);
                        $payment_type = $payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                    } elseif (in_array($payment_details->fields['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
                        $payment_info = json_decode($payment_details->fields['PAYMENT_INFO']);
                        $payment_type = $payment_details->fields['PAYMENT_TYPE'] . " # " . ((isset($payment_info->LAST4)) ? $payment_info->LAST4 : '');
                    } elseif ($payment_details->fields['PK_PAYMENT_TYPE'] == '7') {
                        $receipt_number_array = explode(',', $payment_details->fields['RECEIPT_NUMBER']);
                        $payment_type_array = [];
                        foreach ($receipt_number_array as $receipt_number) {
                            $receipt_payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE, DOA_ENROLLMENT_PAYMENT.PAYMENT_INFO, DOA_PAYMENT_TYPE.PAYMENT_TYPE FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE WHERE IS_ORIGINAL_RECEIPT = 1 AND DOA_ENROLLMENT_PAYMENT.RECEIPT_NUMBER = '$receipt_number'");
                            if ($receipt_payment_details->RecordCount() > 0) {
                                if ($receipt_payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                                    $payment_info = json_decode($receipt_payment_details->fields['PAYMENT_INFO']);
                                    $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                                } elseif (in_array($receipt_payment_details->fields['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
                                    $payment_info = json_decode($receipt_payment_details->fields['PAYMENT_INFO']);
                                    $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'] . " # " . ((isset($payment_info->LAST4)) ? $payment_info->LAST4 : '');
                                } else {
                                    $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'];
                                }
                            }
                        }
                        $payment_type = implode(', ', $payment_type_array);
                    } else {
                        $payment_type = $payment_details->fields['PAYMENT_TYPE'];
                    } ?>
                    <tr style="border-style: hidden; color: <?= ($payment_details->fields['TYPE'] == 'Refund') ? 'green' : '' ?>; background-color: <?= (fmod($b, 2) == 0) ? '#ebeced' : '' ?>;">
                        <td style="text-align: left;">
                            <a href="javascript:" title="Edit Info" onmouseover="getEditHistory(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, 'enrollment_payment')"><i class="fa fa-info-circle" style="font-size: 17px; margin-right: 5px;"></i></a>
                            <?= date('m/d/Y', strtotime($payment_details->fields['PAYMENT_DATE'])) ?>
                            <a href="javascript:" title="Edit Due Date" onclick="editBillingDueDate(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, '<?= date('m/d/Y', strtotime($payment_details->fields['PAYMENT_DATE'])) ?>', 'payment')"><i class="fa fa-pencil" style="font-size: 16px; margin-left: 5px;"></i></a>
                            <?php if ($payment_details->fields['PK_PAYMENT_TYPE'] != 1 && $payment_details->fields['PK_PAYMENT_TYPE'] != 14 && $payment_details->fields['PK_PAYMENT_TYPE'] != 7 && $payment_details->fields['IS_REFUNDED'] == 0) { ?>
                                <a href="javascript:" title="Delete" onclick="deletePayment(<?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $payment_details->fields['AMOUNT'] ?>)" style="color: red;"><i class="fa fa-trash" style="font-size: 16px; margin-left: 5px;"></i></a>
                            <?php } ?>
                        </td>
                        <td style="text-align: center;"><?= $payment_details->fields['TYPE'] ?></td>
                        <td></td>
                        <?php $subTotal = $payment_details->fields['AMOUNT'] / (1 + ($SALES_TAX_PERCENT / 100)); ?>
                        <td style="text-align: right; padding-right: 45px;"><?= number_format($payment_details->fields['AMOUNT'] - $subTotal, 2) ?></td>
                        <td style="text-align: right; padding-right: 45px;"><?= $payment_details->fields['AMOUNT'] ?></td>
                        <td style="text-align: right; padding-right: 45px;"><?= (($tips_data->RecordCount() > 0) && $tips_data->fields['TIP_AMOUNT'] > 0) ? $tips_data->fields['TIP_AMOUNT'] : '' ?></td>
                        <td style="text-align: center;"><?= $payment_type ?></td>
                        <td style="text-align: right; padding-right: 45px;"><?= ($payment_details->fields['TYPE'] == 'Payment' || $payment_details->fields['TYPE'] == 'Adjustment') ? number_format((float)$balance, 2, '.', '') : number_format((float)$refund_balance, 2, '.', '') ?></td>
                        <td style="text-align: right; padding-right: 45px;">
                            <?php if (($payment_details->fields['IS_REFUNDED'] == 0) && ($billing_details->fields['STATUS'] == 'A') && (in_array((int)$_SESSION['PK_ROLES'], [2, 3, 11])) && ($payment_details->fields['TYPE'] == 'Payment')) { ?>
                                <a class="btn btn-secondary <?= ($payment_details->fields['IS_REFUNDED'] == 1) ? 'disabled' : '' ?>" href="javascript:" onclick="moveToWallet(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $PK_USER_MASTER ?>, <?= $payment_details->fields['AMOUNT'] ?>, 'active', 'Move', <?= $p ?>)">Move</a>
                                <a class="btn btn-secondary <?= ($payment_details->fields['IS_REFUNDED'] == 1) ? 'disabled' : '' ?>" href="javascript:" onclick="moveToWallet(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $PK_USER_MASTER ?>, <?= $payment_details->fields['AMOUNT'] ?>, 'active', 'Refund', <?= $p ?>)">Refund</a>
                            <?php } /* elseif (($payment_details->fields['IS_REFUNDED'] == 1 && $billing_details->fields['AMOUNT_REMAIN'] > 0) && ($billing_details->fields['STATUS'] == 'A' || in_array((int)$_SESSION['PK_ROLES'], [2, 3, 11])) && ($payment_details->fields['TYPE'] == 'Payment')) { ?>
                                <a class="btn btn-secondary <?= ($payment_details->fields['IS_EXPORTED_TO_AMI'] == 1) ? 'disabled' : '' ?>" href="javascript:" onclick="moveToWallet(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $PK_USER_MASTER ?>, <?= ($billed_amount - $billing_details->fields['AMOUNT_REMAIN']) ?>, 'active', 'Move', <?= $p ?>)">Move</a>
                                <a class="btn btn-secondary" href="javascript:" onclick="moveToWallet(this, <?= $payment_details->fields['PK_ENROLLMENT_PAYMENT'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $payment_details->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $PK_USER_MASTER ?>, <?= ($billed_amount - $billing_details->fields['AMOUNT_REMAIN']) ?>, 'active', 'Refund', <?= $p ?>)">Refund</a>
                            <?php } */ ?>
                            <a class="btn btn-secondary" onclick="openReceipt(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $payment_details->fields['RECEIPT_NUMBER'] ?>')" href="javascript:">Receipt</a>&nbsp;<i class="bi bi-envelope-fill" title="Mail to Customer" style="font-size: 18px; color: #39b54a; margin-left: 10px; cursor: pointer;" onclick="mailReceiptToCustomer(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $payment_details->fields['RECEIPT_NUMBER'] ?>')"></i>
                            <?php if ($payment_details->fields['IS_EXPORTED_TO_AMI'] == 1) { ?>
                                <p style="color: #fb8138; font-size: 10px; margin: auto;">Exported to AMI</p>
                            <?php } ?>
                        </td>
                    </tr>
            <?php $payment_details->MoveNext();
                }
            }
            $b++;
            $billing_details->MoveNext();
        }
        $cancelled_enrollment_ledger = $db_account->Execute("SELECT DOA_ENROLLMENT_LEDGER.*, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT FROM `DOA_ENROLLMENT_LEDGER` LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_LEDGER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER . " AND DOA_ENROLLMENT_LEDGER.ENROLLMENT_LEDGER_PARENT = -1");
        while (!$cancelled_enrollment_ledger->EOF) {
            $SALES_TAX_PERCENT = $cancelled_enrollment_ledger->fields['SALES_TAX_PERCENT'];
            ?>
            <tr style="color: <?= (($cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] == 'Refund' || $cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] == 'Refund Credit Available') ? 'green' : (($cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] == 'Cancelled' || $cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] == 'Billing' || $cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] == 'Balance Owed') ? 'red' : '')) ?>;">
                <td style="text-align: left; width:18%;"><?= date('m/d/Y', strtotime($cancelled_enrollment_ledger->fields['DUE_DATE'])) ?></td>
                <td style="text-align: center;">Canceled<?php /*=$cancelled_enrollment_ledger->fields['TRANSACTION_TYPE']*/ ?></td>
                <td style="text-align: right; padding-right: 45px;"><?= $cancelled_enrollment_ledger->fields['BILLED_AMOUNT'] ?></td>
                <?php $subTotal = $cancelled_enrollment_ledger->fields['BILLED_AMOUNT'] / (1 + ($SALES_TAX_PERCENT / 100)); ?>
                <td style="text-align: right; padding-right: 45px;"><?= number_format($cancelled_enrollment_ledger->fields['BILLED_AMOUNT'] - $subTotal, 2) ?></td>
                <td style="text-align: right; padding-right: 45px;"></td>
                <td style="text-align: right; padding-right: 45px;"></td>
                <td style="text-align: center;"><?= $cancelled_enrollment_ledger->fields['TRANSACTION_TYPE'] ?></td>
                <td style="text-align: right; padding-right: 45px;"><?= number_format((float)$cancelled_enrollment_ledger->fields['BALANCE'], 2, '.', '') ?></td>
                <td style="text-align: right; padding-right: 45px;">
                    <?php if ($cancelled_enrollment_ledger->fields['IS_PAID'] == 0) { ?>
                        <button id="payNow" class="pay_now_button btn btn-secondary" onclick="payNow(<?= $cancelled_enrollment_ledger->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $cancelled_enrollment_ledger->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $cancelled_enrollment_ledger->fields['BILLED_AMOUNT'] ?>, '');" style="color: red; border: 2px solid red; font-weight: bold;">Pay Now</button>
                    <?php } elseif ($cancelled_enrollment_ledger->fields['IS_PAID'] == 2) { ?>
                        <button class="btn btn-secondary" onclick="moveToWallet(this, 0, <?= $cancelled_enrollment_ledger->fields['PK_ENROLLMENT_MASTER'] ?>, <?= $cancelled_enrollment_ledger->fields['PK_ENROLLMENT_LEDGER'] ?>, <?= $PK_USER_MASTER ?>, <?= $cancelled_enrollment_ledger->fields['BALANCE'] ?>, 'cancelled', 'Refund', 0)" style="color: #39b54a; border: 2px solid #39b54a; font-weight: bold;">Refund</button>
                    <?php } ?>
                </td>
            </tr>

            <?php
            $cancelled_enrollment_payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.*, DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE, DOA_PAYMENT_TYPE.PAYMENT_TYPE, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE PK_ENROLLMENT_LEDGER = " . $cancelled_enrollment_ledger->fields['PK_ENROLLMENT_LEDGER']);
            if ($cancelled_enrollment_payment_details->RecordCount() > 0) {
                $p++;
                $balance = $billed_amount;
                while (!$cancelled_enrollment_payment_details->EOF) {
                    if ($cancelled_enrollment_payment_details->fields['TYPE'] == 'Move') {
                        $payment_type = 'Wallet';
                    } elseif ($cancelled_enrollment_payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                        $payment_info = json_decode($cancelled_enrollment_payment_details->fields['PAYMENT_INFO']);
                        $payment_type = $cancelled_enrollment_payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                    } elseif (in_array($cancelled_enrollment_payment_details->fields['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
                        $payment_info = json_decode($cancelled_enrollment_payment_details->fields['PAYMENT_INFO']);
                        $payment_type = $cancelled_enrollment_payment_details->fields['PAYMENT_TYPE'] . " # " . ((isset($payment_info->LAST4)) ? $payment_info->LAST4 : '');
                    } elseif ($cancelled_enrollment_payment_details->fields['PK_PAYMENT_TYPE'] == '7') {
                        $receipt_number_array = explode(',', $cancelled_enrollment_payment_details->fields['RECEIPT_NUMBER']);
                        $payment_type_array = [];
                        foreach ($receipt_number_array as $receipt_number) {
                            $receipt_payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE, DOA_ENROLLMENT_PAYMENT.PAYMENT_INFO, DOA_PAYMENT_TYPE.PAYMENT_TYPE FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE WHERE DOA_ENROLLMENT_PAYMENT.RECEIPT_NUMBER = '$receipt_number'");
                            if ($receipt_payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                                $payment_info = json_decode($receipt_payment_details->fields['PAYMENT_INFO']);
                                $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                            } else {
                                $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'];
                            }
                        }
                        $payment_type = implode(', ', $payment_type_array);
                    } else {
                        $payment_type = $cancelled_enrollment_payment_details->fields['PAYMENT_TYPE'];
                    } ?>
                    <tr style="border-style: hidden; color: <?= ($cancelled_enrollment_payment_details->fields['TYPE'] == 'Refund') ? 'green' : '' ?>; background-color: <?= (fmod($b, 2) == 0) ? '#ebeced' : '' ?>;">
                        <td style="text-align: left; width:18%;"><?= date('m/d/Y', strtotime($cancelled_enrollment_payment_details->fields['PAYMENT_DATE'])) ?></td>
                        <td style="text-align: center;"><?= $cancelled_enrollment_payment_details->fields['TYPE'] ?></td>
                        <td style="text-align: right; padding-right: 45px;"><?= number_format($cancelled_enrollment_payment_details->fields['AMOUNT'], 2) ?></td>
                        <?php $subTotal = $cancelled_enrollment_payment_details->fields['AMOUNT'] / (1 + ($SALES_TAX_PERCENT / 100)); ?>
                        <td style="text-align: right; padding-right: 45px;"><?= number_format($cancelled_enrollment_payment_details->fields['AMOUNT'] - $subTotal, 2) ?></td>
                        <td></td>
                        <td style="text-align: right; padding-right: 45px;"></td>
                        <td style="text-align: center;"><?= $payment_type ?></td>
                        <td style="text-align: right; padding-right: 45px;"></td>
                        <td style="text-align: right; padding-right: 45px;">
                            <a class="btn btn-secondary" onclick="openReceipt(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $cancelled_enrollment_payment_details->fields['RECEIPT_NUMBER'] ?>')" href="javascript:">Receipt</a>&nbsp;<i class="bi bi-envelope-fill" title="Mail to Customer" style="font-size: 18px; color: #39b54a; margin-left: 10px; cursor: pointer;" onclick="mailReceiptToCustomer(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $cancelled_enrollment_payment_details->fields['RECEIPT_NUMBER'] ?>')"></i>
                        </td>
                    </tr>
        <?php $cancelled_enrollment_payment_details->MoveNext();
                }
            }
            $cancelled_enrollment_ledger->MoveNext();
        } ?>

        <?php
        $adjusted_payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.*, DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE, DOA_PAYMENT_TYPE.PAYMENT_TYPE, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE LEFT JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER WHERE PK_ENROLLMENT_LEDGER = 0 AND DOA_ENROLLMENT_PAYMENT.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        if ($adjusted_payment_details->RecordCount() > 0) {
            $p++;
            $balance = $billed_amount;
            while (!$adjusted_payment_details->EOF) {
                if ($adjusted_payment_details->fields['TYPE'] == 'Move') {
                    $payment_type = 'Wallet';
                } elseif ($adjusted_payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                    $payment_info = json_decode($adjusted_payment_details->fields['PAYMENT_INFO']);
                    $payment_type = $adjusted_payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                } elseif (in_array($adjusted_payment_details->fields['PK_PAYMENT_TYPE'], [1, 8, 9, 10, 11, 13, 14])) {
                    $payment_info = json_decode($adjusted_payment_details->fields['PAYMENT_INFO']);
                    $payment_type = $adjusted_payment_details->fields['PAYMENT_TYPE'] . " # " . ((isset($payment_info->LAST4)) ? $payment_info->LAST4 : '');
                } elseif ($adjusted_payment_details->fields['PK_PAYMENT_TYPE'] == '7') {
                    $receipt_number_array = explode(',', $adjusted_payment_details->fields['RECEIPT_NUMBER']);
                    $payment_type_array = [];
                    foreach ($receipt_number_array as $receipt_number) {
                        $receipt_payment_details = $db_account->Execute("SELECT DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE, DOA_ENROLLMENT_PAYMENT.PAYMENT_INFO, DOA_PAYMENT_TYPE.PAYMENT_TYPE FROM DOA_ENROLLMENT_PAYMENT LEFT JOIN $master_database.DOA_PAYMENT_TYPE AS DOA_PAYMENT_TYPE ON DOA_ENROLLMENT_PAYMENT.PK_PAYMENT_TYPE = DOA_PAYMENT_TYPE.PK_PAYMENT_TYPE WHERE DOA_ENROLLMENT_PAYMENT.RECEIPT_NUMBER = '$receipt_number'");
                        if ($receipt_payment_details->fields['PK_PAYMENT_TYPE'] == '2') {
                            $payment_info = json_decode($receipt_payment_details->fields['PAYMENT_INFO']);
                            $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'] . " : " . ((isset($payment_info->CHECK_NUMBER)) ? $payment_info->CHECK_NUMBER : '');
                        } else {
                            $payment_type_array[] = $receipt_payment_details->fields['PAYMENT_TYPE'];
                        }
                    }
                    $payment_type = implode(', ', $payment_type_array);
                } else {
                    $payment_type = $adjusted_payment_details->fields['PAYMENT_TYPE'];
                } ?>
                <tr style="border-style: hidden;">
                    <td style="text-align: left; width:18%;"><?= date('m/d/Y', strtotime($adjusted_payment_details->fields['PAYMENT_DATE'])) ?></td>
                    <td style="text-align: center;"><?= $adjusted_payment_details->fields['TYPE'] ?></td>
                    <td></td>
                    <?php $subTotal = $adjusted_payment_details->fields['AMOUNT'] / (1 + ($SALES_TAX_PERCENT / 100)); ?>
                    <td style="text-align: right; padding-right: 45px;"><?= number_format($adjusted_payment_details->fields['AMOUNT'] - $subTotal, 2) ?></td>
                    <td></td>
                    <td style="text-align: right; padding-right: 45px;"><?= number_format($adjusted_payment_details->fields['AMOUNT'], 2) ?></td>
                    <td style="text-align: center;"><?= $payment_type ?></td>
                    <td style="text-align: right; padding-right: 45px;"></td>
                    <td style="text-align: right; padding-right: 45px;">
                        <a class="btn btn-secondary" onclick="openReceipt(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $adjusted_payment_details->fields['RECEIPT_NUMBER'] ?>')" href="javascript:">Receipt</a>&nbsp;<i class="bi bi-envelope-fill" title="Mail to Customer" style="font-size: 18px; color: #39b54a; margin-left: 10px; cursor: pointer;" onclick="mailReceiptToCustomer(<?= $PK_ENROLLMENT_MASTER ?>, '<?= $adjusted_payment_details->fields['RECEIPT_NUMBER'] ?>')"></i>
                    </td>
                </tr>
        <?php $adjusted_payment_details->MoveNext();
            }
        } ?>

    </tbody>
</table>

<h6 class="mb-2" style="color: #1E90FF;">Appointment Details</h6>
<table id="myTable" class="table border appointment_details">
    <thead style="cursor:pointer;" onclick="$(this).closest('.appointment_details').find('tbody').slideToggle();">
        <tr>
            <th style="text-align: left;">Service</th>
            <th style="text-align: center;">With Partner</th>
            <th style="text-align: center;">Apt #</th>
            <th style="text-align: center;">Service Code</th>
            <th style="text-align: center;">Date</th>
            <th style="text-align: center;">Time</th>
            <th style="text-align: center;">Status</th>
            <th style="text-align: center;"><?= $service_provider_title ?></th>
            <th style="text-align: right;">Session Cost</th>
            <th style="text-align: right;">Amount $</th>
        </tr>
    </thead>

    <?php
    foreach ($enrollment_service_array as $key => $pk_enrollment_service) { ?>
        <tbody style="background-color: <?= ((($key + 1) % 2) == 0) ? '#ebeced' : 'white' ?>;">
            <?php
            $appointment_data = $db_account->Execute(sprintf($ALL_APPOINTMENT_QUERY, " WHERE (DOA_APPOINTMENT_MASTER.PK_ENROLLMENT_SERVICE = '$pk_enrollment_service' OR DOA_APPOINTMENT_ENROLLMENT.PK_ENROLLMENT_SERVICE = '$pk_enrollment_service') "));
            $amount_used = 0;
            $appointment_position = 0;
            $service_code_array = [];
            $service_credit_array = [];
            $total_amount_paid_array = [];
            $appointment_array = [];
            while (!$appointment_data->EOF) {
                //$SESSION_CREATED = getSessionCreatedCount($pk_enrollment_service, $appointment_data->fields['APPOINTMENT_TYPE']);
                $UNIT = $appointment_data->fields['UNIT'];
                //echo $appointment_data->fields['SCHEDULING_CODE']."-".$UNIT."<br>";
                $per_session_price = $db_account->Execute("SELECT TOTAL_AMOUNT_PAID, PRICE_PER_SESSION, NUMBER_OF_SESSION, FINAL_AMOUNT FROM `DOA_ENROLLMENT_SERVICE` WHERE `PK_ENROLLMENT_SERVICE` = " . $pk_enrollment_service);
                $PRICE_PER_SESSION = $per_session_price->fields['PRICE_PER_SESSION'] * $UNIT;
                //$total_amount_needed = $SESSION_CREATED * $per_session_price->fields['PRICE_PER_SESSION'];
                $WITH_PARTNER = 0;
                if ($appointment_data->fields['APPOINTMENT_TYPE'] == 'GROUP') {
                    $appointment_enr_data = $db_account->Execute("SELECT * FROM DOA_APPOINTMENT_ENROLLMENT WHERE PK_APPOINTMENT_MASTER = " . $appointment_data->fields['PK_APPOINTMENT_MASTER'] . " AND PK_USER_MASTER = '$PK_USER_MASTER'");
                    $IS_CHARGED = $appointment_enr_data->fields['IS_CHARGED'];

                    $with_partner_data = $db_account->Execute("SELECT * FROM `DOA_APPOINTMENT_CUSTOMER` WHERE PK_APPOINTMENT_MASTER = " . $appointment_data->fields['PK_APPOINTMENT_MASTER'] . " AND PK_USER_MASTER = '$PK_USER_MASTER' AND IS_PARTNER = 1");
                    if ($with_partner_data->RecordCount() > 0) {
                        $WITH_PARTNER = 1;
                    }
                } else {
                    $IS_CHARGED = $appointment_data->fields['IS_CHARGED'];
                }

                if ($per_session_price->fields['NUMBER_OF_SESSION'] == 0) {
                    $NUMBER_OF_SESSION = getSessionCreatedCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);
                } else {
                    $NUMBER_OF_SESSION = $per_session_price->fields['NUMBER_OF_SESSION'];
                }

                if (!isset($total_amount_paid_array[$appointment_data->fields['SERVICE_CODE']])) {
                    $total_amount_paid_array[$appointment_data->fields['SERVICE_CODE']] = $per_session_price->fields['TOTAL_AMOUNT_PAID'];
                }

                /* if (isset($service_code_array[$appointment_data->fields['SERVICE_CODE']])) {
                    $service_code_array[$appointment_data->fields['SERVICE_CODE']] = $service_code_array[$appointment_data->fields['SERVICE_CODE']] + $UNIT;
                } else {
                    $service_code_array[$appointment_data->fields['SERVICE_CODE']] = $UNIT;
                } */

                $appointment_position = getAppointmentPosition($pk_enrollment_service, $appointment_data->fields['PK_APPOINTMENT_MASTER']);
                $appointment_number = ($appointment_position > 0) ? '  ' . ($appointment_position) . '/' . $NUMBER_OF_SESSION : '';

                //echo $appointment_data->fields['SERVICE_CODE'] . ' - ' . $per_session_price->fields['FINAL_AMOUNT'] . ' - ' . $NUMBER_OF_SESSION . ' - ' . $service_code_array[$appointment_data->fields['SERVICE_CODE']];

                $SESSION_COST = getSessionCost($per_session_price->fields['FINAL_AMOUNT'], $NUMBER_OF_SESSION, $appointment_position);

                /*if (($appointment_data->fields['APPOINTMENT_STATUS'] != 'Cancelled' && $appointment_data->fields['APPOINTMENT_STATUS'] != 'No Show') || $appointment_data->fields['IS_CHARGED'] == 1)*/
                if ($IS_CHARGED == 1) {
                    if (isset($service_credit_array[$appointment_data->fields['SERVICE_CODE']])) {
                        $service_credit_array[$appointment_data->fields['SERVICE_CODE']] = $service_credit_array[$appointment_data->fields['SERVICE_CODE']] + $SESSION_COST;
                    } else {
                        $service_credit_array[$appointment_data->fields['SERVICE_CODE']] = $SESSION_COST;
                    }
                }

                $service_credit = ($IS_CHARGED == 1) ? $total_amount_paid_array[$appointment_data->fields['SERVICE_CODE']] - $service_credit_array[$appointment_data->fields['SERVICE_CODE']] : 0;

                $appointment_array[] = [
                    "PK_APPOINTMENT_MASTER" => $appointment_data->fields['PK_APPOINTMENT_MASTER'],
                    "SERVICE_NAME" => $appointment_data->fields['SERVICE_NAME'],
                    "APPOINTMENT_STATUS" => $appointment_data->fields['APPOINTMENT_STATUS'],
                    "STATUS_COLOR" => $appointment_data->fields['STATUS_COLOR'],
                    "IS_CHARGED" => $IS_CHARGED,
                    "WITH_PARTNER" => $WITH_PARTNER,
                    "APPOINTMENT_NUMBER" => $appointment_number,
                    "SERVICE_CODE" => $appointment_data->fields['SERVICE_CODE'],
                    "COLOR_CODE" => $appointment_data->fields['COLOR_CODE'],
                    "APPOINTMENT_DATE" => date('m/d/Y', strtotime($appointment_data->fields['DATE'])),
                    "APPOINTMENT_TIME" => date('h:i A', strtotime($appointment_data->fields['START_TIME'])) . " - " . date('h:i A', strtotime($appointment_data->fields['END_TIME'])),
                    "SERVICE_PROVIDER" => $appointment_data->fields['NAME'],
                    "PRICE_PER_SESSION" => $SESSION_COST,
                    "SERVICE_CREDIT" => (number_format($service_credit, 2) >= -0.05 && number_format($service_credit, 2) <= -0.01) ? 0.00 : $service_credit,
                ];
                $appointment_data->MoveNext();
            }

            foreach (array_reverse($appointment_array) as $key => $appointment_value) { ?>
                <tr>
                    <td style="text-align: left; width:18%;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span><?= $appointment_value['SERVICE_NAME'] ?></span>
                            <a href="javascript:" title="Edit Appointment"
                                onclick="editThisAppointment(<?= $appointment_value['PK_APPOINTMENT_MASTER'] ?>, <?= $PK_USER ?>, <?= $PK_USER_MASTER ?>);">
                                <i class="fa fa-pencil" style="font-size: 16px; margin-left: 5px;"></i>
                            </a>
                        </div>
                    </td>
                    <td style="text-align: center; color: #f88203f0;"><?= ($appointment_value['WITH_PARTNER'] == 1) ? '<i class="fa fa-star" aria-hidden="true"></i>' : ' ' ?></td>
                    <?php /*if(($appointment_value['APPOINTMENT_STATUS'] == 'Cancelled' && $appointment_value['IS_CHARGED'] == 0) || ($appointment_value['APPOINTMENT_STATUS'] == 'No Show' && $appointment_value['IS_CHARGED'] == 0))*/
                    if ($appointment_value['IS_CHARGED'] == 1) { ?>
                        <td style="text-align: center;"><?= $appointment_value['APPOINTMENT_NUMBER'] ?></td>
                    <?php } else { ?>
                        <td></td>
                    <?php } ?>
                    <td style="text-align: center;">
                        <span class="badge-service ms-auto" style="padding: 2px 6px; background-color: <?= $appointment_value['COLOR_CODE']; ?>20 !important; color: <?= $appointment_value['COLOR_CODE']; ?>"><?= $appointment_value['SERVICE_CODE'] ?></span>
                    </td>
                    <td style="text-align: center;"><?= $appointment_value['APPOINTMENT_DATE'] ?></td>
                    <td style="text-align: center;"><?= $appointment_value['APPOINTMENT_TIME'] ?></td>
                    <td style="text-align: center;">
                        <span class="badge-service" style="padding: 2px 6px; margin-left: 5px; background-color: <?= $appointment_value['STATUS_COLOR'] ?>20 !important; color: <?= $appointment_value['STATUS_COLOR'] ?> !important;">
                            <?= $appointment_value['APPOINTMENT_STATUS'] ?>&nbsp;
                            <?php if ($appointment_value['IS_CHARGED'] == 1) { ?>
                                <i class="fa fa-dollar"></i>
                            <?php } ?>
                        </span>
                    </td>
                    <td style="text-align: center; padding-left: 40px;">
                        <?php
                        $service_provider_name = $appointment_value['SERVICE_PROVIDER'] ?? '';
                        if ($service_provider_name != '') {
                            $profile = getProfileBadge($service_provider_name);
                            $profile_initial = $profile['initials'];
                            $profile_color = $profile['color']; ?>
                            <div class="d-flex align-items-center">
                                <span class="avatarname" style="color: #fff; background-color: <?= $profile_color ?>"> <?= $profile_initial ?> </span> <?= $service_provider_name ?>
                            </div>
                        <?php } ?>
                    </td>
                    <?php /*if(($appointment_value['APPOINTMENT_STATUS'] == 'Cancelled' && $appointment_value['IS_CHARGED'] == 0) || ($appointment_value['APPOINTMENT_STATUS'] == 'No Show' && $appointment_value['IS_CHARGED'] == 0))*/
                    if ($appointment_value['IS_CHARGED'] == 1) { ?>
                        <td style="text-align: right;"><?= number_format((float)$appointment_value['PRICE_PER_SESSION'], 2, '.', ','); ?></td>
                    <?php } else { ?>
                        <td></td>
                    <?php } ?>
                    <?php /*if(($appointment_value['APPOINTMENT_STATUS'] == 'Cancelled' && $appointment_value['IS_CHARGED'] == 0) || ($appointment_value['APPOINTMENT_STATUS'] == 'No Show' && $appointment_value['IS_CHARGED'] == 0))*/
                    if ($appointment_value['IS_CHARGED'] == 1) { ?>
                        <td style="color:<?= ($appointment_value['SERVICE_CREDIT'] < 0) ? 'red' : 'black' ?>; text-align: right;"><?= number_format((float)($appointment_value['SERVICE_CREDIT']), 2, '.', ','); ?></td>
                    <?php } else { ?>
                        <td></td>
                    <?php } ?>
                </tr>
            <?php } ?>
        </tbody>
    <?php } ?>
</table>
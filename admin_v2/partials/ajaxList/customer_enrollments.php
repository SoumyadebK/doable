<?php
require_once('../../../global/config.php');
global $db;
global $db_account;
global $master_database;
global $results_per_page;
global $upload_path;

$PK_USER_MASTER = !empty($_GET['master_id']) ? $_GET['master_id'] : 0;
$PK_USER = !empty($_GET['pk_user']) ? $_GET['pk_user'] : 0;
$type = !empty($_GET['type']) ? $_GET['type'] : 0;

$DEFAULT_LOCATION_ID = $_SESSION['DEFAULT_LOCATION_ID'];
$LOCATION_ARRAY = explode(',', $DEFAULT_LOCATION_ID);

$SALES_TAX_PERCENT = getSalesTax($LOCATION_ARRAY[0]);

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

if ($type == 'completed') {
    $enr_title = 'Completed Enrollments';
    $enr_condition = " (DOA_ENROLLMENT_MASTER.STATUS = 'CO' OR DOA_ENROLLMENT_MASTER.STATUS = 'C') ";
} else {
    $enr_title = 'Active Enrollments';
    $enr_condition = " (DOA_ENROLLMENT_MASTER.STATUS = 'CA' OR DOA_ENROLLMENT_MASTER.STATUS = 'A') ";
}
?>


<?php
if ($page == 1) { ?>
    <div class="enrollment-container mb-4">

        <div class="d-flex justify-content-between align-items-start mb-1 row">
            <div class="col-5">
                <h5 class="fw-bold mb-1"><?= $enr_title ?></h5>
                <p class="text-muted mb-2 small">Optional settings section description</p>
            </div>

            <div class="col-3 d-flex justify-content-end align-items-center">
                <div class="view-toggle m-r-15" style="height: 37px;">
                    <button class="view-btn-icon <?= ($type != 'completed') ? 'active' : '' ?>" onclick="loadEnrollment('normal')">
                        Active
                    </button>
                    <button class="view-btn-icon <?= ($type == 'completed') ? 'active' : '' ?>" onclick="loadEnrollment('completed')">
                        Complete
                    </button>
                </div>
            </div>

            <div class="col-2 text-end">
                <a class="btn btn-light rounded-pill btn-outline-edit btn-sm border-0 text-white px-3 py-2" style="background-color: #39b54a !important; width: max-content; height: 36px;" href="adjust_customer_enrollment_and_appointment.php?PK_USER=<?= $PK_USER ?>&PK_USER_MASTER=<?= $PK_USER_MASTER ?>" style="width: 120px; ">
                    <i class="bi bi-repeat"></i> Adjust Everything
                </a>
            </div>

            <div class="col-2 text-end">
                <button class="btn btn-light rounded-pill btn-outline-edit btn-sm border-0 text-white px-3 py-2" style="background-color: #39b54a !important; width: max-content; height: 36px;" onclick="createCustomerEnrollment()">
                    <i class="bi bi-plus"></i> Create New Enrollment
                </button>
            </div>
        </div>

        <?php
        $misc_balance = 0;
        $misc_tax = 0;
        $credit_balance = 0;
        $credit_tax = 0;
        $wallet_data = $db_account->Execute("SELECT SUM(BALANCE_LEFT) as CURRENT_BALANCE FROM DOA_CUSTOMER_WALLET WHERE PK_USER_MASTER = '$PK_USER_MASTER'");

        if ($type == 'completed') {
            $enr_service_data = $db_account->Execute("SELECT DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_SERVICE, DOA_ENROLLMENT_SERVICE.PRICE_PER_SESSION, DOA_ENROLLMENT_SERVICE.FINAL_AMOUNT, DOA_ENROLLMENT_SERVICE.SALES_TAX, DOA_ENROLLMENT_SERVICE.TOTAL_AMOUNT_PAID, DOA_SERVICE_MASTER.PK_SERVICE_CLASS FROM DOA_ENROLLMENT_SERVICE LEFT JOIN DOA_SERVICE_MASTER ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_MASTER = DOA_SERVICE_MASTER.PK_SERVICE_MASTER LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE (DOA_ENROLLMENT_MASTER.STATUS = 'CO' || DOA_ENROLLMENT_MASTER.STATUS = 'C') AND DOA_ENROLLMENT_MASTER.PK_USER_MASTER = " . $PK_USER_MASTER);
        } else {
            $enr_service_data = $db_account->Execute("SELECT DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_SERVICE, DOA_ENROLLMENT_SERVICE.PRICE_PER_SESSION, DOA_ENROLLMENT_SERVICE.FINAL_AMOUNT,  DOA_ENROLLMENT_SERVICE.SALES_TAX, DOA_ENROLLMENT_SERVICE.TOTAL_AMOUNT_PAID, DOA_SERVICE_MASTER.PK_SERVICE_CLASS FROM DOA_ENROLLMENT_SERVICE LEFT JOIN DOA_SERVICE_MASTER ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_MASTER = DOA_SERVICE_MASTER.PK_SERVICE_MASTER LEFT JOIN DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER WHERE (DOA_ENROLLMENT_MASTER.STATUS = 'CA' || DOA_ENROLLMENT_MASTER.STATUS = 'A') AND DOA_ENROLLMENT_MASTER.PK_USER_MASTER = " . $PK_USER_MASTER);
        }

        while (!$enr_service_data->EOF) {
            if ($enr_service_data->fields['PK_SERVICE_CLASS'] == 5) {
                $misc_balance += $enr_service_data->fields['FINAL_AMOUNT'];
                $misc_tax += $enr_service_data->fields['SALES_TAX'];
            } else {
                $credit_balance += $enr_service_data->fields['FINAL_AMOUNT'];
                $credit_tax += $enr_service_data->fields['SALES_TAX'];
            }
            $enr_service_data->MoveNext();
        } ?>

        <div class="border-top border-bottom py-2 mb-3">
            <div class="row text-center">

                <!-- Column 1: Enrolled -->
                <div class="col-md-4">
                    <div class="d-flex justify-content-between">
                        <?php if ($SALES_TAX_PERCENT > 0) { ?>
                            <div>
                                <div class="stat-label">Total Amount Enrolled</div>
                                <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)$credit_balance, 2) ?></div>
                            </div>
                            <div>
                                <div class="stat-label">Sales Tax (<?= $SALES_TAX_PERCENT ?>%)</div>
                                <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)$credit_tax, 2) ?></div>
                            </div>
                        <?php } ?>
                        <div>
                            <div class="stat-label">Total</div>
                            <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)($credit_balance + $credit_tax), 2) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Column 2: Miscellaneous -->
                <div class="col-md-4 border-start">
                    <div class="d-flex justify-content-between">
                        <?php if ($SALES_TAX_PERCENT > 0) { ?>
                            <div>
                                <div class="stat-label">Miscellaneous Amount</div>
                                <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)$misc_balance, 2) ?></div>
                            </div>
                            <div>
                                <div class="stat-label">Sales Tax (<?= $SALES_TAX_PERCENT ?>%)</div>
                                <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)$misc_tax, 2) ?></div>
                            </div>
                        <?php } ?>
                        <div>
                            <div class="stat-label">Total</div>
                            <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)($misc_balance + $misc_tax), 2) ?></div>
                        </div>
                    </div>
                </div>

                <!-- Column 3: Wallet -->
                <div class="col-md-4 border-start">
                    <div class="stat-label">Wallet Balance</div>
                    <div class="stat-value" style="font-size: 20px;">$<?= number_format((float)($wallet_data->RecordCount() > 0 ? $wallet_data->fields['CURRENT_BALANCE'] : 0.00), 2) ?></div>
                </div>

            </div>
        </div>

        <?php
        if ($page == 1) {
            if ($_GET['type'] == 'normal') { ?>
                <!-- <h6 class="fw-bold mb-3">Summary of Pending Services</h6> -->
                <?php require_once('customer_pending_services.php'); ?>
            <?php } else { ?>
                <!-- <h6 class="fw-bold mb-3">Summary of Completed Services</h6> -->
                <?php require_once('customer_completed_services.php'); ?>
        <?php }
        } ?>
    </div>
<?php } ?>

<?php
if ($page == 1) {
    if ($_GET['type'] == 'normal') {
        require_once('customer_ad_hoc_appointment.php');
    }
} ?>

<?php
$enrollment_data = $db_account->Execute("SELECT DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_TYPE, DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER, DOA_ENROLLMENT_MASTER.PK_LOCATION, DOA_ENROLLMENT_MASTER.PK_USER_MASTER, DOA_ENROLLMENT_MASTER.ENROLLMENT_NAME, DOA_ENROLLMENT_MASTER.MISC_TYPE, DOA_ENROLLMENT_MASTER.MISC_ID, DOA_ENROLLMENT_MASTER.ENROLLMENT_ID, DOA_ENROLLMENT_MASTER.AGREEMENT_PDF_LINK, DOA_ENROLLMENT_MASTER.ACTIVE, DOA_ENROLLMENT_MASTER.STATUS, DOA_ENROLLMENT_MASTER.ENROLLMENT_DATE, DOA_ENROLLMENT_MASTER.CHARGE_TYPE, DOA_ENROLLMENT_MASTER.ACTIVE_AUTO_PAY, DOA_ENROLLMENT_MASTER.PAYMENT_METHOD_ID, DOA_ENROLLMENT_BILLING.PAYMENT_METHOD, DOA_ENROLLMENT_BILLING.SALES_TAX, DOA_ENROLLMENT_BILLING.SALES_TAX_PERCENT, DOA_LOCATION.LOCATION_NAME FROM `DOA_ENROLLMENT_MASTER` INNER JOIN DOA_ENROLLMENT_BILLING ON DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = DOA_ENROLLMENT_BILLING.PK_ENROLLMENT_MASTER LEFT JOIN $master_database.DOA_LOCATION AS DOA_LOCATION ON DOA_LOCATION.PK_LOCATION = DOA_ENROLLMENT_MASTER.PK_LOCATION WHERE " . $enr_condition . " AND DOA_ENROLLMENT_MASTER.PK_LOCATION IN (" . $DEFAULT_LOCATION_ID . ") AND DOA_ENROLLMENT_MASTER.PK_USER_MASTER = $PK_USER_MASTER ORDER BY DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER DESC LIMIT $limit OFFSET $offset");

$AGREEMENT_PDF_LINK = '';
while (!$enrollment_data->EOF) {
    $name = $enrollment_data->fields['ENROLLMENT_NAME'];
    $AGREEMENT_PDF_LINK = $enrollment_data->fields['AGREEMENT_PDF_LINK'];
    $PK_ENROLLMENT_MASTER = $enrollment_data->fields['PK_ENROLLMENT_MASTER'];
    $ENROLLMENT_ID = $enrollment_data->fields['ENROLLMENT_ID'];
    $SALES_TAX_PERCENT = $enrollment_data->fields['SALES_TAX_PERCENT'];
    if (empty($name)) {
        $enrollment_name = '';
    } else {
        $enrollment_name = "$name" . " - ";
    }
    $serviceMasterData = $db_account->Execute("SELECT DOA_SERVICE_MASTER.SERVICE_NAME FROM DOA_SERVICE_MASTER JOIN DOA_ENROLLMENT_SERVICE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_MASTER = DOA_SERVICE_MASTER.PK_SERVICE_MASTER WHERE DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
    $serviceMaster = [];
    while (!$serviceMasterData->EOF) {
        $serviceMaster[] = $serviceMasterData->fields['SERVICE_NAME'];
        $serviceMasterData->MoveNext();
    }
    $enrollment_title = ($enrollment_data->fields['ENROLLMENT_ID'] == null) ? $enrollment_name . $enrollment_data->fields['MISC_ID'] : $enrollment_name . $enrollment_data->fields['ENROLLMENT_ID']; ?>

    <div class="enrollment-container enrollment_div mb-3" style="position: relative;">

        <?php
        $unpaid_count = 0;
        $amount_to_pay = 0;
        $amount_to_return = 0;
        $enr_total_amount = $db_account->Execute("SELECT SUM(COALESCE(FINAL_AMOUNT, 0) + COALESCE(SALES_TAX, 0)) AS TOTAL_AMOUNT FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $enr_paid_amount = $db_account->Execute("SELECT SUM(AMOUNT) AS TOTAL_PAID_AMOUNT FROM DOA_ENROLLMENT_PAYMENT WHERE (TYPE = 'Payment' OR TYPE = 'Adjustment') AND IS_REFUNDED = 0 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        $enr_refund_amount = $db_account->Execute("SELECT SUM(AMOUNT) AS TOTAL_REFUND_AMOUNT FROM DOA_ENROLLMENT_PAYMENT WHERE (TYPE = 'Move' OR TYPE = 'Refund') AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
        if (($enr_total_amount->fields['TOTAL_AMOUNT'] > 0) && ($enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] < $enr_total_amount->fields['TOTAL_AMOUNT'])) {
            $amount_to_pay = $enr_total_amount->fields['TOTAL_AMOUNT'] - $enr_paid_amount->fields['TOTAL_PAID_AMOUNT'];
            $ledger_data = $db_account->Execute("SELECT count(DOA_ENROLLMENT_LEDGER.IS_PAID) AS PAID FROM `DOA_ENROLLMENT_LEDGER` WHERE DOA_ENROLLMENT_LEDGER.IS_PAID = 0 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
            $unpaid_count = $ledger_data->RecordCount() > 0 ? $ledger_data->fields['PAID'] : 0;
        } elseif (($enr_total_amount->fields['TOTAL_AMOUNT'] > 0) && (($enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] - $enr_refund_amount->fields['TOTAL_REFUND_AMOUNT']) > $enr_total_amount->fields['TOTAL_AMOUNT'])) {
            $amount_to_return = $enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] - $enr_refund_amount->fields['TOTAL_REFUND_AMOUNT'] - $enr_total_amount->fields['TOTAL_AMOUNT'];
        }
        ?>

        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="row align-items-center flex-nowrap gx-2" style="width:100%;">
                <div class="col-3">
                    <a href="../admin_v2/enrollment.php?id=<?= $PK_ENROLLMENT_MASTER ?>" target="_blank">
                        <h6 class="fw-bold mb-0"><?= ($enrollment_data->fields['ENROLLMENT_ID'] == null) ? $enrollment_name . $enrollment_data->fields['MISC_ID'] : $enrollment_name . $enrollment_data->fields['ENROLLMENT_ID'] ?> <span class="text-muted fw-normal ms-2"><?= date('m/d/Y', strtotime($enrollment_data->fields['ENROLLMENT_DATE'])) ?></span></h6>
                    </a>
                </div>
                <div class="col-2">
                    <?php if ($AGREEMENT_PDF_LINK != '' && $AGREEMENT_PDF_LINK != null) { ?>
                        <a href="enrollment_agreement.php?id=<?= $PK_ENROLLMENT_MASTER ?>" class="view-schedule text-primary" target="_blank">View Agreement</a><i class="bi bi-envelope-fill" title="Mail to Customer" style="font-size: 18px; color: #39b54a; margin-left: 10px; cursor: pointer;" onclick="mailAgreementToCustomer(<?= $PK_ENROLLMENT_MASTER ?>)"></i>
                    <?php } ?>
                </div>
                <div class="col-2">
                    <a href="javascript:void(0)" class="view-schedule text-primary show_enrollment_details_button" onclick="showEnrollmentDetails(this, <?= $PK_USER ?>, <?= $PK_USER_MASTER ?>, <?= $PK_ENROLLMENT_MASTER ?>, '<?= $enrollment_data->fields['ENROLLMENT_ID'] ?>', '<?= $type ?>', 'billing_details')">View Payment Schedule</a>
                </div>
                <div class="col-auto">
                    <?php if (($enr_total_amount->fields['TOTAL_AMOUNT'] == 0) || ($enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] >= $enr_total_amount->fields['TOTAL_AMOUNT'])) { ?>
                        <?php if (($enrollment_data->fields['MISC_TYPE'] != null || $enrollment_data->fields['MISC_ID'] != null) && $enrollment_data->fields['STATUS'] == 'A') { ?>
                            <button class="btn btn-secondary" onclick="markMiscComplete(<?= $enrollment_data->fields['PK_ENROLLMENT_MASTER'] ?>)" style="margin-top:-3px; margin-right:15px;">Mark Complete</button>
                        <?php } ?>
                        <span class="checkicon f15 theme-text" style="background-color: #cffce4; color: #39b54a; padding: 4px 8px; border-radius: 50px; float: right;">
                            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" version="1.1" id="Layer_1" x="0px" y="0px" viewBox="0 0 512 512" style="enable-background:new 0 0 512 512; padding-bottom: 2px;" xml:space="preserve" width="15px" height="15px" fill="#39b54a">
                                <path d="M256,0C114.615,0,0,114.615,0,256s114.615,256,256,256s256-114.615,256-256S397.385,0,256,0z M219.429,367.932 L108.606,257.108l38.789-38.789l72.033,72.035L355.463,154.32l38.789,38.789L219.429,367.932z"></path>
                            </svg>
                            <span style="background-color: #cffce4; color: #39b54a;">PAID</span>
                        </span>
                    <?php } ?>
                </div>
                <div class="col-auto ms-auto">
                    <?php if (($enrollment_data->fields['PAYMENT_METHOD'] == 'Payment Plans' || $enrollment_data->fields['PAYMENT_METHOD'] == 'Flexible Payments') && $enrollment_data->fields['STATUS'] == 'A') { ?>
                        <div class="d-flex justify-content-end align-items-center">
                            <div class="form-check form-switch d-flex align-items-center">
                                <?php if (!is_null($enrollment_data->fields['PAYMENT_METHOD']) && $enrollment_data->fields['PAYMENT_METHOD_ID'] != '') { ?>
                                    <label class="form-check-label autopay-label" onclick="changeEnrollmentAutoPay(<?= $PK_ENROLLMENT_MASTER ?>);"> Auto Pay
                                    <?php } else { ?>
                                        <label class="form-check-label autopay-label" onclick="addEnrollmentAutoPay(<?= $PK_ENROLLMENT_MASTER ?>);"> Auto Pay
                                        <?php } ?>
                                        <input class="form-check-input me-2" type="checkbox" role="switch" <?= ($enrollment_data->fields['ACTIVE_AUTO_PAY'] == 1 && trim($enrollment_data->fields['PAYMENT_METHOD_ID'])) ? 'checked' : '' ?>>
                                        </label>
                            </div>
                        </div>
                    <?php } ?>
                </div>
                <div class="col-auto d-flex justify-content-end align-items-center text-end">
                    <?php
                    $payment_data = $db_account->Execute("SELECT PK_ENROLLMENT_PAYMENT FROM `DOA_ENROLLMENT_PAYMENT` WHERE PK_PAYMENT_TYPE != 12 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
                    $balance_owed = $db_account->Execute("SELECT SUM(BILLED_AMOUNT) AS TOTAL_BALANCE_OWED FROM DOA_ENROLLMENT_LEDGER WHERE (TRANSACTION_TYPE = 'Balance Owed' OR TRANSACTION_TYPE = 'Billing') AND STATUS = 'CA' AND IS_PAID = 0 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
                    $refund_available = $db_account->Execute("SELECT SUM(BALANCE) AS TOTAL_REFUND_AVAILABLE FROM DOA_ENROLLMENT_LEDGER WHERE TRANSACTION_TYPE = 'Refund Credit Available' AND STATUS = 'CA' AND IS_PAID = 2 AND PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);

                    if ($payment_data->RecordCount() == 0 && $balance_owed->fields['TOTAL_BALANCE_OWED'] <= 0) {
                    ?>
                        <?php if (in_array('Enrollments Delete', $PERMISSION_ARRAY)) { ?>
                            <a href="javascript:;" onclick="openDeleteEnrollmentModal(<?= $PK_ENROLLMENT_MASTER ?>);" title="Delete" style="color: red; font-size: 21px;">
                                <i class="bi bi-trash"></i>
                            </a>
                        <?php } ?>
                    <?php } ?>
                    <?php if ($_SESSION['PK_ROLES'] != 5) { ?>
                        <?php if ($enrollment_data->fields['STATUS'] == 'A') { ?>
                            <a href="javascript:;" onclick="cancelEnrollment(<?= $PK_ENROLLMENT_MASTER ?>, <?= $enrollment_data->fields['PK_USER_MASTER'] ?>, '<?= $enrollment_title ?>')" title="Cancel" style="color: red; font-size: 21px; margin-left: 10px;">
                                <i class="bi bi-ban"></i>
                            </a>
                        <?php } elseif ($enrollment_data->fields['STATUS'] == 'C' || $enrollment_data->fields['STATUS'] == 'CA') { ?>
                            <div class="d-flex flex-column align-items-end">
                                <p style="color: red; margin: 0;">
                                    Cancelled
                                </p>
                                <?php if ($enrollment_data->fields['STATUS'] === 'CA') { ?>
                                    <?php if ($refund_available->fields['TOTAL_REFUND_AVAILABLE'] > 0) { ?>
                                        <p style="color: green; margin: 0; font-size: 12px; font-weight: bold;">
                                            (Refund Credit Available)
                                        </p>
                                    <?php } elseif ($balance_owed->fields['TOTAL_BALANCE_OWED'] > 0) { ?>
                                        <p style="color: red; margin: 0; font-size: 12px; font-weight: bold;">
                                            (Balance Owed)
                                        </p>
                                    <?php } ?>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    <?php }
                    if (($amount_to_pay > 0.5 && $unpaid_count <= 0) && $enrollment_data->fields['STATUS'] != 'C') { ?>
                        <p style="color:red; margin: 0; margin-right: 10px;">$<?= number_format($amount_to_pay, 2) ?></p>
                        <button id="payNow" class="btn btn-secondary" onclick="payNow(<?= $PK_ENROLLMENT_MASTER ?>, 0, <?= $amount_to_pay ?>, '<?= $ENROLLMENT_ID ?>');">Adjust</button><br><br>
                    <?php } elseif ($amount_to_return > 0.5) { ?>
                        <p style="color:green; margin: 0; margin-right: 10px;">$<?= number_format($amount_to_return, 2) ?></p>
                        <button class="btn btn-secondary" onclick="moveToWallet(this, 0, <?= $PK_ENROLLMENT_MASTER ?>, 0, <?= $PK_USER_MASTER ?>, <?= $amount_to_return ?>, 'completed', 'Move', 0)">Move to Wallet</button><br><br>
                    <?php } ?>
                </div>
            </div>
        </div>

        <div class="table-responsive" style="border: none;">
            <table class="table">
                <thead class="table-light">
                    <tr>
                        <th style="text-align: center;">Service Code</th>
                        <th style="text-align: center;">Enrolled</th>
                        <th style="text-align: center;">Tax</th>
                        <th style="text-align: center;">Used</th>
                        <th style="text-align: center;">Scheduled</th>
                        <th style="text-align: center;">Balance</th>
                        <th style="text-align: center;">Tax Balance</th>
                        <th style="text-align: center;">Paid</th>
                        <th style="text-align: center;">Tax Paid</th>
                        <th style="text-align: center;">Service Credit</th>
                    </tr>
                </thead>

                <tbody>
                    <?php
                    $serviceCodeData = $db_account->Execute("SELECT DOA_ENROLLMENT_SERVICE.*, DOA_SERVICE_MASTER.PK_SERVICE_CLASS, DOA_SERVICE_CODE.PK_SERVICE_CODE, DOA_SERVICE_CODE.SERVICE_CODE FROM DOA_ENROLLMENT_SERVICE JOIN DOA_SERVICE_MASTER ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_MASTER = DOA_SERVICE_MASTER.PK_SERVICE_MASTER JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_MASTER = " . $PK_ENROLLMENT_MASTER);
                    $total_amount = 0;
                    $total_paid_amount = 0; //$enr_paid_amount->fields['TOTAL_PAID_AMOUNT'];
                    $total_used_amount = 0;
                    $total_scheduled_amount = 0;
                    $total_tax_amount = 0;
                    $enrollment_service_array = [];
                    if ($enrollment_data->fields['PK_ENROLLMENT_TYPE'] == 35) {

                        while (!$serviceCodeData->EOF) {
                            if ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership') {
                                $NUMBER_OF_SESSION = getSessionCreatedCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);
                            } else {
                                // Using floatval to properly handle 30.6
                                $NUMBER_OF_SESSION = (float)$serviceCodeData->fields['NUMBER_OF_SESSION'];
                            }

                            $SESSION_SCHEDULED = getSessionScheduledCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);

                            // FIX: Revert to actual completed count so active classes show as "Remaining" instead of "Used"
                            if ((int)$enrollment_data->fields['PK_ENROLLMENT_TYPE'] === 35 && $enrollment_data->fields['STATUS'] == 'CO') {
                                $SESSION_COMPLETED = $NUMBER_OF_SESSION;
                            } else {
                                $SESSION_COMPLETED = getSessionCompletedCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);
                            }

                            $enrollment_service_array[] = $serviceCodeData->fields['PK_ENROLLMENT_SERVICE'];

                            $FINAL_AMOUNT = $serviceCodeData->fields['FINAL_AMOUNT'];
                            $TOTAL_AMOUNT_PAID = $serviceCodeData->fields['TOTAL_AMOUNT_PAID'];

                            // If the service has no financial value (e.g., bundled PTY), force zeros.
                            if ($FINAL_AMOUNT <= 0) {
                                $TOTAL_PAID_SESSION = 0;
                                $ENR_BALANCE = 0;
                                $SERVICE_CREDIT = 0;
                                $SESSION_SCHEDULED = 0;
                                $used_dollar_amount = 0;
                            } else {
                                // RULE 1 & 2: Calculate exactly from the total for paid services
                                if ($NUMBER_OF_SESSION > 0) {
                                    // Calculate paid sessions based on exact financial ratio
                                    $TOTAL_PAID_SESSION = ($TOTAL_AMOUNT_PAID / $FINAL_AMOUNT) * $NUMBER_OF_SESSION;

                                    // Snap to exact number if fully paid (e.g. 1.9999 becomes 2)
                                    if (abs($TOTAL_PAID_SESSION - $NUMBER_OF_SESSION) < 0.01 && $TOTAL_AMOUNT_PAID >= $FINAL_AMOUNT) {
                                        $TOTAL_PAID_SESSION = $NUMBER_OF_SESSION;
                                    }

                                    $ENR_BALANCE = $NUMBER_OF_SESSION - $TOTAL_PAID_SESSION;
                                } else {
                                    $TOTAL_PAID_SESSION = 0;
                                    $ENR_BALANCE = 0;
                                }

                                // Service Credit is Paid minus Used (which will show 30.6 for active imports)
                                $SERVICE_CREDIT = $TOTAL_PAID_SESSION - $SESSION_COMPLETED;
                                if (abs($SERVICE_CREDIT) < 0.01) $SERVICE_CREDIT = 0;

                                // RULE 1: Used Amount = Exact Total * (Used Lessons / Enrolled Lessons)
                                $used_dollar_amount = ($NUMBER_OF_SESSION > 0) ? ($FINAL_AMOUNT * ($SESSION_COMPLETED / $NUMBER_OF_SESSION)) : 0;
                            }

                            // Snap floating point errors to 0 for display
                            if (abs($ENR_BALANCE) < 0.01) $ENR_BALANCE = 0;

                            if ($type == 'completed' && $SERVICE_CREDIT > 0) {
                                $SERVICE_CREDIT = 0;
                            }

                            $total_amount += $FINAL_AMOUNT;
                            $total_used_amount += $used_dollar_amount;
                            $total_paid_amount += $TOTAL_AMOUNT_PAID;
                            $total_tax_amount += $serviceCodeData->fields['SALES_TAX'];

                            $PRICE_PER_SESSION = ($NUMBER_OF_SESSION > 0) ? ($TOTAL_AMOUNT_PAID / $NUMBER_OF_SESSION) : 0;
                            $total_scheduled_amount += ($PRICE_PER_SESSION * $SESSION_SCHEDULED); ?>

                            <tr>
                                <td style="text-align: center;"><span class="badge-service" style="background-color: <?= getServiceCodeColor($serviceCodeData->fields['SERVICE_CODE']) ?>20; color: <?= getServiceCodeColor($serviceCodeData->fields['SERVICE_CODE']) ?>;"><?= $serviceCodeData->fields['SERVICE_CODE'] ?></span></td>
                                <td style="text-align: center"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $NUMBER_OF_SESSION <= 0) ? 'XX' : $NUMBER_OF_SESSION ?></td>
                                <td style="text-align: center;"><?= number_format($serviceCodeData->fields['SALES_TAX'], 2) ?></td>
                                <td style="text-align: center;"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $SESSION_COMPLETED <= 0) ? 'XX' : $SESSION_COMPLETED ?></td>
                                <td style="text-align: center;"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $SESSION_SCHEDULED <= 0) ? 'XX' : $SESSION_SCHEDULED ?></td>
                                <td style="text-align: center; color:<?= ($ENR_BALANCE < 0) ? 'red' : 'black' ?>;"><?= number_format($ENR_BALANCE, 2) ?></td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center"><?= number_format($TOTAL_PAID_SESSION, 2) ?></td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center; color:<?= ($SERVICE_CREDIT < 0) ? 'red' : 'black' ?>;"><?= number_format($SERVICE_CREDIT, 2) ?></td>
                            </tr>
                        <?php $serviceCodeData->MoveNext();
                        }
                    } else {
                        // ... (leave your existing MANUAL/ELSE loop exactly as it is) ...
                        while (!$serviceCodeData->EOF) {
                            if ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership') {
                                $NUMBER_OF_SESSION = getSessionCreatedCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);
                            } else {
                                $NUMBER_OF_SESSION = $serviceCodeData->fields['NUMBER_OF_SESSION'];
                            }

                            $SESSION_SCHEDULED = getSessionScheduledCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);

                            /* if ($type == 'completed') {
                        $SESSION_COMPLETED = $NUMBER_OF_SESSION;
                        } else { */
                            if ((int)$enrollment_data->fields['PK_ENROLLMENT_TYPE'] === 35) {
                                $SESSION_COMPLETED = $NUMBER_OF_SESSION;
                            } else {
                                $SESSION_COMPLETED = getSessionCompletedCount($serviceCodeData->fields['PK_ENROLLMENT_SERVICE']);
                            }
                            //}

                            $enrollment_service_array[] = $serviceCodeData->fields['PK_ENROLLMENT_SERVICE'];

                            if ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership') {
                                $PRICE_PER_SESSION = ($NUMBER_OF_SESSION > 0) ? number_format($serviceCodeData->fields['TOTAL_AMOUNT_PAID'] / $NUMBER_OF_SESSION, 2) : 0;
                            } else {
                                $PRICE_PER_SESSION = ($serviceCodeData->fields['PRICE_PER_SESSION'] <= 0) ? 0 : $serviceCodeData->fields['PRICE_PER_SESSION'];
                            }

                            if (($type == 'completed') && ($serviceCodeData->fields['PK_SERVICE_CLASS'] == 5)) {
                                $TOTAL_PAID_SESSION = $NUMBER_OF_SESSION;
                                if ($serviceCodeData->fields['STATUS'] == 'C') {
                                    $TOTAL_AMOUNT_PAID = is_null($serviceCodeData->fields['TOTAL_AMOUNT_PAID']) ? 0 : $serviceCodeData->fields['TOTAL_AMOUNT_PAID'];
                                } else {
                                    $TOTAL_AMOUNT_PAID = $serviceCodeData->fields['FINAL_AMOUNT'];
                                }
                            } else {
                                $TOTAL_PAID_SESSION = ($PRICE_PER_SESSION <= 0) ? $NUMBER_OF_SESSION : number_format($serviceCodeData->fields['TOTAL_AMOUNT_PAID'] / $PRICE_PER_SESSION, 2);
                                $TOTAL_AMOUNT_PAID = $serviceCodeData->fields['TOTAL_AMOUNT_PAID'];
                            }

                            $ENR_BALANCE = $NUMBER_OF_SESSION - $TOTAL_PAID_SESSION;
                            $SERVICE_CREDIT = $TOTAL_PAID_SESSION - $SESSION_COMPLETED;

                            if ($type == 'completed' && $SERVICE_CREDIT > 0) {
                                $SERVICE_CREDIT = 0;
                            }

                            $total_amount += $serviceCodeData->fields['FINAL_AMOUNT'];
                            $total_paid_amount += $TOTAL_AMOUNT_PAID;

                            if ($SESSION_COMPLETED == $NUMBER_OF_SESSION) {
                                $total_used_amount = $total_paid_amount;
                            } else {
                                $total_used_amount += ($PRICE_PER_SESSION * $SESSION_COMPLETED);
                            }

                            if ($SESSION_SCHEDULED == $NUMBER_OF_SESSION) {
                                $total_scheduled_amount = $total_paid_amount;
                            } else {
                                $total_scheduled_amount += ($PRICE_PER_SESSION * $SESSION_SCHEDULED);
                            }

                            $total_tax_amount += $serviceCodeData->fields['SALES_TAX'];
                        ?>
                            <tr>
                                <td style="text-align: center;"><span class="badge-service" style="background-color: <?= getServiceCodeColor($serviceCodeData->fields['SERVICE_CODE']) ?>20; color: <?= getServiceCodeColor($serviceCodeData->fields['SERVICE_CODE']) ?>;"><?= $serviceCodeData->fields['SERVICE_CODE'] ?></span></td>
                                <td style="text-align: center"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $NUMBER_OF_SESSION <= 0) ? 'XX' : $NUMBER_OF_SESSION ?></td>
                                <td style="text-align: center;"><?= number_format($serviceCodeData->fields['SALES_TAX'], 2) ?></td>
                                <td style="text-align: center;"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $SESSION_COMPLETED <= 0) ? 'XX' : $SESSION_COMPLETED ?></td>
                                <td style="text-align: center;"><?= ($enrollment_data->fields['CHARGE_TYPE'] == 'Membership' && $SESSION_SCHEDULED <= 0) ? 'XX' : $SESSION_SCHEDULED ?></td>
                                <td style="text-align: center; color:<?= ($ENR_BALANCE < 0) ? 'red' : 'black' ?>;"><?= number_format($ENR_BALANCE, 2) ?></td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center"><?= number_format($serviceCodeData->fields['TOTAL_AMOUNT_PAID'] / (($PRICE_PER_SESSION == 0) ? 1 : $PRICE_PER_SESSION), 2) ?></td>
                                <td style="text-align: center;">-</td>
                                <td style="text-align: center; color:<?= ($SERVICE_CREDIT < 0) ? 'red' : 'black' ?>;"><?= number_format($SERVICE_CREDIT, 2) ?></td>
                            </tr>
                    <?php $serviceCodeData->MoveNext();
                        }
                    }
                    $total_payment_made = ($enr_paid_amount->fields['TOTAL_PAID_AMOUNT']) ? $enr_paid_amount->fields['TOTAL_PAID_AMOUNT'] : 0;
                    $total_paid_difference = number_format(((float)$total_payment_made - ((float)$total_paid_amount + (float)$total_tax_amount)), 2);
                    if (($total_paid_difference >= 0) && ($total_paid_difference <= 0.05)) {
                        $total_paid_amount = $total_payment_made - $total_tax_amount;
                    }
                    if (($total_paid_amount - $total_scheduled_amount) >= 0 && ($total_paid_amount - $total_scheduled_amount) <= 0.05) {
                        $total_scheduled_amount = $total_paid_amount;
                    }
                    if (($total_paid_amount - $total_used_amount) >= 0 && ($total_paid_amount - $total_used_amount) <= 0.05) {
                        $total_used_amount = $total_paid_amount;
                    }
                    $total_balance = $total_amount - $total_paid_amount;
                    $total_tax_balance = $total_balance * ($SALES_TAX_PERCENT / 100);

                    $total_tax_paid = $total_paid_amount * ($SALES_TAX_PERCENT / 100);
                    ?>
                </tbody>

                <tfoot class="border-top-0">
                    <tr class="fw-bold">
                        <td style="text-align: center; font-size: 14px;">Amount</td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_amount, 2) ?></td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_tax_amount, 2) ?></td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_amount - $total_used_amount < 0.00 ? $total_amount : $total_used_amount, 2) ?></td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_scheduled_amount, 2) ?></td>
                        <td style="text-align: center; font-size: 14px; color:<?= ($total_balance < -0.05) ? 'red' : 'black' ?>;">$<?= number_format((abs($total_balance) <= 0.05) ? 0 : $total_balance, 2) ?></td>
                        <td style="text-align: center; font-size: 14px; color:<?= ($total_tax_balance < -0.05) ? 'red' : 'black' ?>;">$<?= number_format((abs($total_tax_balance) <= 0.05) ? 0 : $total_tax_balance, 2) ?></td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_paid_amount, 2) ?></td>
                        <td style="text-align: center; font-size: 14px;">$<?= number_format($total_tax_paid, 2) ?></td>
                        <td style="text-align: center; font-size: 14px; color:<?= ($total_paid_amount - $total_used_amount < -0.99) ? 'red' : 'black' ?>;">$<?= number_format((abs($total_paid_amount - $total_used_amount) <= 0.99) ? 0 : ($total_paid_amount - $total_used_amount), 2) ?></td>
                    </tr>
                </tfoot>
            </table>

            <div class="enrollment_details" style="display: none;">

            </div>
        </div>
    </div>
<?php
    $enrollment_data->MoveNext();
} ?>

<style>
    .btn-outline-edit {
        transition: all 0.3s ease;
    }

    .btn-outline-edit:hover {
        background-color: #2e9e3d !important;
        transform: translateY(-2px);
        box-shadow: 0 4px 10px rgba(57, 181, 74, 0.35);
        cursor: pointer;
    }
</style>
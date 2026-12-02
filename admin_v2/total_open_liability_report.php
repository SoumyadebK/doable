<?php
require_once('../global/config.php');
$title = "Total Open Liability Report";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$type = $_GET['type'] ?? '';
$week_number = $_GET['week_number'] ?? '';
$YEAR = date('Y');

$from_date = !empty($_GET['start_date']) ? date('Y-m-d', strtotime($_GET['start_date'])) : date('Y-m-d');
$to_date = !empty($_GET['end_date']) ? date('Y-m-d', strtotime($_GET['end_date'])) : date('Y-m-d');

if (!empty($_GET['START_DATE'])) {
    $type = isset($_GET['view']) ? 'view' : 'export';
    $generate_pdf = isset($_GET['generate_pdf']) ? 1 : 0;
    $generate_excel = isset($_GET['generate_excel']) ? 1 : 0;
    $report_name = 'total_open_liability_report';
    $WEEK_NUMBER = explode(' ', $_GET['WEEK_NUMBER'])[2];
    $START_DATE = $_GET['START_DATE'];
    $END_DATE = $_GET['END_DATE'];

    if ($generate_pdf === 1) {
        header('location:generate_report_pdf.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name);
    } elseif ($generate_excel === 1) {
        header('location:excel_' . $report_name . '.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name);
    } else {
        header('location:total_open_liability_report.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&type=' . $type);
    }
}

/**
 * Calculates the precise Dollar Value of paid, unused sessions.
 */
if (!function_exists('getEnrollmentServiceCredit')) {
    function getEnrollmentServiceCredit($enrollment_id)
    {
        global $db_account;
        $total_service_credit_dollars = 0;

        $svc_data = $db_account->Execute("SELECT PK_ENROLLMENT_SERVICE, FINAL_AMOUNT, TOTAL_AMOUNT_PAID, NUMBER_OF_SESSION 
            FROM DOA_ENROLLMENT_SERVICE 
            WHERE PK_ENROLLMENT_MASTER = " . (int)$enrollment_id);

        while (!$svc_data->EOF) {
            $pk_enr_service = $svc_data->fields['PK_ENROLLMENT_SERVICE'];
            $final_amount = (float)($svc_data->fields['FINAL_AMOUNT'] ?? 0);
            $total_amount_paid = (float)($svc_data->fields['TOTAL_AMOUNT_PAID'] ?? 0);
            $number_of_session = (float)($svc_data->fields['NUMBER_OF_SESSION'] ?? 0);

            $completed_sessions = getSessionCompletedCount($pk_enr_service);

            if ($final_amount > 0 && $number_of_session > 0) {
                // Value of ONE session for this specific service
                $dollar_per_session = $final_amount / $number_of_session;

                // How many sessions did they actually pay for?
                // (e.g. if they paid $50 for a $100 package, they paid for 50% of the sessions)
                $paid_sessions = $total_amount_paid / $dollar_per_session;

                // How many paid sessions are left?
                $unused_paid_sessions = $paid_sessions - $completed_sessions;

                if ($unused_paid_sessions > 0) {
                    $total_service_credit_dollars += ($unused_paid_sessions * $dollar_per_session);
                }
            }
            $svc_data->MoveNext();
        }

        return $total_service_credit_dollars;
    }
}

/**
 * Get completed session count (charged appointments only).
 */
if (!function_exists('getSessionCompletedCount')) {
    function getSessionCompletedCount($PK_ENROLLMENT_SERVICE)
    {
        global $db_account;
        $enrollmentServiceData = $db_account->Execute("SELECT DOA_SERVICE_CODE.IS_GROUP FROM DOA_ENROLLMENT_SERVICE JOIN DOA_SERVICE_CODE ON DOA_ENROLLMENT_SERVICE.PK_SERVICE_CODE = DOA_SERVICE_CODE.PK_SERVICE_CODE WHERE DOA_ENROLLMENT_SERVICE.PK_ENROLLMENT_SERVICE = '$PK_ENROLLMENT_SERVICE'");

        if ($enrollmentServiceData->RecordCount() > 0 && $enrollmentServiceData->fields['IS_GROUP'] == 0) {
            $session_completed = $db_account->Execute("SELECT SUM(DOA_SCHEDULING_CODE.UNIT) AS SESSION_COMPLETED FROM `DOA_APPOINTMENT_MASTER` LEFT JOIN DOA_SCHEDULING_CODE ON DOA_APPOINTMENT_MASTER.PK_SCHEDULING_CODE = DOA_SCHEDULING_CODE.PK_SCHEDULING_CODE WHERE IS_CHARGED = 1 AND APPOINTMENT_TYPE = 'NORMAL' AND `PK_ENROLLMENT_SERVICE` = " . $PK_ENROLLMENT_SERVICE);
            return ($session_completed->RecordCount() > 0 && $session_completed->fields['SESSION_COMPLETED'] != NULL) ? $session_completed->fields['SESSION_COMPLETED'] : 0;
        } elseif ($enrollmentServiceData->RecordCount() > 0 && $enrollmentServiceData->fields['IS_GROUP'] == 1) {
            $group_session_completed = $db_account->Execute("SELECT SUM(DOA_SCHEDULING_CODE.UNIT) AS SESSION_COMPLETED FROM `DOA_APPOINTMENT_MASTER` LEFT JOIN DOA_SCHEDULING_CODE ON DOA_APPOINTMENT_MASTER.PK_SCHEDULING_CODE = DOA_SCHEDULING_CODE.PK_SCHEDULING_CODE INNER JOIN DOA_APPOINTMENT_ENROLLMENT ON DOA_APPOINTMENT_MASTER.PK_APPOINTMENT_MASTER = DOA_APPOINTMENT_ENROLLMENT.PK_APPOINTMENT_MASTER WHERE DOA_APPOINTMENT_MASTER.APPOINTMENT_TYPE = 'GROUP' AND DOA_APPOINTMENT_ENROLLMENT.IS_CHARGED = 1 AND DOA_APPOINTMENT_ENROLLMENT.PK_ENROLLMENT_SERVICE = " . $PK_ENROLLMENT_SERVICE);
            return ($group_session_completed->RecordCount() > 0 && $group_session_completed->fields['SESSION_COMPLETED'] != NULL) ? $group_session_completed->fields['SESSION_COMPLETED'] : 0;
        } else {
            return 0;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'layout/header_script.php'; ?>
<?php require_once('../includes/header.php'); ?>
<?php include 'layout/header.php'; ?>

<body class="skin-default-dark fixed-layout">
    <?php require_once('../includes/loader.php'); ?>
    <div id="main-wrapper">

        <div class="page-wrapper" style="padding-top: 0px !important;">
            <?php require_once('layout/report_menu.php') ?>
            <div class="container-fluid body_content">
                <div class="row page-titles">
                    <div class="col-md-5 align-self-center">
                        <h4 class="text-themecolor"><?= $title ?></h4>
                    </div>
                    <div class="col-md-7 align-self-center text-end">
                        <div class="d-flex justify-content-end align-items-center">
                            <ol class="breadcrumb justify-content-end">
                                <li class="breadcrumb-item active"><a href="reports.php">Reports</a></li>
                                <li class="breadcrumb-item active"><a href="customer_summary_report.php"><?= $title ?></a></li>
                            </ol>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="row" style="padding: 20px 0px 0px 15px;">
                                <form class="form-material form-horizontal" action="" method="get">
                                    <input type="hidden" name="start_date" id="start_date">
                                    <input type="hidden" name="end_date" id="end_date">
                                    <div class="row">
                                        <div class="col-2">
                                            <div class="form-group">
                                                <input type="text" id="START_DATE" name="START_DATE" class="form-control datepicker-normal" placeholder="Start Date" value="<?= !empty($_GET['start_date']) ? date('m/d/Y', strtotime($_GET['start_date'])) : '' ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-2">
                                            <div class="form-group">
                                                <input type="text" id="END_DATE" name="END_DATE" class="form-control datepicker-normal" placeholder="End Date" value="<?= !empty($_GET['end_date']) ? date('m/d/Y', strtotime($_GET['end_date'])) : '' ?>" required>
                                            </div>
                                        </div>
                                        <div class="col-4">
                                            <?php if (in_array('Reports Create', $PERMISSION_ARRAY)) { ?>
                                                <input type="submit" name="view" value="View" class="btn btn-info" style="background-color: #39B54A !important;">
                                                <input type="submit" name="generate_pdf" value="Generate PDF" class="btn btn-info" style="background-color: #39B54A !important;">
                                                <input type="submit" name="generate_excel" value="Generate Excel" class="btn btn-info" style="background-color: #39B54A !important;">
                                            <?php } ?>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-3">
                                        <img src="../assets/images/background/doable_logo.png" style="margin-top:auto; margin-bottom:auto;  height: 60px; width: auto;">
                                    </div>
                                    <div class="col-6">
                                        <h3 class="card-title" style="text-align: center; font-weight: bold"><?= $title ?></h3>
                                        <h6 class="card-title" style="text-align: center; font-weight: bold">(<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)</h6>
                                    </div>
                                </div>

                                <?php
                                // --- CALCULATION BLOCK START ---
                                $total_liability_query = "SELECT DISTINCT PK_ENROLLMENT_MASTER FROM DOA_ENROLLMENT_MASTER WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND ACTIVE = 1 AND IS_IMPORTED = 0 AND (STATUS != 'CO' AND STATUS != 'C' AND STATUS != 'CA')";
                                $calc_row = $db_account->Execute($total_liability_query);

                                $sum_of_amount_ahead = 0;
                                $count_students_with_liability = 0;
                                $sum_of_service_credit_dollars = 0;

                                while (!$calc_row->EOF) {
                                    $enrollment_id = $calc_row->fields['PK_ENROLLMENT_MASTER'];

                                    // Fetch actual Package Value from Enrollment Services
                                    $svc_total_q = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS TOTAL_PKG_VALUE FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id);
                                    $total_pkg_value = (float)($svc_total_q->fields['TOTAL_PKG_VALUE'] ?? 0);

                                    $payment_data = $db_account->Execute("SELECT SUM(AMOUNT) AS TOTAL_PAID FROM DOA_ENROLLMENT_PAYMENT WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id . " AND IS_REFUNDED = 0");
                                    $total_paid = (float)($payment_data->fields['TOTAL_PAID'] ?? 0);

                                    $used_session_count_query = $db_account->Execute("SELECT COUNT(`PK_ENROLLMENT_MASTER`) AS USED_SESSION_COUNT FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = " . $enrollment_id . " AND PK_APPOINTMENT_STATUS = 2");
                                    $used_session_count = (float)($used_session_count_query->fields['USED_SESSION_COUNT'] ?? 0);

                                    $total_session = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS TOTAL_SESSION_COUNT FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id);
                                    $total_session_count = (float)($total_session->fields['TOTAL_SESSION_COUNT'] ?? 0);

                                    if ($total_pkg_value > 0 && $total_paid > 0 && $total_session_count > 0) {
                                        // Calculate unused PAID dollar value
                                        $dollar_per_session = $total_pkg_value / $total_session_count;
                                        $value_of_used = $used_session_count * $dollar_per_session;

                                        // Liability = (Paid - Value Used)
                                        $paid_ahead = $total_paid - $value_of_used;

                                        if ($paid_ahead > 0) {
                                            $sum_of_amount_ahead += $paid_ahead;
                                            $count_students_with_liability++;
                                            $sum_of_service_credit_dollars += getEnrollmentServiceCredit($enrollment_id);
                                        }
                                    }
                                    $calc_row->MoveNext();
                                }
                                // --- CALCULATION BLOCK END ---
                                ?>

                                <!-- SUMMARY SECTION -->
                                <!-- <div class="row mb-4" style="margin-top: 20px;">
                                    <div class="col-md-12">
                                        <div class="alert alert-info" style="background-color: #e8f5e9; border-color: #c8e6c9; color: #2e7d32;">
                                            <h5 style="margin-bottom: 0;">
                                                <strong>Summary:</strong>
                                                Total Students with Open Liability: <strong><?= $count_students_with_liability ?></strong> |
                                                Total Open Liability Amount: <strong>$<?= number_format($sum_of_amount_ahead, 2) ?></strong> |
                                                Total Service Credit Amount: <strong>$<?= number_format($sum_of_service_credit_dollars, 2) ?></strong>
                                            </h5>
                                        </div>
                                    </div>
                                </div> -->

                                <div class="table-responsive">
                                    <table id="myTable" class="table table-bordered" data-page-length='50'>
                                        <thead>
                                            <tr>
                                                <th style="width:25%; text-align: center; vertical-align:auto; font-weight: bold">Client</th>
                                                <th style="width:15%; text-align: center; font-weight: bold">Enrollment Name / Id</th>
                                                <th style="width:15%; text-align: center; font-weight: bold">Amount Ahead</th>
                                                <!-- <th style="width:15%; text-align: center; font-weight: bold">Service Credit Amount</th> -->
                                                <th style="width:15%; text-align: center; font-weight: bold">Date of Last Service</th>
                                                <th style="width:15%; text-align: center; font-weight: bold">Total Package Value</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            // Re-run query for display
                                            $row = $db_account->Execute($total_liability_query);
                                            while (!$row->EOF) {
                                                $enrollment_id = $row->fields['PK_ENROLLMENT_MASTER'];

                                                // Customer Info
                                                $customer = $db->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME FROM DOA_USERS INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER LEFT JOIN $account_database.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER=DOA_USER_MASTER.PK_USER_MASTER WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $enrollment_id);

                                                // ID
                                                $enrollment = $db_account->Execute("SELECT ENROLLMENT_NAME, ENROLLMENT_ID FROM `DOA_ENROLLMENT_MASTER` WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id);

                                                $e_name = $enrollment->fields['ENROLLMENT_NAME'];
                                                $e_id = $enrollment->fields['ENROLLMENT_ID'];

                                                if (!empty($e_name) && !empty($e_id)) {
                                                    $display_id = $e_name . ' / ' . $e_id;
                                                } elseif (!empty($e_name)) {
                                                    $display_id = $e_name;
                                                } else {
                                                    $display_id = $e_id;
                                                }

                                                // Last Service
                                                $last_appt = $db_account->Execute("SELECT MAX(DATE) AS LAST_DATE FROM DOA_APPOINTMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id . " AND PK_APPOINTMENT_STATUS = 2");
                                                $last_date = $last_appt->fields['LAST_DATE'] ? $last_appt->fields['LAST_DATE'] : '-';

                                                // Re-calculate details for row
                                                $svc_total_q = $db_account->Execute("SELECT SUM(FINAL_AMOUNT) AS TOTAL_PKG_VALUE FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id);
                                                $total_pkg_value = (float)($svc_total_q->fields['TOTAL_PKG_VALUE'] ?? 0);

                                                $payment_data = $db_account->Execute("SELECT SUM(AMOUNT) AS TOTAL_PAID FROM DOA_ENROLLMENT_PAYMENT WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id . " AND IS_REFUNDED = 0");
                                                $total_paid = (float)($payment_data->fields['TOTAL_PAID'] ?? 0);

                                                $used_session_count_query = $db_account->Execute("SELECT COUNT(`PK_ENROLLMENT_MASTER`) AS USED_SESSION_COUNT FROM `DOA_APPOINTMENT_MASTER` WHERE `PK_ENROLLMENT_MASTER` = " . $enrollment_id . " AND PK_APPOINTMENT_STATUS = 2");
                                                $used_session_count = (float)($used_session_count_query->fields['USED_SESSION_COUNT'] ?? 0);

                                                $total_session = $db_account->Execute("SELECT SUM(NUMBER_OF_SESSION) AS TOTAL_SESSION_COUNT FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_id);
                                                $total_session_count = (float)($total_session->fields['TOTAL_SESSION_COUNT'] ?? 0);

                                                if ($total_pkg_value > 0 && $total_paid > 0 && $total_session_count > 0) {
                                                    $dollar_per_session = $total_pkg_value / $total_session_count;
                                                    $value_of_used = $used_session_count * $dollar_per_session;

                                                    // True Amount Ahead
                                                    $paid_ahead = $total_paid - $value_of_used;

                                                    if ($paid_ahead > 0) {
                                                        $service_credit_dollars = getEnrollmentServiceCredit($enrollment_id);
                                            ?>
                                                        <tr>
                                                            <td><?= $customer->fields['NAME'] ?></td>
                                                            <td style="text-align: center"><?= $display_id ?></td>
                                                            <!-- <td style="text-align: right; font-weight: bold; color: green;"><?= number_format($paid_ahead, 2) ?></td> -->
                                                            <td style="text-align: right; font-weight: bold;"><?= number_format($service_credit_dollars, 2) ?></td>
                                                            <td style="text-align: center"><?= ($last_date != '-') ? date('m-d-Y', strtotime($last_date)) : '-' ?></td>
                                                            <td style="text-align: right"><?= number_format($total_pkg_value, 2) ?></td>
                                                        </tr>
                                            <?php }
                                                }
                                                $row->MoveNext();
                                            } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php require_once('../includes/footer.php'); ?>

    <script>
        function ConfirmDelete(anchor) {
            let conf = confirm("Are you sure you want to delete?");
            if (conf)
                window.location = anchor.attr("href");
        }

        var buttonElement = document.querySelector("#myTable");
        if (buttonElement) {
            buttonElement.addEventListener('click', function() {
                var pdfContent = document.getElementById("pdf-content").innerHTML;
                var windowObject = window.open();
                windowObject.document.write(pdfContent);
                windowObject.print();
                windowObject.close();
            });
        }
    </script>

</body>

</html>

<script>
    $(".week-picker").datepicker({
        showWeek: true,
        showOtherMonths: true,
        selectOtherMonths: true,
        changeMonth: true,
        changeYear: true,
        calculateWeek: wk,
        beforeShowDay: function(date) {
            if (date.getDay() === 0) {
                return [true, ''];
            }
            return [false, ''];
        },
        onSelect: function(dateText, inst) {
            let d = new Date(dateText);
            let start_date = (d.getMonth() + 1) + '/' + d.getDate() + '/' + d.getFullYear();
            $(this).closest('form').find('#start_date').val(start_date);
            d.setDate(d.getDate() - 363);
            let week_number = $.datepicker.iso8601Week(d);
            let report_type = $(this).closest('form').find('#NAME').val();
            $(this).val("Week Number " + week_number);
            $.ajax({
                url: "ajax/AjaxFunctions.php",
                type: "POST",
                data: {
                    FUNCTION_NAME: 'getReportDetails',
                    REPORT_TYPE: report_type,
                    WEEK_NUMBER: week_number,
                    YEAR: (d.getFullYear() + 1)
                },
                async: false,
                cache: false,
                success: function(result) {
                    $('#last_export_message').text(result);
                }
            });
        }
    });

    $(document).ready(function() {
        $("#START_DATE").datepicker({
            numberOfMonths: 1,
            onSelect: function(dateText, inst) {
                let d = new Date(dateText);
                let start_date = (d.getMonth() + 1) + '/' + d.getDate() + '/' + d.getFullYear();
                $(this).closest('form').find('#start_date').val(start_date);
                $("#END_DATE").datepicker("option", "minDate", dateText);
                $("#START_DATE, #END_DATE").trigger("change");
            }
        });
        $("#END_DATE").datepicker({
            numberOfMonths: 1,
            onSelect: function(dateText, inst) {
                let d = new Date(dateText);
                let end_date = (d.getMonth() + 1) + '/' + d.getDate() + '/' + d.getFullYear();
                $(this).closest('form').find('#end_date').val(end_date);
                $("#START_DATE").datepicker("option", "maxDate", dateText)
            }
        });
    });

    function wk(d) {
        var d = new Date(d);
        d.setDate(d.getDate() - 363);
        return '#' + $.datepicker.iso8601Week(d);
    }

    function showReportLog(param) {
        let report_type = $(param).closest('form').find('#NAME').val();
        $.ajax({
            url: "includes/get_report_details.php",
            type: "POST",
            data: {
                REPORT_TYPE: report_type
            },
            async: false,
            cache: false,
            success: function(result) {
                $(param).closest('form').find('#export_log').html(result);
            }
        });
    }
</script>
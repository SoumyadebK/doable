<?php
require_once('../global/config.php');
$title = "Earned Income Report";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$type = $_GET['type'] ?? '';

$week_number = $_GET['week_number'] ?? '';
$YEAR = date('Y');

$from_date = date('Y-m-d', strtotime($_GET['start_date'] ?? date('Y-m-d')));
$to_date = date('Y-m-d', strtotime($_GET['end_date'] ?? date('Y-m-d')));

$instructor_id = $_GET['instructor_id'] ?? '';

if (!empty($_GET['START_DATE'])) {
    $type = isset($_GET['view']) ? 'view' : 'export';
    $generate_pdf = isset($_GET['generate_pdf']) ? 1 : 0;
    $generate_excel = isset($_GET['generate_excel']) ? 1 : 0;
    $report_name = 'earned_income_report';
    $WEEK_NUMBER = explode(' ', $_GET['WEEK_NUMBER'] ?? '')[2] ?? '';
    $START_DATE = $_GET['START_DATE'];
    $END_DATE = $_GET['END_DATE'];

    $extra = '&instructor_id=' . urlencode($instructor_id);


    if ($generate_pdf === 1) {
        header('location:generate_report_pdf.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name . $extra);
    } elseif ($generate_excel === 1) {
        header('location:excel_' . $report_name . '.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name . $extra);
    } else {
        header('location:earned_income_report.php?week_number=' . $WEEK_NUMBER . '&start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&type=' . $type . $extra);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include 'layout/header_script.php'; ?>
<?php require_once('../includes/header.php'); ?>
<?php include 'layout/header.php'; ?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
<link href="https://code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css" rel="stylesheet">

<style>
    a {
        color: #690C24;
        text-decoration: none;
        font-size: 14px;
    }

    .form-group {
        display: flex;
        align-items: center;
    }

    .form-group label {
        width: 170px;
    }

    .form-group input {
        flex: 1;
        padding: 5px;
    }

    .btn {
        border: 0;
        color: #fff;
        border-radius: 50rem;
        padding-left: 1.5rem;
        padding-right: 1.5rem;
    }

    input.form-control,
    select.form-control,
    textarea.form-control {
        border-radius: 0.375rem !important;
    }

    .count-badge {
        font-size: 16px;
        background-color: #690C24;
        color: white;
        padding: 5px 15px;
        border-radius: 20px;
        display: inline-block;
    }
</style>

<body class="skin-default-dark fixed-layout">
    <?php require_once('../includes/loader.php'); ?>
    <div id="main-wrapper">
        <div class="page-wrapper" style="padding-top: 1px !important;">
            <?php require_once('layout/report_menu.php') ?>
            <div class="container-fluid" style="padding: 10px 20px 0 20px; margin-top: 0px;">
                <!-- Filter Form -->
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="row" style="padding: 15px 15px 15px 35px;">
                                <form class="form-material form-horizontal" action="" method="get">
                                    <input type="hidden" name="start_date" id="start_date" value="<?= $from_date ?>">
                                    <input type="hidden" name="end_date" id="end_date" value="<?= $to_date ?>">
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
                                            <!-- ✅ NEW: Instructor filter -->
                                            <select name="instructor_id" id="instructor_id" class="form-control" style="display:inline-block; width:auto;">
                                                <option value="">All Teachers</option>
                                                <?php
                                                $instr_list = $db_account->Execute("
                                                                                    SELECT DISTINCT U.PK_USER, CONCAT(U.FIRST_NAME,' ',U.LAST_NAME) AS NAME
                                                                                    FROM DOA_APPOINTMENT_SERVICE_PROVIDER ASP
                                                                                    INNER JOIN $master_database.DOA_USERS U ON ASP.PK_USER = U.PK_USER
                                                                                    WHERE ASP.PK_APPOINTMENT_MASTER IN (
                                                                                        SELECT PK_APPOINTMENT_MASTER FROM DOA_APPOINTMENT_MASTER
                                                                                        WHERE PK_APPOINTMENT_STATUS = 2
                                                                                        AND PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
                                                                                        AND DATE BETWEEN '" . $from_date . "' AND '" . $to_date . "'
                                                                                    )
                                                                                    ORDER BY NAME ASC
                                                                                ");
                                                while (!$instr_list->EOF) {
                                                    $sel = (($_GET['instructor_id'] ?? '') == $instr_list->fields['PK_USER']) ? 'selected' : '';
                                                    echo '<option value="' . $instr_list->fields['PK_USER'] . '" ' . $sel . '>'
                                                        . htmlspecialchars($instr_list->fields['NAME']) . '</option>';
                                                    $instr_list->MoveNext();
                                                }
                                                ?>
                                            </select>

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
                                <div class="row mb-3">
                                    <div class="col-3">
                                        <img src="../assets/images/background/doable_logo.png" style="margin-top:auto; margin-bottom:auto;  height: 60px; width: auto;">
                                    </div>
                                    <div class="col-6 text-center">
                                        <h3 class="card-title" style="font-weight: bold"><?= $title ?></h3>
                                        <h6 class="card-title" style="font-weight: bold">(<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)</h6>
                                        <!-- LESSON COUNT DISPLAY -->
                                        <div class="mt-2">
                                            <span class="count-badge">Total Lessons: <span id="lessonCount">0</span></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="myTable" class="table table-bordered" data-page-length='50'>
                                        <thead>
                                            <tr>
                                                <th style="text-align: center; font-weight: bold">Client</th>
                                                <th style="text-align: center; font-weight: bold">Instructor</th>
                                                <th style="text-align: center; font-weight: bold">Enrollment</th>
                                                <th style="text-align: center; font-weight: bold">Service & Scheduling Code</th>
                                                <th style="text-align: center; font-weight: bold">Date of Lesson</th>
                                                <th style="text-align: center; font-weight: bold">Time of Lesson</th>
                                                <th style="text-align: center; font-weight: bold">Amount of Lesson</th>
                                                <th style="text-align: center; font-weight: bold">Tax</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $total_lesson_amount = 0;
                                            $total_tax_amount = 0;
                                            $lesson_count = 0;

                                            $instructor_filter = '';
                                            if ($instructor_id !== '') {
                                                $instructor_filter = " AND EXISTS (
                                                                        SELECT 1 FROM DOA_APPOINTMENT_SERVICE_PROVIDER ASPF
                                                                        WHERE ASPF.PK_APPOINTMENT_MASTER = AP.PK_APPOINTMENT_MASTER
                                                                        AND ASPF.PK_USER = " . (int)$instructor_id . "
                                                                    )";
                                            }

                                            $query = "SELECT AP.PK_APPOINTMENT_MASTER, AP.PK_ENROLLMENT_MASTER, AP.DATE,
                                                            AP.START_TIME, AP.END_TIME, AP.PK_SERVICE_MASTER,
                                                            AP.PK_SCHEDULING_CODE, AP.PK_APPOINTMENT_STATUS
                                                    FROM DOA_APPOINTMENT_MASTER AP
                                                    WHERE AP.PK_APPOINTMENT_STATUS = 2
                                                        AND AP.PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ")
                                                        AND AP.DATE BETWEEN '" . $from_date . "' AND '" . $to_date . "'"
                                                . $instructor_filter . "
                                                    ORDER BY AP.DATE ASC, AP.START_TIME ASC";

                                            $row = $db_account->Execute($query);

                                            while (!$row->EOF) {
                                                $lesson_count++;
                                                $enrollment_master_id = $row->fields['PK_ENROLLMENT_MASTER'];
                                                $appointment_master_id = $row->fields['PK_APPOINTMENT_MASTER'];

                                                // Default values for Ad-hoc / Group classes
                                                $customer_name = 'N/A';
                                                $enrollment_name = 'N/A (Ad-hoc/Group)';
                                                $amount = 0;
                                                $tax = 0;

                                                // 1. Logic if Enrollment Exists
                                                if ($enrollment_master_id > 0) {
                                                    // --- STANDARD ENROLLMENT LOGIC ---
                                                    // Get Client Name
                                                    $customer = $db->Execute("SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS NAME 
                                                                              FROM DOA_USERS 
                                                                              INNER JOIN DOA_USER_MASTER ON DOA_USERS.PK_USER = DOA_USER_MASTER.PK_USER 
                                                                              LEFT JOIN $account_database.DOA_ENROLLMENT_MASTER AS DOA_ENROLLMENT_MASTER ON DOA_ENROLLMENT_MASTER.PK_USER_MASTER=DOA_USER_MASTER.PK_USER_MASTER 
                                                                              WHERE DOA_ENROLLMENT_MASTER.PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
                                                    if ($customer->RecordCount() > 0) {
                                                        $customer_name = $customer->fields['NAME'];
                                                    }

                                                    // Get Enrollment ID
                                                    $enrollment = $db_account->Execute("SELECT ENROLLMENT_NAME, ENROLLMENT_ID FROM DOA_ENROLLMENT_MASTER WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
                                                    if ($enrollment->RecordCount() > 0) {
                                                        if ($enrollment->fields['ENROLLMENT_NAME'] == '') {
                                                            $enrollment_name = $enrollment->fields['ENROLLMENT_ID'];
                                                        } else {
                                                            $enrollment_name = $enrollment->fields['ENROLLMENT_NAME'] . ' (' . $enrollment->fields['ENROLLMENT_ID'] . ')';
                                                        }
                                                    }

                                                    // Get Amount and Tax
                                                    $price = $db_account->Execute("SELECT PRICE_PER_SESSION FROM DOA_ENROLLMENT_SERVICE WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);
                                                    $billing = $db_account->Execute("SELECT TOTAL_AMOUNT, SALES_TAX, SALES_TAX_PERCENT FROM DOA_ENROLLMENT_BILLING WHERE PK_ENROLLMENT_MASTER = " . $enrollment_master_id);

                                                    $amount = ($price->RecordCount() > 0) ? $price->fields['PRICE_PER_SESSION'] : 0;
                                                    $tax = ($billing->RecordCount() > 0) ? ($amount * $billing->fields['SALES_TAX_PERCENT'] / 100) : 0;
                                                } else {
                                                    // --- NEW LOGIC: FOR AD-HOC / GROUP CLASSES ---

                                                    // 1. Get Client Name from DOA_APPOINTMENT_CUSTOMER
                                                    $adhoc_client_query = "SELECT CONCAT(U.FIRST_NAME, ' ', U.LAST_NAME) AS NAME 
                                                                           FROM DOA_APPOINTMENT_CUSTOMER AC
                                                                           INNER JOIN $master_database.DOA_USER_MASTER UM ON AC.PK_USER_MASTER = UM.PK_USER_MASTER
                                                                           INNER JOIN $master_database.DOA_USERS U ON UM.PK_USER = U.PK_USER
                                                                           WHERE AC.PK_APPOINTMENT_MASTER = " . $appointment_master_id . " 
                                                                           LIMIT 1";

                                                    $adhoc_customer = $db_account->Execute($adhoc_client_query);

                                                    if ($adhoc_customer->RecordCount() > 0) {
                                                        $customer_name = $adhoc_customer->fields['NAME'];
                                                    } else {
                                                        // Fallback if no customer is found for this specific appointment
                                                        $customer_name = 'Group/Ad-hoc';
                                                    }

                                                    // Set amount/tax to 0 for ad-hoc unless you have separate pricing logic
                                                    $amount = 0;
                                                    $tax = 0;
                                                }

                                                // 2. Get Service & Scheduling Code (From the specific Appointment Row)
                                                $service_name = 'N/A';
                                                $scheduling_code = 'N/A';

                                                if ($row->fields['PK_SERVICE_MASTER'] > 0) {
                                                    $service = $db_account->Execute("SELECT SERVICE_NAME FROM DOA_SERVICE_MASTER WHERE PK_SERVICE_MASTER = " . $row->fields['PK_SERVICE_MASTER']);
                                                    if ($service->RecordCount() > 0) $service_name = $service->fields['SERVICE_NAME'];
                                                }

                                                if ($row->fields['PK_SCHEDULING_CODE'] > 0) {
                                                    $sc = $db_account->Execute("SELECT SCHEDULING_CODE FROM DOA_SCHEDULING_CODE WHERE PK_SCHEDULING_CODE = " . $row->fields['PK_SCHEDULING_CODE']);
                                                    if ($sc->RecordCount() > 0) $scheduling_code = $sc->fields['SCHEDULING_CODE'];
                                                }

                                                // 3. Get Instructor (From the specific Appointment Row)
                                                $instructor_query = "SELECT CONCAT(DOA_USERS.FIRST_NAME, ' ', DOA_USERS.LAST_NAME) AS INSTRUCTOR_NAME 
                                                                     FROM DOA_APPOINTMENT_SERVICE_PROVIDER 
                                                                     INNER JOIN $master_database.DOA_USERS AS DOA_USERS ON DOA_APPOINTMENT_SERVICE_PROVIDER.PK_USER = DOA_USERS.PK_USER
                                                                     WHERE DOA_APPOINTMENT_SERVICE_PROVIDER.PK_APPOINTMENT_MASTER = " . $appointment_master_id . " LIMIT 1";

                                                $instructor = $db_account->Execute($instructor_query);
                                                $instructor_name = ($instructor->RecordCount() > 0) ? $instructor->fields['INSTRUCTOR_NAME'] : 'N/A';

                                                // Add to totals
                                                $total_lesson_amount += $amount;
                                                $total_tax_amount += $tax;
                                            ?>
                                                <tr>
                                                    <td><?= $customer_name ?></td>
                                                    <td style="text-align: center"><?= $instructor_name ?></td>
                                                    <td style="text-align: center"><?= $enrollment_name ?></td>
                                                    <td style="text-align: center"><?= $service_name . ' / ' . $scheduling_code ?></td>
                                                    <td style="text-align: center"><?= date('m-d-Y', strtotime($row->fields['DATE'])) ?></td>
                                                    <td style="text-align: center"><?= date('h:i A', strtotime($row->fields['START_TIME'])) . ' - ' . date('h:i A', strtotime($row->fields['END_TIME'])) ?></td>
                                                    <td style="text-align: right"><?= number_format($amount, 2) ?></td>
                                                    <td style="text-align: right"><?= number_format($tax, 2) ?></td>
                                                </tr>
                                            <?php
                                                $row->MoveNext();
                                            }

                                            if ($lesson_count == 0) {
                                                echo "<tr><td colspan='8' style='text-align:center;'>No records found for the selected date range.</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                        <tfoot>
                                            <tr style="font-weight: bold; background-color: #f9f9f9;">
                                                <td colspan="6" style="text-align: right;">Total:</td>
                                                <td style="text-align: right"><?= number_format($total_lesson_amount, 2) ?></td>
                                                <td style="text-align: right"><?= number_format($total_tax_amount, 2) ?></td>
                                            </tr>
                                        </tfoot>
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
        $(document).ready(function() {
            // Set the Lesson Count in the UI
            var rowCount = $('#myTable tbody tr').length;
            // If the only row is the "No records found" row, count is 0
            if (rowCount == 1 && $('#myTable tbody tr td').attr('colspan') == 8) {
                rowCount = 0;
            }
            $('#lessonCount').text(rowCount);

            // Datepicker Logic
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
    </script>
</body>

</html>
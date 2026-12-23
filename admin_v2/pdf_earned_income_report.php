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
?>

<!DOCTYPE html>
<html lang="en">
<?php require_once('../includes/header.php'); ?>
<style>
    table,
    td,
    th {
        border: 1px solid black;
        padding: 8px;
        font-size: 10px;
    }

    #collapseTable {
        border-collapse: collapse;
        width: 100%;
    }

    body {
        font-size: 10px;
    }
</style>

<body class="skin-default-dark fixed-layout">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div>
                        <h3 class="card-title" style="text-align: center; font-size:medium; font-weight: bold"><?= $title ?></h3>
                    </div>

                    <div class="table-responsive">
                        <table id="collapseTable" style="width:100%">
                            <thead>
                                <tr>
                                    <th style="text-align: center; font-weight: bold" colspan="8">(<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)</th>
                                </tr>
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
    <?php require_once('../includes/footer.php'); ?>
</body>

</html>
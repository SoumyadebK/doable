<?php
require_once('../global/config.php');
global $db;
global $db_account;
global $master_database;

$title = "Gift Certificate Report";

if ($_SESSION['PK_USER'] == 0 || $_SESSION['PK_USER'] == '' || in_array($_SESSION['PK_ROLES'], [1, 4, 5])) {
    header("location:../login.php");
    exit;
}

$from_date = date('Y-m-d', strtotime($_GET['start_date'] ?? date('Y-m-d')));
$to_date   = date('Y-m-d', strtotime($_GET['end_date'] ?? date('Y-m-d')));

// Location names for header
$results = $db->Execute("SELECT PK_LOCATION, LOCATION_NAME FROM DOA_LOCATION WHERE PK_LOCATION IN (" . $_SESSION['DEFAULT_LOCATION_ID'] . ") AND ACTIVE = 1 AND PK_ACCOUNT_MASTER = '$_SESSION[PK_ACCOUNT_MASTER]'");
$resultsArray = [];
while (!$results->EOF) {
    $resultsArray[] = $results->fields['LOCATION_NAME'];
    $results->MoveNext();
}
$totalResults = count($resultsArray);
$concatenatedResults = "";
foreach ($resultsArray as $key => $result) {
    $concatenatedResults .= $result;
    if ($key < $totalResults - 1) {
        $concatenatedResults .= ", ";
    }
}

// Handle View / Generate PDF / Generate Excel
if (!empty($_GET['START_DATE'])) {
    $type            = isset($_GET['view']) ? 'view' : 'export';
    $generate_pdf    = isset($_GET['generate_pdf']) ? 1 : 0;
    $generate_excel  = isset($_GET['generate_excel']) ? 1 : 0;
    $report_name     = 'gift_certificate_report';

    // Normalise dates to Y-m-d for downstream pages
    $START_DATE = date('Y-m-d', strtotime($_GET['START_DATE']));
    $END_DATE   = date('Y-m-d', strtotime($_GET['END_DATE']));

    if ($generate_pdf === 1) {
        header('location:generate_report_pdf.php?start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name);
    } elseif ($generate_excel === 1) {
        header('location:excel_' . $report_name . '.php?start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&report_type=' . $report_name);
    } else {
        header('location:gift_certificate_report.php?start_date=' . $START_DATE . '&end_date=' . $END_DATE . '&type=' . $type);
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
                                        <img src="../assets/images/background/doable_logo.png" style="margin-top:auto; margin-bottom:auto; height: 60px; width: auto;">
                                    </div>
                                    <div class="col-6 text-center">
                                        <h3 class="card-title" style="font-weight: bold"><?= $title ?></h3>
                                        <h6 class="card-title" style="font-weight: bold">
                                            (<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)
                                        </h6>
                                        <div class="mt-2">
                                            <span class="count-badge">Total Certificates: <span id="certCount">0</span></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table id="myTable" class="table table-bordered" data-page-length='50'>
                                        <thead>
                                            <tr>
                                                <th style="text-align: center; font-weight: bold">Buyer</th>
                                                <th style="text-align: center; font-weight: bold">Recipient</th>
                                                <th style="text-align: center; font-weight: bold">Code</th>
                                                <th style="text-align: center; font-weight: bold">Purchase Date</th>
                                                <th style="text-align: center; font-weight: bold">Amount</th>
                                                <th style="text-align: center; font-weight: bold">Amount Used</th>
                                                <th style="text-align: center; font-weight: bold">Balance</th>
                                                <th style="text-align: center; font-weight: bold">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $total_amount = 0;
                                            $total_used = 0;
                                            $total_balance = 0;
                                            $cert_count = 0;

                                            $query = "SELECT 
                                                        DOA_GIFT_CERTIFICATE_MASTER.PK_GIFT_CERTIFICATE_MASTER,
                                                        DOA_GIFT_CERTIFICATE_MASTER.RECIPIENT,
                                                        DOA_GIFT_CERTIFICATE_MASTER.LAST_NAME,
                                                        DOA_GIFT_CERTIFICATE_MASTER.SENDER,
                                                        DOA_GIFT_CERTIFICATE_MASTER.UNIQUE_ID,
                                                        DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE,
                                                        DOA_GIFT_CERTIFICATE_MASTER.AMOUNT,
                                                        DOA_GIFT_CERTIFICATE_MASTER.IS_REDEEMED,
                                                        DOA_GIFT_CERTIFICATE_MASTER.REDEEMED_DATE,
                                                        DOA_GIFT_CERTIFICATE_MASTER.ACTIVE
                                                      FROM DOA_GIFT_CERTIFICATE_MASTER
                                                      WHERE DOA_GIFT_CERTIFICATE_MASTER.PK_ACCOUNT_MASTER = " . intval($_SESSION['PK_ACCOUNT_MASTER']) . "
                                                        AND DATE(DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE) BETWEEN '" . $from_date . "' AND '" . $to_date . "'
                                                      ORDER BY DOA_GIFT_CERTIFICATE_MASTER.DATE_OF_PURCHASE DESC";

                                            $row = $db_account->Execute($query);

                                            while (!$row->EOF) {
                                                $cert_count++;
                                                $buyer = trim($row->fields['SENDER']);
                                                $recipient = trim($row->fields['RECIPIENT'] . ' ' . $row->fields['LAST_NAME']);
                                                $code = $row->fields['UNIQUE_ID'];
                                                $purchase_date = $row->fields['DATE_OF_PURCHASE'];
                                                $amount = floatval($row->fields['AMOUNT']);
                                                $is_redeemed = $row->fields['IS_REDEEMED'] == 1;
                                                $is_active = $row->fields['ACTIVE'] == 1;

                                                // Amount used & balance logic
                                                $amount_used = $is_redeemed ? $amount : 0;
                                                $balance = $amount - $amount_used;

                                                // Status
                                                if ($is_redeemed) {
                                                    $status = 'Redeemed';
                                                } elseif ($is_active) {
                                                    $status = 'Active';
                                                } else {
                                                    $status = 'Inactive';
                                                }

                                                $total_amount += $amount;
                                                $total_used += $amount_used;
                                                $total_balance += $balance;
                                            ?>
                                                <tr>
                                                    <td style="text-align: center"><?= htmlspecialchars($buyer) ?></td>
                                                    <td style="text-align: center"><?= htmlspecialchars($recipient) ?></td>
                                                    <td style="text-align: center"><?= htmlspecialchars($code) ?></td>
                                                    <td style="text-align: center"><?= date('m-d-Y', strtotime($purchase_date)) ?></td>
                                                    <td style="text-align: right"><?= number_format($amount, 2) ?></td>
                                                    <td style="text-align: right"><?= number_format($amount_used, 2) ?></td>
                                                    <td style="text-align: right"><?= number_format($balance, 2) ?></td>
                                                    <td style="text-align: center"><?= htmlspecialchars($status) ?></td>
                                                </tr>
                                            <?php
                                                $row->MoveNext();
                                            }

                                            if ($cert_count == 0) {
                                                echo "<tr><td colspan='8' style='text-align:center;'>No records found for the selected date range.</td></tr>";
                                            }
                                            ?>
                                        </tbody>
                                        <tfoot>
                                            <tr style="font-weight: bold; background-color: #f9f9f9;">
                                                <td colspan="4" style="text-align: right;">Total:</td>
                                                <td style="text-align: right"><?= number_format($total_amount, 2) ?></td>
                                                <td style="text-align: right"><?= number_format($total_used, 2) ?></td>
                                                <td style="text-align: right"><?= number_format($total_balance, 2) ?></td>
                                                <td></td>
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
            // Set the Certificate Count in the UI
            var rowCount = $('#myTable tbody tr').length;
            if (rowCount == 1 && $('#myTable tbody tr td').attr('colspan') == 8) {
                rowCount = 0;
            }
            $('#certCount').text(rowCount);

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
                    $("#START_DATE").datepicker("option", "maxDate", dateText);
                }
            });
        });
    </script>
</body>

</html>
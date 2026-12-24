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
$to_date = date('Y-m-d', strtotime($_GET['end_date'] ?? date('Y-m-d')));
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
                                    <th style="text-align: center; font-weight: bold" colspan="8">
                                        (<?= date('m/d/Y', strtotime($from_date)) ?> - <?= date('m/d/Y', strtotime($to_date)) ?>)
                                    </th>
                                </tr>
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
    <?php require_once('../includes/footer.php'); ?>
</body>

</html>
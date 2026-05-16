<?php
require_once("../../../server/config/config.php");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="Description" content="Enter your description here" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.1.0/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <title>Point of Sale Hold List</title>
    <style>
        #formRow {
            border: none !important;
        }
    </style>
</head>

<body>

    <div class="container">
        <div class="row">
            <div class="col-md-12">
                <div class="table-responsive">
                    <table class="table table-bordered" id="invoice_table">
                        <thead>
                            <tr>
                                <th scope="col">S.No</th>
                                <th scope="col">ClientName</th>
                                <th scope="col">Invoice Disc.</th>
                                <th scope="col">Net Item Disc.</th>
                                <th scope="col">Product Amount</th>
                                <th scope="col">Net Amount</th>
                                <th scope="col">Invoice Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr id="formRow">
                                <th scope="row"></th>
                                <td><input type="text" class="clientName" placeholder="ClientName" name="clientName" id=""></td>
                                <td><input type="number" class="invoice_dics" placeholder="Invoice Dics" name="invoice_dics" id=""></td>
                                <td><input type="number" class="net_invoice_dics" placeholder="Net Invoice Dics" name="net_invoice_dics" id=""></td>
                                <td><input type="number" class="pro_amount" placeholder="Product amount" name="pro_amount" id=""></td>
                                <td><input type="number" readonly class="net_amount" placeholder="Net Amount" name="net_amount" id=""></td>
                                <td><input type="date" class="invoice_date" name="invoice_date" id=""></td>
                            </tr>

                            <?php
                            $serial = 1;
                            $stmt = $pdo->query("SELECT * from invoice_hold");
                            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($invoices as $index => $invoice) {
                                echo "<tr class='resavable'>
        <th scope='row'></th>
        <td><input type='text' class='client_name' readonly value='" . htmlspecialchars($invoice['client_name']) . "'></td>
        <td><input type='text' class='invoice_disc' readonly value='" . htmlspecialchars($invoice['invoice_disc']) . "'></td>
        <td><input type='text' class='net_item_disc' readonly value='" . htmlspecialchars($invoice['net_item_disc']) . "'></td>
        <td><input type='number' class='pro_amount' readonly value='" . htmlspecialchars($invoice['pro_amount']) . "'></td>
        <td><input type='number' class='net_amount' readonly value='" . htmlspecialchars($invoice['net_amount']) . "'></td>
        <td><input type='date' class='invoice_date' readonly value='" . htmlspecialchars($invoice['invoice_date']) . "'></td>
    </tr>";
                            }

                            ?>
                            <?php
                            $serial = 1;
                            $stmt = $pdo->query("SELECT * FROM invoice ORDER BY id DESC");
                            $invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($invoices as $index => $invoice) {
                            ?>
                                <tr>
                                    <th scope='row'><?php echo $serial++; ?></th>
                                    <td><?php echo htmlspecialchars($invoice['client_name']); ?></td>
                                    <td><?php echo htmlspecialchars($invoice['invoice_disc']); ?></td>
                                    <td><?php echo htmlspecialchars($invoice['net_item_disc']); ?></td>
                                    <td><?php echo htmlspecialchars($invoice['pro_amount']); ?></td>
                                    <td><?php echo htmlspecialchars($invoice['net_amount']); ?></td>
                                    <td><?php echo htmlspecialchars($invoice['invoice_date']); ?></td>
                                <?php } ?>
                        </tbody>
                    </table>
                    <div class="text-end mt-2">
                        <button type="submit" id="save_all_invoice" class="btn btn-primary">Submit</button>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <script>
        const inputs = document.querySelectorAll('#formRow input');

        inputs.forEach(input => {
            input.addEventListener('change', () => {
                const clientName = document.querySelector('.clientName')?.value.trim();
                const invoice_dics = document.querySelector('.invoice_dics')?.value.trim();
                const net_invoice_dics = document.querySelector('.net_invoice_dics')?.value.trim();
                // const net_amount = document.querySelector('.net_amount')?.value.trim();
                const pro_amount = document.querySelector('.pro_amount')?.value.trim();
                const invoice_date = document.querySelector('.invoice_date')?.value;

                if (clientName && invoice_dics && net_invoice_dics && pro_amount && invoice_date) {

                    fetch('../../../client/pages/invoice_hold/save_invoice.php', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json'
                            },
                            body: JSON.stringify({
                                clientName,
                                invoice_dics,
                                net_invoice_dics,
                                pro_amount,
                                invoice_date
                            })
                        })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                inputs.forEach(i => i.value = '');
                                location.reload();
                            }
                        })
                        .catch(err => {
                            alert("An error occurred while saving.");
                        });
                }
            });
        });

        document.getElementById('save_all_invoice').addEventListener('click', function() {
            fetch('../../../client/pages/invoice_hold/save_all_invoice.php', {
                    method: 'POST'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert("Data saved Successfully!");
                        location.reload();
                    } else {
                        alert("Failed: " + data.message);
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert("Error occurred during final submit.");
                });
        });
    </script>

    </script>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/2.9.2/umd/popper.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/twitter-bootstrap/5.1.0/js/bootstrap.min.js"></script>
</body>

</html>
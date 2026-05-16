<?php
require_once('../../../../server/config/config.php');

// Set default date to current date
$current_date = date('Y-m-d');

// Fetch form data
$sales_officer = isset($_POST['sales_officer']) ? $_POST['sales_officer'] : '';
$from_date = isset($_POST['from_date']) ? $_POST['from_date'] : $current_date;
$to_date = isset($_POST['to_date']) ? $_POST['to_date'] : $current_date;

// Query to fetch sales officer names from the `employees` table
$sales_officers_query = "SELECT DISTINCT id, first_name FROM employees"; // Assuming `id` is the unique identifier and `first_name` contains the sales officer's name
$sales_officers_result = $pdo->query($sales_officers_query);

// Fetch the selected sales officer's name
$sales_officer_name = '';
if ($sales_officer) {
    $sales_officer_name_query = "SELECT first_name FROM employees WHERE id = ?";
    $stmt = $pdo->prepare($sales_officer_name_query);
    $stmt->execute([$sales_officer]);
    $sales_officer_name = $stmt->fetchColumn();
}

// Query to fetch data from sale_invoice and invoice_items for DSR
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Fetch DSR data
    $dsr_query = "
        SELECT 
            ii.description, 
            ii.product_name,  
            ii.packing, 
            ii.ctn, 
            ii.doz, 
            ii.pcs, 
            ii.fu,
            si.net_amount
        FROM 
            sale_invoice si
        INNER JOIN 
            invoice_items ii 
        ON 
            si.id = ii.invoice_id
        WHERE 
            si.sale_man_id = ? 
            AND si.date BETWEEN ? AND ?
        ORDER BY 
            ii.description
    ";

    // Prepare and execute the DSR query
    $dsr_stmt = $pdo->prepare($dsr_query);
    $dsr_stmt->execute([$sales_officer, $from_date, $to_date]);
    $dsr_result = $dsr_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch DSR data and group by description and product_name
    $items = [];
    foreach ($dsr_result as $row) {
        $description = $row['description'] . ' | ' . $row['product_name'];
        
        // Calculate the proportion of this item's amount relative to the total invoice
        $total_units = ($row['packing'] + $row['ctn'] + $row['doz'] + $row['pcs'] + $row['fu']);
        
        if (!isset($items[$description])) {
            $items[$description] = [
                'packing' => 0,
                'ctn' => 0,
                'doz' => 0,
                'pcs' => 0,
                'fu' => 0,
                'amount' => 0,
            ];
        }
        $items[$description]['packing'] += $row['packing'];
        $items[$description]['ctn'] += $row['ctn'];
        $items[$description]['doz'] += $row['doz'];
        $items[$description]['pcs'] += $row['pcs'];
        $items[$description]['fu'] += $row['fu'];
        $items[$description]['amount'] += $row['net_amount'];
    }

    // Fetch Bill Details data
    $bill_query = "
        SELECT 
            si.id AS invoice_id, 
            si.bill_no AS invoice_no, 
            si.customer_id AS customer_code, 
            si.business_name AS customer_name, 
            si.address, 
            si.net_amount AS bill_amount, 
            COALESCE(SUM(sri.net_amount), 0) AS return_amount
        FROM 
            sale_invoice si
        LEFT JOIN 
            salereturn_invoice sri 
        ON 
            si.bill_no = sri.selected_bill_no
            AND sri.sale_man_id = ? -- Filter salereturn_invoice by sale_man_id
        WHERE 
            si.sale_man_id = ? 
            AND si.date BETWEEN ? AND ?
        GROUP BY 
            si.id
    ";

    // Prepare and execute the Bill Details query
    $bill_stmt = $pdo->prepare($bill_query);
    $bill_stmt->execute([$sales_officer, $sales_officer, $from_date, $to_date]);
    $bill_result = $bill_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Fetch Bill Details data
    $bill_details = [];
    foreach ($bill_result as $row) {
        $bill_details[] = [
            'invoice_no' => $row['invoice_no'],
            'customer_code' => $row['customer_code'],
            'customer_name' => $row['customer_name'],
            'address' => $row['address'],
            'bill_amount' => $row['bill_amount'],
            'return_amount' => $row['return_amount'],
            'net_amount' => $row['bill_amount'] - $row['return_amount'],
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DSR Report</title>
    <script src="https://kit.fontawesome.com/343741ebda.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <header>
        <p></p>
        <h1>DSR Report</h1>
        <button type="button">
            <a href="../../dashboard/dashboard.php"><i class="fa-solid fa-arrow-left"></i>Back to Dashboard</a>
        </button>
    </header>

    <main>
        <form method="POST" action="">
            <div>
                <div>
                    <label for="Sales Officer">Sales Officer</label><br>
                    <div>
                        <select name="sales_officer" id="Sales Officer">
                            <option value="Select an option" disabled selected>Select an Option</option>
                            <?php
                            // Fetch Sales Officers from the `employees` table
                            foreach ($sales_officers_result as $row) {
                                echo "<option value='{$row['id']}'>{$row['first_name']}</option>";
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>

            <div>
                <div>
                    <label for="From Date">From Date:</label>
                    <input type="date" name="from_date" placeholder="From Date" value="<?php echo $from_date; ?>">
                </div>
                
                <div>
                    <label for="To Date">To Date:</label>
                    <input type="date" name="to_date" placeholder="To Date" value="<?php echo $to_date; ?>">
                </div>
            </div>

            <div>
                <button type="submit" name="generate_dsr">Generate Item DSR</button>
                <button type="submit" name="generate_bill_dsr">Generate Bill DSR</button>
            </div>
        </form>
    </main>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_dsr']) && !empty($items)): ?>
    <!-- DSR Sheet Table -->
    <div class="printSection">
        <h1>DSR ITEM REPORT</h1>

        <table>
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Description</th>
                    <th>Amount</th>
                    <th>Packing</th>
                    <th>CTN</th>
                    <th>DOZ</th>
                    <th>PCS</th>
                    <th>FU</th>
                </tr>
            </thead>

            <tbody>
                <?php $sno = 1; ?>
                <?php foreach ($items as $description => $data): ?>
                <tr>
                    <td><?php echo $sno++; ?></td>
                    <td><?php echo $description; ?></td>
                    <td><?php echo number_format($data['amount'], 2); ?></td>
                    <td><?php echo $data['packing']; ?></td>
                    <td><?php echo $data['ctn']; ?></td>
                    <td><?php echo $data['doz']; ?></td>
                    <td><?php echo $data['pcs']; ?></td>
                    <td><?php echo $data['fu']; ?></td>
                </tr>
                <?php endforeach; ?>

                <!-- Total Row -->
                <tr>
                    <td colspan="2">Total</td>
                    <td><?php echo number_format(array_sum(array_column($items, 'amount')), 2); ?></td>
                    <td><?php echo array_sum(array_column($items, 'packing')); ?></td>
                    <td><?php echo array_sum(array_column($items, 'ctn')); ?></td>
                    <td><?php echo array_sum(array_column($items, 'doz')); ?></td>
                    <td><?php echo array_sum(array_column($items, 'pcs')); ?></td>
                    <td><?php echo array_sum(array_column($items, 'fu')); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <?php if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_bill_dsr']) && !empty($bill_details)): ?>
    <!-- Bill Details Table -->
    <div class="printSection">

        <table>
            <thead>
                <tr>
                    <th>S.No</th>
                    <th>Invoice No</th>
                    <th>Customer Code</th>
                    <th>Customer Name</th>
                    <th>Address</th>
                    <th>Bill Amount</th>
                    <th>Return Amount</th>
                    <th>Net Amount</th>
                </tr>
            </thead>

            <tbody>
                <?php $sno = 1; ?>
                <?php foreach ($bill_details as $bill): ?>
                <tr>
                    <td><?php echo $sno++; ?></td>
                    <td><?php echo $bill['invoice_no']; ?></td>
                    <td><?php echo $bill['customer_code']; ?></td>
                    <td><?php echo $bill['customer_name']; ?></td>
                    <td><?php echo $bill['address']; ?></td>
                    <td><?php echo $bill['bill_amount']; ?></td>
                    <td><?php echo $bill['return_amount']; ?></td>
                    <td><?php echo $bill['net_amount']; ?></td>
                </tr>
                <?php endforeach; ?>
                
                <!-- Total Row -->
                <tr>
                    <td colspan="5">Total</td>
                    <td><?php echo number_format(array_sum(array_column($bill_details, 'bill_amount')), 2); ?></td>
                    <td><?php echo number_format(array_sum(array_column($bill_details, 'return_amount')), 2); ?></td>
                    <td><?php echo number_format(array_sum(array_column($bill_details, 'net_amount')), 2); ?></td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <div>
        <button onclick="printPage()">
            <i class="fas fa-print"></i> Print Page
        </button>
    </div>

    <script>
        function printPage() {
            // Add CSS to hide URL and date/time from the print headers and footers
            const style = document.createElement('style');
            style.innerHTML = `
                @page {
                    size: auto;
                    margin: 0mm;
                }
                @media print {
                    body { margin: 1cm; }
                }
            `;
            document.head.appendChild(style);
            
            window.print();
            
            // Remove the style after printing
            setTimeout(() => {
                document.head.removeChild(style);
            }, 1000);
        }
    </script>
</body>
</html>
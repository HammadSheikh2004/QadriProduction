<?php
require_once('../../../../server/config/config.php');

// Check if this is a preview from index.php
if (isset($_POST['preview_data'])) {
    $previewData = json_decode(urldecode($_POST['preview_data']), true);
    $invoice = $previewData['invoice'];
    $items = $previewData['items'];
    $isPreview = true;
    $billNo = $invoice['bill_no'] ?? ''; // Add this line to define $billNo in preview mode
} else {
    // Existing code for fetching saved invoice
    if (!isset($_GET['bill_no'])) {
        die("Bill number is required");
    }

    $billNo = $_GET['bill_no'];

    // Fetch invoice details
    $query = "SELECT si.*, cd.business_name, cd.address, cd.primary_cell_no as cell_no,
                     t.transport_name, w.name as warehouse_name, e.first_name as sale_man_name
              FROM sale_invoice si
              LEFT JOIN customers_details cd ON si.customer_id = cd.customer_id
              LEFT JOIN transport t ON si.transport_id = t.id
              LEFT JOIN warehouse w ON si.warehouse_id = w.id
              LEFT JOIN employees e ON si.sale_man_id = e.id
              WHERE si.bill_no = ?";

    $stmt = $pdo->prepare($query);
    $stmt->execute([$billNo]);
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$invoice) {
        die("Invoice not found");
    }

    // Fetch invoice items
    $itemsQuery = "SELECT ii.*, p.name as product_name, p.id as product_code
                   FROM invoice_items ii
                   LEFT JOIN products p ON ii.product_id = p.id
                   WHERE ii.invoice_id = ?";

    $stmt = $pdo->prepare($itemsQuery);
    $stmt->execute([$invoice['id']]);
    $items = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $isPreview = false;
}

// Replace the old company settings query with this enhanced version
$companyQuery = "SELECT company_name, company_logo, address_line1, address_line2, city, state, postal_code, phone_1, email 
                FROM company_settings 
                LIMIT 1";
$companySettings = $pdo->query($companyQuery)->fetch(PDO::FETCH_ASSOC);

// Update the logo path construction to use the uploads directory
$logoPath = "../../../../uploads/company_logo/GR group of industries copy (1)-1.png";

// Format data for printing
$printData = [
    'formData' => array_merge($invoice, [
        'transport_id' => $invoice['transport_name'],
        'warehouse_id' => $invoice['warehouse_name']
    ]),
    'rows' => $items,
    'showWholeSaleColumn' => false
];

// Add this function after the initial PHP code block and before the HTML
function numberToWords($number)
{
    $ones = array(
        0 => "Zero",
        1 => "One",
        2 => "Two",
        3 => "Three",
        4 => "Four",
        5 => "Five",
        6 => "Six",
        7 => "Seven",
        8 => "Eight",
        9 => "Nine",
        10 => "Ten",
        11 => "Eleven",
        12 => "Twelve",
        13 => "Thirteen",
        14 => "Fourteen",
        15 => "Fifteen",
        16 => "Sixteen",
        17 => "Seventeen",
        18 => "Eighteen",
        19 => "Nineteen"
    );
    $tens = array(
        2 => "Twenty",
        3 => "Thirty",
        4 => "Forty",
        5 => "Fifty",
        6 => "Sixty",
        7 => "Seventy",
        8 => "Eighty",
        9 => "Ninety"
    );

    if ($number == 0)
        return "Zero";

    // Remove decimal part and commas
    $number = floor(floatval(str_replace(',', '', $number)));

    if ($number < 20) {
        return $ones[$number];
    }

    $words = "";

    // Crores
    if ($number >= 10000000) {
        $crores = floor($number / 10000000);
        if ($crores > 0) {
            $words .= numberToWords($crores) . " Crore ";
        }
        $number = $number % 10000000;
    }

    // Lakhs
    if ($number >= 100000) {
        $lakhs = floor($number / 100000);
        if ($lakhs > 0) {
            $words .= numberToWords($lakhs) . " Lakh ";
        }
        $number = $number % 100000;
    }

    // Thousands
    if ($number >= 1000) {
        $thousands = floor($number / 1000);
        if ($thousands > 0) {
            $words .= numberToWords($thousands) . " Thousand ";
        }
        $number = $number % 1000;
    }

    // Hundreds
    if ($number >= 100) {
        $hundreds = floor($number / 100);
        if ($hundreds > 0) {
            $words .= $ones[$hundreds] . " Hundred ";
        }
        $number = $number % 100;
    }

    // Tens and Ones
    if ($number > 0) {
        if ($number < 20) {
            $words .= $ones[$number];
        } else {
            $words .= $tens[floor($number / 10)];
            if ($number % 10 > 0) {
                $words .= " " . $ones[$number % 10];
            }
        }
    }

    return trim($words);
}
?>
<!DOCTYPE html>
<html>

<head>
    <title>Print Invoice #<?php echo htmlspecialchars($billNo); ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 10px;
            font-size: 12px;
        }

        .invoice-container {
            max-width: 100%;
            margin: 0 auto;
            padding: 15px;
            background-color: #fff;
        }

        .invoice-header {
            text-align: center;
            margin-bottom: 15px;
        }

        .invoice-header img {
            max-width: 100px;
            height: auto;
            margin-bottom: 5px;
            display: none;
            /* Hide by default */
        }

        .invoice-header img.loaded {
            display: block;
            /* Show only when loaded */
            margin: 0 auto 5px;
        }

        .invoice-header h1 {
            font-size: 20px;
            margin: 5px 0;
        }

        .invoice-title {
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
            text-align: center;
        }

        .invoice-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            gap: 20px;
        }

        .invoice-details div {
            flex: 1;
        }

        .invoice-details p {
            margin: 2px 0;
            font-size: 11px;
            line-height: 1.3;
        }

        .invoice-details strong {
            display: inline-block;
            min-width: 80px;
        }

        /* Updated table styles */
        .invoice-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
            border: 1px solid #add8e6;
            font-size: 12px;
            /* Smaller base font size */
        }

        .invoice-table th,
        .invoice-table td {
            border: 1px solid #ddd;
            padding: 4px 6px;
            /* Reduced padding */
            text-align: center;
            /* Center align all cells */
            white-space: nowrap;
            /* Prevent text wrapping */
        }

        .invoice-table th {
            background-color: #f5f5f5;
            font-weight: bold;
            font-size: 11px;
            /* Even smaller header font */
            text-transform: uppercase;
        }

        /* Column width adjustments */
        .invoice-table th:nth-child(1),
        .invoice-table td:nth-child(1) {
            width: 40px;
        }

        /* S.No */
        .invoice-table th:nth-child(2),
        .invoice-table td:nth-child(2) {
            width: 60px;
        }

        /* Code */
        .invoice-table th:nth-child(3),
        .invoice-table td:nth-child(3) {
            width: 120px;
        }

        /* Item Name */
        .invoice-table th:nth-child(4),
        .invoice-table td:nth-child(4) {
            width: 40px;
        }

        /* Unit */
        .invoice-table th:nth-child(5),
        .invoice-table td:nth-child(5) {
            width: 40px;
        }

        /* Pack */
        .invoice-table th:nth-child(6),
        .invoice-table td:nth-child(6) {
            width: 35px;
        }

        /* Ctn */
        .invoice-table th:nth-child(7),
        .invoice-table td:nth-child(7) {
            width: 35px;
        }

        /* Doz */
        .invoice-table th:nth-child(8),
        .invoice-table td:nth-child(8) {
            width: 35px;
        }

        /* Pcs */
        .invoice-table th:nth-child(9),
        .invoice-table td:nth-child(9) {
            width: 50px;
        }

        /* T.P */
        .invoice-table th:nth-child(10),
        .invoice-table td:nth-child(10) {
            width: 60px;
        }

        /* Amount */
        .invoice-table th:nth-child(11),
        .invoice-table td:nth-child(11) {
            width: 40px;
        }

        /* Disc % */
        .invoice-table th:nth-child(12),
        .invoice-table td:nth-child(12) {
            width: 60px;
        }

        /* Net Value */

        /* Print-specific styles */
        @media print {
            .invoice-table {
                font-size: 10px;
            }

            /* Even smaller font for print */
            .invoice-table th {
                font-size: 9px;
            }

            .invoice-table th,
            .invoice-table td {
                padding: 3px 4px;
            }
        }

        .invoice-total {
            text-align: right;
            margin-top: 10px;
            font-size: 11px;
        }

        .invoice-total p {
            margin: 2px 0;
        }

        .invoice-total strong {
            display: inline-block;
            min-width: 100px;
        }

        .signature-lines {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            padding: 0 50px;
        }

        .signature-lines div {
            width: 150px;
            border-top: 1px solid #000;
            text-align: center;
            padding-top: 5px;
            font-size: 11px;
        }

        @media print {
            @page {
                margin: 10mm;
                size: A4 portrait;
            }

            body {
                padding: 0;
            }

            .invoice-container {
                margin: 0;
                padding: 10px;
            }

            .invoice-details p {
                font-size: 10px;
            }

            .invoice-total {
                font-size: 10px;
            }

            .signature-lines div {
                font-size: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="invoice-container">
        <div class="invoice-header">
            <img src="<?php echo $logoPath; ?>" 
                 alt="Company Logo" 
                 style="max-width: 200px; height: auto;" 
                 onload="this.classList.add('loaded')" 
                 onerror="console.log('Failed to load logo:', '<?php echo $logoPath; ?>')">
            <div class="invoice-title">Sales Invoice</div>
            <h1><?php echo htmlspecialchars($companySettings['company_name']); ?></h1>
            <p style="margin: 5px 0; font-size: 11px;">
                <?php 
                $address = array_filter([
                    $companySettings['address_line1'],
                    $companySettings['address_line2'],
                    $companySettings['city'],
                    $companySettings['state'],
                    $companySettings['postal_code']
                ]);
                echo htmlspecialchars(implode(', ', $address)); 
                ?>
                <br>
                <?php if (!empty($companySettings['email'])): ?>
                    Email: <?php echo htmlspecialchars($companySettings['email']); ?> | 
                <?php endif; ?>
                Phone: <?php echo htmlspecialchars($companySettings['phone_1']); ?>
            </p>
        </div>

        <div class="invoice-details">
            <div>
                <p><strong>Bill No:</strong> <?php echo htmlspecialchars($invoice['bill_no']); ?></p>
                <p><strong>Date:</strong> <?php echo date('d-m-Y', strtotime($invoice['date'])); ?></p>
                <p><strong>Customer:</strong> <?php echo htmlspecialchars($invoice['business_name']); ?></p>
                <p><strong>Address:</strong> <?php echo htmlspecialchars($invoice['address']); ?></p>
                <p><strong>Cell No:</strong> <?php echo htmlspecialchars($invoice['cell_no']); ?></p>
            </div>
            <div>
                <p><strong>Transport:</strong> <?php echo htmlspecialchars($invoice['transport_name']); ?></p>
                <p><strong>DC No:</strong> <?php echo htmlspecialchars($invoice['dc_no']); ?></p>
                <p><strong>Warehouse:</strong> <?php echo htmlspecialchars($invoice['warehouse_name']); ?></p>
                <p><strong>Sale Man:</strong> <?php echo htmlspecialchars($invoice['sale_man_name']); ?></p>
            </div>
        </div>

        <table class="invoice-table">
            <thead>
                <tr>
                    <th>S/No</th>
                    <th>Code</th>
                    <th>Item Name</th>
                    <th>Unit</th>
                    <th>Pack</th>
                    <th>Ctn</th>
                    <th>Doz</th>
                    <th>Pcs</th>
                    <th>T.P</th>
                    <th>Amount</th>
                    <th>Disc %</th>
                    <th>Net Value</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($items as $index => $item): ?>
                    <tr>
                        <td><?php echo $index + 1; ?></td>
                        <td><?php echo htmlspecialchars($item['product_code'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['product_name'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['unit'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['packing'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['ctn'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['doz'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['pcs'] ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($item['tp'] ?? ''); ?></td>
                        <td><?php echo number_format(floatval($item['amount'] ?? 0), 2); ?></td>
                        <td><?php echo htmlspecialchars($item['disc_percentage'] ?? ''); ?></td>
                        <td><?php echo number_format(floatval($item['net_value'] ?? 0), 2); ?></td>
                    </tr>   
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="invoice-total">
            <p><strong>Total Bill:</strong> Rs. <?php echo number_format(floatval($invoice['total_bill'] ?? 0), 2); ?>
            </p>
            <p><strong>Discount:</strong> Rs.
                <?php echo number_format(floatval($invoice['discount_amount'] ?? 0), 2); ?></p>
            <p><strong>Net Amount:</strong> Rs. <?php echo number_format(floatval($invoice['net_amount'] ?? 0), 2); ?>
            </p>
            <p><strong>Amount in Words:</strong> Rupees
                <?php
                $netAmount = isset($invoice['net_amount']) ? $invoice['net_amount'] : 0;
                echo numberToWords($netAmount);
                ?> Only
            </p>
        </div>

        <div class="signature-lines">
            <div>Authorized Signature</div>
            <div>Customer Signature</div>
        </div>
    </div>

    <script>
        // Print immediately when page loads
        document.addEventListener('DOMContentLoaded', function () {
            // Short delay to ensure everything is rendered
            setTimeout(function () {
                window.print();
                // Close window after printing in preview mode
                if (<?php echo json_encode($isPreview); ?>) {
                    window.onafterprint = function () {
                        window.close();
                    };
                }
            }, 500);
        });
    </script>
</body>

</html>
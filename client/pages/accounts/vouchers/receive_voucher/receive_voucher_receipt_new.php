<?php
session_start();
require_once '../../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../../server/auth/login.php');
    exit;
}

// Check if voucher ID is provided
if (!isset($_GET['id'])) {
    die("Voucher ID not provided");
}

$voucher_id = intval($_GET['id']);

try {
    // Fetch voucher details with related information
    $query = "
        SELECT 
            rv.*,
            cd.business_name,
            cd.address,
            cd.primary_cell_no as customer_phone,  /* Changed from contact_no to primary_cell_no */
            a.name as payment_mode_name,
            bi.bank_name,
            bi.branch_name,             /* Changed from branch to branch_name */
            bi.account_number,
            cs.company_name,
            CONCAT_WS(' ', 
                NULLIF(cs.address_line1, ''),
                NULLIF(cs.address_line2, ''),
                NULLIF(cs.city, ''),
                NULLIF(cs.state, ''),
                NULLIF(cs.postal_code, ''),
                NULLIF(cs.country, '')
            ) as company_address,
            cs.phone_1 as company_phone,
            cs.email as company_email,
            e.first_name as sales_man_name
        FROM receive_voucher rv
        LEFT JOIN customers_details cd ON rv.customer_id = cd.customer_id
        LEFT JOIN accounts a ON rv.mode_of_payment = a.id
        LEFT JOIN bank_info bi ON rv.bank_account_id = bi.id
        LEFT JOIN company_settings cs ON 1=1
        LEFT JOIN employees e ON rv.sales_man_id = e.id
        WHERE rv.id = ?
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$voucher_id]);
    $voucher = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$voucher) {
        die("Voucher not found");
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

// Function to convert mode of payment number to text
function getPaymentModeName($mode) {
    switch ($mode) {
        case '1':
            return 'Cash';
        case '2':
            return 'Cheque';
        case '3':
            return 'Online Transfer';
        default:
            return $mode;
    }
}

// Convert amount to words
function numberToWords($number) {
    $ones = array(
        0 => "", 1 => "One", 2 => "Two", 3 => "Three", 4 => "Four",
        5 => "Five", 6 => "Six", 7 => "Seven", 8 => "Eight", 9 => "Nine",
        10 => "Ten", 11 => "Eleven", 12 => "Twelve", 13 => "Thirteen",
        14 => "Fourteen", 15 => "Fifteen", 16 => "Sixteen", 17 => "Seventeen",
        18 => "Eighteen", 19 => "Nineteen"
    );
    $tens = array(
        2 => "Twenty", 3 => "Thirty", 4 => "Forty", 5 => "Fifty",
        6 => "Sixty", 7 => "Seventy", 8 => "Eighty", 9 => "Ninety"
    );
    $hundreds = array(
        "Hundred", "Thousand", "Million", "Billion", "Trillion",
        "Quadrillion", "Quintillion"
    );

    if ($number == 0) {
        return "Zero";
    }

    $number = number_format($number, 2, ".", ",");
    $num_arr = explode(".", $number);
    $wholenum = $num_arr[0];
    $decnum = isset($num_arr[1]) ? intval($num_arr[1]) : 0;
    $whole_arr = array_reverse(explode(",", $wholenum));
    krsort($whole_arr);
    $rettxt = "";

    foreach ($whole_arr as $key => $i) {
        $i = intval($i);
        if ($i < 20) {
            $rettxt .= isset($ones[$i]) ? $ones[$i] : '';
        } elseif ($i < 100) {
            $tens_digit = intval(substr($i, 0, 1));
            $ones_digit = intval(substr($i, 1, 1));
            $rettxt .= isset($tens[$tens_digit]) ? $tens[$tens_digit] : '';
            if ($ones_digit > 0) {
                $rettxt .= " " . (isset($ones[$ones_digit]) ? $ones[$ones_digit] : '');
            }
        } else {
            $hundreds_digit = intval(substr($i, 0, 1));
            $tens_digit = intval(substr($i, 1, 1));
            $ones_digit = intval(substr($i, 2, 1));
            
            $rettxt .= (isset($ones[$hundreds_digit]) ? $ones[$hundreds_digit] : '') . " Hundred";
            
            if ($tens_digit > 1) {
                $rettxt .= " " . (isset($tens[$tens_digit]) ? $tens[$tens_digit] : '');
                if ($ones_digit > 0) {
                    $rettxt .= " " . (isset($ones[$ones_digit]) ? $ones[$ones_digit] : '');
                }
            } else if ($tens_digit == 1) {
                $teen_num = ($tens_digit * 10) + $ones_digit;
                $rettxt .= " " . (isset($ones[$teen_num]) ? $ones[$teen_num] : '');
            } else if ($ones_digit > 0) {
                $rettxt .= " " . (isset($ones[$ones_digit]) ? $ones[$ones_digit] : '');
            }
        }
        
        if ($key > 0 && $i > 0) {
            $rettxt .= " " . (isset($hundreds[$key]) ? $hundreds[$key] : '') . " ";
        }
    }

    if ($decnum > 0) {
        $rettxt .= " and ";
        if ($decnum < 20) {
            $rettxt .= isset($ones[$decnum]) ? $ones[$decnum] : '';
        } else {
            $tens_digit = intval(substr($decnum, 0, 1));
            $ones_digit = intval(substr($decnum, 1, 1));
            $rettxt .= isset($tens[$tens_digit]) ? $tens[$tens_digit] : '';
            if ($ones_digit > 0) {
                $rettxt .= " " . (isset($ones[$ones_digit]) ? $ones[$ones_digit] : '');
            }
        }
        $rettxt .= " Cents";
    }

    return trim($rettxt);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Voucher</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
        }

        .main-container {
            max-width: 800px;
            margin: 0 auto;
        }

        .receipt {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            position: relative;
            overflow: hidden;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(0, 0, 0, 0.06);
            white-space: nowrap;
            pointer-events: none;
            z-index: 1;
            font-weight: bold;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                margin: 0;
                padding: 0;
            }
            .main-container {
                margin: 0 !important;
                padding: 0 !important;
            }
            .receipt {
                padding: 25px !important;
                margin: 0 !important;
                box-shadow: none !important;
                border-radius: 0 !important;
            }
            .button-container {
                display: none !important;
            }
            @page {
                margin: 0;
                size: auto;
            }
        }
        
        .receipt-header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #dee2e6;
        }
        .receipt-header h1 {
            color: #0066ff;
            font-size: 32px;
            margin-bottom: 20px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        @media print {
            .receipt-header h1 {
                color: #0066ff !important; /* Ensure color prints in blue */
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
        .receipt-header p {
            color: #6c757d;
            margin: 5px 0;
        }
        .receipt-body {
            margin-bottom: 30px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .info-label {
            font-weight: 600;
            color: #495057;
            min-width: 150px;
        }
        .info-value {
            color: #212529;
            flex-grow: 1;
            text-align: right;
        }
        .amount-in-words {
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 8px;
            font-style: italic;
            color: #495057;
        }
        .receipt-footer {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
            padding-top: 30px;
        }
        .signature-line {
            border-top: 1px solid #dee2e6;
            width: 200px;
            text-align: center;
            padding-top: 10px;
            color: #6c757d;
        }
        
        .button-container {
            text-align: center;
            margin-top: 30px;
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .action-button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            color: white;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            text-decoration: none;
            min-width: 120px;
            justify-content: center;
        }

        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            color: white !important;
            text-decoration: none;
        }

        .action-button.back {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .action-button.print {
            background: linear-gradient(135deg, #2980b9, #3498db);
        }

        .action-button.download {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }

        .action-button.export {
            background: linear-gradient(135deg, #8e44ad, #9b59b6);
        }

        .action-button i {
            font-size: 16px;
        }

        .action-button:active {
            transform: translateY(1px);
        }
    </style>
</head>
<body>
    <div class="main-container">
        <div class="receipt" id="receipt">
            <div class="watermark">PAYMENT RECEIVED</div>
            <div class="receipt-header">
                <h1>RECEIVE VOUCHER</h1>
                <p><?= htmlspecialchars($voucher['company_name']) ?></p>
                <p><?= htmlspecialchars($voucher['company_address']) ?></p>
                <p>
                    Phone: <?= htmlspecialchars($voucher['company_phone']) ?>
                </p>
                <?php if (isset($voucher['company_email'])): ?>
                <p>Email: <?= htmlspecialchars($voucher['company_email']) ?></p>
                <?php endif; ?>
            </div>
            
            <div class="receipt-body">
                <div class="info-row">
                    <span class="info-label">Voucher No:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['id']) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Date:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['date']) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Customer Name:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['business_name']) ?></span>
                </div>

                <div class="info-row">
                    <span class="info-label">Customer Address:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['address']) ?></span>
                </div>

                <?php if (!empty($voucher['customer_phone'])): ?>
                <div class="info-row">
                    <span class="info-label">Customer Phone:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['customer_phone']) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($voucher['sales_man_name'])): ?>
                <div class="info-row">
                    <span class="info-label">Sales Officer:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['sales_man_name']) ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($voucher['bill_no'])): ?>
                <div class="info-row">
                    <span class="info-label">Bill No:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['bill_no']) ?></span>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Mode of Payment:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['payment_mode_name']) ?></span>
                </div>

                <?php if (!empty($voucher['bank_name'])): ?>
                <div class="info-row">
                    <span class="info-label">Bank Details:</span>
                    <span class="info-value">
                        <?= htmlspecialchars($voucher['bank_name']) ?> - 
                        <?= htmlspecialchars($voucher['branch_name']) ?> -  <!-- Changed from branch to branch_name -->
                        <?= htmlspecialchars($voucher['account_number']) ?>
                    </span>
                </div>
                <?php endif; ?>
                
                <div class="info-row">
                    <span class="info-label">Amount:</span>
                    <span class="info-value">Rs. <?= number_format($voucher['debit_amount'], 2) ?></span>
                </div>
                
                <?php if (!empty($voucher['slip_check_no'])): ?>
                <div class="info-row">
                    <span class="info-label">Slip/Check No:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['slip_check_no']) ?></span>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($voucher['description'])): ?>
                <div class="info-row">
                    <span class="info-label">Description:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['description']) ?></span>
                </div>
                <?php endif; ?>
                
                <div class="amount-in-words">
                    Amount in words: <?= numberToWords($voucher['debit_amount']) ?> Only
                </div>
            </div>
            
            <div class="receipt-footer">
                <div class="signature-line">Prepared By</div>
                <div class="signature-line">Checked By</div>
                <div class="signature-line">Approved By</div>
            </div>
        </div>
    </div>
    
    <div class="button-container no-print">
        <a href="receive_voucher.php" class="action-button back">
            <i class="fas fa-arrow-left"></i> Back to Receive Voucher
        </a>
        <button class="action-button print" onclick="printReceipt()">
            <i class="fas fa-print"></i> Print
        </button>
        <button class="action-button download" onclick="generatePDF()">
            <i class="fas fa-download"></i> Download PDF
        </button>
        <button class="action-button export" onclick="generateXML()">
            <i class="fas fa-file-export"></i> Export XML
        </button>
    </div>

    <script>
        // Initialize jsPDF
        window.jsPDF = window.jspdf.jsPDF;

        function printReceipt() {
            // Hide the buttons before printing
            const buttons = document.querySelector('.button-container');
            buttons.style.display = 'none';
            
            window.print();
            
            // Show the buttons after printing
            setTimeout(() => {
                buttons.style.display = 'flex';
            }, 500);
        }

        async function generatePDF() {
            const receipt = document.getElementById('receipt');
            const canvas = await html2canvas(receipt, {
                scale: 2,
                useCORS: true,
                logging: false
            });
            
            const imgData = canvas.toDataURL('image/jpeg', 1.0);
            const pdf = new window.jspdf.jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });
            
            const imgWidth = 210; // A4 width in mm
            const imgHeight = (canvas.height * imgWidth) / canvas.width;
            
            pdf.addImage(imgData, 'JPEG', 0, 0, imgWidth, imgHeight);
            pdf.save('receipt_<?= $voucher['id'] ?>.pdf');
        }

        function generateXML() {
            const voucherData = {
                date: '<?= $voucher['date'] ?>',
                account_name: '<?= htmlspecialchars($voucher['account_name']) ?>',
                bank_name: '<?= htmlspecialchars($voucher['bank_name']) ?>',
                mode_of_payment: '<?= htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])) ?>',
                amount: '<?= number_format($voucher['debit_amount'], 2) ?>',
                amount_in_words: '<?= htmlspecialchars(numberToWords($voucher['debit_amount'])) ?>',
                slip_check_no: '<?= htmlspecialchars($voucher['slip_check_no']) ?>',
                description: '<?= htmlspecialchars($voucher['description']) ?>'
            };
            
            let xmlContent = '<?php echo '<?xml'; ?> version="1.0" encoding="UTF-8"?>\n';
            xmlContent += '<receiveVoucher>\n';
            
            for (const [key, value] of Object.entries(voucherData)) {
                xmlContent += `    <${key}>${value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</${key}>\n`;
            }
            
            xmlContent += '</receiveVoucher>';

            const blob = new Blob([xmlContent], { type: 'application/xml' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'receipt_<?= $voucher['id'] ?>.xml';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        }
    </script>
</body>
</html>

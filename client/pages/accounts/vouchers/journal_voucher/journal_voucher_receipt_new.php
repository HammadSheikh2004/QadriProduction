<?php
session_start();
require_once '../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../../server/auth/login.php');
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
            jv.*,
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
            a.name as account_name,
            ba.bank_name,
            sa.name as sub_account_name,
            an.name as account_name_name
        FROM journal_voucher jv
        LEFT JOIN company_settings cs ON 1=1
        LEFT JOIN accounts a ON jv.account_id = a.id
        LEFT JOIN sub_accounts sa ON jv.sub_account_id = sa.id
        LEFT JOIN account_names an ON jv.account_name_id = an.id
        LEFT JOIN bank_accounts ba ON jv.bank_account_id = ba.id
        WHERE jv.id = ?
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
        case 1:
            return 'Cash';
        case 2:
            return 'Online';
        case 3:
            return 'Cheque';
        default:
            return 'Unknown';
    }
}

// Function to convert number to words
function numberToWords($number) {
    $ones = array(
        0 => "", 1 => "one", 2 => "two", 3 => "three", 4 => "four",
        5 => "five", 6 => "six", 7 => "seven", 8 => "eight", 9 => "nine",
        10 => "ten", 11 => "eleven", 12 => "twelve", 13 => "thirteen",
        14 => "fourteen", 15 => "fifteen", 16 => "sixteen", 17 => "seventeen",
        18 => "eighteen", 19 => "nineteen"
    );
    $tens = array(
        2 => "twenty", 3 => "thirty", 4 => "forty", 5 => "fifty",
        6 => "sixty", 7 => "seventy", 8 => "eighty", 9 => "ninety"
    );

    if ($number == 0) {
        return "zero";
    }

    $number = number_format($number, 2, ".", ",");
    $num_arr = explode(".", $number);
    $wholenum = $num_arr[0];
    $decnum = $num_arr[1];
    $whole_arr = array_reverse(explode(",", $wholenum));
    krsort($whole_arr);
    $rettxt = "";

    foreach ($whole_arr as $key => $i) {
        $i = intval($i);
        if ($i < 20) {
            $rettxt .= isset($ones[$i]) ? $ones[$i] : '';
        } elseif ($i < 100) {
            $tensDigit = floor($i/10);
            $onesDigit = $i % 10;
            $rettxt .= isset($tens[$tensDigit]) ? $tens[$tensDigit] : '';
            $rettxt .= !empty($ones[$onesDigit]) ? " " . $ones[$onesDigit] : '';
        } else {
            $hundredsDigit = floor($i/100);
            $remainderTens = $i % 100;
            $remainderOnes = $i % 10;
            
            $rettxt .= isset($ones[$hundredsDigit]) ? $ones[$hundredsDigit] . " hundred" : '';
            
            if ($remainderTens > 0) {
                if ($remainderTens < 20) {
                    $rettxt .= " and " . (isset($ones[$remainderTens]) ? $ones[$remainderTens] : '');
                } else {
                    $tensDigit = floor($remainderTens/10);
                    $rettxt .= " and " . (isset($tens[$tensDigit]) ? $tens[$tensDigit] : '');
                    if ($remainderOnes > 0) {
                        $rettxt .= " " . (isset($ones[$remainderOnes]) ? $ones[$remainderOnes] : '');
                    }
                }
            }
        }
        if ($key > 0 && !empty($rettxt)) {
            $rettxt .= " " . ["", "thousand", "million", "billion", "trillion"][$key] . " ";
        }
    }

    // Handle decimal part
    if ($decnum > 0) {
        $rettxt .= " and ";
        if ($decnum < 20) {
            $rettxt .= isset($ones[$decnum]) ? $ones[$decnum] : '';
        } else {
            $tensDigit = floor($decnum/10);
            $onesDigit = $decnum % 10;
            $rettxt .= isset($tens[$tensDigit]) ? $tens[$tensDigit] : '';
            $rettxt .= !empty($ones[$onesDigit]) ? " " . $ones[$onesDigit] : '';
        }
    }

    return trim(ucwords($rettxt));
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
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
            /* Hide URL/Path from footer */
            @page :footer {
                display: none;
            }
            @page :header {
                display: none;
            }
        }
        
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
            padding: 40px;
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

        .receipt-header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 2;
        }

        .receipt-header h1 {
            color: #2c3e50;
            margin-bottom: 10px;
            font-size: 28px;
            font-weight: bold;
        }

        .receipt-header p {
            margin: 5px 0;
            color: #34495e;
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

        .action-button.print {
            background: linear-gradient(135deg, #2980b9, #3498db);
        }

        .action-button.download {
            background: linear-gradient(135deg, #27ae60, #2ecc71);
        }

        .action-button.export {
            background: linear-gradient(135deg, #8e44ad, #9b59b6);
        }

        .action-button.back {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }

        .action-button i {
            font-size: 16px;
        }

        .action-button:active {
            transform: translateY(1px);
        }

        .receipt-body {
            position: relative;
            z-index: 2;
            margin-top: 40px;
        }

        .info-row {
            display: flex;
            margin-bottom: 25px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }

        .info-label {
            font-weight: bold;
            width: 200px;
            color: #2c3e50;
            font-size: 15px;
        }

        .info-value {
            flex: 1;
            color: #34495e;
            font-size: 15px;
        }

        .amount-in-words {
            margin: 30px 0;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 5px;
            font-style: italic;
            color: #2c3e50;
            font-size: 15px;
        }

        @media print {
            .receipt {
                padding: 25px !important;
            }
            .info-row {
                margin-bottom: 20px !important;
                padding-bottom: 12px !important;
            }
        }
    </style>
</head>
<body style="-webkit-print-color-adjust: exact;">
    <div class="main-container">
        <div class="receipt" id="receipt">
            <div class="watermark">JOURNAL VOUCHER</div>
            <div class="receipt-header">
                <h1>JOURNAL VOUCHER</h1>
                <div class="company-info">
                    <h2><?= htmlspecialchars($voucher['company_name']) ?></h2>
                    <p><?= htmlspecialchars($voucher['company_address']) ?></p>
                    <p>Phone: <?= htmlspecialchars($voucher['company_phone']) ?></p>
                    <p>Email: <?= htmlspecialchars($voucher['company_email']) ?></p>
                </div>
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
                    <span class="info-label">Account:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['account_name']) ?></span>
                </div>

                <?php if ($voucher['sub_account_name']): ?>
                <div class="info-row">
                    <span class="info-label">Sub Account:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['sub_account_name']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ($voucher['account_name_name']): ?>
                <div class="info-row">
                    <span class="info-label">Account Name:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['account_name_name']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ($voucher['bank_name']): ?>
                <div class="info-row">
                    <span class="info-label">Bank:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['bank_name']) ?></span>
                </div>
                <?php endif; ?>

                <div class="info-row">
                    <span class="info-label">Mode of Payment:</span>
                    <span class="info-value"><?= htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])) ?></span>
                </div>

                <?php if ($voucher['debit_amount'] > 0): ?>
                <div class="info-row">
                    <span class="info-label">Debit Amount:</span>
                    <span class="info-value">Rs. <?= number_format($voucher['debit_amount'], 2) ?></span>
                </div>
                <div class="amount-in-words">
                    Amount in words: <?= htmlspecialchars(numberToWords($voucher['debit_amount'])) ?> Rupees Only
                </div>
                <?php endif; ?>

                <?php if ($voucher['credit_amount'] > 0): ?>
                <div class="info-row">
                    <span class="info-label">Credit Amount:</span>
                    <span class="info-value">Rs. <?= number_format($voucher['credit_amount'], 2) ?></span>
                </div>
                <div class="amount-in-words">
                    Amount in words: <?= htmlspecialchars(numberToWords($voucher['credit_amount'])) ?> Rupees Only
                </div>
                <?php endif; ?>

                <?php if ($voucher['slip_check_no']): ?>
                <div class="info-row">
                    <span class="info-label">Slip/Check No:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['slip_check_no']) ?></span>
                </div>
                <?php endif; ?>

                <?php if ($voucher['description']): ?>
                <div class="info-row">
                    <span class="info-label">Description:</span>
                    <span class="info-value"><?= htmlspecialchars($voucher['description']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="button-container no-print">
            <a href="journal_voucher.php" class="action-button back">
                <i class="fas fa-arrow-left"></i> Back to Journal Voucher
            </a>
            <button class="action-button print" onclick="printReceipt()">
                <i class="fas fa-print"></i> Print
            </button>
            <button class="action-button download" onclick="downloadPDF()">
                <i class="fas fa-download"></i> Download PDF
            </button>
            <button class="action-button export" onclick="exportXML()">
                <i class="fas fa-file-export"></i> Export XML
            </button>
        </div>
    </div>

    <script>
        // Initialize jsPDF
        window.jsPDF = window.jspdf.jsPDF;

        function printReceipt() {
            window.print();
        }

        async function downloadPDF() {
            const receiptElement = document.getElementById('receipt');
            
            // Create canvas from receipt
            const canvas = await html2canvas(receiptElement, {
                scale: 2,
                useCORS: true,
                logging: false
            });

            // Create PDF
            const pdf = new jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });

            // Add image to PDF
            const imgData = canvas.toDataURL('image/png');
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = (canvas.height * pdfWidth) / canvas.width;
            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);

            // Save PDF
            pdf.save('journal_voucher_<?= $voucher['id'] ?>.pdf');
        }

        function exportXML() {
            // Prepare voucher data
            const voucherData = {
                id: '<?= $voucher['id'] ?>',
                date: '<?= $voucher['date'] ?>',
                account_name: '<?= htmlspecialchars($voucher['account_name']) ?>',
                sub_account_name: '<?= htmlspecialchars($voucher['sub_account_name']) ?>',
                account_name_name: '<?= htmlspecialchars($voucher['account_name_name']) ?>',
                bank_name: '<?= htmlspecialchars($voucher['bank_name']) ?>',
                mode_of_payment: '<?= htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])) ?>',
                debit_amount: '<?= number_format($voucher['debit_amount'], 2) ?>',
                credit_amount: '<?= number_format($voucher['credit_amount'], 2) ?>',
                slip_check_no: '<?= htmlspecialchars($voucher['slip_check_no']) ?>',
                description: '<?= htmlspecialchars($voucher['description']) ?>'
            };
            
            let xmlContent = '<\?xml version="1.0" encoding="UTF-8"?>\n';
            xmlContent += '<journalVoucher>\n';
            
            for (const [key, value] of Object.entries(voucherData)) {
                if (value) {
                    xmlContent += `    <${key}>${value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')}</${key}>\n`;
                }
            }
            
            xmlContent += '</journalVoucher>';

            const blob = new Blob([xmlContent], { type: 'application/xml' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = 'journal_voucher_<?= $voucher['id'] ?>.xml';
            document.body.appendChild(a);
            a.click();
            window.URL.revokeObjectURL(url);
            document.body.removeChild(a);
        }
    </script>
</body>
</html>

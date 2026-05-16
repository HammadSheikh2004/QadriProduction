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
            pv.*,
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
            ba.account_number as bank_account_number
        FROM payment_voucher pv
        LEFT JOIN company_settings cs ON 1=1
        LEFT JOIN accounts a ON pv.account_id = a.id
        LEFT JOIN bank_info ba ON pv.bank_account_id = ba.id
        WHERE pv.id = ?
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

// Format payment mode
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

// Convert number to words
function numberToWords($number) {
    $ones = array(
        0 => "", 1 => "One", 2 => "Two", 3 => "Three", 4 => "Four",
        5 => "Five", 6 => "Six", 7 => "Seven", 8 => "Eight", 9 => "Nine"
    );
    $tens = array(
        10 => "Ten", 11 => "Eleven", 12 => "Twelve", 13 => "Thirteen",
        14 => "Fourteen", 15 => "Fifteen", 16 => "Sixteen",
        17 => "Seventeen", 18 => "Eighteen", 19 => "Nineteen"
    );
    $twenties = array(
        2 => "Twenty", 3 => "Thirty", 4 => "Forty", 5 => "Fifty",
        6 => "Sixty", 7 => "Seventy", 8 => "Eighty", 9 => "Ninety"
    );
    
    if ($number == 0) {
        return "Zero";
    }

    $words = "";
    
    if ($number >= 1000) {
        $words .= $ones[floor($number/1000)] . " Thousand ";
        $number %= 1000;
    }
    
    if ($number >= 100) {
        $words .= $ones[floor($number/100)] . " Hundred ";
        $number %= 100;
    }
    
    if ($number >= 20) {
        $words .= $twenties[floor($number/10)] . " ";
        $number %= 10;
    } elseif ($number >= 10) {
        $words .= $tens[$number] . " ";
        $number = 0;
    }
    
    if ($number > 0) {
        $words .= $ones[$number];
    }
    
    return trim($words);
}

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Payment Voucher</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
            max-width: 800px;
            margin: 0 auto;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .title {
            color: #0066cc;
            font-size: 24px;
            font-weight: bold;
            margin: 10px 0;
            text-transform: uppercase;
        }
        .company-info {
            margin-bottom: 20px;
            text-align: center;
        }
        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 120px;
            opacity: 0.08;
            color: #000;
            z-index: 1;
            pointer-events: none;
            font-weight: bold;
        }
        .details {
            margin: 20px 0;
        }
        .row {
            display: flex;
            margin: 10px 0;
            border-bottom: 1px dotted #ccc;
        }
        .label {
            font-weight: bold;
            width: 200px;
        }
        .value {
            flex: 1;
        }
        .amount-words {
            font-style: italic;
            color: #666;
            margin: 20px 0;
            padding: 10px;
            background: #f9f9f9;
            border-radius: 4px;
        }
        .signatures {
            margin-top: 100px;
            display: flex;
            justify-content: space-between;
        }
        .signature {
            text-align: center;
            flex: 1;
            margin: 0 20px;
        }
        .signature-line {
            border-top: 1px solid #000;
            margin-top: 50px;
            padding-top: 5px;
        }
        .buttons {
            margin-top: 30px;
            text-align: center;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-weight: bold;
        }
        .btn-back {
            background-color: #dc3545;
        }
        .btn-print {
            background-color: #0066cc;
        }
        .btn-download {
            background-color: #28a745;
        }
        .btn-export {
            background-color: #6f42c1;
        }
        @media print {
            .buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="watermark">PAID</div>
    
    <div class="header">
        <div class="title">PAYMENT VOUCHER</div>
        <div class="company-info">
            <?php echo htmlspecialchars($voucher['company_name']); ?><br>
            <?php echo htmlspecialchars($voucher['company_address']); ?><br>
            <?php if (!empty($voucher['company_phone'])): ?>
                Phone: <?php echo htmlspecialchars($voucher['company_phone']); ?><br>
            <?php endif; ?>
            <?php if (!empty($voucher['company_email'])): ?>
                Email: <?php echo htmlspecialchars($voucher['company_email']); ?><br>
            <?php endif; ?>
        </div>
    </div>

    <div class="details">
        <div class="row">
            <div class="label">Voucher No:</div>
            <div class="value"><?php echo htmlspecialchars($voucher['voucher_no']); ?></div>
        </div>
        <div class="row">
            <div class="label">Date:</div>
            <div class="value"><?php echo date('Y-m-d', strtotime($voucher['date'])); ?></div>
        </div>
        <div class="row">
            <div class="label">Account Name:</div>
            <div class="value"><?php echo htmlspecialchars($voucher['account_name']); ?></div>
        </div>
        <div class="row">
            <div class="label">Bank Account:</div>
            <div class="value">
                <?php 
                if ($voucher['bank_name'] && $voucher['bank_account_number']) {
                    echo htmlspecialchars($voucher['bank_name']) . ' (' . htmlspecialchars($voucher['bank_account_number']) . ')';
                }
                ?>
            </div>
        </div>
        <div class="row">
            <div class="label">Mode of Payment:</div>
            <div class="value"><?php echo htmlspecialchars(getPaymentModeName($voucher['mode_of_payment'])); ?></div>
        </div>
        <div class="row">
            <div class="label">Amount:</div>
            <div class="value">Rs. <?php echo number_format($voucher['amount'], 2); ?></div>
        </div>
        <?php if ($voucher['slip_check_no']): ?>
        <div class="row">
            <div class="label">Slip/Check No:</div>
            <div class="value"><?php echo htmlspecialchars($voucher['slip_check_no']); ?></div>
        </div>
        <?php endif; ?>
        <?php if ($voucher['description']): ?>
        <div class="row">
            <div class="label">Description:</div>
            <div class="value"><?php echo nl2br(htmlspecialchars($voucher['description'])); ?></div>
        </div>
        <?php endif; ?>
    </div>

    <div class="amount-words">
        Amount in words: <?php echo numberToWords($voucher['amount']); ?> Only
    </div>

    <div class="signatures">
        <div class="signature">
            <div class="signature-line">Prepared By</div>
        </div>
        <div class="signature">
            <div class="signature-line">Checked By</div>
        </div>
        <div class="signature">
            <div class="signature-line">Approved By</div>
        </div>
    </div>

    <div class="buttons">
        <a href="payment_voucher.php" class="btn btn-back">
            <i class="fas fa-arrow-left"></i> Back to Payment Voucher
        </a>
        <button onclick="window.print()" class="btn btn-print">
            <i class="fas fa-print"></i> Print
        </button>
        <a href="../../../../server/receipts/download_payment_receipt.php?id=<?php echo $voucher_id; ?>&type=pdf" class="btn btn-download">
            <i class="fas fa-download"></i> Download PDF
        </a>
        <a href="../../../../server/receipts/download_payment_receipt.php?id=<?php echo $voucher_id; ?>&type=xml" class="btn btn-export">
            <i class="fas fa-file-export"></i> Export XML
        </a>
    </div>
</body>
</html>

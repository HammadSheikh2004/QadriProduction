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
            ev.*,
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
        FROM expense_vouchers ev
        LEFT JOIN company_settings cs ON 1=1
        LEFT JOIN accounts a ON ev.account_id = a.id
        LEFT JOIN bank_accounts ba ON ev.bank_account_id = ba.id
        WHERE ev.id = ?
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
    $decnum = $num_arr[1];
    $whole_arr = array_reverse(explode(",", $wholenum));
    krsort($whole_arr);
    $response = "";

    foreach ($whole_arr as $key => $i) {
        if ($i < 20) {
            $response .= $ones[$i];
        } elseif ($i < 100) {
            $response .= $tens[substr($i, 0, 1)];
            if (substr($i, 1, 1) > 0) {
                $response .= " " . $ones[substr($i, 1, 1)];
            }
        } else {
            $response .= $ones[substr($i, 0, 1)] . " " . $hundreds[0];
            if (substr($i, 1, 1) > 0) {
                $response .= " " . $tens[substr($i, 1, 1)];
            }
            if (substr($i, 2, 1) > 0) {
                $response .= " " . $ones[substr($i, 2, 1)];
            }
        }
        if ($key > 0) {
            $response .= " " . $hundreds[$key] . " ";
        }
    }

    if ($decnum > 0) {
        $response .= " and ";
        if ($decnum < 20) {
            $response .= $ones[$decnum] . " Cents";
        } else {
            $response .= $tens[substr($decnum, 0, 1)];
            if (substr($decnum, 1, 1) > 0) {
                $response .= " " . $ones[substr($decnum, 1, 1)];
            }
            $response .= " Cents";
        }
    }

    return trim($response);
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Expense Voucher Receipt</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        
        .receipt {
            position: relative;
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }

        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 100px;
            color: rgba(200, 200, 200, 0.2);
            white-space: nowrap;
            pointer-events: none;
            z-index: 0;
            font-weight: bold;
            font-family: Arial, sans-serif;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }
        
        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #333;
        }
        
        .company-info {
            font-size: 14px;
            color: #666;
            margin-bottom: 20px;
        }
        
        .voucher-details {
            margin-bottom: 30px;
            position: relative;
            z-index: 1;
        }
        
        .detail-row {
            display: flex;
            margin-bottom: 10px;
        }
        
        .label {
            width: 150px;
            font-weight: bold;
            color: #555;
        }
        
        .value {
            flex: 1;
            color: #333;
        }
        
        .amount-in-words {
            margin: 20px 0;
            padding: 10px;
            background: #f9f9f9;
            border: 1px solid #ddd;
            color: #444;
            position: relative;
            z-index: 1;
        }
        
        .footer {
            margin-top: 50px;
            text-align: center;
            color: #666;
            font-size: 12px;
            position: relative;
            z-index: 1;
        }
        
        .actions {
            margin-top: 30px;
            text-align: center;
            position: relative;
            z-index: 1;
        }
        
        .btn {
            display: inline-block;
            padding: 10px 20px;
            margin: 0 10px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
            transition: background-color 0.3s;
        }
        
        .btn-print {
            background-color: #4CAF50;
            color: white;
        }
        
        .btn-download {
            background-color: #2196F3;
            color: white;
        }
        
        .btn-export {
            background-color: #FF9800;
            color: white;
        }

        .btn-back {
            background-color: #757575;
            color: white;
        }
        
        .btn:hover {
            opacity: 0.9;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .receipt {
                box-shadow: none;
                padding: 20px;
            }
            
            .actions {
                display: none;
            }

            .watermark {
                display: block !important;
                color: rgba(200, 200, 200, 0.2) !important;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
</head>
<body>
    <div class="receipt">
        <div class="watermark">EXPENSE VOUCHER</div>
        <div class="header">
            <div class="title">EXPENSE VOUCHER</div>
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
        
        <div class="voucher-details">
            <div class="detail-row">
                <div class="label">Voucher No:</div>
                <div class="value"><?php echo htmlspecialchars($voucher['voucher_no']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="label">Date:</div>
                <div class="value"><?php echo date('d-m-Y', strtotime($voucher['date'])); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="label">Account:</div>
                <div class="value"><?php echo htmlspecialchars($voucher['account_name']); ?></div>
            </div>
            
            <div class="detail-row">
                <div class="label">Bank Account:</div>
                <div class="value">
                    <?php 
                    if ($voucher['bank_name'] && $voucher['bank_account_number']) {
                        echo htmlspecialchars($voucher['bank_name']) . ' (' . htmlspecialchars($voucher['bank_account_number']) . ')';
                    }
                    ?>
                </div>
            </div>
            
            <div class="detail-row">
                <div class="label">Mode of Payment:</div>
                <div class="value"><?php echo getPaymentModeName($voucher['mode_of_payment']); ?></div>
            </div>
            
            <?php if (!empty($voucher['slip_check_no'])): ?>
            <div class="detail-row">
                <div class="label">Slip/Check No:</div>
                <div class="value"><?php echo htmlspecialchars($voucher['slip_check_no']); ?></div>
            </div>
            <?php endif; ?>
            
            <div class="detail-row">
                <div class="label">Amount:</div>
                <div class="value">Rs. <?php echo number_format($voucher['amount'], 2); ?></div>
            </div>
            
            <div class="amount-in-words">
                Amount in words: <?php echo numberToWords($voucher['amount']); ?> Only
            </div>
            
            <?php if (!empty($voucher['description'])): ?>
            <div class="detail-row">
                <div class="label">Description:</div>
                <div class="value"><?php echo nl2br(htmlspecialchars($voucher['description'])); ?></div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <p>This is a computer generated document. No signature is required.</p>
        </div>
        
        <div class="actions">
            <a href="expense_voucher.php" class="btn btn-back">
                <i class="fas fa-arrow-left"></i> Back to Expense Voucher
            </a>
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Print
            </button>
            <a href="../../../../server/receipts/download_expense_receipt.php?id=<?php echo $voucher_id; ?>&type=pdf" class="btn btn-download">
                <i class="fas fa-download"></i> Download PDF
            </a>
            <a href="../../../../server/receipts/download_expense_receipt.php?id=<?php echo $voucher_id; ?>&type=xml" class="btn btn-export">
                <i class="fas fa-file-export"></i> Export XML
            </a>
        </div>
    </div>
</body>
</html>

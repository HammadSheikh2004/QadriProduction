<?php
session_start();
require_once '../../../../server/config/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Check if voucher ID is provided
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("No voucher ID provided");
}

$voucher_id = intval($_GET['id']);

// Get voucher details with all related information
$query = "
    SELECT 
        rv.*,
        a.name as account_name,
        sa.name as sub_account_name,
        ah.name as account_head_name,
        ba.bank_name
    FROM receive_voucher rv
    LEFT JOIN accounts a ON rv.account_id = a.id
    LEFT JOIN sub_accounts sa ON a.sub_account_id = sa.id
    LEFT JOIN accounts_head ah ON sa.account_head_id = ah.id
    LEFT JOIN bank_accounts ba ON rv.bank_account_id = ba.id
    WHERE rv.id = ?
";

$stmt = $pdo->prepare($query);
$stmt->execute([$voucher_id]);
$voucher = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$voucher) {
    die("Voucher not found");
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

// Function to convert number to words
function numberToWords($number) {
    $ones = array(
        0 => "",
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
    $hundreds = array(
        "Hundred",
        "Thousand",
        "Million",
        "Billion",
        "Trillion",
        "Quadrillion"
    );

    $number = number_format($number, 2, ".", ",");
    $num_arr = explode(".", $number);
    $wholenum = $num_arr[0];
    $decnum = $num_arr[1];
    $whole_arr = array_reverse(explode(",", $wholenum));
    krsort($whole_arr);
    $rettxt = "";

    foreach($whole_arr as $key => $i) {
        if($i < 20) {
            $rettxt .= $ones[$i];
        }
        elseif($i < 100) {
            $rettxt .= $tens[substr($i, 0, 1)];
            $rettxt .= " ".$ones[substr($i, 1, 1)];
        }
        else {
            $rettxt .= $ones[substr($i, 0, 1)]." ".$hundreds[0];
            $rettxt .= " ".$tens[substr($i, 1, 1)];
            $rettxt .= " ".$ones[substr($i, 2, 1)];
        }
        if($key > 0) {
            $rettxt .= " ".$hundreds[$key]." ";
        }
    }
    if($decnum > 0) {
        $rettxt .= " and ";
        if($decnum < 20) {
            $rettxt .= $ones[$decnum];
        }
        elseif($decnum < 100) {
            $rettxt .= $tens[substr($decnum, 0, 1)];
            $rettxt .= " ".$ones[substr($decnum, 1, 1)];
        }
    }
    return $rettxt;
}

// Get journal entries
$query = "
    SELECT 
        rvj.*,
        a.name as account_name
    FROM receive_voucher_journal rvj
    LEFT JOIN accounts a ON rvj.account_id = a.id
    WHERE rvj.receive_voucher_id = ?
";

$stmt = $pdo->prepare($query);
$stmt = $pdo->prepare($query);
$stmt->execute([$voucher_id]);
$journal_entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receive Voucher Receipt - #<?= htmlspecialchars($voucher['id']) ?></title>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
            position: relative;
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
        .receipt {
            width: 210mm;
            min-height: 297mm;
            padding: 20mm;
            margin: 0 auto;
            background: white;
            position: relative;
            z-index: 2;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            border-radius: 8px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #000;
        }
        .company-name {
            font-size: 28px;
            font-weight: bold;
            margin-bottom: 10px;
            color: #2c3e50;
        }
        .receipt-title {
            font-size: 24px;
            margin: 30px 0;
            text-align: center;
            text-transform: uppercase;
            font-weight: bold;
            color: #34495e;
            letter-spacing: 2px;
        }
        .voucher-details {
            margin-bottom: 30px;
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
        }
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            border-bottom: 1px solid #eee;
            padding: 10px 0;
        }
        .info-label {
            font-weight: 600;
            width: 150px;
            color: #2c3e50;
        }
        .amount-in-words {
            margin: 25px 0;
            padding: 15px;
            background-color: #e8f4f8;
            border: 1px solid #b8daff;
            border-radius: 8px;
            color: #004085;
            font-style: italic;
        }
        .entries-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            margin: 25px 0;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 0 10px rgba(0,0,0,0.05);
        }
        .entries-table th,
        .entries-table td {
            padding: 12px 15px;
            text-align: left;
            border: 1px solid #e9ecef;
        }
        .entries-table th {
            background-color: #f8f9fa;
            font-weight: 600;
            color: #2c3e50;
        }
        .entries-table tr:nth-child(even) {
            background-color: #f8f9fa;
        }
        .entries-table tr:hover {
            background-color: #f2f2f2;
        }
        .footer {
            margin-top: 50px;
            display: flex;
            justify-content: space-between;
            padding-top: 30px;
        }
        .signature-line {
            width: 200px;
            text-align: center;
        }
        .signature-title {
            border-top: 1px solid #000;
            padding-top: 10px;
            margin-top: 40px;
            font-weight: 600;
            color: #2c3e50;
        }
        .action-buttons {
            position: fixed;
            bottom: 20px;
            right: 20px;
            display: flex;
            gap: 10px;
            z-index: 1000;
        }
        .action-button {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .print-btn {
            background-color: #28a745;
            color: white;
        }
        .pdf-btn {
            background-color: #dc3545;
            color: white;
        }
        .xml-btn {
            background-color: #17a2b8;
            color: white;
        }
        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        @media print {
            body {
                margin: 0;
                padding: 0;
                background: white;
            }
            .receipt {
                box-shadow: none;
                padding: 15mm;
            }
            .action-buttons {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="watermark">RECEIVED</div>
    
    <div class="receipt">
        <div class="header">
            <div class="company-name">Your Company Name</div>
            <div>123 Company Street, City, Country</div>
            <div>Phone: (123) 456-7890</div>
        </div>

        <div class="receipt-title">
            Receive Voucher #<?= htmlspecialchars($voucher['id']) ?>
        </div>

        <div class="voucher-details">
            <div class="info-row">
                <div>
                    <span class="info-label">Date:</span>
                    <span><?= htmlspecialchars($voucher['date']) ?></span>
                </div>
                <div>
                    <span class="info-label">Voucher No:</span>
                    <span><?= htmlspecialchars($voucher['id']) ?></span>
                </div>
            </div>

            <div class="info-row">
                <div>
                    <span class="info-label">Account Head:</span>
                    <span><?= htmlspecialchars($voucher['account_head_name']) ?></span>
                </div>
                <div>
                    <span class="info-label">Sub Account:</span>
                    <span><?= htmlspecialchars($voucher['sub_account_name']) ?></span>
                </div>
            </div>

            <div class="info-row">
                <div>
                    <span class="info-label">Account:</span>
                    <span><?= htmlspecialchars($voucher['account_name']) ?></span>
                </div>
                <div>
                    <span class="info-label">Bank Account:</span>
                    <span><?= htmlspecialchars($voucher['bank_name']) ?></span>
                </div>
            </div>

            <div class="info-row">
                <div>
                    <span class="info-label">Mode of Payment:</span>
                    <span><?= getPaymentModeName($voucher['mode_of_payment']) ?></span>
                </div>
                <?php if (!empty($voucher['slip_check_no'])): ?>
                <div>
                    <span class="info-label">Slip/Check No:</span>
                    <span><?= htmlspecialchars($voucher['slip_check_no']) ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="amount-in-words">
            <span class="info-label">Amount in words:</span>
            <span><?= numberToWords($voucher['debit_amount']) ?> Rupees Only</span>
        </div>

        <table class="entries-table">
            <thead>
                <tr>
                    <th>Account</th>
                    <th style="text-align: right;">Debit</th>
                    <th style="text-align: right;">Credit</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($journal_entries as $entry): ?>
                <tr>
                    <td><?= htmlspecialchars($entry['account_name']) ?></td>
                    <td style="text-align: right;"><?= $entry['debit_amount'] ? number_format($entry['debit_amount'], 2) : '' ?></td>
                    <td style="text-align: right;"><?= $entry['credit_amount'] ? number_format($entry['credit_amount'], 2) : '' ?></td>
                </tr>
                <?php endforeach; ?>
                <tr>
                    <td><strong>Total</strong></td>
                    <td style="text-align: right;"><strong><?= number_format($voucher['debit_amount'], 2) ?></strong></td>
                    <td style="text-align: right;"><strong><?= number_format($voucher['debit_amount'], 2) ?></strong></td>
                </tr>
            </tbody>
        </table>

        <?php if (!empty($voucher['description'])): ?>
        <div class="info-row">
            <div>
                <span class="info-label">Description:</span>
                <span><?= htmlspecialchars($voucher['description']) ?></span>
            </div>
        </div>
        <?php endif; ?>

        <div class="footer">
            <div class="signature-line">
                <div class="signature-title">Prepared By</div>
            </div>
            <div class="signature-line">
                <div class="signature-title">Checked By</div>
            </div>
            <div class="signature-line">
                <div class="signature-title">Approved By</div>
            </div>
        </div>
    </div>

    <div class="action-buttons">
        <button class="action-button print-btn" onclick="window.print()">
            <i class="fas fa-print"></i> Print
        </button>
        <button class="action-button pdf-btn" onclick="exportToPDF()">
            <i class="fas fa-file-pdf"></i> Save as PDF
        </button>
        <button class="action-button xml-btn" onclick="exportToXML()">
            <i class="fas fa-file-code"></i> Export XML
        </button>
    </div>

    <script>
    function exportToPDF() {
        const element = document.querySelector('.receipt');
        html2canvas(element).then(canvas => {
            const imgData = canvas.toDataURL('image/png');
            const pdf = new jspdf.jsPDF({
                orientation: 'portrait',
                unit: 'mm',
                format: 'a4'
            });
            
            const imgProps = pdf.getImageProperties(imgData);
            const pdfWidth = pdf.internal.pageSize.getWidth();
            const pdfHeight = (imgProps.height * pdfWidth) / imgProps.width;
            
            pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
            pdf.save('receive_voucher_<?= $voucher['id'] ?>.pdf');
        });
    }

    function exportToXML() {
        const voucherData = {
            voucher: {
                id: '<?= htmlspecialchars($voucher['id']) ?>',
                date: '<?= htmlspecialchars($voucher['date']) ?>',
                account: '<?= htmlspecialchars($voucher['account_name']) ?>',
                bankAccount: '<?= htmlspecialchars($voucher['bank_name']) ?>',
                modeOfPayment: '<?= getPaymentModeName($voucher['mode_of_payment']) ?>',
                amount: '<?= htmlspecialchars($voucher['debit_amount']) ?>',
                slipCheckNo: '<?= htmlspecialchars($voucher['slip_check_no']) ?>',
                description: '<?= htmlspecialchars($voucher['description']) ?>',
                entries: <?= json_encode($journal_entries) ?>
            }
        };

        const xmlString = '<' + '?xml version="1.0" encoding="UTF-8"?>' + `
<receiveVoucher>
    <id>${voucherData.voucher.id}</id>
    <date>${voucherData.voucher.date}</date>
    <account>${voucherData.voucher.account}</account>
    <bankAccount>${voucherData.voucher.bankAccount}</bankAccount>
    <modeOfPayment>${voucherData.voucher.modeOfPayment}</modeOfPayment>
    <amount>${voucherData.voucher.amount}</amount>
    <slipCheckNo>${voucherData.voucher.slipCheckNo}</slipCheckNo>
    <description>${voucherData.voucher.description}</description>
    <journalEntries>
        ${voucherData.voucher.entries.map(entry => `
        <entry>
            <account>${entry.account_name}</account>
            <debit>${entry.debit_amount || '0'}</debit>
            <credit>${entry.credit_amount || '0'}</credit>
        </entry>
        `).join('')}
    </journalEntries>
</receiveVoucher>`;

        const blob = new Blob([xmlString], { type: 'application/xml' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = `receive_voucher_${voucherData.voucher.id}.xml`;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
    }
    </script>
</body>
</html>

<?php
session_start();
require_once('../config/config.php');

use Dompdf\Dompdf;
use Dompdf\Options;

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit;
}

// Check if voucher ID and type are provided
if (!isset($_GET['id']) || !isset($_GET['type'])) {
    die('Voucher ID or type not provided');
}

$voucher_id = intval($_GET['id']);
$type = $_GET['type'];

try {
    // Get voucher details with company info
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
        die('Voucher not found');
    }

    // Function to convert number to words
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

    // Convert payment mode number to text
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

    if ($type === 'pdf') {
        // First check if DOMPDF is installed
        if (!file_exists('../../vendor/autoload.php')) {
            die('DOMPDF not installed. Please run: composer require dompdf/dompdf');
        }
        
        require_once('../../vendor/autoload.php');
        
        // Create PDF
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isPhpEnabled', true);

        $dompdf = new Dompdf($options);
        
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Expense Voucher Receipt</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                }
                .receipt {
                    position: relative;
                    max-width: 800px;
                    margin: 0 auto;
                    background: white;
                    padding: 30px;
                }
                .watermark {
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translate(-50%, -50%) rotate(-45deg);
                    font-size: 100px;
                    color: rgba(200, 200, 200, 0.2);
                    white-space: nowrap;
                    z-index: 0;
                    font-weight: bold;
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
                    margin-bottom: 10px;
                }
                .label {
                    font-weight: bold;
                    color: #555;
                }
                .value {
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
            </style>
        </head>
        <body>
            <div class="receipt">
                <div class="watermark">EXPENSE VOUCHER</div>
                <div class="header">
                    <div class="title">EXPENSE VOUCHER</div>
                    <div class="company-info">
                        '.htmlspecialchars($voucher['company_name']).'<br>
                        '.htmlspecialchars($voucher['company_address']).'<br>
                        '.(!empty($voucher['company_phone']) ? 'Phone: '.htmlspecialchars($voucher['company_phone']).'<br>' : '').'
                        '.(!empty($voucher['company_email']) ? 'Email: '.htmlspecialchars($voucher['company_email']).'<br>' : '').'
                    </div>
                </div>
                
                <div class="voucher-details">
                    <div class="detail-row">
                        <span class="label">Voucher No:</span>
                        <span class="value">'.htmlspecialchars($voucher['voucher_no']).'</span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="label">Date:</span>
                        <span class="value">'.date('d-m-Y', strtotime($voucher['date'])).'</span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="label">Account:</span>
                        <span class="value">'.htmlspecialchars($voucher['account_name']).'</span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="label">Bank Account:</span>
                        <span class="value">
                            '.($voucher['bank_name'] && $voucher['bank_account_number'] 
                                ? htmlspecialchars($voucher['bank_name']).' ('.htmlspecialchars($voucher['bank_account_number']).')'
                                : '').'
                        </span>
                    </div>
                    
                    <div class="detail-row">
                        <span class="label">Mode of Payment:</span>
                        <span class="value">'.getPaymentModeName($voucher['mode_of_payment']).'</span>
                    </div>
                    
                    '.(!empty($voucher['slip_check_no']) ? '
                    <div class="detail-row">
                        <span class="label">Slip/Check No:</span>
                        <span class="value">'.htmlspecialchars($voucher['slip_check_no']).'</span>
                    </div>
                    ' : '').'
                    
                    <div class="detail-row">
                        <span class="label">Amount:</span>
                        <span class="value">Rs. '.number_format($voucher['amount'], 2).'</span>
                    </div>
                    
                    <div class="amount-in-words">
                        Amount in words: '.numberToWords($voucher['amount']).' Only
                    </div>
                    
                    '.(!empty($voucher['description']) ? '
                    <div class="detail-row">
                        <span class="label">Description:</span>
                        <span class="value">'.nl2br(htmlspecialchars($voucher['description'])).'</span>
                    </div>
                    ' : '').'
                </div>
                
                <div class="footer">
                    <p>This is a computer generated document. No signature is required.</p>
                </div>
            </div>
        </body>
        </html>';

        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        // Output PDF
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="expense_voucher_'.$voucher['voucher_no'].'.pdf"');
        echo $dompdf->output();
    } 
    elseif ($type === 'xml') {
        // Create XML
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><expense_voucher></expense_voucher>');
        
        // Add company info
        $company = $xml->addChild('company');
        $company->addChild('name', $voucher['company_name']);
        $company->addChild('address', $voucher['company_address']);
        $company->addChild('phone', $voucher['company_phone']);
        $company->addChild('email', $voucher['company_email']);
        
        // Add voucher details
        $details = $xml->addChild('details');
        $details->addChild('voucher_no', $voucher['voucher_no']);
        $details->addChild('date', $voucher['date']);
        $details->addChild('account_name', $voucher['account_name']);
        $details->addChild('bank_name', $voucher['bank_name']);
        $details->addChild('bank_account_number', $voucher['bank_account_number']);
        $details->addChild('mode_of_payment', getPaymentModeName($voucher['mode_of_payment']));
        $details->addChild('slip_check_no', $voucher['slip_check_no']);
        $details->addChild('amount', $voucher['amount']);
        $details->addChild('amount_in_words', numberToWords($voucher['amount']));
        $details->addChild('description', $voucher['description']);
        
        // Output XML
        header('Content-Type: application/xml');
        header('Content-Disposition: attachment; filename="expense_voucher_'.$voucher['voucher_no'].'.xml"');
        echo $xml->asXML();
    }
    else {
        die('Invalid export type. Use pdf or xml.');
    }

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
} catch (Exception $e) {
    die("Error: " . $e->getMessage());
}

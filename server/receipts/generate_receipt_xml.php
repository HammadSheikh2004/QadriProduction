<?php
function generateReceiptXML($voucherData) {
    // Create XML document
    $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><receipt></receipt>');
    
    // Add company info
    $company = $xml->addChild('company');
    $company->addChild('name', 'Your Company Name');
    $company->addChild('address', '123 Business Street, City, Country');
    $company->addChild('phone', '+1234567890');
    $company->addChild('email', 'info@company.com');
    $company->addChild('tax_id', '12345678');
    
    // Add voucher details
    $voucher = $xml->addChild('voucher');
    $voucher->addChild('id', $voucherData['id']);
    $voucher->addChild('date', $voucherData['date']);
    $voucher->addChild('account_head', htmlspecialchars($voucherData['account_head_name']));
    $voucher->addChild('sub_account', htmlspecialchars($voucherData['sub_account_name']));
    $voucher->addChild('account_name', htmlspecialchars($voucherData['account_name']));
    
    if (!empty($voucherData['bank_name'])) {
        $voucher->addChild('bank_account', htmlspecialchars($voucherData['bank_name']));
    }
    
    $voucher->addChild('payment_mode', htmlspecialchars($voucherData['mode_of_payment']));
    
    if (!empty($voucherData['slip_check_no'])) {
        $voucher->addChild('slip_check_no', htmlspecialchars($voucherData['slip_check_no']));
    }
    
    // Add amounts
    $amounts = $xml->addChild('amounts');
    $amounts->addChild('debit', number_format($voucherData['debit_amount'], 2));
    $amounts->addChild('credit', number_format($voucherData['credit_amount'], 2));
    
    if (!empty($voucherData['description'])) {
        $xml->addChild('description', htmlspecialchars($voucherData['description']));
    }
    
    // Add signature sections
    $signatures = $xml->addChild('signatures');
    $signatures->addChild('prepared_by', '');
    $signatures->addChild('checked_by', '');
    $signatures->addChild('approved_by', '');
    
    return $xml;
}
?>

<?php
require('fpdf/fpdf.php');

class ReceiptPDF extends FPDF {
    // Page header
    function Header() {
        // Company info
        $this->SetFont('Arial', 'B', 16);
        $this->Cell(0, 10, 'Your Company Name', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, '123 Business Street, City, Country', 0, 1, 'C');
        $this->Cell(0, 5, 'Phone: +1234567890 | Email: info@company.com', 0, 1, 'C');
        $this->Cell(0, 5, 'Tax ID: 12345678', 0, 1, 'C');
        $this->Line(10, $this->GetY() + 5, 200, $this->GetY() + 5);
        $this->Ln(10);
    }

    // Simple watermark without transformation
    function Watermark($text) {
        // Save current state
        $this->SetFont('Arial', 'B', 70);
        $this->SetTextColor(230, 230, 230);
        
        // Calculate center position
        $text_width = $this->GetStringWidth($text);
        $x = ($this->GetPageWidth() - $text_width) / 2;
        $y = ($this->GetPageHeight() / 2);
        
        // Add watermark text
        $this->Text($x, $y, $text);
        
        // Restore text color
        $this->SetTextColor(0);
    }
}

function generateReceiptPDF($voucherData) {
    $pdf = new ReceiptPDF();
    $pdf->AddPage();
    
    // Add watermark first so it appears behind content
    $pdf->Watermark('PAID');

    // Title
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->Cell(0, 10, 'JOURNAL VOUCHER RECEIPT', 0, 1, 'C');
    $pdf->Ln(5);

    // Reset font for details
    $pdf->SetFont('Arial', '', 10);

    // Details
    $labelWidth = 40;
    $valueWidth = 150;
    $lineHeight = 7;

    // Function to add a detail line
    $addDetail = function($label, $value) use ($pdf, $labelWidth, $valueWidth, $lineHeight) {
        $pdf->SetFont('Arial', 'B', 10);
        $pdf->Cell($labelWidth, $lineHeight, $label);
        $pdf->SetFont('Arial', '', 10);
        $pdf->Cell($valueWidth, $lineHeight, $value);
        $pdf->Ln();
    };

    $addDetail('Voucher No:', $voucherData['id']);
    $addDetail('Date:', $voucherData['date']);
    $addDetail('Account Head:', $voucherData['account_head_name']);
    $addDetail('Sub Account:', $voucherData['sub_account_name']);
    $addDetail('Account Name:', $voucherData['account_name']);

    if (!empty($voucherData['bank_name'])) {
        $addDetail('Bank Account:', $voucherData['bank_name']);
    }

    $addDetail('Payment Mode:', $voucherData['mode_of_payment']);

    if (!empty($voucherData['slip_check_no'])) {
        $addDetail('Slip/Check No:', $voucherData['slip_check_no']);
    }

    $pdf->Ln(5);

    // Amount section with gray background
    $pdf->SetFillColor(248, 249, 250);
    $pdf->Rect($pdf->GetX(), $pdf->GetY(), 190, 15, 'F');
    $addDetail('Debit Amount:', number_format($voucherData['debit_amount'], 2));
    $addDetail('Credit Amount:', number_format($voucherData['credit_amount'], 2));

    $pdf->Ln(5);

    if (!empty($voucherData['description'])) {
        $addDetail('Description:', $voucherData['description']);
    }

    // Signature section
    $pdf->Ln(30);
    $signatureWidth = 60;
    $pdf->Cell($signatureWidth, 5, '_________________', 0, 0, 'C');
    $pdf->Cell($signatureWidth, 5, '_________________', 0, 0, 'C');
    $pdf->Cell($signatureWidth, 5, '_________________', 0, 1, 'C');

    $pdf->Cell($signatureWidth, 5, 'Prepared By', 0, 0, 'C');
    $pdf->Cell($signatureWidth, 5, 'Checked By', 0, 0, 'C');
    $pdf->Cell($signatureWidth, 5, 'Approved By', 0, 1, 'C');

    return $pdf;
}
?>

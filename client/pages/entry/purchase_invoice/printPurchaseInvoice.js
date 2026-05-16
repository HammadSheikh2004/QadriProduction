function printPurchaseInvoice() {
    const storedInvoiceData = sessionStorage.getItem('print_invoice_data');
    
    if (!storedInvoiceData) {
        console.error('No invoice data found in sessionStorage');
        return;
    }

    try {
        const invoiceData = JSON.parse(storedInvoiceData);
        console.log('Preparing to print:', invoiceData); // Debug log

        // Simple print template (previous template was too complex)
        const printPageContent = `
            <!DOCTYPE html>
            <html>
            <head>
                <title>Purchase Invoice #${invoiceData.bill_no}</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                    th { background-color: #f5f5f5; }
                    .header { text-align: center; margin-bottom: 30px; }
                    .details { margin-bottom: 20px; }
                    .summary { margin-top: 20px; text-align: right; }
                </style>
            </head>
            <body>
                <div class="header">
                    <h1>Purchase Invoice</h1>
                    <p>Invoice #${invoiceData.bill_no}</p>
                </div>

                <div class="details">
                    <p><strong>Date:</strong> ${invoiceData.date}</p>
                    <p><strong>Vendor:</strong> ${invoiceData.vendor_name}</p>
                    <p><strong>Transport:</strong> ${invoiceData.transport_name || '-'}</p>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Product</th>
                            <th>Quantity</th>
                            <th>Price</th>
                            <th>Net Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${(invoiceData.items || []).map((item, index) => `
                            <tr>
                                <td>${index + 1}</td>
                                <td>${item.product_name}</td>
                                <td>${item.ctn || 0} CTN, ${item.doz || 0} DOZ, ${item.pcs || 0} PCS</td>
                                <td>${item.pprice || 0}</td>
                                <td>${item.net_value || 0}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

                <div class="summary">
                    <p><strong>Total Bill:</strong> ${invoiceData.total_bill}</p>
                    <p><strong>Discount:</strong> ${invoiceData.discount_amount}</p>
                    <p><strong>Net Amount:</strong> ${invoiceData.net_amount}</p>
                </div>

                <div style="margin-top: 50px; display: flex; justify-content: space-between;">
                    <div style="border-top: 1px solid #000; width: 200px; text-align: center;">
                        <p>Authorized Signature</p>
                    </div>
                    <div style="border-top: 1px solid #000; width: 200px; text-align: center;">
                        <p>Customer Signature</p>
                    </div>
                </div>
            </body>
            <script>
                window.onload = () => window.print();
            </script>
            </html>
        `;

        const printWindow = window.open('', '_blank');
        if (!printWindow) {
            alert('Please allow popups for this website to print invoices');
            return;
        }
        printWindow.document.write(printPageContent);
        printWindow.document.close();
    } catch (error) {
        console.error('Error printing invoice:', error);
        alert('Error printing invoice. Please check console for details.');
    }
}

function collectFormData() {
    return {
        bill_no: document.querySelector('input[name="bill_no"]').value.trim() || '-',
        date: document.querySelector('input[name="date"]').value.trim() || '-',
        vendor_id: document.querySelector('select[name="vendor_id"]').value.trim() || '-',
        vendor_name: document.querySelector('select[name="vendor_id"]').options[document.querySelector('select[name="vendor_id"]').selectedIndex].text.trim() || '-',
        transport_id: document.querySelector('select[name="transport_id"]').value.trim() || '-',
        sale_man_id: document.querySelector('select[name="sale_man_id"]').value.trim() || '-',
        sale_man_name: document.querySelector('select[name="sale_man_id"]').options[document.querySelector('select[name="sale_man_id"]').selectedIndex].text.trim() || '-',
        bilty_no: document.querySelector('input[name="bilty_no"]').value.trim() || '-',
        warehouse_id: document.querySelector('select[name="warehouse_id"]').value.trim() || '-',
        address: document.querySelector('input[name="address"]').value.trim() || '-',
        cell_no: document.querySelector('input[name="cell_no"]').value.trim() || '-',
        purchase_invoice_no: document.querySelector('input[name="purchase_invoice_no"]').value.trim() || '-',
        inv_date: document.querySelector('input[name="inv_date"]').value.trim() || '-',
        remarks: document.querySelector('textarea[name="remarks"]').value.trim() || '-',
        total_bill: document.querySelector('input[name="total_bill"]').value.trim() || '-',
        discount_percentage: document.querySelector('input[name="discount_percentage"]').value.trim() || '-',
        discount_amount: document.querySelector('input[name="discount_amount"]').value.trim() || '-',
        cash_paid: document.querySelector('input[name="cash_paid"]').value.trim() || '-',
        net_amount: document.querySelector('input[name="net_amount"]').value.trim() || '-',
    };
}

function collectTableData() {
    const rows = [];
    let showWholeSaleColumn = false; // Flag to check if wholesale column should be shown
    document.querySelectorAll('#invoice-items tr').forEach((row, index) => {
        const productName = row.querySelector(`#product-name-${index + 1}`).options[row.querySelector(`#product-name-${index + 1}`).selectedIndex].text.trim() || '-';
        const productCode = row.querySelector(`#product-code-${index + 1}`).value.trim() || '-';
        const wholeSalePrice = parseFloat(row.querySelector(`#whole-sale-price-${index + 1}`)?.value.trim()) || 0;

        // Check if wholesale price is greater than 0
        if (wholeSalePrice > 0) {
            showWholeSaleColumn = true;
        }

        const rowData = {
            product_name: productName,
            product_code: productCode,
            unit: row.querySelector(`#unit-${index + 1}`).value.trim() || '-',
            packing: row.querySelector(`#packing-${index + 1}`).value.trim() || '-',
            ctn: row.querySelector(`#ctn-${index + 1}`).value.trim() || '-',
            doz: row.querySelector(`#doz-${index + 1}`).value.trim() || '-',
            pcs: row.querySelector(`#pcs-${index + 1}`).value.trim() || '-',
            pprice: row.querySelector(`#pprice-${index + 1}`).value.trim() || '-', // Updated to pprice
            amount: row.querySelector(`#amount-${index + 1}`).value.trim() || '-',
            whole_sale_price: wholeSalePrice,
            disc_percentage: row.querySelector(`#disc-percentage-${index + 1}`).value.trim() || '-',
            discount_rs: row.querySelector(`#discount-rs-${index + 1}`).value.trim() || '-',
            net_value: row.querySelector(`#net-value-${index + 1}`).value.trim() || '-',
        };

        const isRowEmpty = Object.values(rowData).every(value => value === '-' || value === '');
        if (!isRowEmpty) {
            rows.push(rowData);
        }
    });
    return rows;
}

function generatePrintPage(formData, rows) {
    // Fetch company settings (embedded via PHP)
    const companySettings = {
        company_name: "<?php echo $companySettings['company_name']; ?>",
        company_logo: "<?php echo $logoPath; ?>"
    };

    // Replace "Select Vendor" with "-"
    if (formData.vendor_name === "Select Vendor") {
        formData.vendor_name = "-";
    }

    // Function to convert amount to words
    function amountToWords(amount) {
        const units = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine"];
        const teens = ["Ten", "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
        const tens = ["", "Ten", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];
    
        if (amount === 0) return "Zero";
        let words = "";
    
        if (Math.floor(amount / 100000)) {
            words += units[Math.floor(amount / 100000)] + " Lakh ";
            amount %= 100000;
        }
    
        if (Math.floor(amount / 1000)) {
            words += units[Math.floor(amount / 1000)] + " Thousand ";
            amount %= 1000;
        }
    
        if (Math.floor(amount / 100)) {
            words += units[Math.floor(amount / 100)] + " Hundred ";
            amount %= 100;
        }
    
        if (amount > 0) {
            if (amount < 10) {
                words += units[amount];
            } else if (amount < 20) {
                words += teens[amount - 10];
            } else {
                words += tens[Math.floor(amount / 10)] + " " + units[amount % 10];
            }
        }
    
        return words.trim() + " Only";
    }
    // Generate the print page HTML
    const printPageContent = `
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Print Purchase Invoice</title>
            <style>
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 20px;
                    background-color: #fff;
                }
                .invoice-container {
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 20px;
                    border: 1px solid #ddd;
                    background-color: #fff;
                }
                .invoice-header {
                    text-align: center;
                    margin-bottom: 20px;
                }
                .invoice-header img {
                    max-width: 150px;
                    height: auto;
                    margin-bottom: 10px;
                }
                .invoice-header h1 {
                    font-size: 24px;
                    color: #333;
                }
                .invoice-details {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 20px;
                }
                .invoice-details div {
                    flex: 1;
                }
                .invoice-details p {
                    margin: 5px 0;
                    font-size: 14px;
                    color: #555;
                }
                .invoice-details strong {
                    color: #333;
                }
                .invoice-table {
                    width: 100%;
                    border-collapse: collapse;
                    margin-bottom: 20px;
                }
                    </div>
                    <div>
                        <strong>Discount Amount:</strong>
                        <span>${formData.discount_amount}</span>
                    </div>
                    <div>
                        <strong>Cash Paid:</strong>
                        <span>${formData.cash_paid}</span>
                    </div>
                    <div>
                        <strong>Net Amount:</strong>
                        <span>${formData.net_amount}</span>
                    </div>
                     <div style="margin-top: 40px;">
                        <strong>Amount in Words:</strong>
                        <span>${amountToWords(parseFloat(formData.net_amount))}</span>
                    </div>
                </div>

                <!-- Signature Lines -->
                <div class="signature-lines">
                    <div>Authorized Signature</div>
                    <div>Customer Signature</div>
                </div>

                <!-- Invoice Footer -->
                <div class="invoice-footer">
                    <p>Thank you for your business!</p>
                </div>
            </div>

            <script>
                window.onload = function() {
                    window.print();
                };
            <\/script>
        </body>
        </html>
    `;

    // Open the print page in a new window
    const printWindow = window.open('', '_blank');
    printWindow.document.write(printPageContent);
    printWindow.document.close();
}
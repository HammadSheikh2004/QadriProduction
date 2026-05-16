function printInvoice() {
    let data;
    
    // Check if we're printing from list view or form view
    if (window.invoiceData) {
        // We're in list view
        data = window.invoiceData;
    } else {
        // We're in form view, collect form data
        data = collectFormData();
    }

    const settings = window.companySettings;
    const logo = window.logoPath;

    // Generate and write print content
    const printContent = generatePrintContent(data, settings, logo);
    document.open();
    document.write(printContent);
    document.close();

    // Print after content is loaded
    setTimeout(() => {
        window.print();
    }, 500);
}

function collectFormData() {
    // Fetch company settings (embedded via PHP)
    const companySettings = {
        company_name: "<?php echo $companySettings['company_name']; ?>",
        company_logo: "<?php echo $logoPath; ?>",
    };

    // Collect form data
    const formData = {
        bill_no: document.querySelector('input[name="bill_no"]').value.trim() || '-',
        date: document.querySelector('input[name="date"]').value.trim() || '-',
        customer_id: document.querySelector('select[name="customer_id"]').value.trim() || '-',
        business_name: document.querySelector('select[name="business_name"]').value.trim() || '-',
        address: document.querySelector('input[name="address"]').value.trim() || '-',
        cell_no: document.querySelector('input[name="cell_no"]').value.trim() || '-',
        zone: document.querySelector('input[name="zone"]').value.trim() || '-',
        area: document.querySelector('input[name="area"]').value.trim() || '-',
        transport_id: document.querySelector('select[name="transport_id"]').value.trim() || '-',
        dc_no: document.querySelector('input[name="dc_no"]').value.trim() || '-',
        warehouse_id: document.querySelector('select[name="warehouse_id"]').value.trim() || '-',
        sale_man_id: document.querySelector('select[name="sale_man_id"]').value.trim() || '-',
        sale_man_name: document.querySelector('select[name="sale_man_id"]').options[document.querySelector('select[name="sale_man_id"]').selectedIndex].text.trim() || '-',
        remarks: document.querySelector('textarea[name="remarks"]').value.trim() || '-',
        total_bill: document.querySelector('input[name="total_bill"]').value.trim() || '-',
        discount_percentage: document.querySelector('input[name="discount_percentage"]').value.trim() || '-',
        discount_amount: document.querySelector('input[name="discount_amount"]').value.trim() || '-',
        cash_paid: document.querySelector('input[name="cash_paid"]').value.trim() || '-',
        net_amount: document.querySelector('input[name="net_amount"]').value.trim() || '-',
    };

    // Collect table row data
    const rows = [];
    let showWholeSaleColumn = false;
    document.querySelectorAll('#invoice-items tr').forEach((row, index) => {
        const productName = row.querySelector(`#product-name-${index + 1}`).options[row.querySelector(`#product-name-${index + 1}`).selectedIndex].text.trim() || '-';
        const productCode = row.querySelector(`#product-code-${index + 1}`).value.trim() || '-';
        const wholeSalePrice = row.querySelector(`#whole-sale-price-${index + 1}`).value.trim() || '-';
        if (wholeSalePrice && wholeSalePrice !== '-') showWholeSaleColumn = true;

        const rowData = {
            product_name: productName,
            product_code: productCode,
            unit: row.querySelector(`#unit-${index + 1}`).value.trim() || '-',
            packing: row.querySelector(`#packing-${index + 1}`).value.trim() || '-',
            ctn: row.querySelector(`#ctn-${index + 1}`).value.trim() || '-',
            doz: row.querySelector(`#doz-${index + 1}`).value.trim() || '-',
            pcs: row.querySelector(`#pcs-${index + 1}`).value.trim() || '-',
            fu: row.querySelector(`#fu-${index + 1}`).value.trim() || '-',
            tp: row.querySelector(`#tp-${index + 1}`).value.trim() || '-',
            amount: row.querySelector(`#amount-${index + 1}`).value.trim() || '-',
            whole_sale_price: wholeSalePrice,
            disc_percentage: row.querySelector(`#disc-percentage-${index + 1}`).value.trim() || '-',
            discount: row.querySelector(`#discount-${index + 1}`).value.trim() || '-',
            net_value: row.querySelector(`#net-value-${index + 1}`).value.trim() || '-',
        };

        const isRowEmpty = Object.values(rowData).every(value => value === '-' || value === '');
        if (!isRowEmpty) {
            rows.push(rowData);
        }
    });

    return { companySettings, formData, rows, showWholeSaleColumn };
}

function generatePrintContent(data, settings, logo) {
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
            <title>Print Invoice</title>
            <style>
                body {
                    font-family: 'Arial', sans-serif;
                    margin: 0;
                    padding: 20px;
                    background-color: #f9f9f9;
                }
                .invoice-container {
                    max-width: 800px;
                    margin: 0 auto;
                    padding: 30px;
                    background-color: #fff;
                    border: 1px solid #ddd;
                    box-shadow: 0 0 10px rgba(0, 0, 0, 0.1);
                }
                .invoice-header {
                    text-align: center;
                    margin-bottom: 30px;
                }
                .invoice-header img {
                    max-width: 150px;
                    height: auto;
                    margin-bottom: 10px;
                }
                .invoice-header h1 {
                    font-size: 28px;
                    color: #333;
                    margin: 10px 0 0;
                }
                .invoice-details {
                    display: flex;
                    justify-content: space-between;
                    margin-bottom: 30px;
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
                    margin-bottom: 30px;
                    border: 1px solid #add8e6; /* Light blueish border */
                }
                .invoice-table th, .invoice-table td {
                    border: 1px solid #ddd;
                    padding: 12px;
                    text-align: left;
                    font-size: 14px;
                }
                .invoice-table th {
                    background-color: #f5f5f5;
                    color: #333;
                    font-weight: bold;
                }
                .invoice-table td {
                    color: #555;
                }
                .invoice-table td:nth-child(3) { /* Increase width of "Item Name" column */
                    width: 200px;
                }
                .invoice-total {
                    text-align: right;
                    margin-top: 20px;
                }
                .invoice-total div {
                    display: flex;
                    justify-content: space-between;
                    width: 50%;
                    margin-left: auto;
                    margin-bottom: 10px;
                    font-size: 14px;
                    color: #555;
                }
                .invoice-total strong {
                    color: #333;
                }
                .invoice-footer {
                    text-align: center;
                    margin-top: 40px;
                    font-size: 14px;
                    color: #777;
                }
                .signature-lines {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 50px;
                }
                .signature-lines div {
                    width: 30%;
                    border-top: 1px solid #000;
                    text-align: center;
                    padding-top: 10px;
                    font-size: 14px;
                    color: #333;
                }
                @media print {
                    body {
                        padding: 0;
                    }
                    .invoice-container {
                        border: none;
                        box-shadow: none;
                    }
          
                    .invoice-table {
                        width: 100%;
                        border: 1px solid #add8e6; /* Light blueish border for print */
                    }
                        .invoice-table td:nth-child(3) { /* Increase width of "Item Name" column */
                    width: 200px;
                }
                }
            </style>
        </head>
        <body>
            <div class="invoice-container">
                <div class="invoice-header">
                    <img src="${logo}" alt="Company Logo">
                    <h1>${settings.company_name}</h1>
                </div>

                <!-- Invoice Details -->
                <div class="invoice-details">
                    <div>
                        <p><strong>Bill No:</strong> ${data.formData.bill_no}</p>
                        <p><strong>Date:</strong> ${data.formData.date}</p>
                        <p><strong>Customer:</strong> ${data.formData.business_name}</p>
                        <p><strong>Address:</strong> ${data.formData.address}</p>
                        <p><strong>Cell No:</strong> ${data.formData.cell_no}</p>
                        <p><strong>Sale Man:</strong> ${data.formData.sale_man_name === 'Select Sale Man' ? '-' : data.formData.sale_man_name}</p>
                        <p><strong>Remarks:</strong> ${data.formData.remarks}</p>
                    </div>
                    <div>
                        <p><strong>Zone:</strong> ${data.formData.zone}</p>
                        <p><strong>Area:</strong> ${data.formData.area}</p>
                        <p><strong>Transport:</strong> ${data.formData.transport_id}</p>
                        <p><strong>DC No:</strong> ${data.formData.dc_no}</p>
                        <p><strong>Warehouse:</strong> ${data.formData.warehouse_id}</p>
                    </div>
                </div>

                <!-- Invoice Items Table -->
                <table class="invoice-table">
                    <thead>
                        <tr>
                            <th>S/NO</th>
                            <th>Code</th>
                            <th>ItemName</th>
                            <th>Unit</th>
                            <th>Pack</th>
                            <th>Ctn</th>
                            <th>Doz</th>
                            <th>Pcs</th>
                            <th>Fu</th>
                            <th>T.P</th>
                            <th>Amount</th>
                            ${data.showWholeSaleColumn ? '<th>Whole Sale Price</th>' : ''}
                            <th>Disc %</th>
                            <th>Net Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${data.rows.map((row, index) => `
                            <tr>
                                <td>${index + 1}</td>
                                <td style="width: 80px;">${row.product_code}</td>
                                <td>${row.product_name === 'Item Name' ? '-' : row.product_name}</td>
                                <td>${row.unit}</td>
                                <td>${row.packing}</td>
                                <td>${row.ctn}</td>
                                <td>${row.doz}</td>
                                <td>${row.pcs}</td>
                                <td>${row.fu}</td>
                                <td>${row.tp}</td>
                                <td>${row.amount}</td>
                                ${data.showWholeSaleColumn ? `<td>${row.whole_sale_price}</td>` : ''}
                                <td>${row.disc_percentage}</td>
                                <td>${row.net_value}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>

                <!-- Invoice Total -->
                <div class="invoice-total">
                    <div>
                        <strong>Total Bill:</strong>
                        <span>${data.formData.total_bill}</span>
                    </div>
                    <div>
                        <strong>Discount %:</strong>
                        <span>${data.formData.discount_percentage}</span>
                    </div>
                    <div>
                        <strong>Discount Amount:</strong>
                        <span>${data.formData.discount_amount}</span>
                    </div>
                    <div>
                        <strong>Cash Paid:</strong>
                        <span>${data.formData.cash_paid}</span>
                    </div>
                    <div>
                        <strong>Net Amount:</strong>
                        <span>${data.formData.net_amount}</span>
                    </div>
                    <div style="margin-top: 40px;">
                        <strong>Amount in Words:</strong>
                        <span>${amountToWords(parseFloat(data.formData.net_amount))}</span>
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

    return printPageContent;
}

// Modify the autoload behavior
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', printInvoice);
} else {
    printInvoice();
}

// Initialize printing
if (window.invoiceData) {
    window.addEventListener('load', function() {
        setTimeout(printInvoice, 100);
    });
}
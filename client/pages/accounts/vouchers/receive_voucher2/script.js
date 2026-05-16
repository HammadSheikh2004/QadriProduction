function deleteTableRow(button) {
    let confirmResponse = confirm("Are you sure you want to delete this row?");
    
    if (confirmResponse) {
        let row = button.closest(".tablerow");
        if (row) {
            row.remove();
            updateTotals();
            alert("Row deleted!");
        }
    } else {
        alert("Action canceled!");
    }
}

function getCustomerBalance(customerId, row) {
    fetch(`get_customer_balance.php?customer_id=${customerId}`)
        .then(response => response.json())
        .then(data => {
            const invBalCell = row.children[6];
            const balAmtCell = row.children[9];
            
            const balance = data.balance;
            invBalCell.textContent = balance.toFixed(2);
            balAmtCell.textContent = balance.toFixed(2);
            calculateBalanceAmount(row);
        });
}

function getInvoiceBalance(billNo, row) {
    fetch(`get_invoice_balance.php?bill_no=${billNo}`)
        .then(response => response.json())
        .then(data => {
            if (data.net_amount !== undefined) {
                row.children[6].textContent = "0.00";
                row.children[7].querySelector('input').value = "0.00";
                row.children[8].querySelector('input').value = "0.00";
                row.children[9].textContent = "0.00";
                
                row.children[6].textContent = parseFloat(data.net_amount).toFixed(2);
                row.children[9].textContent = parseFloat(data.net_amount).toFixed(2);
                
                row.setAttribute('data-invoice-source', data.source || 'unknown');
                
                calculateBalanceAmount(row);
            }
        });
}

function updateInvoiceDropdown(customerId, row) {
    const saleInvSelect = row.querySelector('[id^="SaleInvNo_"]');
    if (!saleInvSelect) return;

    saleInvSelect.innerHTML = '<option value="" disabled selected>Sale Inv. No</option>';

    fetch(`get_invoices.php?customer_id=${customerId}`)
        .then(response => response.json())
        .then(invoices => {
            invoices.forEach(invoice => {
                const option = document.createElement('option');
                option.value = invoice.bill_no;
                option.textContent = invoice.bill_no;
                
                if (invoice.source) {
                    option.setAttribute('data-source', invoice.source);
                }
                if (invoice.balance) {
                    option.setAttribute('data-balance', invoice.balance);
                }
                
                saleInvSelect.appendChild(option);
            });

            $(saleInvSelect).select2({
                placeholder: 'Search Invoice No',
                allowClear: true,
                width: '100%',
                templateResult: formatInvoiceOption
            });

            $(saleInvSelect).on('change', function() {
                if (this.value) {
                    getInvoiceBalance(this.value, row);
                }
            });
        });
}

function formatInvoiceOption(option) {
    if (!option.id || option.id === '') {
        return option.text;
    }
    
    const source = $(option.element).attr('data-source');
    
    // Create a container div with flexbox styling
    const $container = $(`<div style="display: flex; align-items: center;"></div>`);
    
    // Show invoice number
    $container.append($(`<span style="font-weight: bold;">${option.text}</span>`));
    
    // Add badge for invoice source
    if (source === 'balance_entry') {
        $container.append($('<span class="badge">Opening</span>'));
    }
    
    return $container;
}

function calculateBalanceAmount(row) {
    try {
        const invBalValue = parseFloat(row.children[6].textContent) || 0;
        const receiptValue = parseFloat(row.children[7].querySelector('input').value) || 0;
        const discountValue = parseFloat(row.children[8].querySelector('input').value) || 0;
        
        const balanceAmount = invBalValue - receiptValue - discountValue;
        row.children[9].textContent = balanceAmount.toFixed(2);
        updateTotals();
    } catch (error) {
        console.error('Calculation error:', error);
    }
}

function setupRowEventListeners(row) {
    try {
        const codeSelect = $(row).find('[id^="Code_"]');
        const nameSelect = $(row).find('[id^="Name_"]');
        
        codeSelect.on('select2:select', function(e) {
            const customerId = e.params.data.element.getAttribute('data-customer-id');
            if (!customerId) return;
            
            nameSelect.val(customerId);
            nameSelect.trigger('change.select2');
            
            const row = $(this).closest('tr')[0];
            updateInvoiceDropdown(customerId, row);
            getCustomerBalance(customerId, row);
        });

        nameSelect.on('select2:select', function(e) {
            const selectedOption = e.params.data.element;
            if (!selectedOption) return;
            
            const code = selectedOption.getAttribute('data-code');
            const customerId = $(this).val();
            
            if (!code || !customerId) return;
            
            codeSelect.val(code);
            codeSelect.trigger('change.select2');
            
            const row = $(this).closest('tr')[0];
            updateInvoiceDropdown(customerId, row);
            getCustomerBalance(customerId, row);
        });

        const invSelect = $(row).find('[id^="SaleInvNo_"]');
        invSelect.on('select2:select', function(e) {
            const invoiceNo = $(this).val();
            if (!invoiceNo) return;
            
            getInvoiceBalance(invoiceNo, row);
        });

        const receiptInput = row.querySelector('input[type="number"]');
        const discountInput = row.cells[8].querySelector('input[type="number"]');
        
        if(receiptInput) {
            receiptInput.addEventListener('input', () => calculateBalanceAmount(row));
        }
        if(discountInput) {
            discountInput.addEventListener('input', () => calculateBalanceAmount(row));
        }

    } catch (error) {
        console.error('Error setting up row event listeners:', error);
    }
}

function saveVoucher() {
    const rows = [];
    const tableRows = document.querySelectorAll('.tablerow');
    
    tableRows.forEach(row => {
        const nameSelect = row.querySelector('[id^="Name_"]');
        if (!nameSelect || !nameSelect.value) return;
        
        const invoiceSource = row.getAttribute('data-invoice-source') || 'unknown';
        const invSelect = row.querySelector('[id^="SaleInvNo_"]');
        
        rows.push({
            customer_id: nameSelect.value,
            payment_method: row.querySelector('[id^="PaymentMethod_"]')?.value,
            bank_id: row.querySelector('[id^="Bank"]')?.value || '',
            bill_no: invSelect?.value || '',
            receipt: row.querySelector('td:nth-child(8) input')?.value || '0.00',
            discount: row.querySelector('td:nth-child(9) input')?.value || '0.00',
            slip_no: row.querySelector('td:nth-child(6) input')?.value || '',
            invoice_source: invoiceSource
        });
    });

    if (rows.length === 0) {
        alert('Please add at least one valid row');
        return;
    }

    const data = {
        voucher_date: document.querySelector('input[type="date"]').value,
        sales_man_id: document.getElementById('Sales Officer').value,
        remarks: document.getElementById('Remarks').value || '',
        rows: rows
    };

    if (!data.voucher_date || !data.sales_man_id) {
        alert('Please fill in all required fields (Date and Sales Officer)');
        return;
    }

    fetch('save_voucher.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            alert('Voucher saved successfully');
            window.location.reload();
        } else {
            alert('Error saving voucher: ' + result.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error saving voucher');
    });
}

function initializeSelect2() {
    try {
        $('.customerCode').select2({
            placeholder: 'Search Code',
            allowClear: true,
            width: '100%'
        });

        $('.customerName').select2({
            placeholder: 'Search Name',
            allowClear: true,
            width: '100%'
        });

        $('[id^="SaleInvNo_"]').select2({
            placeholder: 'Search Invoice No',
            allowClear: true,
            width: '100%'
        });

        $('[id^="PaymentMethod_"]').select2({
            placeholder: 'Select Method',
            allowClear: true,
            width: '100%'
        });

        $('[id^="Bank"]').select2({
            placeholder: 'Select Bank',
            allowClear: true,
            width: '100%'
        });
    } catch (error) {
        console.error('Select2 initialization error:', error);
    }
}

function updateTotals() {
    let totalInvBal = 0;
    let totalReceipt = 0;
    let totalDiscount = 0;
    let totalBalance = 0;

    document.querySelectorAll('.tablerow').forEach(row => {
        totalInvBal += parseFloat(row.children[6].textContent) || 0;
        totalReceipt += parseFloat(row.children[7].querySelector('input').value) || 0;
        totalDiscount += parseFloat(row.children[8].querySelector('input').value) || 0;
        totalBalance += parseFloat(row.children[9].textContent) || 0;
    });

    document.getElementById('total-invbal').textContent = totalInvBal.toFixed(2);
    document.getElementById('total-receipt').textContent = totalReceipt.toFixed(2);
    document.getElementById('total-discount').textContent = totalDiscount.toFixed(2);
    document.getElementById('total-balance').textContent = totalBalance.toFixed(2);
}

function cloneThisRow(button) {
    if (event) {
        event.preventDefault();
        event.stopPropagation();
    }
    
    const templateRow = document.querySelector('.tablerow');
    const tbody = templateRow.parentNode;
    const totalRow = tbody.querySelector('.total-row');
    const newRowNumber = document.querySelectorAll('.tablerow').length + 1;
    
    const newRow = templateRow.cloneNode(true);
    
    $(newRow).find('select').each(function() {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
    });
    
    newRow.querySelectorAll('select').forEach(select => {
        const baseName = select.id.split('_')[0];
        select.id = `${baseName}_${newRowNumber}`;
        select.selectedIndex = 0;
    });
    
    newRow.querySelectorAll('input').forEach(input => {
        input.value = input.type === 'number' ? '0.00' : '';
    });
    
    newRow.querySelector('td:nth-child(7)').textContent = '0.00';
    newRow.querySelector('td:nth-child(10)').textContent = '0.00';
    
    totalRow.before(newRow);
    
    $(newRow).find('select').each(function() {
        const $select = $(this);
        if ($select.hasClass('customerCode')) {
            $select.select2({ placeholder: 'Search Code', allowClear: true, width: '100%' });
        } else if ($select.hasClass('customerName')) {
            $select.select2({ placeholder: 'Search Name', allowClear: true, width: '100%' });
        } else if ($select.attr('id').startsWith('SaleInvNo_')) {
            $select.select2({ placeholder: 'Search Invoice No', allowClear: true, width: '100%' });
        } else if ($select.attr('id').startsWith('PaymentMethod_')) {
            $select.select2({ placeholder: 'Select Method', allowClear: true, width: '100%' });
        } else if ($select.attr('id').startsWith('Bank')) {
            $select.select2({ placeholder: 'Select Bank', allowClear: true, width: '100%' });
        }
    });
    
    setupRowEventListeners(newRow);
    updateTotals();
    
    return false;
}

window.onload = function() {
    initializeSelect2();

    const initialRow = document.querySelector('.tablerow');
    if (initialRow) {
        setupRowEventListeners(initialRow);
    }

    const saveButton = document.querySelector('button.bg-green-600:not([onclick])');
    if (saveButton) {
        saveButton.addEventListener('click', function(e) {
            e.preventDefault();
            saveVoucher();
        });
    }

    updateTotals();
};
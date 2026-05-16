function updateDateTime() {
    const options = {
        timeZone: 'Asia/Karachi',
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    };
    const pakistanTime = new Date().toLocaleString('en-US', options);
    document.getElementById('currentDate').textContent = pakistanTime;
}

// Update time every second
updateDateTime();

function updateSelectedSalesman() {
    const select = document.getElementById('salesman');
    const selectedText = select.options[select.selectedIndex].text;
    document.getElementById('selectedSalesman').textContent = selectedText;
    document.getElementById('printSalesmanName').textContent = selectedText;
}

function filterByZone() {
    const zoneSelect = document.getElementById('zone');
    const selectedZone = zoneSelect.value.toLowerCase();
    const selectedZoneText = zoneSelect.options[zoneSelect.selectedIndex].text;
    const rows = document.querySelectorAll('table tbody tr:not(.total-row)');
    let totalBalance = 0;
    let totalOpening = 0;

    // Update print zone text
    document.getElementById('printZoneName').textContent = selectedZoneText;

    rows.forEach(row => {
        const zone = row.getAttribute('data-zone')?.toLowerCase() || '';
        if (!selectedZone || zone === selectedZone) {
            row.style.display = '';
            const balance = parseFloat(row.querySelector('.balance-column').textContent.replace(/,/g, '')) || 0;
            const opening = parseFloat(row.querySelector('.opening-column').textContent.replace(/,/g, '')) || 0;
            totalBalance += balance;
            totalOpening += opening;
        } else {
            row.style.display = 'none';
        }
    });

    // Update total
    document.getElementById('total-balance').textContent = totalBalance.toFixed(2);
    document.getElementById('total-opening').textContent = totalOpening.toFixed(2);
}
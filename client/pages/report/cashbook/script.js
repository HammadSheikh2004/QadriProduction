
function goToDashboard() {
    window.location.href = "dashboard.html"; 
}

function sendWhatsApp() {
    let phoneNumber = "+923001234567"; 
    let message = "Hello! How are you?";
    let url = `https://wa.me/${phoneNumber}?text=${encodeURIComponent(message)}`;
    window.open(url, "_blank");
}

function sendSMS() {
    let phoneNumber = "+923001234567"; 
    let message = "Hello, this is a test message!";
    window.location.href = `sms:${phoneNumber}?body=${encodeURIComponent(message)}`;
}

function printPage() {
    window.print();
}

function downloadPDF() {
    window.print(); 
}

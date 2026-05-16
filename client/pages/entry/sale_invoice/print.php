<?php
require_once('../../../../server/config/config.php');

if (!isset($_GET['bill_no'])) {
    echo "Bill number is required";
    exit;
}

$billNo = $_GET['bill_no'];

// Fetch invoice details with all related data
$query = "SELECT si.*, cd.business_name, cd.address, cd.primary_cell_no as cell_no,
                 t.transport_name, w.name as warehouse_name, e.first_name as sale_man_name
          FROM sale_invoice si
          LEFT JOIN customers_details cd ON si.customer_id = cd.customer_id
          LEFT JOIN transport t ON si.transport_id = t.id
          LEFT JOIN warehouse w ON si.warehouse_id = w.id
          LEFT JOIN employees e ON si.sale_man_id = e.id
          WHERE si.bill_no = ?";

$stmt = $pdo->prepare($query);
$stmt->execute([$billNo]);
$invoice = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$invoice) {
    echo "Invoice not found";
    exit;
}

// Fetch invoice items
$itemsQuery = "SELECT ii.*, p.name as product_name, p.code as product_code
               FROM invoice_items ii
               LEFT JOIN products p ON ii.product_id = p.id
               WHERE ii.invoice_id = ?";

$stmt = $pdo->prepare($itemsQuery);
$stmt->execute([$invoice['id']]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch company settings
$companySettings = $pdo->query("SELECT * FROM company_settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$logoPath = "../../../../server/company_files/logo/" . ($companySettings['company_logo'] ?? 'default_logo.png');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Print Invoice #<?php echo $billNo; ?></title>
    <script>
        window.invoiceData = {
            formData: <?php echo json_encode($invoice); ?>,
            rows: <?php echo json_encode($items); ?>,
            showWholeSaleColumn: <?php echo json_encode(array_reduce($items, function($carry, $item) {
                return $carry || !empty($item['whole_sale_price']);
            }, false)); ?>
        };
        window.companySettings = <?php echo json_encode($companySettings); ?>;
        window.logoPath = <?php echo json_encode($logoPath); ?>;
    </script>
    <script src="js/printInvoice.js"></script>
</head>
<body>
</body>
</html>

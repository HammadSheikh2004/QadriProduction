<?php
session_start();
require_once('../../../server/config/config.php');
require_once('../../../server/auth/auth.php');

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../server/auth/login.php');
    exit;
}

// Add database functions
function getTotalExpenses($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT COALESCE(SUM(amount), 0) as total_expenses
            FROM expense_vouchers
            WHERE MONTH(date) = MONTH(CURRENT_DATE())
            AND YEAR(date) = YEAR(CURRENT_DATE())
        ");
        
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['total_expenses'];
    } catch (PDOException $e) {
        error_log("Error calculating monthly expenses: " . $e->getMessage());
        return 0;
    }
}

function getCurrentMonthRevenue($pdo) {
    try {
        $stmt = $pdo->query("
            SELECT COALESCE(SUM(net_amount), 0) as monthly_revenue 
            FROM sale_invoice 
            WHERE MONTH(date) = MONTH(CURRENT_DATE())
            AND YEAR(date) = YEAR(CURRENT_DATE())
        ");
        return $stmt->fetch(PDO::FETCH_ASSOC)['monthly_revenue'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting monthly revenue: " . $e->getMessage());
        return 0;
    }
}

function getTotalStock($pdo) {
    try {
        $sql = "SELECT 
            (COALESCE((
                SELECT SUM(pii.ctn * pii.packing + pii.doz * 12 + pii.pcs)
                FROM purchase_item_invoice pii
                INNER JOIN purchase_invoice pi ON pii.invoice_id = pi.id
            ), 0) - 
            COALESCE((
                SELECT SUM(ii.ctn * ii.packing + ii.doz * 12 + ii.pcs)
                FROM invoice_items ii
                INNER JOIN sale_invoice si ON ii.invoice_id = si.id
            ), 0) + 
            COALESCE((
                SELECT SUM(sri.ctn * sri.packing + sri.doz * 12 + sri.pcs)
                FROM salereturn_invoice_items sri
                INNER JOIN salereturn_invoice sr ON sri.invoice_id = sr.id
            ), 0) - 
            COALESCE((
                SELECT SUM(piri.ctn * piri.packing + piri.doz * 12 + piri.pcs)
                FROM purchase_invoice_return_items piri
                INNER JOIN purchase_invoice_return pir ON piri.invoice_id = pir.id
            ), 0)) as total_stock";
        
        $stmt = $pdo->query($sql);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int)$result['total_stock'];
    } catch (PDOException $e) {
        error_log("Error calculating total stock: " . $e->getMessage());
        return 0;
    }
}

function getCustomersCount($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM customers_details WHERE business_name IS NOT NULL");
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting customers count: " . $e->getMessage());
        return 0;
    }
}

function getTotalEmployees($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM employees");
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting employees count: " . $e->getMessage());
        return 0;
    }
}

function getTotalWarehouses($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM warehouse_settings");
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting warehouses count: " . $e->getMessage());
        return 0;
    }
}

function getTotalItems($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM products");
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting items count: " . $e->getMessage());
        return 0;
    }
}

function getTotalBanks($pdo) {
    try {
        $stmt = $pdo->query("SELECT COUNT(*) as total FROM bank_info");
        return $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
    } catch (PDOException $e) {
        error_log("Error getting banks count: " . $e->getMessage());
        return 0;
    }
}

function getMonthlyExpenses($pdo) {
    try {
        $stmt = $pdo->query("
            WITH RECURSIVE months AS (
                SELECT DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') as month_start
                UNION ALL
                SELECT DATE_SUB(month_start, INTERVAL 1 MONTH)
                FROM months
                WHERE month_start > DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            )
            SELECT 
                DATE_FORMAT(months.month_start, '%M %Y') as month,
                COALESCE(SUM(pi.total_amount), 0) as total
            FROM months
            LEFT JOIN purchase_invoice pi 
                ON DATE_FORMAT(pi.date, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
            GROUP BY months.month_start
            ORDER BY months.month_start ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting monthly expenses: " . $e->getMessage());
        return [];
    }
}

function getMonthlyRevenue($pdo) {
    try {
        $stmt = $pdo->query("
            WITH RECURSIVE months AS (
                SELECT DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') as month_start
                UNION ALL
                SELECT DATE_SUB(month_start, INTERVAL 1 MONTH)
                FROM months
                WHERE month_start > DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            )
            SELECT 
                DATE_FORMAT(months.month_start, '%M %Y') as month,
                COALESCE(SUM(se.total_amt), 0) as revenue
            FROM months
            LEFT JOIN stock_entry se 
                ON DATE_FORMAT(se.date, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
                AND se.type = 'in'
            GROUP BY months.month_start
            ORDER BY months.month_start ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting monthly revenue: " . $e->getMessage());
        return [];
    }
}

function getStockTrends($pdo) {
    try {
        $stmt = $pdo->query("
            WITH RECURSIVE months AS (
                SELECT DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') as month_start
                UNION ALL
                SELECT DATE_SUB(month_start, INTERVAL 1 MONTH)
                FROM months
                WHERE month_start > DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            )
            SELECT 
                DATE_FORMAT(months.month_start, '%M %Y') as month_label,
                COALESCE(SUM(pi.quantity), 0) as stock_in,
                COALESCE(SUM(si.quantity), 0) as stock_out
            FROM months
            LEFT JOIN purchase_invoice_items pi 
                ON DATE_FORMAT(pi.created_at, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
            LEFT JOIN sale_invoice_items si
                ON DATE_FORMAT(si.created_at, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
            GROUP BY months.month_start
            ORDER BY months.month_start ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting stock trends: " . $e->getMessage());
        return [];
    }
}

function getProfitData($pdo) {
    try {
        $stmt = $pdo->query("
            WITH RECURSIVE months AS (
                SELECT DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') as month_start
                UNION ALL
                SELECT DATE_SUB(month_start, INTERVAL 1 MONTH)
                FROM months
                WHERE month_start > DATE_SUB(CURRENT_DATE, INTERVAL 6 MONTH)
            )
            SELECT 
                DATE_FORMAT(months.month_start, '%M %Y') as month_label,
                COALESCE(SUM(CASE WHEN se.type = 'in' THEN se.total_amt ELSE 0 END), 0) as revenue,
                COALESCE(SUM(ev.amount), 0) as expenses,
                COALESCE(SUM(CASE WHEN se.type = 'in' THEN se.total_amt ELSE 0 END), 0) - COALESCE(SUM(ev.amount), 0) as profit
            FROM months
            LEFT JOIN stock_entry se 
                ON DATE_FORMAT(se.date, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
            LEFT JOIN expense_vouchers ev 
                ON DATE_FORMAT(ev.date, '%Y-%m') = DATE_FORMAT(months.month_start, '%Y-%m')
            GROUP BY months.month_start
            ORDER BY months.month_start ASC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error getting profit data: " . $e->getMessage());
        return [];
    }
}

// Get statistics
$totalStock = getTotalStock($pdo);
$totalExpenses = getTotalExpenses($pdo);
$monthlyRevenue = getCurrentMonthRevenue($pdo);
$customersCount = getCustomersCount($pdo);
$totalEmployees = getTotalEmployees($pdo);
$totalWarehouses = getTotalWarehouses($pdo);
$totalItems = getTotalItems($pdo);
$totalBanks = getTotalBanks($pdo);

// Get data for graphs
$monthlyExpenses = getMonthlyExpenses($pdo);
$stockTrends = getStockTrends($pdo);
$monthlyRevenueData = getMonthlyRevenue($pdo);
$profitData = getProfitData($pdo);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modern Dashboard</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Copy all styles from reference.php -->
    <style>
        :root {
            --primary: #0f172a;
            --secondary: #1e293b;
            --accent: #3b82f6;
            --success: #22c55e;
            --danger: #ef4444;
            --warning: #f59e0b;
            --light: #f8fafc;
            --dark: #0f172a;
            --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --hover-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', sans-serif;
        }

        .layout-container {
            display: grid;
            grid-template-columns: 280px 1fr;
            min-height: 100vh;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
        }

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 24px;
        }

        .chart-card {
            background: white;
            padding: 24px;
            border-radius: 16px;
            box-shadow: var(--card-shadow);
            height: 400px;
        }

        @media (max-width: 1024px) {
            .layout-container {
                grid-template-columns: 1fr;
            }

            .sidebar {
                display: none;
            }

            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        .sidebar {
            width: 280px;
            background: linear-gradient(180deg, var(--primary) 0%, var(--secondary) 100%);
            padding: 2rem;
            position: fixed;
            height: 100vh;
            left: 0;
            top: 0;
            z-index: 100;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
            margin: 2rem 0;
        }

        .nav-item {
            margin: 0.5rem 0;
        }

        .nav-link {
            display: flex;
            align-items: center;
            padding: 0.75rem 1rem;
            color: var(--light);
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
            position: relative;
            overflow: hidden;
        }

        .nav-link:before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            height: 100%;
            width: 0;
            background: var(--accent);
            z-index: -1;
            transition: width 0.3s ease;
        }

        .nav-link:hover:before {
            width: 100%;
        }

        .nav-link.active {
            background: var(--accent);
            color: white;
        }

        .nav-link i {
            margin-right: 0.75rem;
            font-size: 1.25rem;
        }

        .content-wrapper {
            margin-left: 280px;
            padding: 2rem;
            min-height: 100vh;
            background: var(--light);
            display: grid;
            grid-template-rows: auto 1fr;
            gap: 2rem;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .charts-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .chart-card {
            background: white;
            border-radius: 1rem;
            padding: 1.5rem;
            box-shadow: var(--card-shadow);
            display: flex;
            flex-direction: column;
        }

        .chart-card h3 {
            margin-bottom: 1rem;
            color: var(--dark);
            font-size: 1.1rem;
            font-weight: 600;
        }

        .chart-container {
            flex: 1;
            min-height: 300px;
            position: relative;
        }

        @media (max-width: 1400px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 1024px) {
            .content-wrapper {
                margin-left: 0;
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }

        @media (max-width: 768px) {
            .chart-container {
                min-height: 250px;
            }
        }

        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 70px;
            background: var(--primary);
            color: var(--light);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 2rem;
            z-index: 1000;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .nav-brand {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-brand h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: var (--light);
        }

        .nav-menu {
            display: flex;
            gap: 1rem;
        }

        .nav-item {
            list-style: none;
        }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.25rem;
            color: var(--light);
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
        }

        .nav-link i {
            font-size: 1.25rem;
        }

        .nav-link:hover,
        .nav-link.active {
            background: var(--accent);
        }

        .content-wrapper {
            margin-top: 70px;
            /* Adjusted to account for top navbar */
            margin-left: 0;
            /* Remove sidebar margin */
            padding: 2rem;
        }

        /* Mobile Navigation Styles */
        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: var (--light);
            font-size: 1.5rem;
            cursor: pointer;
            padding: 0.5rem;
            color: #ffffff;
        }

        .top-navbar {
            padding: 0 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        @media (max-width: 768px) {
            .mobile-menu-btn {
                display: block;
            }

            .nav-menu {
                position: fixed;
                top: 70px;
                left: -100%;
                width: 100%;
                height: calc(100vh - 70px);
                background: var(--primary);
                flex-direction: column;
                padding: 2rem;
                transition: 0.3s ease;
            }

            .nav-menu.active {
                left: 0;
            }

            .content-wrapper {
                margin-left: 0;
                padding: 1rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }

            .charts-section {
                grid-template-columns: 1fr;
            }

            .chart-card {
                min-height: 300px;
            }
        }

        /* Improved Chart Responsiveness */
        .chart-container {
            position: relative;
            width: 100%;
            height: 100%;
        }

        @media (max-width: 480px) {
            .stat-card {
                padding: 1rem;
            }

            .stat-card h3 {
                font-size: 0.8rem;
            }

            .stat-card p {
                font-size: 1.2rem;
            }

            .chart-card {
                min-height: 250px;
            }
        }

        .dashboard-content {
            max-width: 1920px;
            margin: 0 auto;
            padding: 0 1rem;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .charts-section {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
        }

        @media (max-width: 1536px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            }
        }

        @media (max-width: 1280px) {
            .charts-section {
                grid-template-columns: 1fr;
            }

            .chart-card {
                height: 350px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
                gap: 1rem;
            }

            .chart-card {
                height: 300px;
            }

            .stat-card {
                padding: 1.25rem;
            }

            .stat-card h3 {
                font-size: 0.9rem;
            }

            .stat-card p {
                font-size: 1.25rem;
            }
        }

        @media (max-width: 480px) {
            .dashboard-content {
                padding: 0 0.5rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .stat-card {
                padding: 1rem;
            }

            .chart-card {
                height: 250px;
                padding: 1rem;
            }

            .chart-card h3 {
                font-size: 1rem;
                margin-bottom: 0.5rem;
            }
        }

        @media (hover: none) {
            .stat-card:hover {
                transform: none;
            }
        }

        .dashboard-content {
            max-width: 1920px;
            margin: 0 auto;
            padding: 1rem;
            transition: all 0.3s ease;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(600px, 1fr));
            gap: 1.5rem;
        }

        @media screen and (max-width: 1400px) {
            .charts-section {
                grid-template-columns: 1fr;
            }
        }

        @media screen and (max-width: 768px) {
            .dashboard-content {
                padding: 0.5rem;
            }

            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
                gap: 1rem;
            }

            .stat-card {
                padding: 1rem;
            }

            .stat-card h3 {
                font-size: 0.875rem;
            }

            .stat-card p {
                font-size: 1.25rem;
            }

            .chart-card {
                padding: 1rem;
                min-height: 300px;
            }

            .chart-container {
                height: 250px;
            }
        }

        @media screen and (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .chart-card {
                min-height: 250px;
            }

            .chart-card h3 {
                font-size: 0.875rem;
            }
        }

        @media (hover: none) {
            .stat-card:hover {
                transform: none;
            }
        }

        .dashboard-content {
            width: 100%;
            max-width: 1920px;
            margin: 0 auto;
            padding: 1rem;
            overflow-x: hidden;
        }

        .charts-section {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 600px), 1fr));
            gap: 1.5rem;
            width: 100%;
        }

        .chart-card {
            width: 100%;
            min-height: 350px;
        }

        .chart-container {
            width: 100%;
            height: 100%;
            position: relative;
        }

        @media (max-width: 1400px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            }
        }

        @media (max-width: 1024px) {
            .dashboard-content {
                padding: 0.75rem;
            }

            .chart-card {
                min-height: 300px;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            }

            .charts-section {
                grid-template-columns: 1fr;
            }

            .chart-card {
                min-height: 250px;
            }
        }

        @media (max-width: 480px) {
            .dashboard-content {
                padding: 0.5rem;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .nav-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            color: var(--light);
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
            border: 1px solid var(--light);
        }

        .nav-btn:hover {
            background: var(--light);
            color: var(--primary);
        }

        .nav-btn.admin {
            background: var(--accent);
            border-color: var(--accent);
        }

        .nav-btn.admin:hover {
            background: #2563eb;
            color: var(--light);
        }

        @media (max-width: 768px) {
            .nav-actions {
                position: fixed;
                bottom: 1rem;
                left: 50%;
                transform: translateX(-50%);
                background: var(--primary);
                padding: 0.5rem;
                border-radius: 0.5rem;
                box-shadow: var(--card-shadow);
            }
        }
    </style>
</head>

<body>
    <nav class="top-navbar">
        <button class="mobile-menu-btn">
            <i class="fas fa-bars"></i>
        </button>
        <div class="nav-brand">
            <h1>Dashboard</h1>
        </div>
        <ul class="nav-menu">
            <?php
            $currentPage = basename($_SERVER['PHP_SELF']);
            $navItems = [
                'dashboard.php' => ['Dashboard', 'fas fa-chart-line'],
                'setup.php' => ['Setup', 'fas fa-cog'],
                'entry.php' => ['Entry', 'fas fa-edit'],
                'reports.php' => ['Reports', 'fas fa-file-alt']
            ];
            
            foreach ($navItems as $page => $info) {
                $isActive = ($currentPage === $page) ? ' active' : '';
                echo "<li><a href='$page' class='nav-link$isActive'>
                        <i class='{$info[1]}'></i>
                        <span>{$info[0]}</span>
                      </a></li>";
            }
            ?>
        </ul>
        <div class="nav-actions">
            <?php if ($_SESSION['is_admin']): ?>
                <a href="../../../server/admin/admin_panel.php" class="nav-btn admin">
                    <i class="fas fa-user-shield"></i>
                    <span>Admin Panel</span>
                </a>
            <?php endif; ?>
            <a href="../../../server/auth/logout.php" class="nav-btn">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </div>
    </nav>

    <div class="content-wrapper">
        <div class="page-header">
            <h1>Dashboard Overview</h1>
        </div>

        <div class="dashboard-content">
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Stock</h3>
                    <p><?php echo $totalStock; ?> bags</p>
                </div>
                <div class="stat-card">
                    <h3>Monthly Expenses</h3>
                    <p>Rs. <?php echo number_format($totalExpenses, 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Monthly Revenue</h3>
                    <p>Rs. <?php echo number_format($monthlyRevenue, 2); ?></p>
                </div>
                <div class="stat-card">
                    <h3>Live Customers Count</h3>
                    <p id="customersCount"><?php echo $customersCount; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Employees</h3>
                    <p><?php echo $totalEmployees; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Warehouses</h3>
                    <p><?php echo $totalWarehouses; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Items</h3>
                    <p><?php echo $totalItems; ?></p>
                </div>
                <div class="stat-card">
                    <h3>Total Banks</h3>
                    <p><?php echo $totalBanks; ?></p>
                </div>
            </div>

            <div class="charts-section">
                <div class="chart-card">
                    <h3>Monthly Expenses & Revenue</h3>
                    <div class="chart-container">
                        <canvas id="monthlyExpensesChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3>Stock Movement Trends</h3>
                    <div class="chart-container">
                        <canvas id="stockTrendsChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3>Profit Analysis</h3>
                    <div class="chart-container">
                        <canvas id="profitChart"></canvas>
                    </div>
                </div>
                <div class="chart-card">
                    <h3>Revenue Trends</h3>
                    <div class="chart-container">
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const chartDefaults = {
            font: {
                family: "'Plus Jakarta Sans', sans-serif",
                size: 13
            },
            color: '#374151'
        };

        Chart.defaults.font = chartDefaults.font;
        Chart.defaults.color = chartDefaults.color;

        // Initialize charts with new styling...
        const monthlyExpensesChart = new Chart(document.getElementById('monthlyExpensesChart').getContext('2d'), {
            type: 'bar',
            data: {
                labels: <?php echo json_encode(array_column($monthlyExpenses, 'month')); ?>,
                datasets: [{
                    label: 'Purchase Expenses',
                    data: <?php echo json_encode(array_column($monthlyExpenses, 'total')); ?>,
                    backgroundColor: 'rgba(54, 162, 235, 0.2)',
                    borderColor: 'rgba(54, 162, 235, 1)',
                    borderWidth: 2
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        bodyFont: {
                            family: 'Plus Jakarta Sans'
                        },
                        usePointStyle: true
                    },
                    title: {
                        display: true,
                        text: 'Monthly Purchase Expenses',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => 'Rs.' + value.toLocaleString()
                        }
                    }
                }
            }
        });

        const stockTrendsChart = new Chart(document.getElementById('stockTrendsChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($stockTrends, 'month_label')); ?>,
                datasets: [
                    {
                        label: 'Purchases',
                        data: <?php echo json_encode(array_column($stockTrends, 'stock_in')); ?>,
                        borderColor: 'rgba(75, 192, 192, 1)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        tension: 0.4
                    },
                    {
                        label: 'Sales',
                        data: <?php echo json_encode(array_column($stockTrends, 'stock_out')); ?>,
                        borderColor: 'rgba(255, 99, 132, 1)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        tension: 0.4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        bodyFont: {
                            family: 'Plus Jakarta Sans'
                        },
                        usePointStyle: true
                    },
                    title: {
                        display: true,
                        text: 'Purchase vs Sales Trends',
                        font: {
                            size: 16,
                            weight: 'bold'
                        }
                    }
                }
            }
        });

        const monthlyRevenueChart = new Chart(document.getElementById('monthlyRevenueChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($monthlyRevenueData, 'month')); ?>,
                datasets: [{
                    label: 'Monthly Revenue',
                    data: <?php echo json_encode(array_column($monthlyRevenueData, 'revenue')); ?>,
                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                    borderColor: 'rgba(75, 192, 192, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        bodyFont: {
                            family: 'Plus Jakarta Sans'
                        },
                        usePointStyle: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => 'Rs.' + value.toLocaleString()
                        }
                    }
                }
            }
        });

        const profitChart = new Chart(document.getElementById('profitChart').getContext('2d'), {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($profitData, 'month_label')); ?>,
                datasets: [
                    {
                        label: 'Revenue',
                        data: <?php echo json_encode(array_column($profitData, 'revenue')); ?>,
                        borderColor: 'rgba(75, 192, 192, 1)',
                        backgroundColor: 'rgba(75, 192, 192, 0.2)',
                        borderWidth: 2,
                        fill: false
                    },
                    {
                        label: 'Expenses',
                        data: <?php echo json_encode(array_column($profitData, 'expenses')); ?>,
                        borderColor: 'rgba(255, 99, 132, 1)',
                        backgroundColor: 'rgba(255, 99, 132, 0.2)',
                        borderWidth: 2,
                        fill: false
                    },
                    {
                        label: 'Profit',
                        data: <?php echo json_encode(array_column($profitData, 'profit')); ?>,
                        borderColor: 'rgba(54, 162, 235, 1)',
                        backgroundColor: 'rgba(54, 162, 235, 0.2)',
                        borderWidth: 2,
                        fill: true
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            }
                        }
                    },
                    tooltip: {
                        backgroundColor: 'rgba(0, 0, 0, 0.8)',
                        padding: 12,
                        bodyFont: {
                            family: 'Plus Jakarta Sans'
                        },
                        usePointStyle: true
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: (value) => 'Rs.' + value.toLocaleString()
                        }
                    }
                }
            }
        });

        // Store all charts in a charts object for reference
        const charts = {
            monthlyExpenses: monthlyExpensesChart,
            stockTrends: stockTrendsChart,
            monthlyRevenue: monthlyRevenueChart,
            profit: profitChart
        };

        // Function to update customers count dynamically
        function updateCustomersCount() {
            fetch('dashboard.php?action=get_customers_count')
                .then(response => response.json())
                .then(data => {
                    document.getElementById('customersCount').textContent = data.count;
                })
                .catch(error => console.error('Error fetching customers count:', error));
        }

        // Update customers count every 10 seconds
        setInterval(updateCustomersCount, 10000);

        // Add responsive handlers
        function handleResize() {
            [monthlyExpensesChart, stockTrendsChart, monthlyRevenueChart, profitChart].forEach(chart => {
                if (chart.canvas) {
                    chart.canvas.parentNode.style.height =
                        window.innerWidth < 768 ? '300px' : '400px';
                    chart.resize();
                }
            });
        }

        window.addEventListener('resize', handleResize);
        document.addEventListener('DOMContentLoaded', handleResize);

        // Mobile Menu Handler
        document.addEventListener('DOMContentLoaded', function () {
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            const navMenu = document.querySelector('.nav-menu');

            mobileMenuBtn.addEventListener('click', () => {
                navMenu.classList.toggle('active');
            });

            // Close menu when clicking outside
            document.addEventListener('click', (e) => {
                if (!navMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                    navMenu.classList.remove('active');
                }
            });

            // Enhanced Chart Responsiveness
            function updateChartsLayout() {
                const isMobile = window.innerWidth < 768;
                const isTablet = window.innerWidth < 1024;

                Object.values(charts).forEach(chart => {
                    if (chart.canvas) {
                        const parent = chart.canvas.parentElement;
                        if (isMobile) {
                            parent.style.height = '250px';
                        } else if (isTablet) {
                            parent.style.height = '300px';
                        } else {
                            parent.style.height = '400px';
                        }
                        chart.resize();
                    }
                });
            }

            window.addEventListener('resize', updateChartsLayout);
            updateChartsLayout();
        });

        // Enhanced mobile responsiveness for charts
        function updateChartsResponsiveness() {
            const isMobile = window.innerWidth <= 768;
            const chartOptions = {
                maintainAspectRatio: false,
                responsive: true,
                plugins: {
                    legend: {
                        position: isMobile ? 'bottom' : 'top',
                        labels: {
                            boxWidth: isMobile ? 10 : 40,
                            font: {
                                size: isMobile ? 10 : 12
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        ticks: {
                            font: {
                                size: isMobile ? 10 : 12
                            }
                        }
                    },
                    x: {
                        ticks: {
                            font: {
                                size: isMobile ? 10 : 12
                            }
                        }
                    }
                }
            };

            [monthlyExpensesChart, stockTrendsChart, monthlyRevenueChart, profitChart].forEach(chart => {
                Object.assign(chart.options, chartOptions);
                chart.update();
            });
        }

        window.addEventListener('resize', updateChartsResponsiveness);
        document.addEventListener('DOMContentLoaded', updateChartsResponsiveness);

        // Update chart responsiveness
        function updateChartLayout() {
            const charts = [monthlyExpensesChart, stockTrendsChart, monthlyRevenueChart, profitChart];
            const isMobile = window.innerWidth <= 768;
            const containerWidth = document.querySelector('.chart-container').offsetWidth;

            charts.forEach(chart => {
                if (chart.canvas) {
                    const aspectRatio = isMobile ? 1.2 : 1.6;
                    chart.canvas.parentNode.style.height = `${containerWidth / aspectRatio}px`;
                    chart.resize();
                }
            });
        }

        window.addEventListener('resize', updateChartLayout);
        document.addEventListener('DOMContentLoaded', updateChartLayout);
    </script>
</body>

</html>
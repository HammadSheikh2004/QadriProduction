<?php
session_start();
include '../../../server/config/config.php';
include '../../../server/config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../server/auth/login.php');
    exit;
}

$role_id = $_SESSION['role_id'];

// Define report items
$report_items = [
    'recovery_sheet' => [
        'name' => 'Recovery Sheet',
        'description' => 'Track and manage account recoveries and collections',
        'icon' => 'fas fa-file-invoice',
        'link' => '../report/recovery_sheet/'
    ],
    'daily_sale' => [
        'name' => 'Daily Sale Report',
        'description' => 'View daily sales performance and statistics',
        'icon' => 'fas fa-chart-line',
        'link' => '../report/dailysalereport/'
    ],
    'sale_report' => [
        'name' => 'Sale Report',
        'description' => 'Analyze sales trends and performance metrics',
        'icon' => 'fas fa-chart-bar',
        'link' => '../report/sale_report/'
    ],
    'purchase_report' => [
        'name' => 'Purchase Report',
        'description' => 'Track purchase history and supplier transactions',
        'icon' => 'fas fa-shopping-basket',
        'link' => '../report/purchase_report/'
    ],
    'stock_report' => [
        'name' => 'Stock Report',
        'description' => 'Monitor inventory levels and stock movements',
        'icon' => 'fas fa-boxes',
        'link' => '../report/stock_report/'
    ],
    'customer_ledger' => [
        'name' => 'Customer Ledger Report',
        'description' => 'View customer account statements and balances',
        'icon' => 'fas fa-book-reader',
        'link' => '../report/all_customer_ledger/'
    ],
    'customer_individual' => [
        'name' => 'Customer Individual Ledger',
        'description' => 'Detailed transaction history for individual customers',
        'icon' => 'fas fa-user-clock',
        'link' => '../report/indivisual_customer_ledger/'
    ],
    'vendor_ledger' => [
        'name' => 'Vendor Ledger Report',
        'description' => 'Track vendor account statements and payments',
        'icon' => 'fas fa-truck',
        'link' => '../report/all_vendor_ledger/'
    ],
    'vendor_individual' => [
        'name' => 'Vendor Individual Ledger',
        'description' => 'Detailed transaction history for individual vendors',
        'icon' => 'fas fa-user-tie',
        'link' => '../report/indivisual_vendor_ledger/'
    ],
    'cashbook' => [
        'name' => 'Cashbook',
        'description' => 'Monitor cash inflows and outflows',
        'icon' => 'fas fa-cash-register',
        'link' => '../report/cashbook/'
    ],
    'income_statement' => [
        'name' => 'Income Statement',
        'description' => 'View profit and loss statement',
        'icon' => 'fas fa-file-invoice-dollar',
        'link' => '../report/profit-and-loss/'
    ],
    'trial_balance' => [
        'name' => 'Trial Balance',
        'description' => 'Check account balances and reconciliation',
        'icon' => 'fas fa-balance-scale',
        'link' => '../report/trial_balance.php'
    ],
    'customer_aging' => [
        'name' => 'Customer Aging',
        'description' => 'Analyze customer payment trends and dues',
        'icon' => 'fas fa-clock',
        'link' => '../report/customer_aging/'
    ],
    'vendor_aging' => [
        'name' => 'Vendor Aging',
        'description' => 'Track seller payment history and dues',
        'icon' => 'fas fa-user-clock',
        'link' => '../report/vendor_aging/'
    ],
    'balance_sheet' => [
        'name' => 'Balance Sheet',
        'description' => 'View company assets, liabilities, and equity',
        'icon' => 'fas fa-file-alt',
        'link' => '../report/balance_sheet.php'
    ],
    'short_item_list' => [
        'name' => 'Short Item List',
        'description' => 'Quick overview of items with low stock levels',
        'icon' => 'fas fa-list-alt',
        'link' => '../report/short_item_list/index.html'
    ],
    'profit_and_loss' => [
        'name' => 'Short Item List',
        'description' => 'Quick overview of items with low stock levels',
        'icon' => 'fas fa-list-alt',
        'link' => '../report/profit-and-loss/'
    ],
    'daybook' => [
        'name' => 'DayBook',
        'description' => 'Quick overview of items with low stock levels',
        'icon' => 'fas fa-list-alt',
        'link' => '../report/daybook/'
    ]
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--light);
            min-height: 100vh;
        }

        .top-navbar {
            background-color: var(--primary);
            color: white;
            padding: 1rem 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: var(--card-shadow);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
        }

        .top-navbar .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
        }

        .top-navbar .nav-brand h1 {
            margin: 0;
            font-size: 1.5rem;
            font-weight: 700;
        }

        .top-navbar .nav-menu {
            list-style: none;
            display: flex;
            gap: 1rem;
        }

        .top-navbar .nav-menu li a {
            color: white;
            text-decoration: none;
            font-size: 1rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            transition: background 0.3s ease;
        }

        .top-navbar .nav-menu li a:hover {
            background: var(--accent);
        }

        .top-navbar .nav-actions {
            display: flex;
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

        .content-wrapper {
            padding: 5rem 2rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 2rem;
        }

        .page-header h1 {
            font-size: 2rem;
            font-weight: 700;
            color: var(--dark);
        }

        .report-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            padding: 1rem;
        }

        .report-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .report-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
        }

        .report-card i {
            font-size: 2.5rem;
            color: var(--accent);
            margin-bottom: 1rem;
        }

        .report-card h2 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .report-card p {
            color: #64748b;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .btn-report {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background-color: var(--accent);
            color: white;
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .btn-report:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .report-cards {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 0.5rem;
            }

            .report-card {
                padding: 1.5rem;
            }

            .report-card i {
                font-size: 2rem;
            }

            .report-card h2 {
                font-size: 1.125rem;
            }

            .top-navbar .mobile-menu-btn {
                display: block;
            }

            .top-navbar .nav-menu {
                display: none;
                flex-direction: column;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: var(--primary);
                box-shadow: var(--card-shadow);
            }

            .top-navbar .nav-menu.active {
                display: flex;
            }

            .top-navbar .nav-menu li {
                width: 100%;
            }

            .top-navbar .nav-menu li a {
                width: 100%;
                padding: 1rem;
                text-align: center;
            }
        }

        .nav-menu .nav-link {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            min-width: 120px;
            padding: 0.75rem 1.25rem;
            color: var(--light);
            text-decoration: none;
            border-radius: 0.5rem;
            transition: all 0.3s ease;
            font-size: 1rem;
            font-weight: 500;
            justify-content: center;
        }

        .nav-menu .nav-link i {
            font-size: 1.1rem;
        }

        .nav-menu .nav-link.active {
            background: var(--accent);
            color: white;
        }

        @media (max-width: 768px) {
            .nav-menu .nav-link {
                min-width: 100%;
                justify-content: center;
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
            <h1>Reports</h1>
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
            <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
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
            <h1></h1>
        </div>

        <div class="report-cards">
            <?php foreach ($report_items as $key => $item):
                if (hasPermission($pdo, $role_id, 'Reports', $key)): ?>
                    <div class="report-card">
                        <i class="<?= $item['icon'] ?>"></i>
                        <h2><?= $item['name'] ?></h2>
                        <p><?= $item['description'] ?></p>
                        <a href="<?= $item['link'] ?>" class="btn-report"> View Report</a>
                    </div>
                <?php endif;
            endforeach; ?>
        </div>
    </div>

    <script>
        const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
        const navMenu = document.querySelector('.nav-menu');

        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });
    </script>
</body>

</html>
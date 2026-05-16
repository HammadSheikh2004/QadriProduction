<?php
session_start();
include '../../../server/config/config.php';
include '../../../server/config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../server/auth/login.php');
    exit;
}

$role_id = $_SESSION['role_id'];

// Define entry items
$entry_items = [
    'sale_invoice' => [
        'name' => 'Sale Invoice',
        'description' => 'Create and manage sales invoices and transactions',
        'icon' => 'fas fa-file-invoice-dollar',
        'link' => '../entry/sale_invoice/'
    ],
    'sale_return' => [
        'name' => 'Sale Return Invoice',
        'description' => 'Process and manage sales returns and refunds',
        'icon' => 'fas fa-undo-alt',
        'link' => '../entry/sale_return/'
    ],
    'pos_bill' => [
        'name' => 'POS Sales Bill',
        'description' => 'Generate and manage point of sale transactions',
        'icon' => 'fas fa-cash-register',
        'link' => '../entry/pos/pos_bill.php'
    ],
    'purchase_invoice' => [
        'name' => 'Purchase Invoice',
        'description' => 'Record and track purchase transactions',
        'icon' => 'fas fa-shopping-cart',
        'link' => '../entry/purchase_invoice/'
    ],
    'purchase_return' => [
        'name' => 'Purchase Return Invoice',
        'description' => 'Manage returns to vendors and suppliers',
        'icon' => 'fas fa-truck-loading',
        'link' => '../entry/purchase_return/'
    ],
    'receive_voucher' => [
        'name' => 'Receive Voucher',
        'description' => 'Process incoming payments and receipts',
        'icon' => 'fas fa-hand-holding-usd',
        'link' => '../accounts/vouchers/receive_voucher/receive_voucher.php'
    ],
    'receive_voucher2' => [
        'name' => 'Receive Voucher 2',
        'description' => 'Alternative receipt processing system',
        'icon' => 'fas fa-money-bill-wave',
        'link' => '../accounts/vouchers/receive_voucher2/'
    ],
    'payment_voucher' => [
        'name' => 'Payment Voucher',
        'description' => 'Record and track outgoing payments',
        'icon' => 'fas fa-money-check-alt',
        'link' => '../accounts/vouchers/payment_voucher/payment_voucher.php'
    ],
    'journal_voucher' => [
        'name' => 'Journal Voucher',
        'description' => 'Manage journal entries and adjustments',
        'icon' => 'fas fa-book',
        'link' => '../accounts/vouchers/journal_voucher/journal_voucher.php'
    ],
    'expense_voucher' => [
        'name' => 'Expense Voucher',
        'description' => 'Track and record business expenses',
        'icon' => 'fas fa-receipt',
        'link' => '../accounts/vouchers/expense_voucher/expns.php'
    ],
    'employee_entry' => [
        'name' => 'Employee Entry',
        'description' => 'Manage employee records and information',
        'icon' => 'fas fa-user-tie',
        'link' => '../entry/employees/manage_employees.php'
    ],
    'production' => [
        'name' => 'Production',
        'description' => 'Manage employee records and information',
        'icon' => 'fas fa-user-tie',
        'link' => '../entry/production/'
    ],
    'bom' => [
        'name' => 'Bill Of Material',
        'description' => 'Manage employee records and information',
        'icon' => 'fas fa-user-tie',
        'link' => '../entry/bom/'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>entry</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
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

        .entry-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            padding: 1rem;
        }

        .entry-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .entry-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
        }

        .entry-card i {
            font-size: 2.5rem;
            color: var(--accent);
            margin-bottom: 1rem;
        }

        .entry-card h2 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .entry-card p {
            color: #64748b;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .btn-entry {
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

        .btn-entry:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .entry-cards {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 0.5rem;
            }

            .entry-card {
                padding: 1.5rem;
            }

            .entry-card i {
                font-size: 2rem;
            }

            .entry-card h2 {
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
            <h1>entry</h1>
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

        <div class="entry-cards">
            <?php foreach ($entry_items as $key => $item):
                if (hasPermission($pdo, $role_id, 'Entry', $key)): ?>
                    <div class="entry-card">
                        <i class="<?= $item['icon'] ?>"></i>
                        <h2><?= $item['name'] ?></h2>
                        <p><?= $item['description'] ?></p>
                        <a href="<?= $item['link'] ?>" class="btn-entry"> Open Form</a>
                    </div>
            <?php endif;
            endforeach; ?>
        </div>
    </div>

    <script>
        // Ctrl + N shortcut
        window.addEventListener("keydown", function(event) {
            console.log(event)
            if (event.ctrlKey && event.key.toLowerCase() === "m") {
                event.preventDefault();
                window.location.href = "../../../client/pages/invoice_hold/index.php";
            }
        });

        document.addEventListener('DOMContentLoaded', function() {
            // Nav menu toggle
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            const navMenu = document.querySelector('.nav-menu');

            if (mobileMenuBtn && navMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    navMenu.classList.toggle('active');
                });

                document.addEventListener('click', (e) => {
                    if (!navMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                        navMenu.classList.remove('active');
                    }
                });
            }

            // Sidebar toggle
            const mobileSidebar = document.querySelector('.mobile-sidebar');
            const sidebarClose = document.querySelector('.sidebar-close');
            const overlay = document.querySelector('.overlay');

            if (mobileMenuBtn && mobileSidebar && sidebarClose && overlay) {
                mobileMenuBtn.addEventListener('click', () => {
                    mobileSidebar.classList.add('active');
                    overlay.classList.add('active');
                    document.body.style.overflow = 'hidden';
                });

                function closeSidebar() {
                    mobileSidebar.classList.remove('active');
                    overlay.classList.remove('active');
                    document.body.style.overflow = '';
                }

                sidebarClose.addEventListener('click', closeSidebar);
                overlay.addEventListener('click', closeSidebar);

                window.addEventListener('resize', () => {
                    if (window.innerWidth > 768) {
                        closeSidebar();
                    }
                });
            }
        });
    </script>

</body>

</html>
<?php
session_start();
include '../../../server/config/config.php';
include '../../../server/config/permissions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../../../server/auth/login.php');
    exit;
}

$role_id = $_SESSION['role_id'];

// Define setup items
$setup_items = [
    'company_setup' => [
        'name' => 'Company Setup',
        'description' => 'Configure company profile, contact information, and business settings',
        'icon' => 'fas fa-building',
        'link' => '../setup/companysetup/index.php'
    ],
    'chart_of_accounts' => [
        'name' => 'Chart of Accounts',
        'description' => 'Set up and organize financial accounts hierarchy and structure',
        'icon' => 'fas fa-sitemap',
        'link' => '../setup/coa/index.php'
    ],
    'bank_setup' => [
        'name' => 'Bank Setup',
        'description' => 'Manage bank accounts, branches, and banking information',
        'icon' => 'fas fa-university',
        'link' => '../setup/banksetup/index.php'
    ],
    'customer_setup' => [
        'name' => 'Customer Setup',
        'description' => 'Add and manage customer profiles, credit limits, and contacts',
        'icon' => 'fas fa-users',
        'link' => '../setup/customersetup/index.php'
    ],
    'vendor_setup' => [
        'name' => 'Vendor Setup',
        'description' => 'Manage supplier information, payment terms, and vendor categories',
        'icon' => 'fas fa-truck',
        'link' => '../setup/vendorsetup/index.php'
    ],
    'item_setup' => [
        'name' => 'Item Setup',
        'description' => 'Configure products, pricing, and inventory management settings',
        'icon' => 'fas fa-box',
        'link' => '../setup/itemsetup/'
    ],
    'item_category' => [
        'name' => 'Item Category Setup',
        'description' => 'Organize products into main categories and classifications',
        'icon' => 'fas fa-tags',
        'link' => '../setup/itemcategory/index.php'
    ],
    'item_subcategory' => [ // Changed from 'item_sub_category' to match the permission key
        'name' => 'Item Sub Category Setup',
        'description' => 'Define detailed product subcategories and groupings',
        'icon' => 'fas fa-tag',
        'link' => '../setup/itemsubcategory/index.php'
    ],
    'zone_setup' => [
        'name' => 'Zone Setup',
        'description' => 'Configure geographical zones and delivery regions',
        'icon' => 'fas fa-map-marked-alt',
        'link' => '../setup/zonesetup/index.php'
    ],
    'transport_setup' => [
        'name' => 'Transport Setup',
        'description' => 'Manage vehicles, routes, and transportation settings',
        'icon' => 'fas fa-truck-moving',
        'link' => '../setup/transportsetup/index.php'
    ],
    'warehouse_setup' => [
        'name' => 'Warehouse Setup',
        'description' => 'Configure storage locations, racks, and warehouse management',
        'icon' => 'fas fa-warehouse',
        'link' => '../setup/warehousesetup/index.php'
    ],
    'batch_setup' => [
        'name' => 'Batch Setup',
        'description' => 'Manage product batches, expiry dates, and batch tracking',
        'icon' => 'fas fa-boxes',
        'link' => '../setup/batchsetup/index.php'
    ],
    'branch' => [
        'name' => 'Branch Setup',
        'description' => 'Manage product batches, expiry dates, and batch tracking',
        'icon' => 'fas fa-store',
        'link' => '../setup/branch/index.php'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup</title>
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

        .setup-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            padding: 1rem;
        }

        .setup-card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            text-align: center;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .setup-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--hover-shadow);
        }

        .setup-card i {
            font-size: 2.5rem;
            color: var(--accent);
            margin-bottom: 1rem;
        }

        .setup-card h2 {
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.25rem;
            font-weight: 600;
        }

        .setup-card p {
            color: #64748b;
            margin-bottom: 1.5rem;
            font-size: 0.875rem;
            line-height: 1.5;
        }

        .btn-setup {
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

        .btn-setup:hover {
            background-color: #2563eb;
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .setup-cards {
                grid-template-columns: 1fr;
                gap: 1rem;
                padding: 0.5rem;
            }

            .setup-card {
                padding: 1.5rem;
            }

            .setup-card i {
                font-size: 2rem;
            }

            .setup-card h2 {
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
            color: var (--light);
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
            <h1>Setup</h1>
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

        <div class="setup-cards">
            <?php foreach ($setup_items as $key => $item):
                if (hasPermission($pdo, $role_id, 'Setup', $key)): ?>
                    <div class="setup-card">
                        <i class="<?= $item['icon'] ?>"></i>
                        <h2><?= $item['name'] ?></h2>
                        <p><?= $item['description'] ?></p>
                        <a href="<?= $item['link'] ?>" class="btn-setup">Open Setup</a>
                    </div>
                <?php endif;
            endforeach; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const mobileMenuBtn = document.querySelector('.mobile-menu-btn');
            const navMenu = document.querySelector('.nav-menu');

            if (mobileMenuBtn && navMenu) {
                mobileMenuBtn.addEventListener('click', () => {
                    navMenu.classList.toggle('active');
                });

                // Close menu when clicking outside
                document.addEventListener('click', (e) => {
                    if (!navMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                        navMenu.classList.remove('active');
                    }
                });
            }

            // Close menu on window resize
            window.addEventListener('resize', () => {
                if (window.innerWidth > 768 && navMenu) {
                    navMenu.classList.remove('active');
                }
            });
        });
    </script>

</body>

</html>
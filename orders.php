<?php
require_once 'config.php';


session_start();

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'admin') {
    header("Location: login.php");
    exit();
}


$sql = "SELECT o.order_id, o.order_add, o.order_finaltotal, o.order_status,
               u.user_name, u.user_email
        FROM `order` o
        JOIN `user` u ON o.user_id = u.user_id
        ORDER BY o.order_add DESC
        LIMIT 10"; 

$result = $conn->query($sql);


$stats_sql = "SELECT 
                COUNT(*) as total_orders,
                SUM(order_finaltotal) as total_revenue,
                SUM(CASE WHEN order_status = 'delivered' THEN 1 ELSE 0 END) as delivered_orders
              FROM `order`";
$stats = $conn->query($stats_sql)->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Orders Dashboard - Golden Fry Oil</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
    :root {
        --primary: #4e73df; 
        --success: #1cc88a;
        --info: #36b9cc; 
        --warning: #f6c23e; 
        --danger: #e74a3b; 
        --secondary: #858796; 
        --light: #f8f9fc; 
        --dark: #5a5c69; 
    }

    body {
        font-family: 'Nunito', -apple-system, BlinkMacSystemFont, sans-serif;
        background-color: #f8f9fc;
        margin: 0;
        padding: 0;
    }


    .dashboard-container {
        display: grid;
        grid-template-columns: 250px 1fr; 
        min-height: 100vh; 
    }

    /* الشريط الجانبي */
    .sidebar {
        background: linear-gradient(180deg, var(--primary) 0%, #224abe 100%); 
        color: white; 
        padding: 20px 0;
    }

    .sidebar-brand {
        text-align: center; 
        padding: 1.5rem;
        font-weight: 800; 
        font-size: 1.2rem; 
        color: rgba(255,255,255,.8); 
    }

    .sidebar-divider {
        border-top: 1px solid rgba(255,255,255,.15); 
        margin: 1rem 0; 
    }

    .sidebar-item {
        padding: 1rem;
        color: rgba(255,255,255,.8);
        transition: all 0.3s;
    }

    .sidebar-item:hover, .sidebar-item.active {
        color: white; 
        background: rgba(255,255,255,.1);
    }

    .sidebar-item i {
        margin-right: 10px; 
    }

    .dashboard-window {
        position: fixed; 
        top: 50px; 
        left: 280px; 
        width: calc(100% - 300px); 
        height: calc(100vh - 100px);
        background: white;
        border-radius: 8px;
        box-shadow: 0 0.5rem 1.75rem 0 rgba(58, 59, 69, 0.25); 
        overflow: hidden;
        transition: all 0.5s ease-in-out; 
        z-index: 999;
        display: flex; 
        flex-direction: column; 
    }

    .dashboard-window.minimized {
        width: 250px; 
        height: 45px; 
        bottom: 20px; 
        right: 20px;
        left: auto; 
        top: auto; 
        border-bottom-left-radius: 8px;
        border-bottom-right-radius: 8px;
        box-shadow: 0 0.25rem 0.5rem rgba(0, 0, 0, 0.2);
    }

    .dashboard-controls {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px 20px;
        background-color: var(--primary);
        color: white;
        border-top-left-radius: 8px;
        border-top-right-radius: 8px;
        cursor: grab;
        flex-shrink: 0;
    }

    .dashboard-controls h2 {
        margin: 0;
        font-size: 1.2rem;
    }

    .dashboard-controls button {
        background: none;
        border: none;
        color: white;
        font-size: 1.5rem;
        cursor: pointer;
        padding: 5px;
        transition: opacity 0.3s;
    }

    .dashboard-controls button:hover {
        opacity: 0.8;
    }

    
    .main-content-scrollable { 
        flex-grow: 1;
        overflow-y: auto; 
        padding: 20px; 
    }


    .dashboard-window.minimized .main-content-scrollable,
    .dashboard-window.minimized .stats-cards,
    .dashboard-window.minimized .orders-card {
        display: none;
    }



    /* بطاقات الإحصائيات */
    .stats-cards {
        display: grid;  
        grid-template-columns: repeat(4, 1fr);  
        gap: 20px;      
        margin-bottom: 30px;            
    }

    .stat-card {
        background: white;  
        border-radius: 8px; 
        padding: 20px;  
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15); 
        border-left: 4px solid; 
    }

    .stat-card.primary { border-color: var(--primary); }    
    .stat-card.success { border-color: var(--success); }    
    .stat-card.info { border-color: var(--info); }  
    .stat-card.warning { border-color: var(--warning); }    

    .stat-card h3 {
        color: var(--secondary);    
        font-size: 0.9rem;  
        text-transform: uppercase;  
        margin-bottom: 10px;    
    }

    .stat-card .value {
        font-size: 1.5rem;  
        font-weight: 700;   
        margin-bottom: 5px;     
    }

    .stat-card .progress {
        height: 10px;   
        background: #e9ecef;    
        border-radius: 5px;     
        margin-top: 10px;   
    }

    .stat-card .progress-bar {
        height: 100%;   
        border-radius: 5px;     
        background-color: var(--primary);   
    }

    /* جدول الطلبات */
    .orders-card {
        background: white;  
        border-radius: 8px;     
        box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);     
        padding: 20px;  
        margin-bottom: 30px;    
    }

    .orders-card h2 {
        color: var(--dark);     
        margin-bottom: 20px;    
    }

    .table-responsive {
        overflow-x: auto;                   
    }

    table {
        width: 100%;
        border-collapse: collapse; 
    }

    th, td {
        padding: 12px 15px; 
        text-align: left; 
        border-bottom: 1px solid #e3e6f0; 
    }

    th {
        background-color: #f8f9fc; 
        color: var(--dark); 
        font-weight: 700; 
    }

    tr:hover {
        background-color: #f8f9fc; 
    }

    /* أزرار الحالة */
    .status-badge {
        padding: 5px 10px; 
        border-radius: 20px;
        font-size: 0.8rem; 
        font-weight: 700; 
        display: inline-block; 
    }

    .status-pending { background: #fff3cd; color: #856404; }
    .status-processing { background: #cce5ff; color: #004085; }
    .status-shipped { background: #e2e3e5; color: #383d41; } 
    .status-delivered { background: #d4edda; color: #155724; } 
    .status-cancelled { background: #f8d7da; color: #721c24; } 

    /* الأزرار */
    .btn {
        padding: 5px 10px; 
        border-radius: 4px; 
        font-size: 0.8rem; 
        cursor: pointer; 
        border: none; 
        color: white;
    }

    .btn-view { background: var(--primary); } 
    .btn-edit { background: var(--info); } 
    .btn-invoice { background: var(--success); }

    .btn:hover {
        opacity: 0.9; 
    }
    </style>
</head>
<body>
   <div class="dashboard-container" id="dashboardContainer">
        <div class="sidebar">
            <div class="sidebar-brand">
                <i class="fas fa-oil-can"></i> Golden Fry Oil
            </div>
            <div class="sidebar-divider"></div>

            <div class="sidebar-item">
                <a href="dashboard.php" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-tachometer-alt"></i> Dashboard
                </a>
            </div>

            <div class="sidebar-item">
                <a href="product.php" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-box"></i> Products
                </a>
            </div>

            <div class="sidebar-item active">
                <a href="orders.php" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-shopping-cart"></i> Orders
                </a>
            </div>

            <div class="sidebar-item">
                <a href="users.html" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-users"></i> Users
                </a>
            </div>

            <div class="sidebar-item">
                <a href="setting.html" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-cog"></i> Settings
                </a>
            </div>

            <div class="sidebar-divider"></div>

            <div class="sidebar-item">
                <a href="page.php" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-external-link-alt"></i> View Site
                </a>
            </div>

            <div class="sidebar-item">
                <a href="logout.php" style="color: inherit; text-decoration: none;">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>

        <button id="sidebar-toggle" class="sidebar-toggle">
            <i class="fas fa-bars"></i>
        </button>

        <div class="dashboard-window" id="ordersDashboardWindow">
            <div class="dashboard-controls">
                <h2>Orders Dashboard</h2>
                <button id="toggleDashboardBtn">
                    <i class="fas fa-minus"></i> </button>
            </div>
            <div class="main-content-scrollable">
                <div class="stats-cards">
                    <div class="stat-card primary">
                        <h3>Total Products</h3>
                        <div class="value">8</div> <div>12% this month</div> <div class="progress">
                            <div class="progress-bar" style="width: 12%"></div>
                        </div>
                    </div>

                    <div class="stat-card success">
                        <h3>Total Users</h3>
                        <div class="value">25</div> <div>6.3% this month</div> <div class="progress">
                            <div class="progress-bar" style="width: 6.3%"></div>
                        </div>
                    </div>

                    <div class="stat-card info">
                        <h3>Total Orders</h3>
                        <div class="value"><?= $stats['total_orders'] ?? 0 ?></div> <div>12% this month</div> <div class="progress">
                            <div class="progress-bar" style="width: 12%"></div>
                        </div>
                    </div>

                    <div class="stat-card warning">
                        <h3>Total Revenue</h3>
                        <div class="value">$<?= number_format($stats['total_revenue'] ?? 0, 2) ?></div> <div>24% this month</div> <div class="progress">
                            <div class="progress-bar" style="width: 24%"></div>
                        </div>
                    </div>
                </div>

                <div class="orders-card">
                    <h2>Recent Orders</h2>

                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Order ID</th> <th>Customer</th> <th>Date</th> <th>Amount</th> <th>Status</th> <th>Actions</th> </tr>
                            </thead>
                            <tbody>
                                <?php if ($result && $result->num_rows > 0): /* */?>
                                    <?php while ($row = $result->fetch_assoc()): /* */?>
                                        <tr>
                                            <td>#<?= $row['order_id'] ?></td> <td><?= htmlspecialchars($row['user_name']) ?></td> <td><?= date("M d, Y", strtotime($row['order_add'])) ?></td> <td>$<?= number_format($row['order_finaltotal'], 2) ?></td> <td>
                                                <span class="status-badge status-<?= strtolower($row['order_status']) ?>"> <?= ucfirst($row['order_status']) ?> </span>
                                            </td>
                                            <td>
                                                <button class="btn btn-view" onclick="window.location.href='order_details.php?order_id=<?= $row['order_id'] ?>'"> <i class="fas fa-eye"></i> View </button>
                                                <button class="btn btn-edit edit-btn" data-order="<?= $row['order_id'] ?>"> <i class="fas fa-edit"></i> Edit </button>
                                                <button class="btn btn-invoice" onclick="window.location.href='generate_invoice.php?order_id=<?= $row['order_id'] ?>'"> <i class="fas fa-file-invoice"></i> Invoice </button>
                                            </td>
                                        </tr>
                                    <?php endwhile; /* */?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6">No orders found</td> </tr>
                                <?php endif; /* */?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="status-modal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:1000; justify-content:center; align-items:center;"> <div style="background:white; padding:30px; border-radius:10px; width:400px; box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);">
            <h2 style="margin-top:0; color:var(--dark);">Edit Order Status</h2>
            <div style="margin:20px 0;">
                <label style="display:block; margin-bottom:8px; color:var(--secondary);">Select Status:</label>
                <select id="status-select" style="width:100%; padding:10px; border:1px solid #d1d3e2; border-radius:4px;"> <option value="pending">Pending</option>
                    <option value="processing">Processing</option>
                    <option value="shipped">Shipped</option>
                    <option value="delivered">Delivered</option>
                    <option value="cancelled">Cancelled</option> </select>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;"> <button id="cancel-btn" style="padding:8px 16px; background:#e74a3b; color:white; border:none; border-radius:4px; cursor:pointer;">Cancel</button> <button id="save-btn" style="padding:8px 16px; background:#1cc88a; color:white; border:none; border-radius:4px; cursor:pointer;">Save Changes</button> </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function() {

        let currentOrderId = null;
        let currentStatusBadge = null;

        document.querySelectorAll('.edit-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                currentOrderId = this.getAttribute('data-order'); 
                currentStatusBadge = this.closest('tr').querySelector('.status-badge'); 
                const currentStatus = currentStatusBadge.textContent.trim().toLowerCase(); 

                const modal = document.getElementById('status-modal'); 
                const statusSelect = document.getElementById('status-select'); 

                statusSelect.value = currentStatus; 
                modal.style.display = 'flex'; 
            });
        });

        document.getElementById('cancel-btn').addEventListener('click', function() {
            document.getElementById('status-modal').style.display = 'none'; 
        });

        document.getElementById('save-btn').addEventListener('click', function() {
            const newStatus = document.getElementById('status-select').value; 

            
            currentStatusBadge.className = `status-badge status-${newStatus}`; 
            currentStatusBadge.textContent = newStatus.charAt(0).toUpperCase() + newStatus.slice(1); 

            
            fetch('update_order_status.php', {
                method: 'POST', 
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded', 
                },
                body: `order_id=${currentOrderId}&status=${newStatus}` 
            })
            .then(response => response.text()) 
            .then(data => {
                console.log('Status updated:', data); 
                document.getElementById('status-modal').style.display = 'none'; 
                alert('Order status updated successfully!');
            })
            .catch(error => {
                console.error('Error:', error); 
                alert('Error updating order status'); 
            });
        });


        const sidebarToggleBtn = document.getElementById('sidebar-toggle');
        const dashboardContainer = document.getElementById('dashboardContainer');
        const mainContent = document.getElementById('mainContent'); 

        sidebarToggleBtn.addEventListener('click', function() {
            dashboardContainer.classList.toggle('sidebar-collapsed');

           
            const sidebarToggleIcon = sidebarToggleBtn.querySelector('i');
            if (dashboardContainer.classList.contains('sidebar-collapsed')) {
                sidebarToggleIcon.classList.remove('fa-bars');
                sidebarToggleIcon.classList.add('fa-arrow-right'); 
            } else {
                sidebarToggleIcon.classList.remove('fa-arrow-right');
                sidebarToggleIcon.classList.add('fa-bars'); 
            }
        });


    });
    </script>
</body>
</html>
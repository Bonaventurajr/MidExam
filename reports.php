<?php
// reports.php - Reports Page
require_once 'config.php';
session_start();

// Set default date range
$start_date = date('Y-m-01'); // First day of current month
$end_date = date('Y-m-t');    // Last day of current month

// Handle date filter
if (isset($_GET['filter'])) {
    $start_date = $_GET['start_date'];
    $end_date = $_GET['end_date'];
}

// Get Sales Report
$sales_sql = "SELECT 
                co.order_number,
                co.customer_ref,
                co.order_date,
                co.total,
                COUNT(od.id) as item_count
              FROM customer_order co
              LEFT JOIN order_detail od ON co.id = od.order_id
              WHERE co.order_date BETWEEN ? AND ?
              GROUP BY co.id
              ORDER BY co.order_date DESC";
              
$sales_stmt = $conn->prepare($sales_sql);
$sales_stmt->bind_param("ss", $start_date, $end_date);
$sales_stmt->execute();
$sales_result = $sales_stmt->get_result();

// Get Work Order Report
$work_sql = "SELECT 
                wo.work_order_no,
                wo.client,
                wo.work_date,
                wo.finish_date,
                wo.total_days,
                COUNT(wod.id) as material_count
              FROM work_order wo
              LEFT JOIN work_order_detail wod ON wo.id = wod.work_order_id
              WHERE wo.work_date BETWEEN ? AND ?
              GROUP BY wo.id
              ORDER BY wo.work_date DESC";
              
$work_stmt = $conn->prepare($work_sql);
$work_stmt->bind_param("ss", $start_date, $end_date);
$work_stmt->execute();
$work_result = $work_stmt->get_result();

// Calculate totals
$total_sales = 0;
$total_work_orders = 0;
$total_work_days = 0;

while ($sale = $sales_result->fetch_assoc()) {
    $total_sales += $sale['total'];
}
$sales_result->data_seek(0); // Reset pointer

while ($work = $work_result->fetch_assoc()) {
    $total_work_orders++;
    $total_work_days += $work['total_days'];
}
$work_result->data_seek(0); // Reset pointer
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .report-header {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        
        .stat-card h3 {
            margin-bottom: 10px;
            font-size: 18px;
            opacity: 0.9;
        }
        
        .stat-card .stat-number {
            font-size: 32px;
            font-weight: bold;
            margin: 10px 0;
        }
        
        .date-filter {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .date-filter form {
            display: flex;
            gap: 15px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        
        .date-filter .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .export-buttons {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .report-section {
            margin-bottom: 40px;
        }
        
        .report-section h2 {
            color: #333;
            border-bottom: 2px solid #007bff;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Reports Dashboard</h1>
            <nav class="nav-menu">
                <a href="customer_order.php">Sales Order</a>
                <a href="work_order.php">Work Order</a>
                <a href="products.php">Manage Products</a>
                <a href="materials.php">Manage Materials</a>
                <a href="reports.php">Reports</a>
            </nav>
        </div>

        <!-- Statistics Cards -->
        <div class="report-header">
            <div class="stat-card">
                <h3>Total Sales</h3>
                <div class="stat-number">Rp <?php echo number_format($total_sales, 0, ',', '.'); ?></div>
                <p><?php echo date('F Y', strtotime($start_date)); ?></p>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                <h3>Work Orders</h3>
                <div class="stat-number"><?php echo $total_work_orders; ?></div>
                <p>Total orders in period</p>
            </div>
            
            <div class="stat-card" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                <h3>Work Days</h3>
                <div class="stat-number"><?php echo $total_work_days; ?></div>
                <p>Total days in period</p>
            </div>
        </div>

        <!-- Date Filter -->
        <div class="date-filter">
            <form method="GET" action="">
                <div class="form-group">
                    <label>Start Date</label>
                    <input type="date" name="start_date" class="form-control" 
                           value="<?php echo $start_date; ?>" required>
                </div>
                <div class="form-group">
                    <label>End Date</label>
                    <input type="date" name="end_date" class="form-control" 
                           value="<?php echo $end_date; ?>" required>
                </div>
                <button type="submit" name="filter" class="btn btn-primary">Filter</button>
                <button type="button" class="btn btn-secondary" 
                        onclick="window.location.href='reports.php'">Reset</button>
            </form>
            
            <div class="export-buttons">
                <button class="btn btn-success" onclick="exportToExcel()">Export to Excel</button>
                <button class="btn btn-info" onclick="window.print()">Print Report</button>
            </div>
        </div>

        <!-- Sales Report -->
        <div class="report-section">
            <h2>Sales Order Report</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Order No</th>
                            <th>Customer</th>
                            <th>Date</th>
                            <th>Items</th>
                            <th>Total Amount</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($sales_result->num_rows > 0): ?>
                            <?php while ($row = $sales_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['order_number']; ?></td>
                                    <td><?php echo htmlspecialchars($row['customer_ref']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['order_date'])); ?></td>
                                    <td><?php echo $row['item_count']; ?></td>
                                    <td>Rp <?php echo number_format($row['total'], 0, ',', '.'); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center;">No sales data found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Work Order Report -->
        <div class="report-section">
            <h2>Work Order Report</h2>
            <div class="table-container">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>WO No</th>
                            <th>Client</th>
                            <th>Work Date</th>
                            <th>Finish Date</th>
                            <th>Materials</th>
                            <th>Total Days</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($work_result->num_rows > 0): ?>
                            <?php while ($row = $work_result->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo $row['work_order_no']; ?></td>
                                    <td><?php echo htmlspecialchars($row['client']); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['work_date'])); ?></td>
                                    <td><?php echo date('d M Y', strtotime($row['finish_date'])); ?></td>
                                    <td><?php echo $row['material_count']; ?></td>
                                    <td><?php echo $row['total_days']; ?> days</td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="text-align: center;">No work order data found</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        function exportToExcel() {
            // Create download link for CSV
            let csv = [];
            
            // Add Sales Report
            csv.push("Sales Order Report");
            csv.push("Order No,Customer,Date,Items,Total Amount");
            
            // Get table data
            let salesTable = document.querySelector('.data-table');
            let rows = salesTable.querySelectorAll('tr');
            
            rows.forEach(row => {
                let rowData = [];
                row.querySelectorAll('td').forEach(cell => {
                    rowData.push(cell.innerText);
                });
                if (rowData.length > 0) {
                    csv.push(rowData.join(','));
                }
            });
            
            // Convert to CSV string
            let csvContent = csv.join('\n');
            
            // Create download link
            let encodedUri = encodeURI('data:text/csv;charset=utf-8,' + csvContent);
            let link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'report_<?php echo date('Y-m-d'); ?>.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        // Auto refresh report every 5 minutes
        setTimeout(function() {
            window.location.reload();
        }, 300000); // 5 minutes
    </script>
</body>
</html>
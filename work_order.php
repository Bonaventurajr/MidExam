<?php
// work_order.php
require_once 'config.php';
session_start();

// Initialize variables
$materials = [];
$work_items = [];
$total_percentage = 0;
$total_days = 0;

// Fetch materials from database
$material_query = "SELECT * FROM material ORDER BY name";
$material_result = $conn->query($material_query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_material'])) {
        // Add material to session
        if (!isset($_SESSION['work_items'])) {
            $_SESSION['work_items'] = [];
        }
        
        $material_id = $_POST['material_id'];
        $percentage = $_POST['percentage'];
        
        // Get material details
        $material_sql = "SELECT * FROM material WHERE id = ?";
        $stmt = $conn->prepare($material_sql);
        $stmt->bind_param("i", $material_id);
        $stmt->execute();
        $material = $stmt->get_result()->fetch_assoc();
        
        if ($material) {
            $_SESSION['work_items'][] = [
                'material_id' => $material_id,
                'material_name' => $material['name'],
                'days' => $material['days'],
                'percentage' => $percentage
            ];
        }
    } elseif (isset($_POST['save_work_order'])) {
        // Save work order to database
        $work_order_no = 'WO' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $client = $_POST['client'];
        $work_date = $_POST['work_date'];
        
        // Calculate total days and percentage
        $total_days = 0;
        $total_percentage = 0;
        
        foreach ($_SESSION['work_items'] as $item) {
            $total_days += $item['days'];
            $total_percentage += $item['percentage'];
        }
        
        // Check if percentage equals 100%
        if (abs($total_percentage - 100) > 0.01) {
            $error = "Total percentage must be exactly 100%. Current total: " . round($total_percentage, 2) . "%";
        } else {
            // Calculate finish date
            $work_date_obj = new DateTime($work_date);
            $work_date_obj->modify("+$total_days days");
            $finish_date = $work_date_obj->format('Y-m-d');
            
            // Start transaction
            $conn->begin_transaction();
            
            try {
                // Insert work order
                $order_sql = "INSERT INTO work_order (work_order_no, client, work_date, finish_date, total_days) 
                             VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($order_sql);
                $stmt->bind_param("ssssi", $work_order_no, $client, $work_date, $finish_date, $total_days);
                $stmt->execute();
                $work_order_id = $conn->insert_id;
                
                // Insert work order details
                foreach ($_SESSION['work_items'] as $item) {
                    $detail_sql = "INSERT INTO work_order_detail (work_order_id, material_id, days, percentage) 
                                  VALUES (?, ?, ?, ?)";
                    $stmt = $conn->prepare($detail_sql);
                    $stmt->bind_param("iiid", $work_order_id, $item['material_id'], 
                                     $item['days'], $item['percentage']);
                    $stmt->execute();
                }
                
                $conn->commit();
                
                // Clear session and show success message
                unset($_SESSION['work_items']);
                $success = "Work Order saved successfully! Work Order No: $work_order_no";
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error saving work order: " . $e->getMessage();
            }
        }
    } elseif (isset($_POST['clear_items'])) {
        // Clear session items
        unset($_SESSION['work_items']);
    } elseif (isset($_POST['remove_item'])) {
        // Remove specific item
        $index = $_POST['item_index'];
        if (isset($_SESSION['work_items'][$index])) {
            array_splice($_SESSION['work_items'], $index, 1);
        }
    }
}

// Get items from session
if (isset($_SESSION['work_items'])) {
    $work_items = $_SESSION['work_items'];
    foreach ($work_items as $item) {
        $total_days += $item['days'];
        $total_percentage += $item['percentage'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Raw Material Work Order</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Raw Material Work Order</h1>
            <nav class="nav-menu">
                <a href="customer_order.php">Sales Order</a>
                <a href="work_order.php">Work Order</a>
                <a href="products.php">Manage Products</a>
                <a href="materials.php">Manage Materials</a>
            </nav>
        </div>

        <?php if (isset($success)): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" action="">
                <div class="order-header">
                    <div class="order-info">
                        <strong>WORK ORDER NO</strong>
                        <span>WO<?php echo str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="order-info">
                        <strong>CLIENT</strong>
                        <input type="text" name="client" class="form-control" 
                               value="<?php echo $_POST['client'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="order-info">
                        <strong>WORK DATE</strong>
                        <input type="date" name="work_date" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    
                    <?php if (isset($work_date) && $total_days > 0): ?>
                        <div class="order-info">
                            <strong>FINISH DATE</strong>
                            <?php 
                                $finish_date_obj = new DateTime($work_date);
                                $finish_date_obj->modify("+$total_days days");
                                echo $finish_date_obj->format('d M Y');
                            ?>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (isset($_SESSION['work_items'])): ?>
                    <div class="percentage-error" style="<?php echo (abs($total_percentage - 100) < 0.01) ? 'display:none;' : ''; ?>">
                        <strong>Warning:</strong> Total percentage must be 100%. Current total: <?php echo round($total_percentage, 2); ?>%
                    </div>
                <?php endif; ?>

                <h3>Add Material</h3>
                <div class="selection-group">
                    <div class="form-group">
                        <label for="material_id">MATERIAL</label>
                        <select name="material_id" class="form-control" required>
                            <option value="">Select Material</option>
                            <?php 
                            $material_result->data_seek(0); // Reset pointer
                            while ($material = $material_result->fetch_assoc()): 
                            ?>
                                <option value="<?php echo $material['id']; ?>">
                                    <?php echo $material['name']; ?> (<?php echo $material['days']; ?> days)
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="percentage">PERCENTAGE (%)</label>
                        <input type="number" name="percentage" class="form-control" min="0" max="100" 
                               value="<?php echo $_POST['percentage'] ?? '0'; ?>" step="0.01" required>
                    </div>
                    
                    <button type="submit" name="add_material" class="btn btn-primary">Add Material</button>
                </div>
            </form>

            <?php if (!empty($work_items)): ?>
                <div class="table-container">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>MATERIAL</th>
                                <th>DAYS</th>
                                <th>PERCENTAGE (%)</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($work_items as $index => $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['material_name']); ?></td>
                                    <td><?php echo $item['days']; ?></td>
                                    <td><?php echo $item['percentage']; ?>%</td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="item_index" value="<?php echo $index; ?>">
                                            <button type="submit" name="remove_item" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #e9ecef; font-weight: bold;">
                                <td>TOTAL</td>
                                <td><?php echo $total_days; ?> days</td>
                                <td><?php echo round($total_percentage, 2); ?>%</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="btn-group">
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="save_work_order" class="btn btn-success" 
                                <?php echo (abs($total_percentage - 100) > 0.01) ? 'disabled' : ''; ?>>
                            Save Work Order
                        </button>
                    </form>
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="clear_items" class="btn btn-danger">Clear All Items</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
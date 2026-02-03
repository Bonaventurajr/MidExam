<?php
// materials.php - Manage Materials (CRUD Complete)
require_once 'config.php';
session_start();

$message = '';
$message_type = '';

// Handle Add Material
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_material'])) {
        $name = trim($_POST['name']);
        $days = $_POST['days'];
        
        // Validation
        if (empty($name) || $days <= 0) {
            $message = 'Please enter valid material name and days!';
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO material (name, days) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $name, $days);
            
            if ($stmt->execute()) {
                $message = 'Material added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding material: ' . $conn->error;
                $message_type = 'error';
            }
        }
    }
    
    // Handle Edit Material
    if (isset($_POST['edit_material'])) {
        $id = $_POST['id'];
        $name = trim($_POST['edit_name']);
        $days = $_POST['edit_days'];
        
        $sql = "UPDATE material SET name = ?, days = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sii", $name, $days, $id);
        
        if ($stmt->execute()) {
            $message = 'Material updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating material: ' . $conn->error;
            $message_type = 'error';
        }
    }
    
    // Handle Delete Material
    if (isset($_POST['delete_material'])) {
        $id = $_POST['id'];
        
        // Check if material is used in work orders
        $check_sql = "SELECT COUNT(*) as count FROM work_order_detail WHERE material_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $result = $check_stmt->get_result()->fetch_assoc();
        
        if ($result['count'] > 0) {
            $message = 'Cannot delete material. It is used in existing work orders!';
            $message_type = 'error';
        } else {
            $sql = "DELETE FROM material WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $message = 'Material deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting material: ' . $conn->error;
                $message_type = 'error';
            }
        }
    }
}

// Fetch all materials
$sql = "SELECT * FROM material ORDER BY name";
$result = $conn->query($sql);

// Get material for edit (if requested)
$edit_material = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $edit_sql = "SELECT * FROM material WHERE id = ?";
    $edit_stmt = $conn->prepare($edit_sql);
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_material = $edit_stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Materials</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.5);
        }
        
        .modal-content {
            background-color: white;
            margin: 10% auto;
            padding: 20px;
            border-radius: 10px;
            width: 50%;
            max-width: 500px;
        }
        
        .close {
            float: right;
            font-size: 28px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .close:hover {
            color: #dc3545;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
            justify-content: center;
        }
        
        .btn-sm {
            padding: 5px 10px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Manage Materials</h1>
            <nav class="nav-menu">
                <a href="customer_order.php">Sales Order</a>
                <a href="work_order.php">Work Order</a>
                <a href="products.php">Manage Products</a>
                <a href="materials.php">Manage Materials</a>
                <a href="reports.php">Reports</a>
            </nav>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <div class="form-container">
            <!-- Add Material Form -->
            <div class="card">
                <h2>Add New Material</h2>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Material Name *</label>
                            <input type="text" name="name" class="form-control" 
                                   placeholder="Enter material name" required>
                        </div>
                        <div class="form-group">
                            <label for="days">Days Required *</label>
                            <input type="number" name="days" class="form-control" 
                                   min="1" placeholder="Enter days" required>
                        </div>
                    </div>
                    <button type="submit" name="add_material" class="btn btn-primary">
                        Add Material
                    </button>
                </form>
            </div>

            <!-- Material List -->
            <div class="card" style="margin-top: 30px;">
                <h2>Material List</h2>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Days</th>
                                <th>Created At</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo $row['id']; ?></td>
                                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                                        <td><?php echo $row['days']; ?> day(s)</td>
                                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td class="action-buttons">
                                            <a href="?edit=<?php echo $row['id']; ?>" 
                                               class="btn btn-primary btn-sm">Edit</a>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="delete_material" 
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Delete this material?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">No materials found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 10px; text-align: right;">
                    <strong>Total Materials: <?php echo $result->num_rows; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <?php if ($edit_material): ?>
    <div id="editModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="window.location.href='materials.php'">&times;</span>
            <h2>Edit Material</h2>
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $edit_material['id']; ?>">
                <div class="form-group">
                    <label for="edit_name">Material Name</label>
                    <input type="text" name="edit_name" class="form-control" 
                           value="<?php echo htmlspecialchars($edit_material['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_days">Days Required</label>
                    <input type="number" name="edit_days" class="form-control" 
                           min="1" value="<?php echo $edit_material['days']; ?>" required>
                </div>
                <div class="btn-group">
                    <button type="submit" name="edit_material" class="btn btn-success">Update</button>
                    <button type="button" class="btn btn-secondary" 
                            onclick="window.location.href='materials.php'">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script>
        // Close modal when clicking outside
        window.onclick = function(event) {
            var modal = document.getElementById('editModal');
            if (event.target == modal) {
                window.location.href = 'materials.php';
            }
        }
    </script>
</body>
</html>
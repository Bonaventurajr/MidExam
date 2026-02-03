<?php
// products.php - Manage Products (CRUD Complete)
require_once 'config.php';
session_start();

$message = '';
$message_type = '';

// Handle Add Product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $price = $_POST['price'];
        
        // Validation
        if (empty($name) || $price <= 0) {
            $message = 'Please enter valid product name and price!';
            $message_type = 'error';
        } else {
            $sql = "INSERT INTO product (name, price) VALUES (?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sd", $name, $price);
            
            if ($stmt->execute()) {
                $message = 'Product added successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error adding product: ' . $conn->error;
                $message_type = 'error';
            }
        }
    }
    
    // Handle Edit Product
    if (isset($_POST['edit_product'])) {
        $id = $_POST['id'];
        $name = trim($_POST['edit_name']);
        $price = $_POST['edit_price'];
        
        $sql = "UPDATE product SET name = ?, price = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sdi", $name, $price, $id);
        
        if ($stmt->execute()) {
            $message = 'Product updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating product: ' . $conn->error;
            $message_type = 'error';
        }
    }
    
    // Handle Delete Product
    if (isset($_POST['delete_product'])) {
        $id = $_POST['id'];
        
        // Check if product is used in orders
        $check_sql = "SELECT COUNT(*) as count FROM order_detail WHERE product_id = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("i", $id);
        $check_stmt->execute();
        $result = $check_stmt->get_result()->fetch_assoc();
        
        if ($result['count'] > 0) {
            $message = 'Cannot delete product. It is used in existing orders!';
            $message_type = 'error';
        } else {
            $sql = "DELETE FROM product WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("i", $id);
            
            if ($stmt->execute()) {
                $message = 'Product deleted successfully!';
                $message_type = 'success';
            } else {
                $message = 'Error deleting product: ' . $conn->error;
                $message_type = 'error';
            }
        }
    }
}

// Fetch all products
$sql = "SELECT * FROM product ORDER BY name";
$result = $conn->query($sql);

// Get product for edit (if requested)
$edit_product = null;
if (isset($_GET['edit'])) {
    $edit_id = $_GET['edit'];
    $edit_sql = "SELECT * FROM product WHERE id = ?";
    $edit_stmt = $conn->prepare($edit_sql);
    $edit_stmt->bind_param("i", $edit_id);
    $edit_stmt->execute();
    $edit_product = $edit_stmt->get_result()->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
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
            <h1>Manage Products</h1>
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
            <!-- Add Product Form -->
            <div class="card">
                <h2>Add New Product</h2>
                <form method="POST" action="">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Product Name *</label>
                            <input type="text" name="name" class="form-control" 
                                   placeholder="Enter product name" required>
                        </div>
                        <div class="form-group">
                            <label for="price">Price (Rp) *</label>
                            <input type="number" name="price" class="form-control" 
                                   step="0.01" min="0" placeholder="0.00" required>
                        </div>
                    </div>
                    <button type="submit" name="add_product" class="btn btn-primary">
                        <span>Add Product</span>
                    </button>
                </form>
            </div>

            <!-- Product List -->
            <div class="card" style="margin-top: 30px;">
                <h2>Product List</h2>
                <div class="table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Price</th>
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
                                        <td>Rp <?php echo number_format($row['price'], 0, ',', '.'); ?></td>
                                        <td><?php echo date('d M Y', strtotime($row['created_at'])); ?></td>
                                        <td class="action-buttons">
                                            <a href="?edit=<?php echo $row['id']; ?>" 
                                               class="btn btn-primary btn-sm">Edit</a>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                                <button type="submit" name="delete_product" 
                                                        class="btn btn-danger btn-sm"
                                                        onclick="return confirm('Delete this product?')">
                                                    Delete
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center;">No products found</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div style="margin-top: 10px; text-align: right;">
                    <strong>Total Products: <?php echo $result->num_rows; ?></strong>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <?php if ($edit_product): ?>
    <div id="editModal" class="modal" style="display: block;">
        <div class="modal-content">
            <span class="close" onclick="window.location.href='products.php'">&times;</span>
            <h2>Edit Product</h2>
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $edit_product['id']; ?>">
                <div class="form-group">
                    <label for="edit_name">Product Name</label>
                    <input type="text" name="edit_name" class="form-control" 
                           value="<?php echo htmlspecialchars($edit_product['name']); ?>" required>
                </div>
                <div class="form-group">
                    <label for="edit_price">Price (Rp)</label>
                    <input type="number" name="edit_price" class="form-control" 
                           step="0.01" min="0" 
                           value="<?php echo $edit_product['price']; ?>" required>
                </div>
                <div class="btn-group">
                    <button type="submit" name="edit_product" class="btn btn-success">Update</button>
                    <button type="button" class="btn btn-secondary" 
                            onclick="window.location.href='products.php'">Cancel</button>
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
                window.location.href = 'products.php';
            }
        }
    </script>
</body>
</html>
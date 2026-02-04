<?php
// customer_order.php
require_once 'config.php';
session_start();

// Initialize variables
$products = [];
$order_items = [];
$total = 0;

// Fetch products from database
$product_query = "SELECT * FROM product ORDER BY name";
$product_result = $conn->query($product_query);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_item'])) {
        // Add item to session
        if (!isset($_SESSION['order_items'])) {
            $_SESSION['order_items'] = [];
        }
        
        $product_id = $_POST['product_id'];
        $quantity = $_POST['quantity'];
        $discount = $_POST['discount'];
        
        // Get product details
        $product_sql = "SELECT * FROM product WHERE id = ?";
        $stmt = $conn->prepare($product_sql);
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $product = $stmt->get_result()->fetch_assoc();
        
        if ($product) {
            $price = $product['price'];
            $subtotal = ($price * $quantity) * (1 - ($discount / 100));
            
            $_SESSION['order_items'][] = [
                'product_id' => $product_id,
                'product_name' => $product['name'],
                'quantity' => $quantity,
                'price' => $price,
                'discount' => $discount,
                'subtotal' => $subtotal
            ];
        }
    } elseif (isset($_POST['save_order'])) {
        // Save order to database
        $order_number = 'S' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
        $customer_ref = isset($_POST['customer_ref']) ? $_POST['customer_ref'] : 'REF-' . time();
        $order_date = isset($_POST['order_date']) ? $_POST['order_date'] : date('Y-m-d');
        
        // Calculate total from session items
        $total = 0;
        foreach ($_SESSION['order_items'] as $item) {
            $total += $item['subtotal'];
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Insert order
            $order_sql = "INSERT INTO customer_order (order_number, customer_ref, order_date, total) 
                         VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($order_sql);
            $stmt->bind_param("sssd", $order_number, $customer_ref, $order_date, $total);
            $stmt->execute();
            $order_id = $conn->insert_id;
            
            // Insert order details
            foreach ($_SESSION['order_items'] as $item) {
                $detail_sql = "INSERT INTO order_detail (order_id, product_id, quantity, discount, subtotal) 
                              VALUES (?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($detail_sql);
                $stmt->bind_param("iiidd", $order_id, $item['product_id'], 
                                 $item['quantity'], $item['discount'], $item['subtotal']);
                $stmt->execute();
            }
            
            $conn->commit();
            
            // Clear session and show success message
            unset($_SESSION['order_items']);
            $success = "Order saved successfully! Order Number: $order_number";
            
        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error saving order: " . $e->getMessage();
        }
    } elseif (isset($_POST['clear_items'])) {
        // Clear session items
        unset($_SESSION['order_items']);
    } elseif (isset($_POST['remove_item'])) {
        // Remove specific item
        $index = $_POST['item_index'];
        if (isset($_SESSION['order_items'][$index])) {
            array_splice($_SESSION['order_items'], $index, 1);
        }
    }
}

// Get items from session
if (isset($_SESSION['order_items'])) {
    $order_items = $_SESSION['order_items'];
    foreach ($order_items as $item) {
        $total += $item['subtotal'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Sales Order</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Customer Sales Order</h1>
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
                        <strong>ORDER NUMBER</strong>
                        <span>S<?php echo str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT); ?></span>
                    </div>
                    
                    <div class="order-info">
                        <strong>CUSTOMER REF</strong>
                        <input type="text" name="customer_ref" class="form-control" 
                               value="<?php echo $_POST['customer_ref'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="order-info">
                        <strong>ORDER DATE</strong>
                        <input type="date" name="order_date" class="form-control" 
                               value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <h3>Add Product</h3>
                <div class="selection-group">
                    <div class="form-group">
                        <label for="product_id">PRODUCT</label>
                        <select name="product_id" class="form-control" required>
                            <option value="">Select Product</option>
                            <?php while ($product = $product_result->fetch_assoc()): ?>
                                <option value="<?php echo $product['id']; ?>">
                                    <?php echo $product['name']; ?> - Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="quantity">QTY</label>
                        <input type="number" name="quantity" class="form-control" min="1" value="1" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="discount">DISCOUNT (%)</label>
                        <input type="number" name="discount" class="form-control" min="0" max="100" value="0" step="0.01">
                    </div>
                    
                    <button type="submit" name="add_item" class="btn btn-primary">Add Item</button>
                </div>
            </form>

            <?php if (!empty($order_items)): ?>
                <div class="table-container">
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>PRODUCT</th>
                                <th>QTY</th>
                                <th>PRICE</th>
                                <th>DISCOUNT (%)</th>
                                <th>SUBTOTAL</th>
                                <th>ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($order_items as $index => $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['product_name']); ?></td>
                                    <td><?php echo $item['quantity']; ?></td>
                                    <td>Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                                    <td><?php echo $item['discount']; ?>%</td>
                                    <td>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                                    <td>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="item_index" value="<?php echo $index; ?>">
                                            <button type="submit" name="remove_item" class="btn btn-danger btn-sm">Remove</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="total-section">
                    <h3>TOTAL</h3>
                    <div class="total-amount">Rp <?php echo number_format($total, 0, ',', '.'); ?></div>
                </div>

                <div class="btn-group">
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="save_order" class="btn btn-success">Save Order</button>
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
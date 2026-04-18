<?php
require_once 'config/db.php';
if (!isset($_SESSION['user_id'])) { header("Location: login.php"); exit(); }
$uid = $_SESSION['user_id'];
$success = $error = "";
$imageError = "";

// Create uploads folder if not exists
if (!is_dir('uploads')) {
    mkdir('uploads', 0777, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_product'])) {
    $name     = trim($_POST['name']);
    $category = trim($_POST['category']);
    $price    = floatval($_POST['price']);
    $quantity = intval($_POST['quantity']);

    if (empty($name) || $price < 0 || $quantity < 0) {
        $error = "Please fill in all fields correctly.";
    } else {
        $imageName = "default.png";
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $imageName = uniqid('prod_') . '.' . $ext;
                $targetPath = "uploads/" . $imageName;
                
                if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                    // Image uploaded successfully
                } else {
                    $imageError = "Warning: Could not upload image. Using default image.";
                    $imageName = "default.png";
                }
            } else {
                $imageError = "Warning: Invalid file type. Using default image.";
                $imageName = "default.png";
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO products (user_id, name, category, price, quantity, image) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("issdis", $uid, $name, $category, $price, $quantity, $imageName);
        if ($stmt->execute()) { 
            $success = "Product added successfully!";
            if ($imageError) {
                $success .= " " . $imageError;
            }
        } else { 
            $error = "Failed to add product.";
        }
        $stmt->close();
    }
}

if (isset($_GET['delete'])) {
    $did = intval($_GET['delete']);
    $imgResult = $conn->query("SELECT image FROM products WHERE id=$did AND user_id=$uid");
    if ($imgResult && $imgResult->num_rows > 0) {
        $img = $imgResult->fetch_assoc();
        if ($img['image'] != 'default.png' && file_exists("uploads/" . $img['image'])) {
            unlink("uploads/" . $img['image']);
        }
    }
    $stmt = $conn->prepare("DELETE FROM products WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $did, $uid);
    $stmt->execute();
    $stmt->close();
    header("Location: inventory.php?msg=deleted");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_qty'])) {
    $pid = intval($_POST['product_id']);
    $qty = intval($_POST['new_qty']);
    $stmt = $conn->prepare("UPDATE products SET quantity=? WHERE id=? AND user_id=?");
    $stmt->bind_param("iii", $qty, $pid, $uid);
    $stmt->execute();
    $stmt->close();
    $success = "Quantity updated!";
}

if (isset($_GET['msg'])) $success = "Product deleted.";
$products = $conn->query("SELECT * FROM products WHERE user_id=$uid ORDER BY name ASC");

$categories = $conn->query("SELECT DISTINCT category FROM products WHERE user_id=$uid ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Inventory - Ledgerly</title>
  <link rel="stylesheet" href="css/style.css">
  <style>
    .product-image-thumb {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 6px;
        cursor: pointer;
        transition: transform 0.2s;
    }
    .product-image-thumb:hover {
        transform: scale(1.1);
        box-shadow: 0 2px 8px rgba(0,0,0,0.2);
    }
    .image-preview {
        margin-top: 10px;
        max-width: 100px;
        display: none;
    }
    .image-preview img {
        width: 100%;
        border-radius: 8px;
        border: 1px solid var(--mid-gray);
    }
    
    /* Image Modal Popup */
    .image-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0,0,0,0.9);
        z-index: 2000;
        justify-content: center;
        align-items: center;
        cursor: pointer;
    }
    .image-modal img {
        max-width: 90%;
        max-height: 90%;
        border-radius: 8px;
        box-shadow: 0 4px 30px rgba(0,0,0,0.5);
    }
    .image-modal .close-modal {
        position: absolute;
        top: 20px;
        right: 35px;
        color: white;
        font-size: 40px;
        font-weight: bold;
        cursor: pointer;
    }
    .image-modal .close-modal:hover {
        color: #bbb;
    }
  </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<!-- Image Modal Popup -->
<div id="imageModal" class="image-modal" onclick="closeImageModal()">
    <span class="close-modal">&times;</span>
    <img id="modalImage" src="" alt="Product Image">
</div>

<div class="dash-wrapper">
  <aside class="sidebar">
    <div class="sidebar-section">Main</div>
    <ul class="sidebar-menu">
      <li><a href="dashboard.php"><span class="icon">📊</span> Dashboard</a></li>
    </ul>
    <div class="sidebar-section">Business</div>
    <ul class="sidebar-menu">
      <li><a href="inventory.php" class="active"><span class="icon">📦</span> Inventory</a></li>
      <li><a href="billing.php"><span class="icon">🧾</span> Billing</a></li>
      <li><a href="expenses.php"><span class="icon">💸</span> Expenses</a></li>
      <li><a href="khata.php"><span class="icon">📖</span> Digital Khata</a></li>
      <li><a href="barcode.php"><span class="icon">🔖</span> Barcodes</a></li>
      <li><a href="staff.php"><span class="icon">👥</span> Staff</a></li>
      <li><a href="suppliers.php"><span class="icon">🚛</span> Suppliers</a></li>
      <li><a href="reminders.php"><span class="icon">🔔</span> Reminders</a></li>
      <li><a href="reports.php"><span class="icon">📈</span> Reports</a></li>
      <li><a href="gst.php"><span class="icon">🧾</span> GST Bills</a></li>
    </ul>
    <div class="sidebar-section">Other</div>
    <ul class="sidebar-menu">
      <li><a href="about.php"><span class="icon">ℹ️</span> About</a></li>
      <li><a href="contact.php"><span class="icon">✉️</span> Contact</a></li>
      <li><a href="logout.php"><span class="icon">🚪</span> Logout</a></li>
    </ul>
  </aside>

  <main class="dash-content">
    <div class="dash-header">
      <div>
        <h1>Inventory</h1>
        <p>Manage your products and stock levels</p>
      </div>
      <button onclick="document.getElementById('addForm').style.display = document.getElementById('addForm').style.display==='none'?'block':'none'" class="btn btn-primary">+ Add Product</button>
    </div>

    <?php if ($success): ?>
      <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <!-- ADD FORM -->
    <div id="addForm" class="card" style="margin-bottom:24px;display:none;">
      <h3 style="font-family:var(--font-heading);margin-bottom:18px;">Add New Product</h3>
      <form method="POST" enctype="multipart/form-data" onsubmit="return validateProduct()">
        <div class="form-row">
          <div class="form-group">
            <label>Product Name</label>
            <input type="text" id="prod_name" name="name" placeholder="e.g. Product name" required>
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" placeholder="e.g. Grocery, Clothing, Electronics" list="categoryList">
            <datalist id="categoryList">
              <option value="Grocery">
              <option value="Clothing">
              <option value="Electronics">
              <option value="Furniture">
              <option value="Stationery">
              <option value="Cosmetics">
              <option value="Footwear">
              <option value="Jewelry">
              <option value="Toys">
              <option value="Sports">
              <option value="Books">
              <option value="Other">
            </datalist>
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label>Price (₹)</label>
            <input type="number" id="prod_price" name="price" placeholder="0.00" min="0" step="0.01" required>
          </div>
          <div class="form-group">
            <label>Quantity in Stock</label>
            <input type="number" id="prod_quantity" name="quantity" placeholder="0" min="0" required>
          </div>
        </div>
        <div class="form-group">
          <label>Product Image (optional)</label>
          <input type="file" name="image" accept="image/*" id="productImageInput" onchange="previewImage(this)">
          <div id="imagePreview" class="image-preview">
            <img id="previewImg" src="#" alt="Preview">
          </div>
        </div>
        <button type="submit" name="add_product" class="btn btn-primary">Save Product</button>
        <button type="button" onclick="document.getElementById('addForm').style.display='none'" class="btn btn-outline" style="margin-left:10px;">Cancel</button>
      </form>
    </div>

    <!-- CATEGORY FILTER BUTTONS -->
    <div class="card" style="margin-bottom:16px;padding:14px 20px;">
      <p style="font-size:0.75rem; color:var(--text-light); margin-bottom:8px;">📦 Filter by Category:</p>
      <div style="display:flex; flex-wrap:wrap; gap:8px;" id="categoryFilters">
        <button onclick="filterByCategory('all')" id="catAll" class="btn btn-sm btn-primary" style="padding:5px 12px;">📋 All Products</button>
        <?php 
        $catArray = [];
        while($cat = $categories->fetch_assoc()) {
            $catName = htmlspecialchars($cat['category']);
            if(!in_array($catName, $catArray) && $catName != '') {
                $catArray[] = $catName;
                echo '<button onclick="filterByCategory(\'' . addslashes($catName) . '\')" id="cat_' . preg_replace('/[^a-zA-Z0-9]/', '_', $catName) . '" class="btn btn-sm btn-outline" style="padding:5px 12px;">📁 ' . $catName . '</button>';
            }
        }
        ?>
      </div>
    </div>

    <!-- SEARCH -->
    <div class="card" style="margin-bottom:16px;padding:14px 20px;">
      <input type="text" id="searchInput" oninput="filterTable('searchInput','productTable')"
        placeholder="🔍 Search products..."
        style="width:100%;border:none;outline:none;font-size:0.95rem;font-family:var(--font-body);">
    </div>

    <!-- TABLE -->
    <div class="table-wrapper">
      <table id="productTable">
        <thead>
          <tr><th>Image</th><th>#</th><th>Product Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
          <?php if ($products->num_rows > 0): ?>
            <?php $i=1; while ($p = $products->fetch_assoc()): ?>
              <tr>
                <td>
                  <?php if ($p['image'] && $p['image'] != 'default.png' && file_exists("uploads/" . $p['image'])): ?>
                    <img src="uploads/<?php echo $p['image']; ?>" 
                         class="product-image-thumb" 
                         onclick="showImageModal('uploads/<?php echo $p['image']; ?>')"
                         title="Click to view larger"
                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'40\' height=\'40\'%3E%3Crect width=\'40\' height=\'40\' fill=\'%23ddd\'/%3E%3Ctext x=\'20\' y=\'25\' text-anchor=\'middle\' fill=\'%23999\' font-size=\'12\'%3E📷%3C/text%3E%3C/svg%3E'">
                  <?php else: ?>
                    <span style="font-size:1.5rem; cursor:pointer;" onclick="showImageModal(null)">📦</span>
                  <?php endif; ?>
                </td>
                <td><?php echo $i++; ?></td>
                <td><?php echo htmlspecialchars($p['name']); ?></td>
                <td><?php echo htmlspecialchars($p['category']); ?></td>
                <td>₹<?php echo number_format($p['price'], 2); ?></td>
                <td>
                  <form method="POST" style="display:inline-flex;gap:6px;align-items:center;">
                    <input type="hidden" name="product_id" value="<?php echo $p['id']; ?>">
                    <input type="number" name="new_qty" value="<?php echo $p['quantity']; ?>" min="0"
                      style="width:65px;padding:5px 8px;border:1px solid var(--mid-gray);border-radius:6px;">
                    <button type="submit" name="update_qty" class="btn btn-sm btn-outline" style="padding:5px 10px;font-size:0.78rem;">Update</button>
                  </form>
                </td>
                <td>
                  <?php if ($p['quantity'] == 0): ?>
                    <span class="badge badge-danger">Out of Stock</span>
                  <?php elseif ($p['quantity'] <= 5): ?>
                    <span class="badge badge-warning">Low Stock</span>
                  <?php else: ?>
                    <span class="badge badge-success">In Stock</span>
                  <?php endif; ?>
                </td>
                <td>
                  <a href="inventory.php?delete=<?php echo $p['id']; ?>"
                     class="btn btn-danger btn-sm"
                     onclick="return confirmDelete('Delete this product?')">Delete</a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="8" style="text-align:center;color:var(--text-light);padding:40px;">No products yet. Click "+ Add Product" to get started.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>

<?php include 'includes/footer.php'; ?>
<script src="js/script.js"></script>

<script>
// Image preview function before upload
function previewImage(input) {
    const preview = document.getElementById('imagePreview');
    const previewImg = document.getElementById('previewImg');
    
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            previewImg.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
    } else {
        preview.style.display = 'none';
    }
}

// Show image modal popup
function showImageModal(imageUrl) {
    const modal = document.getElementById('imageModal');
    const modalImg = document.getElementById('modalImage');
    
    if (imageUrl && imageUrl !== 'null') {
        modalImg.src = imageUrl;
        modal.style.display = 'flex';
    } else {
        alert('No image available for this product');
    }
}

// Close image modal
function closeImageModal() {
    document.getElementById('imageModal').style.display = 'none';
}

// Close modal with Escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeImageModal();
    }
});

// Category filter function
function filterByCategory(category) {
    const rows = document.querySelectorAll('#productTable tbody tr');
    rows.forEach(row => {
        const categoryCell = row.cells[3];
        if (category === 'all' || (categoryCell && categoryCell.textContent.trim() === category)) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
    
    document.querySelectorAll('#categoryFilters button').forEach(btn => {
        btn.classList.remove('btn-primary');
        btn.classList.add('btn-outline');
    });
    
    if (category === 'all') {
        document.getElementById('catAll').classList.remove('btn-outline');
        document.getElementById('catAll').classList.add('btn-primary');
    } else {
        const btnId = 'cat_' + category.replace(/[^a-zA-Z0-9]/g, '_');
        const activeBtn = document.getElementById(btnId);
        if (activeBtn) {
            activeBtn.classList.remove('btn-outline');
            activeBtn.classList.add('btn-primary');
        }
    }
}

// Search filter
function filterTable(inputId, tableId) {
    const filter = document.getElementById(inputId).value.toLowerCase();
    const rows = document.querySelectorAll('#' + tableId + ' tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
    });
}
</script>
</body>
</html>
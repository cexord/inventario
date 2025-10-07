<?php
include 'includes/config.php';
include 'includes/auth.php';
requireLogin();

$action = $_GET['action'] ?? '';
$message = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_product':
                if (isAdmin()) {
                    $name = trim($_POST['name']);
                    $description = trim($_POST['description']);
                    $subcategory_id = $_POST['subcategory_id'];
                    $current_stock = $_POST['current_stock'] ?? 0;
                    $min_stock = $_POST['min_stock'] ?? 0;
                    
                    // Procesar imagen
                    $image_path = '';
                    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
                        $upload_dir = 'uploads/';
                        if (!is_dir($upload_dir)) {
                            mkdir($upload_dir, 0755, true);
                        }
                        
                        $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                        $filename = uniqid() . '.' . $file_extension;
                        $target_path = $upload_dir . $filename;
                        
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                            $image_path = $target_path;
                        }
                    }
                    
                    $sql = "INSERT INTO products (name, description, subcategory_id, current_stock, min_stock, image_path) 
                            VALUES (:name, :description, :subcategory_id, :current_stock, :min_stock, :image_path)";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':name' => $name,
                        ':description' => $description,
                        ':subcategory_id' => $subcategory_id,
                        ':current_stock' => $current_stock,
                        ':min_stock' => $min_stock,
                        ':image_path' => $image_path
                    ]);
                    
                    $message = 'Producto agregado correctamente';
                }
                break;
                
            case 'update_stock':
                $product_id = $_POST['product_id'];
                $new_stock = $_POST['new_stock'];
                
                // Los usuarios normales solo pueden restar stock
                if (!isAdmin()) {
                    $current_stock = $pdo->query("SELECT current_stock FROM products WHERE id = $product_id")->fetchColumn();
                    if ($new_stock > $current_stock) {
                        echo json_encode(['success' => false, 'message' => 'No tienes permisos para aumentar el stock']);
                        exit;
                    }
                }
                
                $sql = "UPDATE products SET current_stock = :stock WHERE id = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':stock' => $new_stock, ':id' => $product_id]);
                
                echo json_encode(['success' => true]);
                exit;
                
            case 'delete_product':
                if (isAdmin()) {
                    $product_id = $_POST['product_id'];
                    $sql = "DELETE FROM products WHERE id = :id";
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([':id' => $product_id]);
                    $message = 'Producto eliminado correctamente';
                }
                break;
        }
    }
}

// Obtener productos
$category_filter = $_GET['category'] ?? '';
$where = '';
$params = [];

if ($category_filter) {
    $where = "WHERE c.id = :category_id";
    $params[':category_id'] = $category_filter;
}

$sql = "
    SELECT p.*, s.name as subcategory_name, c.name as category_name, c.id as category_id
    FROM products p
    LEFT JOIN subcategories s ON p.subcategory_id = s.id
    LEFT JOIN categories c ON s.category_id = c.id
    $where
    ORDER BY p.name
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Obtener categorías para el filtro
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);
// Obtener subcategorías para el formulario
$subcategories = $pdo->query("SELECT s.*, c.name as category_name FROM subcategories s LEFT JOIN categories c ON s.category_id = c.id")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - Sistema de Inventario</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Gestión de Productos</h1>
                    <?php if (isAdmin()): ?>
                    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addProductModal">
                        Agregar Producto
                    </button>
                    <?php endif; ?>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <!-- Filtros -->
                <div class="row mb-3">
                    <div class="col-md-4">
                        <label for="category-filter" class="form-label">Filtrar por categoría:</label>
                        <select class="form-select" id="category-filter">
                            <option value="">Todas las categorías</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" <?php echo ($category_filter == $category['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Lista de productos -->
                <div class="row">
                    <?php foreach ($products as $product): ?>
                    <div class="col-md-6 col-lg-4 mb-4">
                        <div class="card h-100">
                            <?php if ($product['image_path']): ?>
                            <img src="<?php echo $product['image_path']; ?>" class="card-img-top product-image" alt="<?php echo htmlspecialchars($product['name']); ?>">
                            <?php else: ?>
                            <div class="card-img-top product-image bg-light d-flex align-items-center justify-content-center">
                                <span class="text-muted">Sin imagen</span>
                            </div>
                            <?php endif; ?>
                            <div class="card-body">
                                <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                                <p class="card-text"><?php echo htmlspecialchars($product['description']); ?></p>
                                <p class="card-text">
                                    <small class="text-muted">
                                        Categoría: <?php echo htmlspecialchars($product['category_name']); ?><br>
                                        Subcategoría: <?php echo htmlspecialchars($product['subcategory_name']); ?>
                                    </small>
                                </p>
                                <p class="card-text">
                                    <strong class="<?php echo ($product['current_stock'] <= $product['min_stock']) ? 'stock-low' : 'stock-ok'; ?>">
                                        Stock: <?php echo $product['current_stock']; ?>
                                    </strong>
                                    <?php if ($product['min_stock'] > 0): ?>
                                    <br><small>Mínimo: <?php echo $product['min_stock']; ?></small>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="card-footer">
                                <button class="btn btn-sm btn-outline-primary btn-update-stock" data-id="<?php echo $product['id']; ?>">
                                    Actualizar Stock
                                </button>
                                <?php if (isAdmin()): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('¿Está seguro de eliminar este producto?');">
                                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                                    <input type="hidden" name="action" value="delete_product">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Eliminar</button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    
                    <?php if (empty($products)): ?>
                    <div class="col-12">
                        <div class="alert alert-info">
                            No hay productos registrados. <?php if (isAdmin()): ?>Puede agregar nuevos productos usando el botón "Agregar Producto".<?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Modal para agregar producto -->
    <?php if (isAdmin()): ?>
    <div class="modal fade" id="addProductModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Agregar Nuevo Producto</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add_product">
                        
                        <div class="mb-3">
                            <label for="name" class="form-label">Nombre del Producto</label>
                            <input type="text" class="form-control" id="name" name="name" required>
                            <div class="invalid-feedback">
                                Por favor ingrese el nombre del producto.
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="description" class="form-label">Descripción</label>
                            <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="subcategory_id" class="form-label">Subcategoría</label>
                            <select class="form-select" id="subcategory_id" name="subcategory_id" required>
                                <option value="">Seleccione una subcategoría</option>
                                <?php foreach ($subcategories as $subcategory): ?>
                                <option value="<?php echo $subcategory['id']; ?>">
                                    <?php echo htmlspecialchars($subcategory['category_name'] . ' - ' . $subcategory['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">
                                Por favor seleccione una subcategoría.
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="current_stock" class="form-label">Stock Actual</label>
                                    <input type="number" class="form-control" id="current_stock" name="current_stock" value="0" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="min_stock" class="form-label">Stock Mínimo</label>
                                    <input type="number" class="form-control" id="min_stock" name="min_stock" value="0" min="0">
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="image" class="form-label">Imagen del Producto</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar Producto</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
<?php
include 'includes/config.php';
include 'includes/auth.php';
requireLogin();

// Solo administradores pueden gestionar categorías
if (!isAdmin()) {
    header("Location: dashboard.php");
    exit();
}

$message = '';

// Procesar acciones
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add_category':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                
                $sql = "INSERT INTO categories (name, description) VALUES (:name, :description)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':name' => $name, ':description' => $description]);
                
                $message = 'Categoría agregada correctamente';
                break;
                
            case 'add_subcategory':
                $name = trim($_POST['name']);
                $description = trim($_POST['description']);
                $category_id = $_POST['category_id'];
                
                $sql = "INSERT INTO subcategories (name, description, category_id) VALUES (:name, :description, :category_id)";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':name' => $name,
                    ':description' => $description,
                    ':category_id' => $category_id
                ]);
                
                $message = 'Subcategoría agregada correctamente';
                break;
        }
    }
}

// Obtener categorías y subcategorías
$categories = $pdo->query("SELECT * FROM categories")->fetchAll(PDO::FETCH_ASSOC);

$subcategories = $pdo->query("
    SELECT s.*, c.name as category_name 
    FROM subcategories s 
    LEFT JOIN categories c ON s.category_id = c.id 
    ORDER BY c.name, s.name
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Categorías - Sistema de Inventario</title>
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
                    <h1 class="h2">Gestión de Categorías</h1>
                </div>

                <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php echo $message; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Formulario para agregar categoría -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Agregar Categoría Principal</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" class="needs-validation" novalidate>
                                    <input type="hidden" name="action" value="add_category">
                                    
                                    <div class="mb-3">
                                        <label for="name" class="form-label">Nombre de la Categoría</label>
                                        <input type="text" class="form-control" id="name" name="name" required>
                                        <div class="invalid-feedback">
                                            Por favor ingrese el nombre de la categoría.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="description" class="form-label">Descripción</label>
                                        <textarea class="form-control" id="description" name="description" rows="3"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Agregar Categoría</button>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Formulario para agregar subcategoría -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header">
                                <h5>Agregar Subcategoría</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" class="needs-validation" novalidate>
                                    <input type="hidden" name="action" value="add_subcategory">
                                    
                                    <div class="mb-3">
                                        <label for="category_id" class="form-label">Categoría Principal</label>
                                        <select class="form-select" id="category_id" name="category_id" required>
                                            <option value="">Seleccione una categoría</option>
                                            <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>">
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Por favor seleccione una categoría.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="sub_name" class="form-label">Nombre de la Subcategoría</label>
                                        <input type="text" class="form-control" id="sub_name" name="name" required>
                                        <div class="invalid-feedback">
                                            Por favor ingrese el nombre de la subcategoría.
                                        </div>
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label for="sub_description" class="form-label">Descripción</label>
                                        <textarea class="form-control" id="sub_description" name="description" rows="3"></textarea>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Agregar Subcategoría</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Lista de categorías y subcategorías -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Categorías y Subcategorías Existentes</h5>
                            </div>
                            <div class="card-body">
                                <?php foreach ($categories as $category): ?>
                                <div class="mb-4">
                                    <h6 class="text-primary"><?php echo htmlspecialchars($category['name']); ?></h6>
                                    <?php if ($category['description']): ?>
                                    <p class="text-muted small"><?php echo htmlspecialchars($category['description']); ?></p>
                                    <?php endif; ?>
                                    
                                    <ul class="list-group list-group-flush">
                                        <?php 
                                        $category_subs = array_filter($subcategories, function($sub) use ($category) {
                                            return $sub['category_id'] == $category['id'];
                                        });
                                        
                                        foreach ($category_subs as $subcategory): 
                                        ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <strong><?php echo htmlspecialchars($subcategory['name']); ?></strong>
                                                <?php if ($subcategory['description']): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($subcategory['description']); ?></small>
                                                <?php endif; ?>
                                            </div>
                                            <span class="badge bg-secondary">
                                                <?php 
                                                $count = $pdo->query("SELECT COUNT(*) FROM products WHERE subcategory_id = " . $subcategory['id'])->fetchColumn();
                                                echo $count . ' producto(s)';
                                                ?>
                                            </span>
                                        </li>
                                        <?php endforeach; ?>
                                        
                                        <?php if (empty($category_subs)): ?>
                                        <li class="list-group-item text-muted">No hay subcategorías para esta categoría.</li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="js/script.js"></script>
</body>
</html>
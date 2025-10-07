// Funciones JavaScript para el sistema de inventario
document.addEventListener('DOMContentLoaded', function() {
    // Validación de formularios
    const forms = document.querySelectorAll('.needs-validation');
    
    Array.from(forms).forEach(form => {
        form.addEventListener('submit', event => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });

    // Confirmación de eliminación
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            if (!confirm('¿Estás seguro de que deseas eliminar este elemento?')) {
                e.preventDefault();
            }
        });
    });

    // Actualizar stock
    const updateStockButtons = document.querySelectorAll('.btn-update-stock');
    updateStockButtons.forEach(button => {
        button.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const newStock = prompt('Ingrese la nueva cantidad:');
            
            if (newStock !== null && !isNaN(newStock)) {
                updateStock(productId, parseInt(newStock));
            }
        });
    });

    // Filtrar productos por categoría
    const categoryFilter = document.getElementById('category-filter');
    if (categoryFilter) {
        categoryFilter.addEventListener('change', function() {
            filterProductsByCategory(this.value);
        });
    }
});

function updateStock(productId, newStock) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('new_stock', newStock);
    formData.append('action', 'update_stock');

    fetch('products.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error al actualizar el stock: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar el stock');
    });
}

function filterProductsByCategory(categoryId) {
    const url = new URL(window.location);
    
    if (categoryId) {
        url.searchParams.set('category', categoryId);
    } else {
        url.searchParams.delete('category');
    }
    
    window.location.href = url.toString();
}
<?php
// index.php (Formulario de registro de productos basado en Guía 1)
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

// Consultar categorías activas para el <select>
$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria WHERE estado = 1 ORDER BY nombre ASC')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Registro de productos - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <header class="bg-dark text-white py-3 mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="h5 mb-0">Sistema de Inventario TecnoStock</span>
            <div class="d-flex gap-2 align-items-center">
                <a href="listar_productos.php" class="btn btn-sm btn-outline-light">Ver listado</a>
                <a href="registrar_movimiento.php" class="btn btn-sm btn-outline-info">Entradas / Salidas</a>
                <a href="logout.php" class="btn btn-sm btn-danger">Salir</a>
            </div>
        </div>
    </header>

    <main class="container py-2">
        <div class="card shadow-sm mx-auto" style="max-width: 760px;">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Registrar producto</h1>
                <p class="text-secondary">Complete los datos obligatorios.</p>

                <form id="formProducto" action="guardar_producto.php" method="post">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="codigo" class="form-label">Código</label>
                            <input type="text"
                                   class="form-control"
                                   id="codigo"
                                   name="codigo"
                                   maxlength="20"
                                   pattern="[A-Za-z0-9-]+"
                                   placeholder="TEC-001"
                                   required>
                        </div>

                        <div class="col-md-8">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text"
                                   class="form-control"
                                   id="nombre"
                                   name="nombre"
                                   minlength="3"
                                   maxlength="100"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label">Categoría</label>
                            <select class="form-select"
                                    id="categoria_id"
                                    name="categoria_id"
                                    required>
                                <option value="">Seleccione...</option>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id_categoria'] ?>">
                                        <?= htmlspecialchars($cat['nombre'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="precio" class="form-label">Precio</label>
                            <input type="number"
                                   class="form-control"
                                   id="precio"
                                   name="precio"
                                   min="0"
                                   step="1"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_actual" class="form-label">Stock actual</label>
                            <input type="number"
                                   class="form-control"
                                   id="stock_actual"
                                   name="stock_actual"
                                   min="0"
                                   step="1"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_minimo" class="form-label">Stock mínimo</label>
                            <input type="number"
                                   class="form-control"
                                   id="stock_minimo"
                                   name="stock_minimo"
                                   min="0"
                                   step="1"
                                   required>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control"
                                      id="descripcion"
                                      name="descripcion"
                                      rows="3"
                                      maxlength="255"></textarea>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                Guardar producto
                            </button>
                            <button type="reset" class="btn btn-outline-secondary">
                                Limpiar
                            </button>
                            <a href="listar_productos.php" class="btn btn-link ms-auto">Volver al listado</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <!-- Validación inmediata en JavaScript exigida en sección 7 del Caso 1 -->
    <script>
    document.getElementById('formProducto').addEventListener('submit', function(evento) {
        const codigo = document.getElementById('codigo').value.trim();
        const precio = Number(document.getElementById('precio').value);
        const stockActual = Number(document.getElementById('stock_actual').value);
        const stockMinimo = Number(document.getElementById('stock_minimo').value);

        if (!/^[A-Za-z0-9-]+$/.test(codigo)) {
            alert('El código solo puede contener letras, números y guiones (sin espacios).');
            evento.preventDefault();
            return;
        }
        if (precio < 0 || stockActual < 0 || stockMinimo < 0) {
            alert('El precio y las cantidades de stock no pueden ser negativos.');
            evento.preventDefault();
        }
    });
    </script>
</body>
</html>
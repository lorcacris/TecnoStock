<?php
// editar_producto.php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

$idProducto = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) 
           ?? filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);

if (!$idProducto || $idProducto < 1) {
    exit('Producto inválido. <a href="listar_productos.php">Volver</a>');
}

$errores = [];

// Procesar actualización por POST (Guía 2 Sección 10: Actualizar -> POST -> UPDATE)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $categoriaId = filter_input(INPUT_POST, 'categoria_id', FILTER_VALIDATE_INT);
    $precio = filter_input(INPUT_POST, 'precio', FILTER_VALIDATE_INT);
    $stockActual = filter_input(INPUT_POST, 'stock_actual', FILTER_VALIDATE_INT);
    $stockMinimo = filter_input(INPUT_POST, 'stock_minimo', FILTER_VALIDATE_INT);

    if (mb_strlen($nombre) < 3 || mb_strlen($nombre) > 100) {
        $errores[] = 'Nombre entre 3 y 100 caracteres.';
    }
    if ($categoriaId === false || $categoriaId === null || $categoriaId < 1) {
        $errores[] = 'Categoría inválida.';
    }
    if ($precio === false || $precio === null || $precio < 0) {
        $errores[] = 'Precio inválido.';
    }
    if ($stockActual === false || $stockActual === null || $stockActual < 0) {
        $errores[] = 'Stock actual inválido.';
    }
    if ($stockMinimo === false || $stockMinimo === null || $stockMinimo < 0) {
        $errores[] = 'Stock mínimo inválido.';
    }

    if (!$errores) {
        try {
            $sqlUpdate = 'UPDATE producto 
                          SET nombre = :nombre,
                              descripcion = :descripcion,
                              precio = :precio,
                              stock_actual = :stock_actual,
                              stock_minimo = :stock_minimo,
                              id_categoria = :id_categoria
                          WHERE id_producto = :id_producto';

            $sentencia = $pdo->prepare($sqlUpdate);
            $sentencia->execute([
                ':nombre' => $nombre,
                ':descripcion' => $descripcion !== '' ? $descripcion : null,
                ':precio' => $precio,
                ':stock_actual' => $stockActual,
                ':stock_minimo' => $stockMinimo,
                ':id_categoria' => $categoriaId,
                ':id_producto' => $idProducto,
            ]);

            header('Location: listar_productos.php?editado=1');
            exit;
        } catch (PDOException $error) {
            $errores[] = 'No fue posible actualizar el producto.';
        }
    }
}

// Consultar datos actuales del producto
$sentenciaProd = $pdo->prepare('SELECT * FROM producto WHERE id_producto = :id');
$sentenciaProd->execute([':id' => $idProducto]);
$producto = $sentenciaProd->fetch();

if (!$producto) {
    exit('El producto no existe. <a href="listar_productos.php">Volver</a>');
}

$categorias = $pdo->query('SELECT id_categoria, nombre FROM categoria WHERE estado = 1 ORDER BY nombre ASC')->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Editar producto - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="card shadow-sm mx-auto" style="max-width: 760px;">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Editar producto</h1>
                <p class="text-secondary">
                    Código: <strong><?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?></strong>
                </p>

                <?php if ($errores): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errores as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form action="editar_producto.php" method="post">
                    <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">

                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="nombre" class="form-label">Nombre</label>
                            <input type="text"
                                   class="form-control"
                                   id="nombre"
                                   name="nombre"
                                   minlength="3"
                                   maxlength="100"
                                   value="<?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?>"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label for="categoria_id" class="form-label">Categoría</label>
                            <select class="form-select" id="categoria_id" name="categoria_id" required>
                                <?php foreach ($categorias as $cat): ?>
                                    <option value="<?= (int) $cat['id_categoria'] ?>"
                                        <?= ((int) $cat['id_categoria'] === (int) $producto['id_categoria']) ? 'selected' : '' ?>>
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
                                   value="<?= (int) $producto['precio'] ?>"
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
                                   value="<?= (int) $producto['stock_actual'] ?>"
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
                                   value="<?= (int) $producto['stock_minimo'] ?>"
                                   required>
                        </div>

                        <div class="col-12">
                            <label for="descripcion" class="form-label">Descripción</label>
                            <textarea class="form-control"
                                      id="descripcion"
                                      name="descripcion"
                                      rows="3"
                                      maxlength="255"><?= htmlspecialchars($producto['descripcion'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Guardar cambios</button>
                            <a href="listar_productos.php" class="btn btn-outline-secondary">Cancelar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
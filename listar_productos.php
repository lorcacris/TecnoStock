<?php
// listar_productos.php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

// 1. Procesar Activar / Desactivar directamente en este archivo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cambiar_estado'])) {
    $idProd = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
    $nuevoEst = filter_input(INPUT_POST, 'nuevo_estado', FILTER_VALIDATE_INT);

    if ($idProd && ($nuevoEst === 0 || $nuevoEst === 1)) {
        $stmtEst = $pdo->prepare('UPDATE producto SET estado = :estado WHERE id_producto = :id');
        $stmtEst->execute([
            ':estado' => $nuevoEst,
            ':id' => $idProd,
        ]);
        header('Location: listar_productos.php?editado=1');
        exit;
    }
}

// 2. Consultar productos con buscador por código, nombre o categoría
$busqueda = trim($_GET['q'] ?? '');

$sql = 'SELECT 
            p.id_producto,
            p.codigo,
            p.nombre,
            p.descripcion,
            c.nombre AS categoria,
            p.precio,
            p.stock_actual,
            p.stock_minimo,
            p.estado
        FROM producto p
        INNER JOIN categoria c ON c.id_categoria = p.id_categoria
        WHERE (:q1 = "" OR p.codigo LIKE :q2 OR p.nombre LIKE :q3 OR c.nombre LIKE :q4)
        ORDER BY p.id_producto DESC';

$sentencia = $pdo->prepare($sql);
$termino = '%' . $busqueda . '%';
$sentencia->execute([
    ':q1' => $busqueda,
    ':q2' => $termino,
    ':q3' => $termino,
    ':q4' => $termino,
]);
$productos = $sentencia->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Productos registrados - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <header class="bg-dark text-white py-3 mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="h5 mb-0">Sistema de Inventario TecnoStock</span>
            <div class="d-flex gap-2 align-items-center">
                <span class="text-light small me-2">
                    Usuario: <?= htmlspecialchars($_SESSION['nombre_usuario'], ENT_QUOTES, 'UTF-8') ?>
                </span>
                <a href="index.php" class="btn btn-sm btn-primary">+ Registrar producto</a>
                <a href="registrar_movimiento.php" class="btn btn-sm btn-info">Entradas / Salidas</a>
                <a href="logout.php" class="btn btn-sm btn-danger">Salir</a>
            </div>
        </div>
    </header>

    <main class="container py-2">
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h1 class="h3 mb-0">Productos registrados</h1>
                </div>

                <?php if (isset($_GET['creado'])): ?>
                        <div class="alert alert-success">Producto guardado correctamente.</div>
                <?php endif; ?>
                <?php if (isset($_GET['editado'])): ?>
                        <div class="alert alert-info">Producto actualizado correctamente.</div>
                <?php endif; ?>
                <?php if (isset($_GET['movimiento'])): ?>
                        <div class="alert alert-success">Movimiento registrado y stock actualizado.</div>
                <?php endif; ?>

                <form action="listar_productos.php" method="get" class="row g-2 mb-4">
                    <div class="col-md-8">
                        <label for="q" class="visually-hidden">Buscar producto</label>
                        <input type="text"
                               class="form-control"
                               id="q"
                               name="q"
                               value="<?= htmlspecialchars($busqueda, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Buscar por código, nombre o categoría...">
                    </div>
                    <div class="col-md-4 d-flex gap-2">
                        <button type="submit" class="btn btn-secondary">Buscar</button>
                        <?php if ($busqueda !== ''): ?>
                                <a href="listar_productos.php" class="btn btn-outline-secondary">Ver todos</a>
                        <?php endif; ?>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Categoría</th>
                                <th>Precio</th>
                                <th>Stock (Actual / Mín.)</th>
                                <th>Alerta Stock</th>
                                <th>Vigencia</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($productos as $producto): ?>
                                    <?php $stockBajo = ((int) $producto['stock_actual'] < (int) $producto['stock_minimo']); ?>
                                    <tr class="<?= $stockBajo ? 'table-warning' : '' ?>">
                                        <td><?= htmlspecialchars($producto['codigo'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($producto['nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td><?= htmlspecialchars($producto['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                                        <td>$<?= number_format((float) $producto['precio'], 0, ',', '.') ?></td>
                                        <td>
                                            <strong><?= (int) $producto['stock_actual'] ?></strong> / <?= (int) $producto['stock_minimo'] ?>
                                        </td>
                                        <td>
                                            <?php if ($stockBajo): ?>
                                                    <span class="badge bg-danger">Stock bajo</span>
                                            <?php else: ?>
                                                    <span class="badge bg-success">Disponible</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if ((int) $producto['estado'] === 1): ?>
                                                    <span class="badge bg-primary">Activo</span>
                                            <?php else: ?>
                                                    <span class="badge bg-secondary">Desactivado</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="d-flex gap-1">
                                            <a href="editar_producto.php?id=<?= (int) $producto['id_producto'] ?>" 
                                               class="btn btn-sm btn-warning">Editar</a>

                                            <form action="listar_productos.php" method="post" class="d-inline">
                                                <input type="hidden" name="cambiar_estado" value="1">
                                                <input type="hidden" name="id_producto" value="<?= (int) $producto['id_producto'] ?>">
                                                <input type="hidden" name="nuevo_estado" value="<?= (int) $producto['estado'] === 1 ? 0 : 1 ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-dark">
                                                    <?= (int) $producto['estado'] === 1 ? 'Desactivar' : 'Activar' ?>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
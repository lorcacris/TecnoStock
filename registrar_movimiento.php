<?php
// registrar_movimiento.php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
    $tipo = trim($_POST['tipo'] ?? '');
    $cantidad = filter_input(INPUT_POST, 'cantidad', FILTER_VALIDATE_INT);
    $observacion = trim($_POST['observacion'] ?? '');
    $idUsuario = (int) $_SESSION['id_usuario'];

    if (!$idProducto || $idProducto < 1) {
        $errores[] = 'Seleccione un producto válido.';
    }
    if ($tipo !== 'ENTRADA' && $tipo !== 'SALIDA') {
        $errores[] = 'Tipo de movimiento inválido.';
    }
    if (!$cantidad || $cantidad < 1) {
        $errores[] = 'La cantidad debe ser un número entero mayor a cero.';
    }

    if (!$errores) {
        try {
            $pdo->beginTransaction();

            // 1. Consultar stock actual del producto activo
            $stmtProd = $pdo->prepare('SELECT stock_actual, estado FROM producto WHERE id_producto = :id FOR UPDATE');
            $stmtProd->execute([':id' => $idProducto]);
            $prod = $stmtProd->fetch();

            if (!$prod || (int) $prod['estado'] !== 1) {
                $pdo->rollBack();
                $errores[] = 'El producto no existe o se encuentra desactivado.';
            } elseif ($tipo === 'SALIDA' && ((int) $prod['stock_actual'] - $cantidad) < 0) {
                // Regla de negocio: Una salida no puede dejar el stock bajo cero
                $pdo->rollBack();
                $errores[] = 'Stock insuficiente. Stock disponible actual: ' . (int) $prod['stock_actual'];
            } else {
                $nuevoStock = ($tipo === 'ENTRADA')
                    ? (int) $prod['stock_actual'] + $cantidad
                    : (int) $prod['stock_actual'] - $cantidad;

                // 2. Actualizar stock automáticamente
                $stmtUpd = $pdo->prepare('UPDATE producto SET stock_actual = :stock WHERE id_producto = :id');
                $stmtUpd->execute([
                    ':stock' => $nuevoStock,
                    ':id' => $idProducto,
                ]);

                // 3. Registrar el movimiento con fecha, tipo, cantidad, producto y usuario
                $stmtMov = $pdo->prepare('INSERT INTO movimiento 
                    (tipo, cantidad, observacion, id_producto, id_usuario) 
                    VALUES (:tipo, :cantidad, :observacion, :id_producto, :id_usuario)');
                $stmtMov->execute([
                    ':tipo' => $tipo,
                    ':cantidad' => $cantidad,
                    ':observacion' => $observacion !== '' ? $observacion : null,
                    ':id_producto' => $idProducto,
                    ':id_usuario' => $idUsuario,
                ]);

                $pdo->commit();
                header('Location: listar_productos.php?movimiento=1');
                exit;
            }
        } catch (PDOException $error) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errores[] = 'No fue posible registrar el movimiento.';
        }
    }
}

// Productos activos para el selector
$productosActivos = $pdo->query('SELECT id_producto, codigo, nombre, stock_actual FROM producto WHERE estado = 1 ORDER BY nombre ASC')->fetchAll();

// Historial de últimos movimientos con INNER JOIN
$sqlHistorial = 'SELECT m.fecha_hora, m.tipo, m.cantidad, m.observacion, 
                        p.codigo, p.nombre AS producto, u.nombre AS usuario
                 FROM movimiento m
                 INNER JOIN producto p ON p.id_producto = m.id_producto
                 INNER JOIN usuario u ON u.id_usuario = m.id_usuario
                 ORDER BY m.id_movimiento DESC LIMIT 15';
$movimientos = $pdo->query($sqlHistorial)->fetchAll();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Movimientos de inventario - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <header class="bg-dark text-white py-3 mb-4">
        <div class="container d-flex justify-content-between align-items-center">
            <span class="h5 mb-0">Sistema de Inventario TecnoStock</span>
            <div class="d-flex gap-2">
                <a href="listar_productos.php" class="btn btn-sm btn-outline-light">Ver productos</a>
                <a href="index.php" class="btn btn-sm btn-primary">+ Registrar producto</a>
                <a href="logout.php" class="btn btn-sm btn-danger">Salir</a>
            </div>
        </div>
    </header>

    <main class="container py-2">
        <div class="card shadow-sm mx-auto mb-4" style="max-width: 760px;">
            <div class="card-body p-4">
                <h1 class="h3 mb-3">Registrar entrada o salida</h1>
                <p class="text-secondary">El stock se actualizará automáticamente tras guardar.</p>

                <?php if ($errores): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errores as $err): ?>
                                <li><?= htmlspecialchars($err, ENT_QUOTES, 'UTF-8') ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form id="formMovimiento" action="registrar_movimiento.php" method="post">
                    <div class="row g-3">
                        <div class="col-md-12">
                            <label for="id_producto" class="form-label">Producto (Solo activos)</label>
                            <select class="form-select" id="id_producto" name="id_producto" required>
                                <option value="">Seleccione un producto...</option>
                                <?php foreach ($productosActivos as $p): ?>
                                    <option value="<?= (int) $p['id_producto'] ?>">
                                        <?= htmlspecialchars($p['codigo'] . ' - ' . $p['nombre'], ENT_QUOTES, 'UTF-8') ?> 
                                        (Stock actual: <?= (int) $p['stock_actual'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="tipo" class="form-label">Tipo de movimiento</label>
                            <select class="form-select" id="tipo" name="tipo" required>
                                <option value="ENTRADA">ENTRADA (Suma stock)</option>
                                <option value="SALIDA">SALIDA (Descuenta stock)</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="cantidad" class="form-label">Cantidad</label>
                            <input type="number"
                                   class="form-control"
                                   id="cantidad"
                                   name="cantidad"
                                   min="1"
                                   step="1"
                                   required>
                        </div>

                        <div class="col-12">
                            <label for="observacion" class="form-label">Observación</label>
                            <input type="text"
                                   class="form-control"
                                   id="observacion"
                                   name="observacion"
                                   maxlength="255"
                                   placeholder="Ej: Compra a proveedor / Venta boleta #104">
                        </div>

                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Registrar movimiento</button>
                            <a href="listar_productos.php" class="btn btn-outline-secondary">Volver al listado</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Tabla de historial de movimientos -->
        <div class="card shadow-sm">
            <div class="card-body p-4">
                <h2 class="h5 mb-3">Últimos movimientos registrados</h2>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Fecha y Hora</th>
                                <th>Producto</th>
                                <th>Tipo</th>
                                <th>Cantidad</th>
                                <th>Responsable</th>
                                <th>Observación</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($movimientos as $mov): ?>
                                <tr>
                                    <td><?= htmlspecialchars($mov['fecha_hora'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($mov['codigo'] . ' - ' . $mov['producto'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <span class="badge <?= $mov['tipo'] === 'ENTRADA' ? 'bg-success' : 'bg-warning text-dark' ?>">
                                            <?= htmlspecialchars($mov['tipo'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td><strong><?= (int) $mov['cantidad'] ?></strong></td>
                                    <td><?= htmlspecialchars($mov['usuario'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><?= htmlspecialchars($mov['observacion'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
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
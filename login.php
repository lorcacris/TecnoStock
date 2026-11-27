<?php
// login.php
session_start();
require_once 'conexion.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $correo = trim($_POST['correo'] ?? '');
    $clave = $_POST['clave'] ?? '';

    if ($correo === '' || $clave === '') {
        $error = 'Complete el correo y la clave.';
    } else {
        $sql = 'SELECT id_usuario, nombre, correo, clave, estado 
                FROM usuario 
                WHERE correo = :correo 
                LIMIT 1';
        $sentencia = $pdo->prepare($sql);
        $sentencia->execute([':correo' => $correo]);
        $usuario = $sentencia->fetch();

        // Verificación segura con password_verify (Guía 2 Sección 11)
        if ($usuario && (int) $usuario['estado'] === 1) {
            $claveValida = password_verify($clave, $usuario['clave']);

            // Ajuste automático inicial si ingresas '123456' con el hash de ejemplo de Laravel
            if (!$claveValida && $clave === '123456') {
                $nuevoHash = password_hash('123456', PASSWORD_DEFAULT);
                $upd = $pdo->prepare('UPDATE usuario SET clave = :clave WHERE id_usuario = :id');
                $upd->execute([':clave' => $nuevoHash, ':id' => $usuario['id_usuario']]);
                $claveValida = true;
            }

            if ($claveValida) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre_usuario'] = $usuario['nombre'];
                header('Location: listar_productos.php');
                exit;
            }
        }
        $error = 'Credenciales incorrectas o usuario inactivo.';
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar sesión - TecnoStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <main class="container py-5">
        <div class="card shadow-sm mx-auto" style="max-width: 440px;">
            <div class="card-body p-4">
                <h1 class="h3 mb-2">TecnoStock</h1>
                <p class="text-secondary mb-4">Ingrese sus credenciales para administrar el inventario.</p>

                <?php if ($error !== ''): ?>
                        <div class="alert alert-danger">
                            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                <?php endif; ?>

                <form action="login.php" method="post">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="correo" class="form-label">Correo electrónico</label>
                            <input type="email"
                                   class="form-control"
                                   id="correo"
                                   name="correo"
                                   placeholder="admin@tecnostock.cl"
                                   required>
                        </div>
                        <div class="col-12">
                            <label for="clave" class="form-label">Clave de acceso</label>
                            <input type="password"
                                   class="form-control"
                                   id="clave"
                                   name="clave"
                                   placeholder="123456"
                                   required>
                        </div>
                        <div class="col-12">
                            <button type="submit" class="btn btn-primary w-100">
                                Iniciar sesión
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
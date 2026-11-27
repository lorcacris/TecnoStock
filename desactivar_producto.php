<?php
// desactivar_producto.php
session_start();
if (!isset($_SESSION['id_usuario'])) {
    header('Location: login.php');
    exit;
}
require_once 'conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Método no permitido.');
}

$idProducto = filter_input(INPUT_POST, 'id_producto', FILTER_VALIDATE_INT);
$nuevoEstado = filter_input(INPUT_POST, 'nuevo_estado', FILTER_VALIDATE_INT);

if ($idProducto && ($nuevoEstado === 0 || $nuevoEstado === 1)) {
    $sql = 'UPDATE producto SET estado = :estado WHERE id_producto = :id_producto';
    $sentencia = $pdo->prepare($sql);
    $sentencia->execute([
        ':estado' => $nuevoEstado,
        ':id_producto' => $idProducto,
    ]);
}

header('Location: listar_productos.php?editado=1');
exit;

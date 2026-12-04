<?php
session_start();

require_once __DIR__ . '/../config/database.php';
// require_once __DIR__ . '/../models/Produccion.php';

if (!isset($_SESSION['usuario'])) {
    header("Location: ../views/usuarios/login.php");
    exit;
}

$db = getConnection();
if (!$db) {
    die("Error de conexión a la base de datos");
}

// $produccionModel = new Produccion($db);

$accion = $_GET['accion'] ?? '';

switch ($accion) {
    case 'registrar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // TODO: Lógica para registrar producción/cosecha
            $_SESSION['alert'] = [
                'icon'  => 'success',
                'title' => 'Producción registrada',
                'text'  => 'La producción ha sido registrada exitosamente'
            ];
        }
        break;

    case 'editar':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $id = intval($_POST['id'] ?? 0);
            if ($id > 0) {
                // TODO: Lógica para editar
                $_SESSION['alert'] = [
                    'icon'  => 'success',
                    'title' => 'Producción actualizada',
                    'text'  => 'El registro ha sido actualizado exitosamente'
                ];
            }
        }
        break;

    case 'eliminar':
        $id = intval($_POST['id'] ?? 0);
        if ($id > 0) {
            // TODO: Lógica para eliminar
            $_SESSION['alert'] = [
                'icon'  => 'success',
                'title' => 'Producción eliminada',
                'text'  => 'El registro ha sido eliminado exitosamente'
            ];
        }
        break;
}

header("Location: ../views/dashboard/produccion.php");
exit;
?>

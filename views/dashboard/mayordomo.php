<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: ../usuarios/login.php");
    exit;
}

$rol = strtolower(trim($_SESSION['usuario']['rol'] ?? $_SESSION['usuario']['Niveldeacceso'] ?? ''));
if ($rol !== 'mayordomo') {
    header("Location: ../usuarios/login.php");
    exit;
}

$titulo = "Dashboard Mayordomo - SIPROF";
require_once __DIR__ . '/../layouts/header.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../models/Labor.php';
require_once __DIR__ . '/../../models/Produccion.php';
require_once __DIR__ . '/../../models/Material.php';
require_once __DIR__ . '/../../models/Lote.php';
require_once __DIR__ . '/../../models/Usuario.php';

$db = getConnection();

$laborModel    = new Labor($db);
$producModel   = new Produccion($db);
$materialModel = new Material($db);
$loteModel     = new Lote($db);
$usuarioModel  = new Usuario($db);

$labores    = $laborModel->obtenerTodos();
$producciones = $producModel->obtenerTodos();
$materiales = $materialModel->obtenerTodos();
$lotes      = $loteModel->obtenerTodos();
$usuarios   = $usuarioModel->obtenerTodos();

// Métricas
$totalLabores      = count($labores);
$laboresPendientes = count(array_filter($labores, fn($l) => strtolower($l['Estado']) === 'pendiente'));
$laboresEnProceso  = count(array_filter($labores, fn($l) => strtolower($l['Estado']) === 'proceso'));
$stockCritico      = count(array_filter($materiales, fn($m) => $m['Cantidad'] <= $m['StockMinimo']));
$trabajadores      = array_filter($usuarios, fn($u) => strtolower($u['Niveldeacceso']) === 'trabajador');
$lotesActivos      = count(array_filter($lotes, fn($l) => $l['Estado'] === 'Activo'));
?>

<style>
    .font-outfit { font-family: 'Outfit', sans-serif; }
    .animate-fade-in { animation: fadeIn 0.5s ease-out; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
</style>

<div class="font-outfit space-y-8 animate-fade-in p-2 md:p-4">

    <!-- Header -->
    <div class="bg-gradient-to-r from-blue-800 to-blue-600 rounded-[2rem] shadow-xl p-8 md:p-10 text-white relative overflow-hidden">
        <div class="absolute top-0 right-0 w-64 h-64 bg-white/10 rounded-full mix-blend-overlay filter blur-3xl transform translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 w-80 h-80 bg-black/10 rounded-full mix-blend-overlay filter blur-3xl transform -translate-x-1/3 translate-y-1/3 pointer-events-none"></div>
        <div class="relative z-10">
            <p class="text-blue-300 text-sm font-semibold uppercase tracking-widest mb-2">Panel de Mayordomo</p>
            <h2 class="text-4xl md:text-5xl font-extrabold tracking-tight mb-3">
                Bienvenido, <span class="text-blue-300"><?= htmlspecialchars(explode(' ', $_SESSION['usuario']['nombre'])[0]) ?></span>
            </h2>
            <p class="text-blue-100/80 text-lg font-light">Gestiona las operaciones diarias de la finca desde aquí.</p>
        </div>
    </div>

    <!-- Estadísticas -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">

        <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-amber-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-clock text-amber-600 text-lg"></i>
                </div>
                <span class="text-[10px] font-bold text-amber-600 bg-amber-50 px-2 py-1 rounded-lg uppercase">Pendientes</span>
            </div>
            <p class="text-3xl font-extrabold <?= $laboresPendientes > 0 ? 'text-amber-600' : 'text-gray-900' ?>"><?= $laboresPendientes ?></p>
            <p class="text-xs text-gray-500 font-medium mt-1">Labores sin asignar</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-blue-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-spinner text-blue-600 text-lg"></i>
                </div>
                <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded-lg uppercase">En proceso</span>
            </div>
            <p class="text-3xl font-extrabold text-blue-600"><?= $laboresEnProceso ?></p>
            <p class="text-xs text-gray-500 font-medium mt-1">Labores activas</p>
        </div>

        <div class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-<?= $stockCritico > 0 ? 'red' : 'emerald' ?>-50 rounded-xl flex items-center justify-center">
                    <i class="fas fa-boxes-stacked text-<?= $stockCritico > 0 ? 'red' : 'emerald' ?>-600 text-lg"></i>
                </div>
                <span class="text-[10px] font-bold text-<?= $stockCritico > 0 ? 'red' : 'emerald' ?>-600 bg-<?= $stockCritico > 0 ? 'red' : 'emerald' ?>-50 px-2 py-1 rounded-lg uppercase">Stock</span>
            </div>
            <p class="text-3xl font-extrabold <?= $stockCritico > 0 ? 'text-red-600' : 'text-gray-900' ?>"><?= $stockCritico ?></p>
            <p class="text-xs text-gray-500 font-medium mt-1">Materiales críticos</p>
        </div>

        <div class="bg-gradient-to-br from-blue-600 to-blue-800 rounded-2xl p-5 shadow-sm text-white">
            <div class="flex items-center justify-between mb-3">
                <div class="w-11 h-11 bg-white/20 rounded-xl flex items-center justify-center">
                    <i class="fas fa-users text-white text-lg"></i>
                </div>
                <span class="text-[10px] font-bold text-blue-200 bg-white/10 px-2 py-1 rounded-lg uppercase">Personal</span>
            </div>
            <p class="text-3xl font-extrabold"><?= count($trabajadores) ?></p>
            <p class="text-xs text-blue-200 font-medium mt-1">Trabajadores activos</p>
        </div>

    </div>

    <!-- Accesos rápidos -->
    <div>
        <h3 class="text-lg font-bold text-gray-800 mb-4 flex items-center gap-2">
            <i class="fas fa-bolt text-blue-600"></i> Accesos Rápidos
        </h3>
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            <?php
            $accesos = [
                ['href' => 'labores.php',    'icon' => 'fa-list-check',   'label' => 'Labores',    'color' => 'blue'],
                ['href' => 'produccion.php', 'icon' => 'fa-chart-line',   'label' => 'Producción', 'color' => 'emerald'],
                ['href' => 'lotes.php',      'icon' => 'fa-map',          'label' => 'Lotes',      'color' => 'green'],
                ['href' => 'cultivos.php',   'icon' => 'fa-seedling',     'label' => 'Cultivos',   'color' => 'lime'],
                ['href' => 'materiales.php', 'icon' => 'fa-boxes-stacked','label' => 'Materiales', 'color' => 'orange'],
                ['href' => 'pagos.php',      'icon' => 'fa-dollar-sign',  'label' => 'Pagos',      'color' => 'purple'],
            ];
            foreach ($accesos as $a):
            ?>
            <a href="<?= $a['href'] ?>"
               class="bg-white rounded-2xl border border-gray-100 p-5 shadow-sm hover:shadow-md hover:-translate-y-1 transition-all text-center group">
                <div class="w-12 h-12 bg-<?= $a['color'] ?>-50 rounded-xl flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform">
                    <i class="fas <?= $a['icon'] ?> text-<?= $a['color'] ?>-600 text-xl"></i>
                </div>
                <p class="text-sm font-bold text-gray-700"><?= $a['label'] ?></p>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Últimas labores -->
    <div class="bg-white rounded-2xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-100 flex items-center justify-between">
            <h3 class="text-lg font-bold text-gray-800 flex items-center gap-2">
                <i class="fas fa-list-check text-blue-600"></i> Últimas Labores
            </h3>
            <a href="labores.php" class="text-sm text-blue-600 hover:text-blue-700 font-semibold flex items-center gap-1">
                Ver todas <i class="fas fa-arrow-right text-xs"></i>
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left min-w-[700px]">
                <thead>
                    <tr class="bg-gray-50 border-b border-gray-100">
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Tarea</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Lote</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Inicio</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-500 uppercase tracking-widest">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-50">
                    <?php if (empty($labores)): ?>
                        <tr><td colspan="4" class="px-6 py-10 text-center text-gray-400 font-medium">
                            Sin labores registradas.
                        </td></tr>
                    <?php else: ?>
                        <?php foreach (array_slice($labores, 0, 6) as $l):
                            $est = strtolower($l['Estado'] ?? '');
                            $badge = match($est) {
                                'pendiente' => 'bg-amber-50 text-amber-700',
                                'proceso'   => 'bg-blue-50 text-blue-700',
                                'cancelada' => 'bg-red-50 text-red-700',
                                default     => 'bg-gray-100 text-gray-600',
                            };
                        ?>
                        <tr class="hover:bg-gray-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <p class="font-semibold text-gray-800"><?= htmlspecialchars($l['Tarea']) ?></p>
                                <p class="text-xs text-gray-400 mt-0.5 truncate max-w-xs"><?= htmlspecialchars($l['Descripcionlabor'] ?? '') ?></p>
                            </td>
                            <td class="px-6 py-4 text-sm font-medium text-gray-600"><?= htmlspecialchars($l['LoteNombre'] ?? 'N/A') ?></td>
                            <td class="px-6 py-4 text-sm text-gray-500"><?= htmlspecialchars($l['Fechainicio'] ?? '-') ?></td>
                            <td class="px-6 py-4">
                                <span class="px-3 py-1 rounded-xl text-xs font-bold uppercase <?= $badge ?>">
                                    <?= ucfirst($l['Estado'] ?? '-') ?>
                                </span>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Materiales críticos -->
    <?php if ($stockCritico > 0): ?>
    <div class="bg-white rounded-2xl border border-red-100 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-red-100 bg-red-50/50 flex items-center gap-3">
            <i class="fas fa-triangle-exclamation text-red-500 text-xl"></i>
            <h3 class="text-lg font-bold text-red-800">Materiales con Stock Crítico</h3>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <?php foreach (array_filter($materiales, fn($m) => $m['Cantidad'] <= $m['StockMinimo']) as $m): ?>
            <div class="flex items-center gap-3 p-3 bg-red-50 rounded-xl border border-red-100">
                <div class="w-10 h-10 bg-red-100 rounded-lg flex items-center justify-center flex-shrink-0">
                    <i class="fas fa-box text-red-500 text-sm"></i>
                </div>
                <div class="min-w-0">
                    <p class="font-bold text-gray-800 text-sm truncate"><?= htmlspecialchars($m['Nombre']) ?></p>
                    <p class="text-xs text-red-600 font-medium"><?= $m['Cantidad'] ?> / <?= $m['StockMinimo'] ?> <?= htmlspecialchars($m['Unidad']) ?></p>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>

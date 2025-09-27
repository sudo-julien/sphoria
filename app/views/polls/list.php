<?php
/**
 * Sphoria – polls/list.php (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y la funcionalidad original.
 * El diseño ha sido completamente reconstruido para una experiencia de usuario superior.
 */

$title = 'Encuestas de la Comunidad';

// --- Placeholders de helpers y datos si este archivo se usa de forma aislada ---
if (!function_exists('e')) { function e($string) { return htmlspecialchars($string, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('url')) { function url($path) { return $path; } }
$rows = $rows ?? [
    ['id' => 1, 'question' => '¿Crees que Bitcoin alcanzará un nuevo ATH antes de fin de año?', 'creator_username' => 'CryptoWizard', 'created_at' => '2025-09-25 10:30:00', 'status' => 'open', 'type' => 'paid', 'entries' => 1254, 'opt_a' => 'Sí, definitivamente', 'opt_b' => 'No, será el próximo año', 'opt_c' => 'Se mantendrá lateral', 'end_at' => '2025-09-26 10:30:00'],
    ['id' => 2, 'question' => '¿Cuál es el ecosistema L2 con mayor potencial para 2026?', 'creator_username' => 'Layer2Maxi', 'created_at' => '2025-09-24 18:00:00', 'status' => 'closed', 'type' => 'free', 'entries' => 876, 'opt_a' => 'Arbitrum', 'opt_b' => 'Optimism', 'opt_c' => 'zkSync', 'end_at' => '2025-09-25 18:00:00'],
];
$per = $per ?? 10;
$page = $page ?? 1;
?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-input { width: 100%; background: rgba(13, 12, 20, 0.8); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 0.75rem; padding: 0.75rem 1rem; color: var(--color-text, #EAEAFB); outline: none; transition: border-color 0.2s, box-shadow 0.2s; }
    .form-input:focus { border-color: var(--color-secondary, #00BFFF); box-shadow: 0 0 0 3px var(--color-glow, rgba(0, 191, 255, 0.5)); }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.75rem 1.5rem; border-radius: 0.75rem; font-weight: 600; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .custom-select {
        -webkit-appearance: none; -moz-appearance: none; appearance: none;
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%239ca3af' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='M6 8l4 4 4-4'/%3e%3c/svg%3e");
        background-position: right 0.75rem center; background-repeat: no-repeat; background-size: 1.25em; padding-right: 2.5rem;
    }
</style>

<div class="mx-auto max-w-7xl px-4">
    <header class="my-12">
        <div class="flex flex-col md:flex-row justify-between items-center gap-6">
            <div>
                <h1 class="text-4xl md:text-5xl font-bold text-white">Encuestas de la Comunidad</h1>
                <p class="mt-2 text-slate-400">Participa en las decisiones y predicciones del ecosistema Sphoria.</p>
            </div>
            <a href="/polls/create" class="form-button form-button-primary w-full md:w-auto">
                <svg class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" /></svg>
                Crear Encuesta
            </a>
        </div>
    </header>

    <section class="glass-card p-4 mb-8">
        <form id="poll-filters" method="GET" class="flex flex-col md:flex-row gap-4">
            <div class="relative flex-grow">
                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none"><svg class="h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" /></svg></div>
                <input type="text" name="q" value="<?= e($_GET['q'] ?? '') ?>" placeholder="Buscar encuestas por pregunta o creador..." class="form-input !rounded-full pl-12 w-full">
            </div>
            <div class="flex-shrink-0 grid grid-cols-2 sm:flex gap-2">
                <select name="type" class="form-input custom-select !rounded-full">
                    <option value="">Todos los tipos</option>
                    <option value="free" <?= ($_GET['type'] ?? '') === 'free' ? 'selected' : '' ?>>Gratuitas</option>
                    <option value="paid" <?= ($_GET['type'] ?? '') === 'paid' ? 'selected' : '' ?>>Pagadas</option>
                </select>
                <select name="status" class="form-input custom-select !rounded-full">
                    <option value="">Todos los estados</option>
                    <option value="open" <?= ($_GET['status'] ?? '') === 'open' ? 'selected' : '' ?>>Abiertas</option>
                    <option value="closed" <?= ($_GET['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Cerradas</option>
                </select>
            </div>
        </form>
    </section>

    <main class="grid gap-6">
        <?php if (empty($rows)): ?>
            <div class="glass-card p-12 text-center">
                <p class="text-slate-400 text-lg">No se encontraron encuestas con estos filtros.</p>
                <a href="/polls/create" class="inline-block mt-6 form-button form-button-primary">Crear la primera encuesta</a>
            </div>
        <?php else: ?>
            <?php foreach ($rows as $poll): ?>
                <a href="/polls/<?= $poll['id'] ?>" class="glass-card p-6 block hover:border-secondary transition-colors duration-300">
                    <div class="flex flex-col sm:flex-row items-start justify-between gap-4 mb-4">
                        <div class="flex-1">
                            <h3 class="text-xl font-bold text-white mb-2"><?= e($poll['question']) ?></h3>
                            <div class="flex items-center flex-wrap gap-x-4 gap-y-1 text-sm text-slate-400">
                                <span>Creado por <strong class="text-slate-300">@<?= e($poll['creator_username']) ?></strong></span>
                                <span><time><?= date('d M, Y', strtotime($poll['created_at'])) ?></time></span>
                            </div>
                        </div>
                        <div class="flex-shrink-0 flex flex-col items-end gap-2">
                            <div class="flex items-center gap-2">
                                <?php if ($poll['type'] === 'paid'): ?><span class="px-2 py-1 text-xs font-bold text-amber-900 bg-amber-400 rounded-full">PAGADA</span><?php endif; ?>
                                <span class="px-2 py-1 text-xs font-bold rounded-full <?= $poll['status'] === 'open' ? 'bg-emerald-500/20 text-emerald-300' : 'bg-rose-500/20 text-rose-300' ?>">
                                    <?= $poll['status'] === 'open' ? 'Abierta' : 'Cerrada' ?>
                                </span>
                            </div>
                            <div class="text-sm text-slate-300"><strong class="text-white"><?= number_format($poll['entries'] ?? 0) ?></strong> Votos</div>
                        </div>
                    </div>
                    <div class="text-xs text-slate-500">
                        <?php if ($poll['status'] === 'open'): ?>
                            Cierra en: <?= date('d/m/Y H:i', strtotime($poll['end_at'])) ?>
                        <?php else: ?>
                            Cerrada el: <?= date('d/m/Y H:i', strtotime($poll['end_at'])) ?>
                        <?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
        <?php endif; ?>
    </main>

    <?php if (isset($per) && isset($page) && count($rows) === $per): ?>
        <footer class="mt-12 text-center">
            <a href="?<?= http_build_query(array_merge($_GET, ['page' => ($page + 1)])) ?>" class="form-button form-button-secondary">
                Cargar más encuestas
            </a>
        </footer>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filtersForm = document.getElementById('poll-filters');
    if (filtersForm) {
        // Enviar el formulario automáticamente al cambiar los selectores
        filtersForm.querySelectorAll('select').forEach(select => {
            select.addEventListener('change', () => {
                filtersForm.submit();
            });
        });

        // Prevenir envío doble si el usuario presiona Enter en el campo de búsqueda
        filtersForm.addEventListener('submit', (e) => {
            // Si ya hay un timeout pendiente para el envío, lo cancelamos
            clearTimeout(window.pollFilterTimeout);
        });

        const searchInput = filtersForm.querySelector('input[name="q"]');
        searchInput.addEventListener('input', () => {
            clearTimeout(window.pollFilterTimeout);
            window.pollFilterTimeout = setTimeout(() => {
                filtersForm.submit();
            }, 500); // Espera 500ms después de que el usuario deje de escribir
        });
    }
});
</script>
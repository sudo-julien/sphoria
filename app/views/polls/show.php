<?php
/**
 * Sphoria – polls/show.php (FINAL & CORRECTED REDESIGN)
 * Se ha preservado toda la lógica PHP y la funcionalidad original.
 * El diseño ha sido completamente reconstruido para una experiencia de votación inmersiva.
 */

$title = $title ?? 'Encuesta';

// --- Placeholders de helpers y datos si este archivo es independiente ---
if (!function_exists('e')) { function e($string) { return htmlspecialchars($string, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('csrf_field')) { function csrf_field() { return '<input type="hidden" name="_csrf" value="dummy-token">'; } }
$poll = $poll ?? [
    'id' => 1,
    'question' => '¿Crees que Bitcoin alcanzará un nuevo ATH antes de fin de año?',
    'description' => 'Considerando las condiciones actuales del mercado, la próxima reducción a la mitad y los ciclos históricos, ¿cuál es tu predicción para el precio de Bitcoin en los próximos meses?',
    'creator_username' => 'CryptoWizard',
    'created_at' => '2025-09-25 10:30:00',
    'status' => 'open',
    'type' => 'paid',
    'cost_usd' => 2.50,
    'entries' => 1254,
    'opt_a' => 'Sí, superará los $100k este año',
    'opt_b' => 'No, será en 2026',
    'opt_c' => 'Se mantendrá en el rango actual',
    'end_at' => '2025-09-26 10:30:00'
];
$entryOpen = $entryOpen ?? true;
$myEntry = $myEntry ?? null; // o ['option' => 'a', 'created_at' => '2025-09-25 11:00:00'];
$resultDue = $resultDue ?? false;
$counts = $counts ?? ['a' => 700, 'b' => 400, 'c' => 154];
$canManage = $canManage ?? true;

?>

<style>
    .glass-card { background: var(--glass-bg, rgba(22, 21, 35, 0.5)); backdrop-filter: blur(15px); border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 1.5rem; }
    .form-button { display: inline-flex; align-items: center; justify-content: center; padding: 0.8rem 1.5rem; border-radius: 0.75rem; font-weight: 600; font-size: 1rem; transition: all 0.2s ease; border: none; cursor: pointer; }
    .form-button-primary { background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF)); color: white; }
    .form-button-primary:hover { transform: scale(1.05); }
    .form-button-danger { background: rgba(255, 82, 82, 0.15); border: 1px solid rgba(255, 82, 82, 0.2); color: #ff8a8a; }
    .form-button-danger:hover { background: rgba(255, 82, 82, 0.25); color: white; }
    .vote-option-label {
        border: 2px solid rgba(255, 255, 255, 0.1);
        transition: border-color 0.2s, background-color 0.2s;
    }
    .vote-option-input:checked + .vote-option-label {
        border-color: var(--color-secondary, #00BFFF);
        background-color: rgba(0, 191, 255, 0.1);
    }
    .progress-bar-bg { background-color: rgba(255, 255, 255, 0.08); }
    .progress-bar-fill {
        background: linear-gradient(90deg, var(--color-primary, #8A2BE2), var(--color-secondary, #00BFFF));
        transition: width 1s cubic-bezier(0.25, 1, 0.5, 1);
    }
</style>

<div class="mx-auto max-w-4xl">
    <section class="glass-card p-8 mb-8 text-center">
        <div class="flex justify-center items-center gap-4">
            <?php if ($poll['status'] === 'open'): ?>
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-500/20 text-emerald-300">ABIERTA</span>
            <?php else: ?>
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-rose-500/20 text-rose-300">CERRADA</span>
            <?php endif; ?>
            <?php if ($poll['type'] === 'paid'): ?>
                <span class="px-3 py-1 text-xs font-bold text-amber-900 bg-amber-400 rounded-full">PAGADA</span>
            <?php endif; ?>
        </div>
        <h1 class="text-3xl md:text-4xl font-bold text-white my-4"><?= e($poll['question']) ?></h1>
        <?php if (!empty($poll['description'])): ?>
            <p class="text-slate-400 max-w-2xl mx-auto"><?= e($poll['description']) ?></p>
        <?php endif; ?>
        <div class="mt-6 pt-6 border-t border-white/10 flex flex-col sm:flex-row justify-center items-center gap-x-6 gap-y-2 text-sm text-slate-400">
            <span>Creado por <strong class="text-slate-300">@<?= e($poll['creator_username'] ?? 'Usuario') ?></strong></span>
            <span><strong class="text-white"><?= number_format($poll['entries'] ?? 0) ?></strong> Votos</span>
            <span>Cierra en <strong class="text-white"><?= date('d M, Y', strtotime($poll['end_at'])) ?></strong></span>
        </div>
    </section>

    <?php if ($poll['status'] === 'open' && $entryOpen && !$myEntry): ?>
        <section class="glass-card p-8 mb-8">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">Emite tu Voto</h2>
            <form method="POST" action="/polls/<?= $poll['id'] ?>/enter">
                <?= csrf_field() ?>
                <div class="space-y-4">
                    <label class="block"><input type="radio" name="choice" value="A" class="sr-only vote-option-input"><div class="vote-option-label p-4 rounded-lg cursor-pointer"><span class="text-lg font-semibold text-white"><?= e($poll['opt_a']) ?></span></div></label>
                    <label class="block"><input type="radio" name="choice" value="B" class="sr-only vote-option-input"><div class="vote-option-label p-4 rounded-lg cursor-pointer"><span class="text-lg font-semibold text-white"><?= e($poll['opt_b']) ?></span></div></label>
                    <?php if (!empty($poll['opt_c'])): ?>
                        <label class="block"><input type="radio" name="choice" value="C" class="sr-only vote-option-input"><div class="vote-option-label p-4 rounded-lg cursor-pointer"><span class="text-lg font-semibold text-white"><?= e($poll['opt_c']) ?></span></div></label>
                    <?php endif; ?>
                </div>
                <?php if ($poll['type'] === 'paid'): ?>
                    <div class="mt-6 p-4 bg-amber-500/10 border border-amber-500/30 rounded-lg text-center">
                        <p class="font-semibold text-amber-300">Esta es una encuesta pagada. Se requiere un pago de $<?= number_format($poll['cost_usd'], 2) ?> (simulado).</p>
                    </div>
                <?php endif; ?>
                <div class="mt-6"><button type="submit" class="form-button form-button-primary w-full text-lg"><?= $poll['type'] === 'paid' ? 'Pagar y Votar' : 'Confirmar Voto' ?></button></div>
            </form>
        </section>
    <?php elseif ($myEntry): ?>
        <section class="glass-card p-6 mb-8 bg-blue-500/10 border-blue-500/30">
            <h3 class="text-xl font-bold text-blue-300 mb-2">Ya has votado</h3>
            <p class="text-lg text-white">Tu elección fue: <strong>"<?= e($poll['opt_' . strtolower($myEntry['option'])]) ?>"</strong>.</p>
            <p class="text-sm text-slate-400 mt-1">Votaste el <?= date('d/m/Y H:i', strtotime($myEntry['created_at'])) ?></p>
        </section>
    <?php endif; ?>
    
    <?php if ($poll['status'] === 'closed' || $resultDue): ?>
        <section class="glass-card p-8 mb-8">
            <h2 class="text-2xl font-bold text-white mb-6">Resultados Finales</h2>
            <?php
            $total = max(1, array_sum($counts ?? []));
            $options = ['a' => $poll['opt_a'], 'b' => $poll['opt_b']];
            if (!empty($poll['opt_c'])) $options['c'] = $poll['opt_c'];
            ?>
            <div class="space-y-6">
                <?php foreach ($options as $key => $option): ?>
                    <?php $count = $counts[$key] ?? 0; $percentage = round(($count / $total) * 100, 1); ?>
                    <div>
                        <div class="flex justify-between items-baseline mb-2">
                            <span class="text-lg font-semibold text-white"><?= e($option) ?></span>
                            <span class="text-sm text-slate-400"><?= number_format($count) ?> votos (<span class="font-bold text-slate-200"><?= $percentage ?>%</span>)</span>
                        </div>
                        <div class="w-full progress-bar-bg rounded-full h-4 overflow-hidden">
                            <div class="progress-bar-fill h-4 rounded-full" style="width: <?= $percentage ?>%"></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <footer class="flex justify-between items-center">
        <a href="/polls" class="form-button form-button-secondary">&larr; Volver a Encuestas</a>
        <?php if (isset($canManage) && $canManage && $poll['status'] === 'open'): ?>
            <button class="form-button form-button-danger">Cerrar Encuesta Ahora</button>
        <?php endif; ?>
    </footer>
</div>
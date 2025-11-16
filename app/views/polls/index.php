<?php
/**
 * Sphoria – Polls Index
 * Página principal de encuestas
 */

$me = (array)($user ?? current_user() ?? []);
$title = 'Encuestas';
$polls = $polls ?? [];
?>
<div class="mx-auto max-w-7xl px-4 py-8">
    <h1 class="text-3xl font-bold text-white mb-6"><?= e($title) ?></h1>
    
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($polls)): ?>
            <div class="col-span-full text-center py-12">
                <div class="text-6xl mb-4">📊</div>
                <h3 class="text-xl font-semibold text-white mb-2">No hay encuestas aún</h3>
                <p class="text-slate-400 mb-6">Sé el primero en crear una encuesta con apuestas.</p>
                <a href="/posts/create" class="inline-flex items-center px-4 py-2 bg-gradient-to-r from-purple-500 to-blue-500 text-white rounded-lg hover:from-purple-600 hover:to-blue-600 transition-all">
                    <span class="mr-2">📝</span>
                    Crear Encuesta
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($polls as $poll): ?>
                <div class="glass-card p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="font-semibold text-white"><?= e($poll['question']) ?></h3>
                        <span class="px-2 py-1 text-xs font-bold <?= $poll['type'] === 'paid' ? 'text-yellow-900 bg-yellow-400' : 'text-blue-900 bg-blue-400' ?> rounded-full">
                            <?= $poll['type'] === 'paid' ? '💰 Pago' : '🆓 Gratis' ?>
                        </span>
                    </div>
                    
                    <div class="space-y-3 mb-4">
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300"><?= e($poll['option_a']) ?></span>
                            <span class="text-sm text-slate-400"><?= $poll['votes_a'] ?> votos</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-300"><?= e($poll['option_b']) ?></span>
                            <span class="text-sm text-slate-400"><?= $poll['votes_b'] ?> votos</span>
                        </div>
                    </div>
                    
                    <div class="flex items-center justify-between text-sm text-slate-400 mb-4">
                        <span>Total: <?= $poll['total_bets'] ?> MATIC</span>
                        <span><?= time_ago($poll['created_at']) ?></span>
                    </div>
                    
                    <div class="flex space-x-2">
                        <a href="/polls/<?= $poll['id'] ?>" class="flex-1 text-center px-3 py-2 bg-blue-500 text-white rounded hover:bg-blue-600 transition">
                            Ver Detalles
                        </a>
                        <?php if ($poll['status'] === 'active'): ?>
                            <a href="/polls/<?= $poll['id'] ?>/vote" class="flex-1 text-center px-3 py-2 bg-green-500 text-white rounded hover:bg-green-600 transition">
                                Votar
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

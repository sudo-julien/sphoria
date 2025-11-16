<?php
/**
 * Sphoria – Notifications Page
 * Página de notificaciones del usuario
 */

$me = (array)($user ?? current_user() ?? []);
$title = 'Notificaciones';
$notifications = $notifications ?? [];
?>

<div class="mx-auto max-w-4xl px-4 py-8">
    <header class="mb-8">
        <h1 class="text-3xl font-bold text-white mb-2">Notificaciones</h1>
        <p class="text-slate-400">Mantente al día con las últimas actividades en Sphoria</p>
    </header>

    <div class="space-y-4">
        <?php if (empty($notifications)): ?>
            <div class="glass-card p-8 text-center">
                <div class="text-6xl mb-4">🔔</div>
                <h3 class="text-xl font-semibold text-white mb-2">No hay notificaciones</h3>
                <p class="text-slate-400">Cuando tengas notificaciones, aparecerán aquí.</p>
            </div>
        <?php else: ?>
            <?php foreach ($notifications as $notification): ?>
                <div class="glass-card p-6 <?= $notification['read'] ? 'opacity-75' : '' ?>">
                    <div class="flex items-start space-x-4">
                        <div class="flex-shrink-0">
                            <div class="w-10 h-10 bg-purple-500 rounded-full flex items-center justify-center">
                                <span class="text-white text-sm font-bold">
                                    <?= strtoupper(substr($notification['type'], 0, 1)) ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h3 class="text-lg font-semibold text-white mb-1">
                                <?= htmlspecialchars($notification['title']) ?>
                            </h3>
                            <p class="text-slate-300 mb-2">
                                <?= htmlspecialchars($notification['message']) ?>
                            </p>
                            <div class="flex items-center justify-between">
                                <span class="text-sm text-slate-400">
                                    <?= date('d/m/Y H:i', strtotime($notification['created_at'])) ?>
                                </span>
                                <?php if (!$notification['read']): ?>
                                    <span class="inline-block w-2 h-2 bg-blue-500 rounded-full"></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php
$totals = $stats['totals'] ?? ['total' => 0, 'pending' => 0, 'in_progress' => 0, 'completed' => 0, 'overdue' => 0, 'completion_rate' => 0];
$cards = [
    ['label' => 'Total Tasks', 'value' => (int) $totals['total'], 'icon' => 'bi-layers', 'tone' => 'teal', 'key' => 'total'],
    ['label' => 'Pending', 'value' => (int) $totals['pending'], 'icon' => 'bi-hourglass-split', 'tone' => 'blue', 'key' => 'pending'],
    ['label' => 'In Progress', 'value' => (int) $totals['in_progress'], 'icon' => 'bi-arrow-repeat', 'tone' => 'amber', 'key' => 'in_progress'],
    ['label' => 'Completed', 'value' => (int) $totals['completed'], 'icon' => 'bi-check2-circle', 'tone' => 'green', 'key' => 'completed'],
    ['label' => 'Overdue', 'value' => (int) $totals['overdue'], 'icon' => 'bi-exclamation-circle', 'tone' => 'red', 'key' => 'overdue'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($cards as $c): ?>
        <div class="col-6 col-md-4 col-xl">
            <div class="tf-stat-card p-3 h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="tf-stat-icon tf-tone-<?= e($c['tone']) ?>"><i class="bi <?= e($c['icon']) ?>"></i></span>
                </div>
                <div class="tf-stat-value" data-stat="<?= e($c['key']) ?>"><?= $c['value'] ?></div>
                <div class="tf-stat-label"><?= e($c['label']) ?></div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

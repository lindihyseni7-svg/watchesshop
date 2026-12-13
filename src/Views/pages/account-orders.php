<?php
// Order history for the logged-in customer.
$statusLabels = App\Repositories\OrderRepository::STATUSES + ['paid' => 'E paguar'];
?>
<section class="page-hero compact light-hero">
    <span class="kicker dark">Llogaria</span>
    <h1>Porosite e mia</h1>
    <p><?= e(current_user()['email'] ?? ''); ?></p>
</section>

<section class="content-section account-orders">
    <?php if ($orders): ?>
        <table class="order-table">
            <thead><tr><th>Nr.</th><th>Data</th><th>Artikuj</th><th>Totali</th><th>Statusi</th></tr></thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><a href="<?= e(url('order/' . $order['order_number'])); ?>"><?= e($order['order_number']); ?></a></td>
                    <td><?= e(date('d.m.Y', strtotime($order['created_at']))); ?></td>
                    <td><?= (int) $order['item_count']; ?></td>
                    <td>$<?= money($order['grand_total']); ?></td>
                    <td><span class="status-pill status-<?= e($order['status']); ?>"><?= e($statusLabels[$order['status']] ?? $order['status']); ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <i data-lucide="receipt-text"></i>
            <h2>Nuk ke porosi ende</h2>
            <a class="button button-dark" href="<?= e(url('shop')); ?>">Shiko koleksionin</a>
        </div>
    <?php endif; ?>
</section>

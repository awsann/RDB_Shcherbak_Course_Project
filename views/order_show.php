<?php
if (!function_exists('show_date')) 
{
    function show_date($value)
    {
        return implode('.', array_reverse(explode('-', substr((string)$value, 0, 10))));
    }
}
if (!function_exists('show_money')) 
{
    function show_money($value)
    {
        return number_format((float)$value, 2, '.', ' ');
    }
}
$statusTitle = isset($statuses[$order['Status']]) ? $statuses[$order['Status']] : $order['Status'];
$remainderShown = $order['Status'] === 'cancelled' ? 0 : $remainder;
?>
<div class="page-header">
    <div>
        <h1>Замовлення № <?= (int)$order['id'] ?></h1>
        <div class="muted">Оформлено: <?= e(show_date($order['OrderDate'])) ?></div>
    </div>
    <div class="actions-bar">
        <a class="btn btn-secondary" href="<?= e(url('order', 'index')) ?>">До списку</a>
    </div>
</div>
<?php if ($error): ?>
    <div class="flash flash-error"><?= e($error) ?></div>
<?php endif; ?>
<div class="totals">
    <div class="box"><span>Вартість</span><strong class="money"><?= e(show_money($order['FinalPrice'])) ?></strong></div>
    <div class="box"><span>Сплачено</span><strong class="money"><?= e(show_money($order['Paid'])) ?></strong></div>
    <div class="box"><span>Залишок</span><strong class="money"><?= e(show_money($remainderShown)) ?></strong></div>
    <div class="box"><span>Статус</span><strong><span class="badge badge-<?= e($order['Status']) ?>"><?= e($statusTitle) ?></span></strong></div>
</div>
<div class="cards-2">
    <div class="card">
        <h2>Замовлення</h2>
        <dl class="kv">
            <dt>Клієнт</dt><dd><?= e($order['FullName']) ?></dd>
            <dt>Телефон</dt><dd><?= e($order['Phone']) ?></dd>
            <dt>Тур</dt><dd><?= e($order['Tour']) ?></dd>
            <dt>Готель</dt><dd><?= e($order['Hotel']) ?></dd>
            <dt>Дата виїзду</dt><dd><?= e(show_date($order['DepartureDate'])) ?></dd>
            <dt>Кількість людей</dt><dd><?= (int)$order['PeopleCount'] ?></dd>
        </dl>
    </div>
    <div class="card">
        <h2>Розрахунок</h2>
        <dl class="kv">
            <dt>Базова вартість</dt><dd class="money"><?= e(show_money($order['BasePrice'])) ?></dd>
            <dt>Знижка</dt><dd><?= $order['DiscountName'] !== null
                ? e($order['DiscountName'] . ' (' . number_format((float)$order['DiscountPercent'], 2, '.', '') . ' %)')
                : 'немає' ?></dd>
            <dt>Підсумкова вартість</dt><dd class="money"><?= e(show_money($order['FinalPrice'])) ?></dd>
            <dt>Дата повної оплати</dt><dd><?= $order['PaidAt'] !== null ? e(show_date($order['PaidAt'])) : '—' ?></dd>
        </dl>
    </div>
</div>
<div class="card">
    <h2>Платежі</h2>
    <div class="table-wrap">
        <table class="data">
            <thead>
                <tr>
                    <th>№ квитанції</th>
                    <th>Дата й час</th>
                    <th class="num">Сума</th>
                    <th class="actions">Квитанція</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$payments): ?>
                    <tr><td colspan="4" class="empty">Платежів ще немає.</td></tr>
                <?php endif; ?>
                <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><?= e($p['ReceiptNumber']) ?></td>
                        <td><?= e(show_date($p['PaymentDateTime']) . ' ' . substr((string)$p['PaymentDateTime'], 11, 5)) ?></td>
                        <td class="num money"><?= e(show_money($p['Amount'])) ?></td>
                        <td class="actions">
                            <a class="btn btn-secondary btn-sm" href="<?= e(url('order', 'receipt', array('n' => $p['ReceiptNumber']))) ?>">Відкрити</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php if ($canPay): ?>
<div class="card form-card">
    <h2>Внести платіж</h2>
    <form method="post" action="<?= e(url('order', 'pay', array('id' => $order['id']))) ?>">
        <?= Csrf::field() ?>
        <div class="form-grid">
            <div class="form-row">
                <label for="fld_Amount">Сума <span class="req">*</span></label>
                <input type="number" id="fld_Amount" name="Amount" value="<?= e($payValues['Amount']) ?>"
                       min="0.01" step="0.01" required>
                <span class="hint">Не більше залишку: <?= e(show_money($remainderShown)) ?></span>
            </div>
            <div class="form-row">
                <label for="fld_PaymentDateTime">Дата й час <span class="req">*</span></label>
                <input type="datetime-local" id="fld_PaymentDateTime" name="PaymentDateTime"
                       value="<?= e($payValues['PaymentDateTime']) ?>" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Внести платіж</button>
        </div>
    </form>
</div>
<?php endif; ?>
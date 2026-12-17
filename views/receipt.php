<?php

if (!function_exists('rc_date')) 
{
    function rc_date($value)
    {
        return implode('.', array_reverse(explode('-', substr((string)$value, 0, 10))));
    }
}
if (!function_exists('rc_money')) 
{
    function rc_money($value)
    {
        return number_format((float)$value, 2, '.', ' ');
    }
}
$rcRemainder = (float)$r['FinalPrice'] - (float)$r['Paid'];
if ($rcRemainder < 0) 
{
    $rcRemainder = 0;
}
?>
<div class="no-print page-header">
    <div>
        <h1>Квитанція</h1>
    </div>
    <div class="actions-bar">
        <button type="button" class="btn btn-primary" onclick="window.print();">Друкувати</button>
        <a class="btn btn-secondary" href="<?= e(url('order', 'show', array('id' => $r['OrderId']))) ?>">До замовлення</a>
    </div>
</div>
<div class="receipt">
    <div class="receipt-head">
        <h1>Квитанція № <?= e($r['ReceiptNumber']) ?></h1>
        <div><?= e(rc_date($r['PaymentDateTime']) . ' ' . substr((string)$r['PaymentDateTime'], 11, 5)) ?></div>
    </div>
    <dl class="kv">
        <dt>Туристичне агентство</dt><dd>Оплата туру</dd>
        <dt>Клієнт</dt><dd><?= e($r['FullName']) ?></dd>
        <dt>Паспорт</dt><dd><?= e($r['Passport']) ?></dd>
        <dt>Телефон</dt><dd><?= e($r['Phone']) ?></dd>
        <dt>Тур</dt><dd><?= e($r['Tour']) ?></dd>
        <dt>Напрямок</dt><dd><?= e($r['Country'] . ', ' . $r['City']) ?></dd>
        <dt>Готель</dt><dd><?= e($r['Hotel']) ?></dd>
        <dt>Виїзд</dt><dd><?= e(rc_date($r['DepartureDate'])) ?>, днів: <?= (int)$r['DurationDays'] ?></dd>
        <dt>Кількість людей</dt><dd><?= (int)$r['PeopleCount'] ?></dd>
        <dt>Замовлення №</dt><dd><?= (int)$r['OrderId'] ?> від <?= e(rc_date($r['OrderDate'])) ?></dd>
        <dt>Вартість замовлення</dt><dd class="money"><?= e(rc_money($r['FinalPrice'])) ?></dd>
        <dt>Усього сплачено</dt><dd class="money"><?= e(rc_money($r['Paid'])) ?></dd>
        <dt>Залишок до сплати</dt><dd class="money"><?= e(rc_money($rcRemainder)) ?></dd>
    </dl>
    <div class="receipt-total">Сплачено цим платежем: <span class="money"><?= e(rc_money($r['Amount'])) ?></span></div>

    <div class="receipt-sign">
        <span>Підпис співробітника: ____________</span>
        <span>Підпис клієнта: ____________</span>
    </div>
</div>
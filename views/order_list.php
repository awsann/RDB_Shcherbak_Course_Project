<div class="page-header">
    <div>
        <h1>Замовлення</h1>
        <div class="muted">Знайдено записів: <?= count($orders) ?></div>
    </div>
    <div class="actions-bar">
        <a class="btn btn-primary" href="<?= e(url('order', 'create')) ?>">+ Нове замовлення</a>
    </div>
</div>
<form method="get" action="index.php" class="filters">
    <input type="hidden" name="c" value="order">
    <input type="hidden" name="a" value="index">
    <div class="field">
        <label for="f_q">Клієнт (ПІБ)</label>
        <input type="search" id="f_q" name="q" value="<?= e($q) ?>" placeholder="Введіть ПІБ">
    </div>

    <div class="field">
        <label for="f_status">Статус</label>
        <select id="f_status" name="status">
            <option value="">— усі —</option>
            <?php foreach ($statuses as $sKey => $sTitle): ?>
                <option value="<?= e($sKey) ?>"<?= ($sKey === $statusFilter) ? ' selected' : '' ?>><?= e($sTitle) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="actions-bar">
        <button type="submit" class="btn btn-primary">Знайти</button>
        <a class="btn btn-secondary" href="<?= e(url('order', 'index')) ?>">Скинути</a>
    </div>
</form>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <th>№</th>
                <th>Дата</th>
                <th>Клієнт</th>
                <th>Тур</th>
                <th>Виїзд</th>
                <th class="num">Людей</th>
                <th class="num">Вартість</th>
                <th class="num">Сплачено</th>
                <th class="num">Залишок</th>
                <th>Статус</th>
                <th class="actions">Дії</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$orders): ?>
                <tr><td colspan="11" class="empty">Нічого не знайдено.</td></tr>
            <?php endif; ?>
            <?php foreach ($orders as $o): ?>
                <?php
                $remainder = (float)$o['FinalPrice'] - (float)$o['Paid'];
                $dateOrder = implode('.', array_reverse(explode('-', substr((string)$o['OrderDate'], 0, 10))));
                $dateDep   = implode('.', array_reverse(explode('-', substr((string)$o['DepartureDate'], 0, 10))));
                $sTitle    = isset($statuses[$o['Status']]) ? $statuses[$o['Status']] : $o['Status'];
                ?>
                <tr>
                    <td><?= (int)$o['id'] ?></td>
                    <td><?= e($dateOrder) ?></td>
                    <td><?= e($o['FullName']) ?></td>
                    <td><?= e($o['Tour']) ?></td>
                    <td><?= e($dateDep) ?></td>
                    <td class="num"><?= (int)$o['PeopleCount'] ?></td>
                    <td class="num money"><?= e(number_format((float)$o['FinalPrice'], 2, '.', ' ')) ?></td>
                    <td class="num money"><?= e(number_format((float)$o['Paid'], 2, '.', ' ')) ?></td>
                    <td class="num money"><?= e(number_format($o['Status'] === 'cancelled' ? 0 : $remainder, 2, '.', ' ')) ?></td>
                    <td><span class="badge badge-<?= e($o['Status']) ?>"><?= e($sTitle) ?></span></td>
                    <td class="actions">
                        <a class="btn btn-secondary btn-sm" href="<?= e(url('order', 'show', array('id' => $o['id']))) ?>">Відкрити</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
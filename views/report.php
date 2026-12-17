<?php

if (!function_exists('report_cell')) 
{
    function report_cell($value)
    {
        if ($value === null || $value === '') 
        {
            return '';
        }
        $s = (string)$value;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $s)) 
        {
            return implode('.', array_reverse(explode('-', $s)));
        }
        return $s;
    }
}
if (!function_exists('report_is_num')) 
{
    function report_is_num($value)
    {
        return $value !== null && $value !== '' && is_numeric($value);
    }
}
$isRating = ($mode === 'rating');

$labels = array(
    'HotelId'    => '№ готелю',
    'Hotel'      => 'Готель',
    'ToursCount' => 'Кількість турів',
    'Rating'     => 'Місце в рейтингу',
    'EmployeeId' => '№ співробітника',
    'FullName'   => 'ПІБ',
    'BaseSalary' => 'Оклад',
    'Bonus'      => 'Премія',
    'Total'      => 'Зарплата',
);

$months = array(
    1 => 'січень', 2 => 'лютий', 3 => 'березень', 4 => 'квітень',
    5 => 'травень', 6 => 'червень', 7 => 'липень', 8 => 'серпень',
    9 => 'вересень', 10 => 'жовтень', 11 => 'листопад', 12 => 'грудень',
);
?>
<div class="page-header">
    <div>
        <h1><?= $isRating ? 'Рейтинг готелів' : 'Зарплата й премії' ?></h1>
        <div class="muted">
<?= $isRating
? 'Готелі за кількістю оформлених турів за вибраний період.'
: 'Зарплата = оклад + премія за повністю оплачені замовлення місяця.' ?>
</div>
    </div>
    <?php if ($rows !== null && $rows): ?>
        <div class="actions-bar no-print">
            <button type="button" class="btn btn-secondary" onclick="window.print();">Друкувати</button>
        </div>
    <?php endif; ?>
</div>
<form method="get" action="index.php" class="filters no-print">
    <input type="hidden" name="c" value="report">
    <input type="hidden" name="a" value="<?= $isRating ? 'rating' : 'salary' ?>">
    <?php if ($isRating): ?>
        <div class="field">
            <label for="f_from">Період з</label>
            <input type="date" id="f_from" name="from" value="<?= e($from) ?>" required>
        </div>
        <div class="field">
            <label for="f_to">Період по</label>
            <input type="date" id="f_to" name="to" value="<?= e($to) ?>" required>
        </div>
    <?php else: ?>
        <div class="field">
            <label for="f_year">Рік</label>
            <input type="number" id="f_year" name="year" value="<?= e($year) ?>" min="2000" max="2100" step="1" required>
        </div>
        <div class="field">
            <label for="f_month">Місяць</label>
            <select id="f_month" name="month" required>
                <?php foreach ($months as $num => $title): ?>
                    <option value="<?= (int)$num ?>"<?= ((string)$num === (string)$month) ? ' selected' : '' ?>><?= e($title) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>
    <div class="actions-bar">
        <button type="submit" class="btn btn-primary">Сформувати</button>
    </div>
</form>
<?php if ($error): ?>
    <div class="flash flash-error"><?= e($error) ?></div>
<?php endif; ?>
<?php if ($rows !== null): ?>
    <?php $columns = $rows ? array_keys($rows[0]) : array(); ?>
    <div class="table-wrap">
        <table class="data">
            <?php if ($columns): ?>
            <thead>
                <tr>
                    <?php foreach ($columns as $col): ?>
                      <th<?= report_is_num($rows[0][$col]) ? ' class="num"' : '' ?>><?= e(isset($labels[$col]) ? $labels[$col] : $col) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <?php endif; ?>
            <tbody>
                <?php if (!$rows): ?>
                    <tr><td class="empty">За вибраний період даних немає.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <?php $isNum = report_is_num($r[$col]); ?>
                            <td<?= $isNum ? ' class="num"' : '' ?>><?= e(report_cell($r[$col])) ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="count">Рядків у звіті: <?= count($rows) ?></div>
<?php endif; ?>
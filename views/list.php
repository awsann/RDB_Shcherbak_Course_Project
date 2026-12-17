<?php

if (!function_exists('list_cell')) 
{
    function list_cell($value, $format)
    {
        if ($value === null || $value === '')
        {
            return '';
        }
        switch ($format) 
        {
            case 'date':
                $p = explode('-', substr((string)$value, 0, 10));
                return count($p) === 3 ? e($p[2] . '.' . $p[1] . '.' . $p[0]) : e($value);
            case 'money':
                return e(number_format((float)$value, 2, '.', ' '));
            case 'int':
                return e(number_format((float)$value, 0, '.', ' '));
            case 'percent':
                return e(number_format((float)$value, 2, '.', '')) . ' %';
            case 'badge':
                $cls = ((string)$value === 'діє') ? 'badge-ok' : 'badge-off';
                return '<span class="badge ' . $cls . '">' . e($value) . '</span>';
            default:
                return e($value);
        }
    }
}

$hasSearch  = !empty($spec['list']['search']);
$hasActions = $canWrite || $canDelete;
$colCount   = count($spec['list']['columns']) + ($hasActions ? 1 : 0);
$resetUrl   = url('crud', 'index', array('e' => $key));
?>
<div class="page-header">
    <div>
        <h1><?= e($spec['title']) ?></h1>
        <div class="muted">Знайдено записів: <?= count($rows) ?></div>
    </div>
    <?php if ($canWrite): ?>
        <div class="actions-bar">
            <a class="btn btn-primary" href="<?= e(url('crud', 'create', array('e' => $key))) ?>">+ Додати</a>
        </div>
    <?php endif; ?>
</div>
<?php if ($hasSearch || $filters): ?>
<form method="get" action="index.php" class="filters">
    <input type="hidden" name="c" value="crud">
    <input type="hidden" name="a" value="index">
    <input type="hidden" name="e" value="<?= e($key) ?>">

    <?php if ($hasSearch): ?>
        <div class="field">
            <label for="f_q">Пошук</label>
            <input type="search" id="f_q" name="q" value="<?= e($q) ?>" placeholder="Введіть текст">
        </div>
    <?php endif; ?>
    <?php foreach ($filters as $fName => $fItem): ?>
        <div class="field">
            <label for="f_<?= e($fName) ?>"><?= e($fItem['def']['label']) ?></label>
            <?php if ($fItem['def']['type'] === 'select'): ?>
                <select id="f_<?= e($fName) ?>" name="<?= e($fName) ?>">
                    <option value="">— усі —</option>
                    <?php foreach ($fItem['options'] as $optId => $optLabel): ?>
                        <option value="<?= e($optId) ?>"<?= ((string)$optId === (string)$fItem['value']) ? ' selected' : '' ?>><?= e($optLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="date" id="f_<?= e($fName) ?>" name="<?= e($fName) ?>" value="<?= e($fItem['value']) ?>">
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="actions-bar">
        <button type="submit" class="btn btn-primary">Знайти</button>
        <a class="btn btn-secondary" href="<?= e($resetUrl) ?>">Скинути</a>
    </div>
</form>
<?php endif; ?>
<div class="table-wrap">
    <table class="data">
        <thead>
            <tr>
                <?php foreach ($spec['list']['columns'] as $colKey => $colDef): ?>
                    <?php $isNum = isset($colDef['format']) && in_array($colDef['format'], array('money', 'int', 'percent'), true); ?>
                    <th<?= $isNum ? ' class="num"' : '' ?>><?= e($colDef['label']) ?></th>
                <?php endforeach; ?>
                <?php if ($hasActions): ?>
                    <th class="actions">Дії</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="<?= (int)$colCount ?>" class="empty">Нічого не знайдено.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($spec['list']['columns'] as $colKey => $colDef): ?>
                        <?php
                        $fmt   = isset($colDef['format']) ? $colDef['format'] : '';
                        $isNum = in_array($fmt, array('money', 'int', 'percent'), true);
                        ?>
                        <td<?= $isNum ? ' class="num"' : '' ?>><?= list_cell(isset($r[$colKey]) ? $r[$colKey] : null, $fmt) ?></td>
                    <?php endforeach; ?>
                    <?php if ($hasActions): ?>
                        <td class="actions">
                            <?php if ($canWrite): ?>
                                <a class="btn btn-secondary btn-sm" href="<?= e(url('crud', 'edit', array('e' => $key, 'id' => $r['id']))) ?>">Змінити</a>
                            <?php endif; ?>
                            <?php if ($canDelete): ?>
                                <form method="post" class="inline" action="<?= e(url('crud', 'destroy', array('e' => $key, 'id' => $r['id']))) ?>"
                                      onsubmit="return confirm('Видалити цей запис?');">
                                    <?= Csrf::field() ?>
                                    <button type="submit" class="btn btn-danger btn-sm">Видалити</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
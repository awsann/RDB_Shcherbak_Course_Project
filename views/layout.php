<?php
require_once dirname(__DIR__) . '/app/entities.php';

$role   = Auth::role();
$entity = isset($_GET['e']) && is_string($_GET['e']) ? $_GET['e'] : '';
$ctrl   = isset($_GET['c']) && is_string($_GET['c']) ? $_GET['c'] : '';
$action = isset($_GET['a']) && is_string($_GET['a']) ? $_GET['a'] : 'index';
$all    = entities();
$menu = array(
    'Облік' => array(
        array('Тури',       'crud',  'index',  'tour',   array('agent', 'admin')),
        array('Клієнти',    'crud',  'index',  'client', array('agent', 'admin')),
        array('Замовлення', 'order', 'index',  '',       array('agent', 'admin')),
    ),
    'Довідники' => array(
        array('Країни',        'crud', 'index', 'country',   array('agent', 'admin')),
        array('Міста',         'crud', 'index', 'city',      array('agent', 'admin')),
        array('Типи готелів',  'crud', 'index', 'hoteltype', array('agent', 'admin')),
        array('Готелі',        'crud', 'index', 'hotel',     array('agent', 'admin')),
        array('Знижки',        'crud', 'index', 'discount',  array('agent', 'admin')),
    ),
    'Звіти' => array(
        array('Рейтинг готелів',   'report', 'rating', '', array('agent', 'admin')),
        array('Зарплата й премії', 'report', 'salary', '', array('admin')),
    ),
    'Персонал' => array(
        array('Співробітники', 'crud', 'index', 'employee', array('admin')),
        array('Філії',         'crud', 'index', 'branch',   array('admin')),
        array('Посади',        'crud', 'index', 'position', array('admin')),
    ),
);

//Чи пункт відповідає поточній сторінці
if (!function_exists('menu_active')) 
{
    function menu_active($item, $ctrl, $action, $entity)
    {
        if ($item[1] !== $ctrl) 
        {
            return false;
        }
        if ($ctrl === 'crud') 
        {
            return $item[3] === $entity;
        }
        if ($ctrl === 'report') 
        {
            return $item[2] === $action;
        }
        return true;
    }
}

$flash = flash_get();
$pageTitle = isset($title) && $title !== '' ? $title . ' · ' : '';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?>Туристичне агентство</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="topbar no-print">
    <a class="brand" href="index.php">Туристичне агентство</a>
    <div class="userbox">
        <span class="user"><?= e(Auth::name()) ?></span>
        <span class="role role-<?= e($role) ?>"><?= e(Auth::roleTitle()) ?></span>
        <form method="post" action="<?= e(url('auth', 'logout')) ?>" class="inline">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-light">Вийти</button>
        </form>
    </div>
</header>
<div class="page">
    <nav class="sidebar no-print">
        <?php foreach ($menu as $group => $items): ?>
            <?php
            $visible = array();
            foreach ($items as $item) {
                $allowed = in_array($role, $item[4], true);
                // таблиці з entities.php додатково перевіряються за їхнім описом
                if ($allowed && $item[1] === 'crud') {
                    $allowed = isset($all[$item[3]]) && in_array($role, $all[$item[3]]['read'], true);
                }
                if ($allowed) {
                    $visible[] = $item;
                }
            }
            ?>
            <?php if ($visible): ?>
                <div class="menu-group"><?= e($group) ?></div>
                <?php foreach ($visible as $item): ?>
                    <?php
                    $params = $item[1] === 'crud' ? array('e' => $item[3]) : array();
                    $class  = menu_active($item, $ctrl, $action, $entity) ? 'active' : '';
                    ?>
                    <a class="<?= $class ?>" href="<?= e(url($item[1], $item[2], $params)) ?>"><?= e($item[0]) ?></a>
                <?php endforeach; ?>
            <?php endif; ?>
        <?php endforeach; ?>
    </nav>

    <main class="content">
        <?php if ($flash): ?>
            <div class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
        <?php endif; ?>
        <?= $content ?>
    </main>
</div>
</body>
</html>
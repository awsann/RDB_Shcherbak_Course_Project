<?php
require __DIR__ . '/app/Core.php';
start_session();
header('Content-Type: text/html; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');

$routes = array(
    'auth'   => 'AuthController',
    'crud'   => 'CrudController',
    'order'  => 'OrderController',
    'report' => 'ReportController',
);

function not_found()
{
    http_response_code(404);
    render('error', array('message' => 'Сторінку не знайдено.'), Auth::check());
    exit;
}

$c = isset($_GET['c']) && is_string($_GET['c']) ? $_GET['c'] : '';
$a = isset($_GET['a']) && is_string($_GET['a']) ? $_GET['a'] : 'index';
if ($c === '') 
{
    redirect(Auth::check() ? url('crud', 'index', array('e' => 'tour')) : url('auth', 'login'));
}
if (!isset($routes[$c]) || !preg_match('/^[a-z]+$/', $a) || !is_file(__DIR__ . '/app/' . $routes[$c] . '.php')) 
{
    not_found();
}

try 
{
    require __DIR__ . '/app/' . $routes[$c] . '.php';
    $controller = new $routes[$c]();
    if (!method_exists($controller, $a) || !is_callable(array($controller, $a))) 
    {
        not_found();
    }
    $controller->$a();
} catch (Exception $ex) {
    http_response_code(500);
    render('error', array('message' => DbError::message($ex)), Auth::check());
} catch (Throwable $t) {
    error_log('Помилка програми: ' . $t->getMessage() . ' у ' . $t->getFile() . ':' . $t->getLine());
    http_response_code(500);
    render('error', array('message' => 'Внутрішня помилка програми.'), Auth::check());
}
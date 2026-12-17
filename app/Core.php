<?php
//Налаштування з config.php
function cfg()
{
    static $config = null;
    if ($config === null) 
    {
        $config = require dirname(__DIR__) . '/config.php';
    }
    return $config;
}

//Запуск сесії: cookie недоступна скриптам браузера (httponly)
function start_session()
{
    session_set_cookie_params(0, '/', '', false, true);
    session_start();
}

function e($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

//Побудова адреси: url('crud', 'edit', ['e' => 'client', 'id' => 5])
function url($controller, $action = 'index', $params = array())
{
    return 'index.php?' . http_build_query(array_merge(array('c' => $controller, 'a' => $action), $params));
}
function redirect($address)
{
    header('Location: ' . $address);
    exit;
}
function flash($type, $message)
{
    $_SESSION['flash'] = array('type' => $type, 'message' => $message);
}
function flash_get()
{
    $f = isset($_SESSION['flash']) ? $_SESSION['flash'] : null;
    unset($_SESSION['flash']);
    return $f;
}

function render($view, $data = array(), $withLayout = true)
{
    extract($data);
    ob_start();
    require dirname(__DIR__) . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($withLayout) 
    {
        require dirname(__DIR__) . '/views/layout.php';
    } else {
        echo $content;
    }
}

class Db
{
    private static $pdo = null;
    public static function connect($user, $password)
    {
        $c = cfg();
        $c = $c['db'];
        $dsn = 'mysql:host=' . $c['host'] . ';port=' . $c['port']
             . ';dbname=' . $c['name'] . ';charset=' . $c['charset'];
        return new PDO($dsn, $user, $password, array(
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ));
    }

    public static function pdo()
    {
        if (self::$pdo === null) 
        {
            if (!isset($_SESSION['user'])) 
            {
                throw new Exception('Користувач не авторизований.');
            }
            self::$pdo = self::connect($_SESSION['user']['name'], $_SESSION['user']['pass']);
        }
        return self::$pdo;
    }
}

class Auth
{
    public static function login($name, $password)
    {
        $name = trim($name);
        if ($name === '' || strlen($name) > 32) 
        {
            throw new Exception('Введіть логін.');
        }
        $pdo  = Db::connect($name, $password);
        $role = (string)$pdo->query('SELECT CURRENT_ROLE()')->fetchColumn();
        if (strpos($role, 'role_admin') !== false) 
        {
            $r = 'admin';
        } elseif (strpos($role, 'role_agent') !== false) {
            $r = 'agent';
        } else 
        {
            throw new Exception('Для цього облікового запису не призначено роль role_agent або role_admin.');
        }
        session_regenerate_id(true);   // новий ідентифікатор сесії після входу
        $_SESSION['user'] = array('name' => $name, 'pass' => $password, 'role' => $r, 'last' => time());
        return $r;
    }

    public static function check()
    {
        if (!isset($_SESSION['user'])) 
        {
            return false;
        }
        $c = cfg();
        if (time() - $_SESSION['user']['last'] > $c['session_timeout']) 
        {
            self::logout();
            flash('error', 'Сесію завершено через тривалу неактивність. Увійдіть знову.');
            return false;
        }
        $_SESSION['user']['last'] = time();
        return true;
    }

    public static function name()
    {
        return isset($_SESSION['user']) ? $_SESSION['user']['name'] : '';
    }

    public static function role()
    {
        return isset($_SESSION['user']) ? $_SESSION['user']['role'] : '';
    }

    public static function roleTitle()
    {
        return self::role() === 'admin' ? 'Адміністратор' : (self::role() === 'agent' ? 'Тур-агент' : '');
    }

    public static function logout()
    {
        $_SESSION = array();
        if (session_status() === PHP_SESSION_ACTIVE) 
        {
            session_regenerate_id(true);
        }
    }

    public static function requireRole($roles)
    {
        if (!self::check()) 
        {
            redirect(url('auth', 'login'));
        }
        if (!in_array(self::role(), $roles, true)) 
        {
            http_response_code(403);
            render('error', array('message' => 'Недостатньо прав для перегляду цієї сторінки.'));
            exit;
        }
    }
}

class Csrf
{
    public static function token()
    {
        if (empty($_SESSION['csrf'])) 
        {
            $_SESSION['csrf'] = bin2hex(random_bytes(16));
        }
        return $_SESSION['csrf'];
    }

    public static function field()
    {
        return '<input type="hidden" name="csrf" value="' . e(self::token()) . '">';
    }

    public static function verify()
    {
        $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
        if (!$ok) 
        {
            http_response_code(400);
            exit('Недійсний токен форми. Поверніться назад, оновіть сторінку і спробуйте ще раз.');
        }
    }
}

class DbError
{
    public static function message($ex)
    {
        $code = 0;
        $text = $ex->getMessage();
        if ($ex instanceof PDOException) 
        {
            if (isset($ex->errorInfo[1])) 
            {
                $code = (int)$ex->errorInfo[1];
                $text = (string)$ex->errorInfo[2];
            } elseif (is_numeric($ex->getCode())) 
            {
                $code = (int)$ex->getCode(); //помилки підключення
            }
        } else 
        {
            return $ex->getMessage();
        }

        switch ($code) 
        {
            case 1045:
            case 2054:
                return 'Невірний логін або пароль.';
            case 2002:
            case 2003:
            case 2006:
                return 'Не вдалося підключитися до MySQL. Перевірте, що служба запущена і налаштування в config.php.';
            case 1062:
                return 'Такий запис уже існує: значення має бути унікальним.';
            case 1451:
                return 'Видалення неможливе: запис використовується в інших даних.';
            case 1452:
                return 'Вказано неіснуюче пов’язане значення.';
            case 1044:
            case 1142:
            case 1143:
            case 1370:
                return 'Недостатньо прав для цієї дії.';
            case 1048:
                return 'Заповніть обов’язкове поле.';
            case 3819:
                return 'Значення порушує обмеження бази даних (перевірте формат і діапазон).';
            case 1264:
            case 1265:
            case 1292:
            case 1366:
                return 'Некоректне значення в одному з полів.';
            case 1644:
                return $text;
        }
        error_log('DB error ' . $code . ': ' . $text);
        return 'Помилка бази даних (код ' . $code . ').';
    }
}
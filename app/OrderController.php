<?php

class OrderController
{
    private $pdo;
    //Підписи статусів для шаблонів
    private function statusTitles()
    {
        return array(
            'new'       => 'Нове',
            'paid'      => 'Оплачене',
            'completed' => 'Завершене',
            'cancelled' => 'Скасоване',
        );
    }

    public function __construct()
    {
        Auth::requireRole(array('agent', 'admin'));
        $this->pdo = Db::pdo();
    }

    public function index()
    {
        $statuses = $this->statusTitles();
        $status = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
        if (!isset($statuses[$status])) 
        {
            $status = '';
        }
        $q = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $sql = 'SELECT o.ClientOrderId AS id, o.OrderDate, c.FullName, t.Name AS Tour, t.DepartureDate, '
             . 'o.PeopleCount, o.FinalPrice, o.Status, '
             . '(SELECT COALESCE(SUM(p.Amount), 0) FROM payment p WHERE p.ClientOrderId = o.ClientOrderId) AS Paid '
             . 'FROM clientorder o '
             . 'JOIN client c ON c.ClientId = o.ClientId '
             . 'JOIN tour t ON t.TourId = o.TourId';
        $where  = array();
        $params = array();
        if ($status !== '') 
        {
            $where[]  = 'o.Status = ?';
            $params[] = $status;
        }
        if ($q !== '') 
        {
            $where[]  = 'c.FullName LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($where) 
        {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }
        $sql .= ' ORDER BY o.OrderDate DESC, o.ClientOrderId DESC';
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        render('order_list', array(
            'title'        => 'Замовлення',
            'orders'       => $st->fetchAll(),
            'statuses'     => $statuses,
            'statusFilter' => $status,
            'q'            => $q,
        ));
    }

    public function create()
    {
        $this->showForm(array(
            'ClientId'    => '',
            'TourId'      => '',
            'EmployeeId'  => '',
            'DiscountId'  => '',
            'OrderDate'   => date('Y-m-d'),
            'PeopleCount' => '1',
        ), null);
    }

    public function store()
    {
        $this->requirePost();
        $values = array();
        foreach (array('ClientId', 'TourId', 'EmployeeId', 'DiscountId', 'OrderDate', 'PeopleCount') as $name) 
        {
            $values[$name] = (isset($_POST[$name]) && is_string($_POST[$name])) ? trim($_POST[$name]) : '';
        }
        $error = $this->validateOrder($values);
        if ($error === null) 
        {
            try 
            {
                $st = $this->pdo->prepare('INSERT INTO clientorder '
                    . '(ClientId, TourId, EmployeeId, DiscountId, OrderDate, PeopleCount) VALUES (?, ?, ?, ?, ?, ?)');
                $st->execute(array(
                    (int)$values['ClientId'],
                    (int)$values['TourId'],
                    (int)$values['EmployeeId'],
                    $values['DiscountId'] === '' ? null : (int)$values['DiscountId'],
                    $values['OrderDate'],
                    (int)$values['PeopleCount'],
                ));
                $newId = (int)$this->pdo->lastInsertId();
            } catch (Exception $ex) {
                $this->showForm($values, DbError::message($ex));
                return;
            }
            flash('ok', 'Замовлення оформлено.');
            redirect(url('order', 'show', array('id' => $newId)));
        }
        $this->showForm($values, $error);
    }

    public function show()
    {
        $this->showOrder($this->id(), null, null);
    }

    public function pay()
    {
        $this->requirePost();
        $id = $this->id();
        $amount = (isset($_POST['Amount']) && is_string($_POST['Amount'])) ? trim(str_replace(',', '.', $_POST['Amount'])) : '';
        $when   = (isset($_POST['PaymentDateTime']) && is_string($_POST['PaymentDateTime'])) ? trim($_POST['PaymentDateTime']) : '';
        $pay    = array('Amount' => $amount, 'PaymentDateTime' => $when);
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $amount) || (float)$amount <= 0) 
        {
            $this->showOrder($id, 'Введіть суму платежу більше нуля (до двох знаків після крапки).', $pay);
            return;
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})[T ](\d{2}):(\d{2})$/', $when, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1]) || (int)$m[4] > 23 || (int)$m[5] > 59) 
        {
            $this->showOrder($id, 'Вкажіть коректні дату й час платежу.', $pay);
            return;
        }

        try 
        {
            //номер квитанції не передаємо: його формує тригер
            $st = $this->pdo->prepare('INSERT INTO payment (ClientOrderId, Amount, PaymentDateTime) VALUES (?, ?, ?)');
            $st->execute(array($id, $amount, $m[1] . '-' . $m[2] . '-' . $m[3] . ' ' . $m[4] . ':' . $m[5] . ':00'));
        } catch (Exception $ex) {
            $this->showOrder($id, DbError::message($ex), $pay);
            return;
        }
        flash('ok', 'Платіж внесено. Квитанцію можна відкрити в таблиці платежів.');
        redirect(url('order', 'show', array('id' => $id)));
    }

    public function receipt()
    {
        $n = isset($_GET['n']) && is_string($_GET['n']) ? $_GET['n'] : '';
        if (!preg_match('/^[A-Za-z0-9-]{1,30}$/', $n)) 
        {
            not_found();
        }
        $st = $this->pdo->prepare(
            'SELECT p.ReceiptNumber, p.Amount, p.PaymentDateTime, o.ClientOrderId AS OrderId, o.OrderDate, '
          . 'o.PeopleCount, o.BasePrice, o.DiscountPercent, o.FinalPrice, o.Status, '
          . 'c.FullName, c.Passport, c.Phone, t.Name AS Tour, t.DepartureDate, t.DurationDays, '
          . 'h.Name AS Hotel, ci.Name AS City, co.Name AS Country, '
          . '(SELECT COALESCE(SUM(p2.Amount), 0) FROM payment p2 WHERE p2.ClientOrderId = o.ClientOrderId) AS Paid '
          . 'FROM payment p '
          . 'JOIN clientorder o ON o.ClientOrderId = p.ClientOrderId '
          . 'JOIN client c ON c.ClientId = o.ClientId '
          . 'JOIN tour t ON t.TourId = o.TourId '
          . 'JOIN hotel h ON h.HotelId = t.HotelId '
          . 'JOIN city ci ON ci.CityId = h.CityId '
          . 'JOIN country co ON co.CountryId = ci.CountryId '
          . 'WHERE p.ReceiptNumber = ? LIMIT 1');
        $st->execute(array($n));
        $row = $st->fetch();
        if (!$row) 
        {
            not_found();
        }
        render('receipt', array(
            'title' => 'Квитанція ' . $row['ReceiptNumber'],
            'r'     => $row,
        ));
    }

    //Форма оформлення замовлення
    private function showForm($values, $error)
    {
        $options = array(
            'ClientId' => $this->options(
                "SELECT ClientId AS id, CONCAT(FullName, ' (', Passport, ')') AS label FROM client ORDER BY FullName"),
            'TourId' => $this->options(
                "SELECT t.TourId AS id, CONCAT(t.Name, ' · ', DATE_FORMAT(t.DepartureDate, '%d.%m.%Y'), "
              . "' · вільно місць: ', ts.FreeSeats) AS label "
              . 'FROM tour t JOIN tour_seats ts ON ts.TourId = t.TourId '
              . 'WHERE ts.FreeSeats > 0 ORDER BY t.DepartureDate, t.Name'),
            'EmployeeId' => $this->options(
                'SELECT EmployeeId AS id, FullName AS label FROM employee ORDER BY FullName'),
            'DiscountId' => $this->options(
                "SELECT DiscountId AS id, CONCAT(Name, ' – ', DiscountPercent, '% (', "
              . "DATE_FORMAT(StartDate, '%d.%m.%Y'), '–', DATE_FORMAT(EndDate, '%d.%m.%Y'), ')') AS label "
              . 'FROM discount ORDER BY StartDate DESC, Name'),
        );

        render('order_form', array(
            'title'   => 'Нове замовлення',
            'values'  => $values,
            'options' => $options,
            'error'   => $error,
            'formUrl' => url('order', 'store'),
            'backUrl' => url('order', 'index'),
        ));
    }

    //Картка замовлення; $payValues - введені дані платежу, якщо він не пройшов
    private function showOrder($id, $error, $payValues)
    {
        $st = $this->pdo->prepare(
            'SELECT o.ClientOrderId AS id, o.OrderDate, o.PeopleCount, o.BasePrice, o.DiscountPercent, '
          . 'o.FinalPrice, o.Status, o.PaidAt, c.FullName, c.Phone, t.Name AS Tour, t.DepartureDate, '
          . 'h.Name AS Hotel, d.Name AS DiscountName, '
          . '(SELECT COALESCE(SUM(p.Amount), 0) FROM payment p WHERE p.ClientOrderId = o.ClientOrderId) AS Paid '
          . 'FROM clientorder o '
          . 'JOIN client c ON c.ClientId = o.ClientId '
          . 'JOIN tour t ON t.TourId = o.TourId '
          . 'JOIN hotel h ON h.HotelId = o.HotelId '
          . 'LEFT JOIN discount d ON d.DiscountId = o.DiscountId '
          . 'WHERE o.ClientOrderId = ? LIMIT 1');
        $st->execute(array($id));
        $order = $st->fetch();
        if (!$order) 
        {
            flash('error', 'Замовлення не знайдено.');
            redirect(url('order', 'index'));
        }
        $pt = $this->pdo->prepare('SELECT ReceiptNumber, Amount, PaymentDateTime FROM payment '
            . 'WHERE ClientOrderId = ? ORDER BY PaymentDateTime, ReceiptNumber');
        $pt->execute(array($id));
        $remainder = (float)$order['FinalPrice'] - (float)$order['Paid'];
        if ($payValues === null) 
        {
            $payValues = array(
                'Amount'          => $remainder > 0 ? number_format($remainder, 2, '.', '') : '',
                'PaymentDateTime' => date('Y-m-d\TH:i'),
            );
        }

        render('order_show', array(
            'title'     => 'Замовлення № ' . $order['id'],
            'order'     => $order,
            'payments'  => $pt->fetchAll(),
            'remainder' => $remainder,
            'canPay'    => ($remainder > 0 && $order['Status'] !== 'cancelled' && $order['Status'] !== 'completed'),
            'statuses'  => $this->statusTitles(),
            'payValues' => $payValues,
            'error'     => $error,
        ));
    }

    //Перевірка полів замовлення; повертає текст помилки або null
    private function validateOrder($v)
    {
        foreach (array('ClientId' => 'Клієнт', 'TourId' => 'Тур', 'EmployeeId' => 'Співробітник') as $name => $label) 
        {
            if (!ctype_digit($v[$name]) || (int)$v[$name] < 1) 
            {
                return 'Оберіть значення в полі «' . $label . '».';
            }
        }
        if ($v['DiscountId'] !== '' && (!ctype_digit($v['DiscountId']) || (int)$v['DiscountId'] < 1)) 
        {
            return 'Некоректне значення в полі «Знижка».';
        }
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v['OrderDate'], $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) 
        {
            return 'Вкажіть коректну дату оформлення.';
        }
        if (!ctype_digit($v['PeopleCount']) || (int)$v['PeopleCount'] < 1 || (int)$v['PeopleCount'] > 100)
        {
            return 'Кількість людей має бути цілим числом від 1 до 100.';
        }
        return null;
    }

    private function options($sql)
    {
        $out = array();
        foreach ($this->pdo->query($sql)->fetchAll() as $r) 
        {
            $out[$r['id']] = $r['label'];
        }
        return $out;
    }

    private function id()
    {
        $v = isset($_GET['id']) && is_string($_GET['id']) ? $_GET['id'] : '';
        if (!ctype_digit($v) || (int)$v < 1) 
        {
            not_found();
        }
        return (int)$v;
    }

    private function requirePost()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') 
        {
            redirect(url('order', 'index'));
        }
        Csrf::verify();
    }
}
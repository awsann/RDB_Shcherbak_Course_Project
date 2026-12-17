<?php

class ReportController
{
    private $pdo;
    public function __construct()
    {
        Auth::requireRole(array('agent', 'admin'));
        $this->pdo = Db::pdo();
    }

    public function rating()
    {
        $from = $this->dateParam('from');
        $to   = $this->dateParam('to');
        $rows = null;
        $error = null;
        //звіт будується, коли в адресі є хоча б один параметр періоду
        if (isset($_GET['from']) || isset($_GET['to'])) 
        {
            if ($from === '' || $to === '') 
            {
                $error = 'Вкажіть обидві дати періоду.';
            } elseif ($from > $to) {
                $error = 'Дата початку не може бути пізніше дати завершення.';
            } else {
                try 
                {
                    $rows = $this->call('CALL sp_hotel_rating(?, ?)', array($from, $to));
                } catch (Exception $ex) {
                    $error = DbError::message($ex);
                }
            }
        }

        render('report', array(
            'title'  => 'Рейтинг готелів',
            'mode'   => 'rating',
            'from'   => $from,
            'to'     => $to,
            'year'   => '',
            'month'  => '',
            'rows'   => $rows,
            'error'  => $error,
        ));
    }

    public function salary()
    {
        Auth::requireRole(array('admin'));
        $year  = isset($_GET['year'])  && is_string($_GET['year'])  ? trim($_GET['year'])  : '';
        $month = isset($_GET['month']) && is_string($_GET['month']) ? trim($_GET['month']) : '';
        $rows  = null;
        $error = null;
        if (isset($_GET['year']) || isset($_GET['month'])) 
        {
            if (!ctype_digit($year) || (int)$year < 2000 || (int)$year > 2100 || !ctype_digit($month) || (int)$month < 1 || (int)$month > 12) 
            {
                $error = 'Вкажіть рік (2000–2100) і місяць (1–12).';
            } else {
                try 
                {
                    $rows = $this->call('CALL sp_employee_salary(?, ?)', array((int)$year, (int)$month));
                } catch (Exception $ex) {
                    $error = DbError::message($ex);
                }
            }
        }

        render('report', array(
            'title'  => 'Зарплата й премії',
            'mode'   => 'salary',
            'from'   => '',
            'to'     => '',
            'year'   => $year !== '' ? $year : date('Y'),
            'month'  => $month !== '' ? $month : date('n'),
            'rows'   => $rows,
            'error'  => $error,
        ));
    }

    private function call($sql, $params)
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll();
        $st->closeCursor();
        return $rows;
    }

    private function dateParam($name)
    {
        $v = isset($_GET[$name]) && is_string($_GET[$name]) ? trim($_GET[$name]) : '';
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int)$m[2], (int)$m[3], (int)$m[1])) 
        {
            return '';
        }
        return $v;
    }
}
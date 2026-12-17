<?php
function entities()
{
    $both  = array('agent', 'admin');
    $admin = array('admin');
    return array(
        'country' => array(
            'title' => 'Країни', 'single' => 'країна',
            'table' => 'country', 'pk' => 'CountryId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'Name' => array('label' => 'Назва країни', 'type' => 'text', 'required' => true, 'maxlength' => 100),
            ),
            'list' => array(
                'sql'     => 'SELECT t.CountryId AS id, t.Name FROM country t',
                'columns' => array('Name' => array('label' => 'Назва країни')),
                'search'  => array('t.Name'),
                'order'   => 't.Name',
            ),
        ),

        'city' => array(
            'title' => 'Міста', 'single' => 'місто',
            'table' => 'city', 'pk' => 'CityId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'CountryId' => array('label' => 'Країна', 'type' => 'select', 'required' => true,
                    'options' => 'SELECT CountryId AS id, Name AS label FROM country ORDER BY Name'),
                'Name' => array('label' => 'Назва міста', 'type' => 'text', 'required' => true, 'maxlength' => 100),
            ),
            'list' => array(
                'sql'     => 'SELECT t.CityId AS id, c.Name AS Country, t.Name '
                           . 'FROM city t JOIN country c ON c.CountryId = t.CountryId',
                'columns' => array('Country' => array('label' => 'Країна'), 'Name' => array('label' => 'Місто')),
                'search'  => array('t.Name', 'c.Name'),
                'filters' => array(
                    'country' => array('label' => 'Країна', 'type' => 'select', 'where' => 'c.CountryId = ?',
                        'options' => 'SELECT CountryId AS id, Name AS label FROM country ORDER BY Name'),
                ),
                'order'   => 'c.Name, t.Name',
            ),
        ),

        'hoteltype' => array(
            'title' => 'Типи готелів', 'single' => 'тип готелю',
            'table' => 'hoteltype', 'pk' => 'HotelTypeId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'Name' => array('label' => 'Назва типу', 'type' => 'text', 'required' => true, 'maxlength' => 50),
            ),
            'list' => array(
                'sql'     => 'SELECT t.HotelTypeId AS id, t.Name FROM hoteltype t',
                'columns' => array('Name' => array('label' => 'Тип готелю')),
                'search'  => array('t.Name'),
                'order'   => 't.Name',
            ),
        ),

        'hotel' => array(
            'title' => 'Готелі', 'single' => 'готель',
            'table' => 'hotel', 'pk' => 'HotelId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'CityId' => array('label' => 'Місто', 'type' => 'select', 'required' => true,
                    'options' => "SELECT ci.CityId AS id, CONCAT(c.Name, ' – ', ci.Name) AS label "
                               . 'FROM city ci JOIN country c ON c.CountryId = ci.CountryId ORDER BY label'),
                'HotelTypeId' => array('label' => 'Тип готелю', 'type' => 'select', 'required' => true,
                    'options' => 'SELECT HotelTypeId AS id, Name AS label FROM hoteltype ORDER BY Name'),
                'Name' => array('label' => 'Назва готелю', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'Address' => array('label' => 'Адреса', 'type' => 'text', 'required' => true, 'maxlength' => 200),
            ),
            'list' => array(
                'sql'     => 'SELECT t.HotelId AS id, c.Name AS Country, ci.Name AS City, ht.Name AS HotelType, t.Name, t.Address '
                           . 'FROM hotel t JOIN city ci ON ci.CityId = t.CityId '
                           . 'JOIN country c ON c.CountryId = ci.CountryId '
                           . 'JOIN hoteltype ht ON ht.HotelTypeId = t.HotelTypeId',
                'columns' => array(
                    'Country' => array('label' => 'Країна'), 'City' => array('label' => 'Місто'),
                    'HotelType' => array('label' => 'Тип'), 'Name' => array('label' => 'Готель'),
                    'Address' => array('label' => 'Адреса'),
                ),
                'search'  => array('t.Name', 't.Address'),
                'filters' => array(
                    'country' => array('label' => 'Країна', 'type' => 'select', 'where' => 'c.CountryId = ?',
                        'options' => 'SELECT CountryId AS id, Name AS label FROM country ORDER BY Name'),
                    'hoteltype' => array('label' => 'Тип готелю', 'type' => 'select', 'where' => 'ht.HotelTypeId = ?',
                        'options' => 'SELECT HotelTypeId AS id, Name AS label FROM hoteltype ORDER BY Name'),
                ),
                'order'   => 'c.Name, ci.Name, t.Name',
            ),
        ),

        'tour' => array(
            'title' => 'Тури', 'single' => 'тур',
            'table' => 'tour', 'pk' => 'TourId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'HotelId' => array('label' => 'Готель (країна – місто – готель)', 'type' => 'select', 'required' => true,
                    'options' => "SELECT h.HotelId AS id, CONCAT(c.Name, ' – ', ci.Name, ' – ', h.Name) AS label "
                               . 'FROM hotel h JOIN city ci ON ci.CityId = h.CityId '
                               . 'JOIN country c ON c.CountryId = ci.CountryId ORDER BY label'),
                'Name' => array('label' => 'Назва туру', 'type' => 'text', 'required' => true, 'maxlength' => 150),
                'DepartureDate' => array('label' => 'Дата виїзду', 'type' => 'date', 'required' => true),
                'DurationDays' => array('label' => 'Тривалість, днів', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 365, 'step' => 1),
                'PricePerPerson' => array('label' => 'Ціна за особу', 'type' => 'number', 'required' => true, 'min' => 0.01, 'step' => 0.01),
                'SeatsCount' => array('label' => 'Кількість місць', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 1000, 'step' => 1),
            ),
            'list' => array(
                'sql'     => 'SELECT t.TourId AS id, c.Name AS Country, ci.Name AS City, h.Name AS Hotel, ht.Name AS HotelType, '
                           . 't.Name, t.DepartureDate, t.DurationDays, t.PricePerPerson, t.SeatsCount, ts.FreeSeats '
                           . 'FROM tour t JOIN hotel h ON h.HotelId = t.HotelId '
                           . 'JOIN city ci ON ci.CityId = h.CityId '
                           . 'JOIN country c ON c.CountryId = ci.CountryId '
                           . 'JOIN hoteltype ht ON ht.HotelTypeId = h.HotelTypeId '
                           . 'JOIN tour_seats ts ON ts.TourId = t.TourId',
                'columns' => array(
                    'Country' => array('label' => 'Країна'), 'City' => array('label' => 'Місто'),
                    'Hotel' => array('label' => 'Готель'), 'HotelType' => array('label' => 'Тип'),
                    'Name' => array('label' => 'Тур'),
                    'DepartureDate' => array('label' => 'Виїзд', 'format' => 'date'),
                    'DurationDays' => array('label' => 'Днів', 'format' => 'int'),
                    'PricePerPerson' => array('label' => 'Ціна за особу', 'format' => 'money'),
                    'SeatsCount' => array('label' => 'Місць', 'format' => 'int'),
                    'FreeSeats' => array('label' => 'Вільно', 'format' => 'int'),
                ),
                'search'  => array('t.Name', 'h.Name'),
                'filters' => array(
                    'country' => array('label' => 'Країна', 'type' => 'select', 'where' => 'c.CountryId = ?',
                        'options' => 'SELECT CountryId AS id, Name AS label FROM country ORDER BY Name'),
                    'city' => array('label' => 'Місто', 'type' => 'select', 'where' => 'ci.CityId = ?',
                        'options' => "SELECT ci.CityId AS id, CONCAT(c.Name, ' – ', ci.Name) AS label "
                                   . 'FROM city ci JOIN country c ON c.CountryId = ci.CountryId ORDER BY label'),
                    'hoteltype' => array('label' => 'Тип готелю', 'type' => 'select', 'where' => 'ht.HotelTypeId = ?',
                        'options' => 'SELECT HotelTypeId AS id, Name AS label FROM hoteltype ORDER BY Name'),
                    'date_from' => array('label' => 'Виїзд від', 'type' => 'date', 'where' => 't.DepartureDate >= ?'),
                    'date_to'   => array('label' => 'Виїзд до', 'type' => 'date', 'where' => 't.DepartureDate <= ?'),
                ),
                'order'   => 't.DepartureDate, c.Name, ci.Name',
            ),
        ),

        'client' => array(
            'title' => 'Клієнти', 'single' => 'клієнт',
            'table' => 'client', 'pk' => 'ClientId',
            'read' => $both, 'write' => $both, 'delete' => $both,
            'fields' => array(
                'FullName' => array('label' => 'ПІБ', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'Passport' => array('label' => 'Паспорт', 'type' => 'text', 'required' => true, 'maxlength' => 20),
                'Phone'    => array('label' => 'Телефон', 'type' => 'tel', 'required' => true, 'maxlength' => 13,
                                    'pattern' => '\+380[0-9]{9}', 'placeholder' => '+380XXXXXXXXX'),
                'Address'  => array('label' => 'Адреса', 'type' => 'text', 'required' => true, 'maxlength' => 200),
            ),
            'list' => array(
                'sql'     => 'SELECT t.ClientId AS id, t.FullName, t.Passport, t.Phone, t.Address FROM client t',
                'columns' => array(
                    'FullName' => array('label' => 'ПІБ'), 'Passport' => array('label' => 'Паспорт'),
                    'Phone' => array('label' => 'Телефон'), 'Address' => array('label' => 'Адреса'),
                ),
                'search'  => array('t.FullName', 't.Passport', 't.Phone'),
                'order'   => 't.FullName',
            ),
        ),

        'discount' => array(
            'title' => 'Знижки', 'single' => 'знижка',
            'table' => 'discount', 'pk' => 'DiscountId',
            'read' => $both, 'write' => $admin, 'delete' => $admin,
            'fields' => array(
                'Name' => array('label' => 'Назва знижки', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'DiscountPercent' => array('label' => 'Відсоток знижки', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100, 'step' => 0.01),
                'StartDate' => array('label' => 'Діє з', 'type' => 'date', 'required' => true),
                'EndDate' => array('label' => 'Діє до', 'type' => 'date', 'required' => true),
            ),
            'list' => array(
                'sql'     => "SELECT t.DiscountId AS id, t.Name, t.DiscountPercent, t.StartDate, t.EndDate, "
                           . "IF(CURDATE() BETWEEN t.StartDate AND t.EndDate, 'діє', 'не діє') AS Active FROM discount t",
                'columns' => array(
                    'Name' => array('label' => 'Знижка'),
                    'DiscountPercent' => array('label' => 'Відсоток', 'format' => 'percent'),
                    'StartDate' => array('label' => 'Діє з', 'format' => 'date'),
                    'EndDate' => array('label' => 'Діє до', 'format' => 'date'),
                    'Active' => array('label' => 'Сьогодні', 'format' => 'badge'),
                ),
                'search'  => array('t.Name'),
                'order'   => 't.StartDate DESC, t.Name',
            ),
        ),

        'branch' => array(
            'title' => 'Філії', 'single' => 'філія',
            'table' => 'branch', 'pk' => 'BranchId',
            'read' => $admin, 'write' => $admin, 'delete' => $admin,
            'fields' => array(
                'Name' => array('label' => 'Назва філії', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'City' => array('label' => 'Місто', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'Address' => array('label' => 'Адреса', 'type' => 'text', 'required' => true, 'maxlength' => 200),
            ),
            'list' => array(
                'sql'     => 'SELECT t.BranchId AS id, t.Name, t.City, t.Address FROM branch t',
                'columns' => array(
                    'Name' => array('label' => 'Філія'), 'City' => array('label' => 'Місто'),
                    'Address' => array('label' => 'Адреса'),
                ),
                'search'  => array('t.Name', 't.City'),
                'order'   => 't.Name',
            ),
        ),

        'position' => array(
            'title' => 'Посади', 'single' => 'посада',
            'table' => 'position', 'pk' => 'PositionId',
            'read' => $admin, 'write' => $admin, 'delete' => $admin,
            'fields' => array(
                'Name' => array('label' => 'Назва посади', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'BaseSalary' => array('label' => 'Оклад', 'type' => 'number', 'required' => true, 'min' => 0, 'step' => 0.01),
                'BonusPercent' => array('label' => 'Преміальний відсоток', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100, 'step' => 0.01),
            ),
            'list' => array(
                'sql'     => 'SELECT t.PositionId AS id, t.Name, t.BaseSalary, t.BonusPercent FROM position t',
                'columns' => array(
                    'Name' => array('label' => 'Посада'),
                    'BaseSalary' => array('label' => 'Оклад', 'format' => 'money'),
                    'BonusPercent' => array('label' => 'Преміальний відсоток', 'format' => 'percent'),
                ),
                'search'  => array('t.Name'),
                'order'   => 't.Name',
            ),
        ),

        'employee' => array(
            'title' => 'Співробітники', 'single' => 'співробітник',
            'table' => 'employee', 'pk' => 'EmployeeId',
            'read' => $admin, 'write' => $admin, 'delete' => $admin,
            'fields' => array(
                'BranchId' => array('label' => 'Філія', 'type' => 'select', 'required' => true,
                    'options' => 'SELECT BranchId AS id, Name AS label FROM branch ORDER BY Name'),
                'PositionId' => array('label' => 'Посада', 'type' => 'select', 'required' => true,
                    'options' => 'SELECT PositionId AS id, Name AS label FROM position ORDER BY Name'),
                'FullName' => array('label' => 'ПІБ', 'type' => 'text', 'required' => true, 'maxlength' => 100),
                'HireDate' => array('label' => 'Дата прийняття', 'type' => 'date', 'required' => true),
            ),
            'list' => array(
                'sql'     => 'SELECT t.EmployeeId AS id, t.FullName, b.Name AS Branch, p.Name AS Position, t.HireDate '
                           . 'FROM employee t JOIN branch b ON b.BranchId = t.BranchId '
                           . 'JOIN position p ON p.PositionId = t.PositionId',
                'columns' => array(
                    'FullName' => array('label' => 'ПІБ'), 'Branch' => array('label' => 'Філія'),
                    'Position' => array('label' => 'Посада'),
                    'HireDate' => array('label' => 'Прийнятий', 'format' => 'date'),
                ),
                'search'  => array('t.FullName'),
                'filters' => array(
                    'branch' => array('label' => 'Філія', 'type' => 'select', 'where' => 'b.BranchId = ?',
                        'options' => 'SELECT BranchId AS id, Name AS label FROM branch ORDER BY Name'),
                ),
                'order'   => 'b.Name, t.FullName',
            ),
        ),
    );
}
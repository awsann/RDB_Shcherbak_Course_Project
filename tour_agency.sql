-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Дек 17 2026 г., 10:48
-- Версия сервера: 8.0.17
-- Версия PHP: 7.3.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `tour_agency`
--

DELIMITER $$
--
-- Процедуры
--
CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_employee_salary` (IN `p_Year` INT, IN `p_Month` INT)   BEGIN
    SELECT t.EmployeeId, t.FullName, t.BaseSalary, t.Bonus,
           ROUND(t.BaseSalary + t.Bonus, 2) AS Total
      FROM (
            SELECT e.EmployeeId, e.FullName, p.BaseSalary,
                   fn_employee_bonus(e.EmployeeId, p_Year, p_Month) AS Bonus
              FROM `employee` e
              JOIN `position` p ON p.PositionId = e.PositionId
           ) t
     ORDER BY t.EmployeeId;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_hotel_rating` (IN `p_From` DATE, IN `p_To` DATE)   BEGIN
    SELECT h.HotelId, h.Name AS Hotel,
           COUNT(co.ClientOrderId) AS ToursCount,
           RANK() OVER (ORDER BY COUNT(co.ClientOrderId) DESC) AS Rating
      FROM `hotel` h
      LEFT JOIN `clientorder` co
             ON co.HotelId = h.HotelId
            AND co.Status <> 'cancelled'
            AND co.OrderDate BETWEEN p_From AND p_To
     GROUP BY h.HotelId, h.Name
     ORDER BY Rating, Hotel;
END$$

CREATE DEFINER=`root`@`localhost` PROCEDURE `sp_log_payment` (IN `p_PaymentId` INT UNSIGNED)   BEGIN
    INSERT INTO `payment_log`
        (PaymentId, ClientOrderId, Amount, PaymentDateTime, ModifiedTime, ModifiedBy)
    SELECT PaymentId, ClientOrderId, Amount, PaymentDateTime, NOW(), USER()
      FROM `payment` WHERE PaymentId = p_PaymentId;
END$$

--
-- Функции
--
CREATE DEFINER=`root`@`localhost` FUNCTION `fn_employee_bonus` (`p_EmployeeId` TINYINT UNSIGNED, `p_Year` INT, `p_Month` INT) RETURNS DECIMAL(12,2) READS SQL DATA BEGIN
    DECLARE v_from  DATE;
    DECLARE v_bonus DECIMAL(12,2) DEFAULT 0;

    SET v_from = STR_TO_DATE(CONCAT(p_Year, '-', p_Month, '-01'), '%Y-%m-%d');
    SELECT ROUND(COALESCE(SUM(FinalPrice * BonusPercent / 100), 0), 2) INTO v_bonus
      FROM `clientorder`
     WHERE EmployeeId = p_EmployeeId
       AND Status IN ('paid', 'completed')
       AND PaidAt >= v_from AND PaidAt < DATE_ADD(v_from, INTERVAL 1 MONTH);
    RETURN v_bonus;
END$$

CREATE DEFINER=`root`@`localhost` FUNCTION `fn_next_receipt` () RETURNS VARCHAR(30) CHARSET utf8mb4 READS SQL DATA BEGIN
    DECLARE v_prefix VARCHAR(12);
    DECLARE v_max    INT DEFAULT 0;

    SET v_prefix = CONCAT('RC-', YEAR(CURDATE()), '-');
    SELECT COALESCE(MAX(CAST(SUBSTRING(ReceiptNumber, CHAR_LENGTH(v_prefix) + 1) AS UNSIGNED)), 0)
      INTO v_max FROM `payment` WHERE ReceiptNumber LIKE CONCAT(v_prefix, '%');
    RETURN CONCAT(v_prefix, LPAD(v_max + 1, 6, '0'));
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `branch`
--

CREATE TABLE `branch` (
  `BranchId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(100) NOT NULL,
  `City` varchar(100) NOT NULL,
  `Address` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `branch`
--

INSERT INTO `branch` (`BranchId`, `Name`, `City`, `Address`) VALUES
(1, 'Філія «Київ-Центр»', 'Київ', 'вул. Хрещатик, 22'),
(2, 'Філія «Львів»', 'Львів', 'просп. Свободи, 15'),
(3, 'Філія «Одеса»', 'Одеса', 'вул. Дерибасівська, 9'),
(4, 'Філія «Дніпро»', 'Дніпро', 'просп. Яворницького, 40'),
(5, 'Філія «Харків»', 'Харків', 'вул. Сумська, 31');

-- --------------------------------------------------------

--
-- Структура таблицы `city`
--

CREATE TABLE `city` (
  `CityId` smallint(5) UNSIGNED NOT NULL,
  `CountryId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `city`
--

INSERT INTO `city` (`CityId`, `CountryId`, `Name`) VALUES
(2, 1, 'Аланья'),
(1, 1, 'Анталія'),
(3, 1, 'Бодрум'),
(4, 2, 'Хургада'),
(5, 2, 'Шарм-ель-Шейх'),
(6, 3, 'Афіни'),
(7, 3, 'Іракліон'),
(8, 3, 'Родос'),
(9, 4, 'Барселона'),
(10, 4, 'Малага'),
(11, 4, 'Пальма-де-Майорка'),
(14, 5, 'Венеція'),
(12, 5, 'Рим'),
(13, 5, 'Ріміні'),
(16, 6, 'Сус'),
(15, 6, 'Хаммамет'),
(17, 7, 'Золоті Піски'),
(18, 7, 'Сонячний берег'),
(19, 8, 'Будва'),
(20, 8, 'Котор'),
(22, 9, 'Дубровник'),
(21, 9, 'Спліт'),
(23, 10, 'Айя-Напа'),
(24, 10, 'Лімасол'),
(25, 11, 'Дубай'),
(26, 12, 'Мале'),
(28, 13, 'Паттайя'),
(27, 13, 'Пхукет'),
(29, 14, 'Лісабон'),
(30, 15, 'Ніцца'),
(31, 16, 'Прага'),
(32, 17, 'Краків'),
(33, 18, 'Батумі'),
(34, 19, 'Дуррес'),
(35, 20, 'Валлетта');

-- --------------------------------------------------------

--
-- Структура таблицы `client`
--

CREATE TABLE `client` (
  `ClientId` smallint(5) UNSIGNED NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `Passport` varchar(20) NOT NULL,
  `Phone` char(13) NOT NULL,
  `Address` varchar(200) NOT NULL
) ;

--
-- Дамп данных таблицы `client`
--

INSERT INTO `client` (`ClientId`, `FullName`, `Passport`, `Phone`, `Address`) VALUES
(1, 'Бондаренко Максим Іванович', 'КТ986987', '+380977309114', 'м. Ужгород, вул. Лесі Українки, 58, кв. 3'),
(2, 'Захарченко Анна Сергіївна', 'КО455681', '+380995188447', 'м. Одеса, вул. Садова, 91, кв. 148'),
(3, 'Бойко Олег Сергійович', 'НР616987', '+380636897684', 'м. Ужгород, вул. Київська, 73, кв. 123'),
(4, 'Левицька Олена Богданівна', 'КЕ081967', '+380667317784', 'м. Чернівці, вул. Київська, 86, кв. 79'),
(5, 'Романовська Світлана Михайлівна', 'ОО344002', '+380989787534', 'м. Житомир, вул. Франка, 60, кв. 131'),
(6, 'Сидоренко Софія Андріївна', 'СХ045717', '+380998472671', 'м. Тернопіль, вул. Соборна, 116, кв. 128'),
(7, 'Лисенко Олег Андрійович', 'ЕР010798', '+380639331908', 'м. Дніпро, вул. Садова, 97, кв. 92'),
(8, 'Ткаченко Тарас Богданович', 'ТР283792', '+380978416229', 'м. Дніпро, вул. Богдана Хмельницького, 53, кв. 100'),
(9, 'Павленко Віктор Миколайович', 'ОА161055', '+380500875475', 'м. Суми, вул. Лесі Українки, 64, кв. 120'),
(10, 'Гончаренко Наталія Петрівна', 'ТС369579', '+380671860320', 'м. Тернопіль, вул. Богдана Хмельницького, 120, кв. 13'),
(11, 'Петренко Катерина Миколаївна', 'РХ028382', '+380662646861', 'м. Вінниця, вул. Соборна, 24, кв. 89'),
(12, 'Кравченко Богдан Андрійович', 'МР258771', '+380968413301', 'м. Суми, вул. Франка, 83, кв. 85'),
(13, 'Савченко Дарина Петрівна', 'АН258983', '+380639489394', 'м. Івано-Франківськ, вул. Соборна, 86, кв. 143'),
(14, 'Ткаченко Іван Іванович', 'ОЕ105218', '+380734914524', 'м. Дніпро, вул. Лесі Українки, 2, кв. 106'),
(15, 'Клименко Софія Василівна', 'ОА013041', '+380638955799', 'м. Київ, вул. Київська, 41, кв. 56'),
(16, 'Руденко Тарас Іванович', 'ХН846450', '+380996045414', 'м. Луцьк, вул. Київська, 41, кв. 150'),
(17, 'Назаренко Микола Миколайович', 'СА129110', '+380668594069', 'м. Одеса, вул. Незалежності, 54, кв. 99'),
(18, 'Гриценко Василь Миколайович', 'ЕЕ808864', '+380663004876', 'м. Дніпро, вул. Незалежності, 18, кв. 23'),
(19, 'Захарченко Олександр Олегович', 'МН850037', '+380503826538', 'м. Ужгород, вул. Соборна, 44, кв. 52'),
(20, 'Лисенко Тарас Михайлович', 'СР943262', '+380950586021', 'м. Дніпро, вул. Незалежності, 70, кв. 68'),
(21, 'Ткаченко Ірина Олександрівна', 'СК949066', '+380968281126', 'м. Запоріжжя, вул. Богдана Хмельницького, 34, кв. 80'),
(22, 'Шевченко Катерина Миколаївна', 'ЕМ484526', '+380670976582', 'м. Житомир, вул. Богдана Хмельницького, 4, кв. 46'),
(23, 'Мороз Наталія Олександрівна', 'ВС051543', '+380962993215', 'м. Полтава, вул. Лесі Українки, 112, кв. 19'),
(24, 'Гриценко Іван Іванович', 'НР718835', '+380987951117', 'м. Луцьк, вул. Соборна, 34, кв. 58'),
(25, 'Кравченко Максим Олегович', 'НН765237', '+380675569632', 'м. Полтава, вул. Перемоги, 73, кв. 33'),
(26, 'Савченко Артем Іванович', 'НМ742843', '+380732814497', 'м. Тернопіль, вул. Київська, 52, кв. 6'),
(27, 'Романовська Катерина Андріївна', 'НВ788365', '+380985062048', 'м. Житомир, вул. Соборна, 17, кв. 86'),
(28, 'Гончаренко Юлія Михайлівна', 'РН003145', '+380503784951', 'м. Чернівці, вул. Перемоги, 25, кв. 138'),
(29, 'Сидоренко Андрій Петрович', 'НК739241', '+380976898210', 'м. Дніпро, вул. Київська, 6, кв. 48'),
(30, 'Романовська Оксана Михайлівна', 'ХХ555597', '+380687540720', 'м. Полтава, вул. Незалежності, 33, кв. 120'),
(31, 'Олійник Максим Андрійович', 'МК906188', '+380687918895', 'м. Полтава, вул. Незалежності, 85, кв. 87'),
(32, 'Лисенко Максим Петрович', 'МС861930', '+380953368828', 'м. Харків, вул. Соборна, 100, кв. 126'),
(33, 'Ткаченко Дарина Сергіївна', 'НХ689832', '+380978222900', 'м. Дніпро, вул. Соборна, 105, кв. 46'),
(34, 'Ткаченко Максим Сергійович', 'ЕР220226', '+380989780438', 'м. Запоріжжя, вул. Богдана Хмельницького, 12, кв. 120'),
(35, 'Яковенко Наталія Сергіївна', 'ЕС070015', '+380974502831', 'м. Вінниця, вул. Садова, 56, кв. 52'),
(36, 'Захарченко Оксана Миколаївна', 'ХР352866', '+380955347897', 'м. Львів, вул. Грушевського, 95, кв. 51'),
(37, 'Бондаренко Тетяна Богданівна', 'ЕВ236360', '+380962445607', 'м. Чернівці, вул. Франка, 114, кв. 70'),
(38, 'Захарченко Дмитро Іванович', 'ЕС357699', '+380508541775', 'м. Чернівці, вул. Богдана Хмельницького, 106, кв. 136'),
(39, 'Бондаренко Марія Олександрівна', 'ВТ018791', '+380939797802', 'м. Суми, вул. Незалежності, 18, кв. 7'),
(40, 'Бондаренко Дмитро Олегович', 'МА019815', '+380992473573', 'м. Вінниця, вул. Грушевського, 66, кв. 81');

-- --------------------------------------------------------

--
-- Структура таблицы `clientorder`
--

CREATE TABLE `clientorder` (
  `ClientOrderId` int(10) UNSIGNED NOT NULL,
  `ClientId` smallint(5) UNSIGNED NOT NULL,
  `TourId` smallint(5) UNSIGNED NOT NULL,
  `HotelId` smallint(5) UNSIGNED NOT NULL DEFAULT '0',
  `EmployeeId` tinyint(3) UNSIGNED NOT NULL,
  `DiscountId` tinyint(3) UNSIGNED DEFAULT NULL,
  `OrderDate` date NOT NULL,
  `PeopleCount` tinyint(3) UNSIGNED NOT NULL,
  `BasePrice` decimal(10,2) NOT NULL DEFAULT '0.00',
  `DiscountPercent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `FinalPrice` decimal(10,2) NOT NULL DEFAULT '0.00',
  `BonusPercent` decimal(5,2) NOT NULL DEFAULT '0.00',
  `Status` enum('new','paid','completed','cancelled') NOT NULL DEFAULT 'new',
  `PaidAt` datetime DEFAULT NULL
) ;

--
-- Дамп данных таблицы `clientorder`
--

INSERT INTO `clientorder` (`ClientOrderId`, `ClientId`, `TourId`, `HotelId`, `EmployeeId`, `DiscountId`, `OrderDate`, `PeopleCount`, `BasePrice`, `DiscountPercent`, `FinalPrice`, `BonusPercent`, `Status`, `PaidAt`) VALUES
(1, 33, 7, 17, 6, NULL, '2026-03-24', 1, 1490.00, 0.00, 1490.00, 5.00, 'completed', '2026-03-24 15:45:25'),
(2, 20, 2, 6, 13, 1, '2026-03-29', 2, 1520.00, 5.00, 1444.00, 4.00, 'completed', '2026-05-01 14:00:11'),
(3, 20, 4, 3, 13, NULL, '2026-03-30', 2, 1680.00, 0.00, 1680.00, 4.00, 'completed', '2026-03-31 09:03:54'),
(4, 4, 3, 5, 4, NULL, '2026-04-08', 2, 1300.00, 0.00, 1300.00, 4.00, 'completed', '2026-04-09 09:00:19'),
(5, 39, 4, 3, 4, NULL, '2026-05-23', 4, 3360.00, 0.00, 3360.00, 4.00, 'completed', '2026-05-24 16:05:56'),
(6, 9, 3, 5, 2, NULL, '2026-05-31', 4, 2600.00, 0.00, 2600.00, 5.00, 'completed', '2026-05-31 14:58:22'),
(7, 1, 7, 17, 2, NULL, '2026-06-16', 3, 4470.00, 0.00, 4470.00, 5.00, 'completed', '2026-06-17 09:05:56'),
(8, 23, 14, 3, 10, NULL, '2026-06-29', 2, 1440.00, 0.00, 1440.00, 5.00, 'completed', '2026-07-09 17:30:01'),
(9, 19, 11, 26, 2, NULL, '2026-07-01', 2, 1500.00, 0.00, 1500.00, 5.00, 'completed', '2026-07-21 14:47:56'),
(10, 35, 6, 5, 8, NULL, '2026-07-02', 4, 4120.00, 0.00, 4120.00, 4.50, 'completed', '2026-07-13 14:32:26'),
(11, 22, 14, 3, 2, NULL, '2026-07-21', 2, 1440.00, 0.00, 1440.00, 5.00, 'completed', '2026-07-21 11:52:37'),
(12, 29, 15, 22, 11, NULL, '2026-08-03', 2, 1580.00, 0.00, 1580.00, 4.00, 'new', NULL),
(13, 27, 23, 38, 5, 5, '2026-08-14', 2, 740.00, 3.00, 717.80, 4.50, 'paid', '2026-09-22 17:52:21'),
(14, 35, 17, 21, 11, NULL, '2026-08-18', 3, 1710.00, 0.00, 1710.00, 4.00, 'paid', '2026-08-20 09:27:25'),
(15, 23, 14, 3, 2, 10, '2026-08-23', 2, 1440.00, 12.00, 1267.20, 5.00, 'completed', '2026-09-06 15:57:52'),
(16, 38, 23, 38, 12, 6, '2026-09-02', 2, 740.00, 10.00, 666.00, 4.00, 'paid', '2026-09-05 12:16:35'),
(17, 31, 30, 20, 12, NULL, '2026-09-12', 4, 5320.00, 0.00, 5320.00, 4.00, 'paid', '2026-09-27 15:24:16'),
(18, 21, 15, 22, 10, NULL, '2026-09-19', 3, 2370.00, 0.00, 2370.00, 5.00, 'cancelled', NULL),
(19, 23, 23, 38, 3, NULL, '2026-09-21', 3, 1110.00, 0.00, 1110.00, 4.00, 'paid', '2026-10-01 15:45:46'),
(20, 34, 29, 8, 3, NULL, '2026-09-23', 1, 880.00, 0.00, 880.00, 4.00, 'new', NULL),
(21, 39, 30, 20, 15, 5, '2026-10-03', 1, 1330.00, 3.00, 1290.10, 2.00, 'new', NULL),
(22, 36, 28, 6, 6, 9, '2026-10-07', 2, 1920.00, 3.00, 1862.40, 5.00, 'paid', '2026-10-27 14:34:33'),
(23, 5, 15, 22, 10, 12, '2026-10-08', 1, 790.00, 7.00, 734.70, 5.00, 'cancelled', NULL),
(24, 16, 28, 6, 6, NULL, '2026-10-14', 2, 1920.00, 0.00, 1920.00, 5.00, 'cancelled', NULL),
(25, 30, 35, 40, 15, NULL, '2026-10-16', 2, 820.00, 0.00, 820.00, 2.00, 'cancelled', NULL),
(26, 34, 35, 40, 6, NULL, '2026-10-19', 2, 820.00, 0.00, 820.00, 5.00, 'new', NULL),
(27, 31, 38, 15, 14, 8, '2026-10-26', 2, 1540.00, 6.00, 1447.60, 4.50, 'new', NULL),
(28, 3, 38, 15, 9, 5, '2026-10-26', 2, 1540.00, 3.00, 1493.80, 2.00, 'cancelled', NULL),
(29, 9, 40, 11, 14, NULL, '2026-10-26', 2, 1600.00, 0.00, 1600.00, 4.50, 'paid', '2026-10-27 15:58:29'),
(30, 2, 40, 11, 12, NULL, '2026-10-26', 2, 1600.00, 0.00, 1600.00, 4.00, 'cancelled', NULL),
(31, 32, 41, 4, 15, NULL, '2026-10-26', 2, 1700.00, 0.00, 1700.00, 2.00, 'paid', '2026-10-27 10:44:54'),
(32, 18, 41, 4, 10, 5, '2026-10-26', 3, 2550.00, 3.00, 2473.50, 5.00, 'new', NULL),
(33, 18, 41, 4, 14, NULL, '2026-10-26', 4, 3400.00, 0.00, 3400.00, 4.50, 'new', NULL),
(34, 40, 43, 33, 8, NULL, '2026-10-26', 2, 3300.00, 0.00, 3300.00, 4.50, 'new', NULL),
(35, 13, 46, 31, 6, NULL, '2026-10-26', 1, 1780.00, 0.00, 1780.00, 5.00, 'paid', '2026-10-27 11:13:34'),
(36, 21, 46, 31, 14, NULL, '2026-10-26', 2, 3560.00, 0.00, 3560.00, 4.50, 'paid', '2026-10-27 14:13:16'),
(37, 13, 49, 14, 3, NULL, '2026-10-26', 2, 3240.00, 0.00, 3240.00, 4.00, 'new', NULL),
(38, 7, 49, 14, 5, 8, '2026-10-26', 1, 1620.00, 6.00, 1522.80, 4.50, 'paid', '2026-10-27 14:27:12'),
(39, 18, 49, 14, 8, 5, '2026-10-26', 2, 3240.00, 3.00, 3142.80, 4.50, 'paid', '2026-10-27 14:10:48'),
(40, 11, 49, 14, 2, NULL, '2026-10-26', 2, 3240.00, 0.00, 3240.00, 5.00, 'new', NULL),
(41, 1, 3, 5, 5, 5, '2026-11-11', 2, 1300.00, 3.00, 1261.00, 4.50, 'new', NULL),
(42, 3, 2, 6, 10, 8, '2026-12-11', 1, 760.00, 6.00, 714.40, 5.00, 'paid', '2026-12-11 09:16:00');

--
-- Триггеры `clientorder`
--
DELIMITER $$
CREATE TRIGGER `clientorder_BI` BEFORE INSERT ON `clientorder` FOR EACH ROW BEGIN
    DECLARE v_hotel SMALLINT UNSIGNED;
    DECLARE v_price DECIMAL(10,2);
    DECLARE v_seats SMALLINT UNSIGNED;
    DECLARE v_busy  INT DEFAULT 0;
    DECLARE v_disc  DECIMAL(5,2) DEFAULT 0;
    DECLARE v_start DATE;
    DECLARE v_end   DATE;
    DECLARE v_bonus DECIMAL(5,2);
    SELECT HotelId, PricePerPerson, SeatsCount INTO v_hotel, v_price, v_seats
      FROM `tour` WHERE TourId = NEW.TourId FOR UPDATE;
    SELECT p.BonusPercent INTO v_bonus
      FROM `employee` e JOIN `position` p ON p.PositionId = e.PositionId
     WHERE e.EmployeeId = NEW.EmployeeId;
    IF NEW.DiscountId IS NOT NULL THEN
        SELECT DiscountPercent, StartDate, EndDate INTO v_disc, v_start, v_end
          FROM `discount` WHERE DiscountId = NEW.DiscountId;
        IF NEW.OrderDate NOT BETWEEN v_start AND v_end THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Знижка не діє на дату оформлення замовлення';
        END IF;
    END IF;
    SELECT COALESCE(SUM(PeopleCount), 0) INTO v_busy
      FROM `clientorder` WHERE TourId = NEW.TourId AND Status <> 'cancelled';
    IF v_busy + NEW.PeopleCount > v_seats THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Недостатньо вільних місць на тур';
    END IF;
    SET NEW.HotelId         = v_hotel;
    SET NEW.BasePrice       = ROUND(v_price * NEW.PeopleCount, 2);
    SET NEW.DiscountPercent = v_disc;
    SET NEW.FinalPrice      = ROUND(NEW.BasePrice * (1 - v_disc / 100), 2);
    SET NEW.BonusPercent    = v_bonus;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `clientorder_BU` BEFORE UPDATE ON `clientorder` FOR EACH ROW BEGIN
    DECLARE v_hotel SMALLINT UNSIGNED;
    DECLARE v_price DECIMAL(10,2);
    DECLARE v_seats SMALLINT UNSIGNED;
    DECLARE v_busy  INT DEFAULT 0;
    DECLARE v_disc  DECIMAL(5,2) DEFAULT 0;
    DECLARE v_start DATE;
    DECLARE v_end   DATE;
    DECLARE v_bonus DECIMAL(5,2);
        IF NEW.TourId <> OLD.TourId OR NEW.PeopleCount <> OLD.PeopleCount
       OR NOT (NEW.DiscountId <=> OLD.DiscountId)
       OR NEW.EmployeeId <> OLD.EmployeeId
       OR NEW.OrderDate <> OLD.OrderDate THEN
        IF OLD.Status <> 'new' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Змінювати замовлення можна лише зі статусом new';
        END IF;
        SELECT HotelId, PricePerPerson, SeatsCount INTO v_hotel, v_price, v_seats
          FROM `tour` WHERE TourId = NEW.TourId FOR UPDATE;
        SELECT p.BonusPercent INTO v_bonus
          FROM `employee` e JOIN `position` p ON p.PositionId = e.PositionId
         WHERE e.EmployeeId = NEW.EmployeeId;
        IF NEW.DiscountId IS NOT NULL THEN
            SELECT DiscountPercent, StartDate, EndDate INTO v_disc, v_start, v_end
              FROM `discount` WHERE DiscountId = NEW.DiscountId;
            IF NEW.OrderDate NOT BETWEEN v_start AND v_end THEN
                SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Знижка не діє на дату оформлення замовлення';
            END IF;
        END IF;
        SELECT COALESCE(SUM(PeopleCount), 0) INTO v_busy
          FROM `clientorder`
         WHERE TourId = NEW.TourId AND Status <> 'cancelled'
           AND ClientOrderId <> OLD.ClientOrderId;
        IF v_busy + NEW.PeopleCount > v_seats THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Недостатньо вільних місць на тур';
        END IF;

        SET NEW.HotelId         = v_hotel;
        SET NEW.BasePrice       = ROUND(v_price * NEW.PeopleCount, 2);
        SET NEW.DiscountPercent = v_disc;
        SET NEW.FinalPrice      = ROUND(NEW.BasePrice * (1 - v_disc / 100), 2);
        SET NEW.BonusPercent    = v_bonus;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_clientorder_status_log` AFTER UPDATE ON `clientorder` FOR EACH ROW BEGIN
    IF OLD.Status <> NEW.Status THEN
        INSERT INTO `clientorder_log`
            (ClientOrderId, OldStatus, NewStatus, ModifiedTime, ModifiedBy)
        VALUES
            (NEW.ClientOrderId, OLD.Status, NEW.Status, NOW(), USER());
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `clientorder_log`
--

CREATE TABLE `clientorder_log` (
  `LogId` int(10) UNSIGNED NOT NULL,
  `ClientOrderId` int(10) UNSIGNED NOT NULL,
  `OldStatus` enum('new','paid','completed','cancelled') NOT NULL,
  `NewStatus` enum('new','paid','completed','cancelled') NOT NULL,
  `ModifiedTime` datetime NOT NULL,
  `ModifiedBy` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `clientorder_log`
--

INSERT INTO `clientorder_log` (`LogId`, `ClientOrderId`, `OldStatus`, `NewStatus`, `ModifiedTime`, `ModifiedBy`) VALUES
(1, 41, 'new', 'paid', '2026-11-11 18:46:28', 'root@localhost'),
(2, 41, 'paid', 'new', '2026-11-11 18:52:04', 'root@localhost'),
(3, 41, 'new', 'paid', '2026-11-11 18:52:04', 'root@localhost'),
(4, 41, 'paid', 'new', '2026-11-11 18:52:04', 'root@localhost'),
(5, 42, 'new', 'paid', '2026-12-11 11:17:32', 'tour_agent@localhost');

-- --------------------------------------------------------

--
-- Структура таблицы `clientorder_pt`
--

CREATE TABLE `clientorder_pt` (
  `ClientOrderId` int(10) UNSIGNED NOT NULL,
  `ClientId` smallint(5) UNSIGNED NOT NULL,
  `TourId` smallint(5) UNSIGNED NOT NULL,
  `HotelId` smallint(5) UNSIGNED NOT NULL,
  `EmployeeId` tinyint(3) UNSIGNED NOT NULL,
  `DiscountId` tinyint(3) UNSIGNED DEFAULT NULL,
  `OrderDate` date NOT NULL,
  `PeopleCount` tinyint(3) UNSIGNED NOT NULL,
  `BasePrice` decimal(10,2) NOT NULL,
  `DiscountPercent` decimal(5,2) NOT NULL,
  `FinalPrice` decimal(10,2) NOT NULL,
  `BonusPercent` decimal(5,2) NOT NULL,
  `Status` enum('new','paid','completed','cancelled') NOT NULL,
  `PaidAt` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci
PARTITION BY RANGE (`ClientOrderId`)
(
PARTITION p0 VALUES LESS THAN (25000) ENGINE=InnoDB,
PARTITION p1 VALUES LESS THAN (50000) ENGINE=InnoDB,
PARTITION p2 VALUES LESS THAN (75000) ENGINE=InnoDB,
PARTITION p3 VALUES LESS THAN (100000) ENGINE=InnoDB,
PARTITION pmax VALUES LESS THAN MAXVALUE ENGINE=InnoDB
);

--
-- Дамп данных таблицы `clientorder_pt`
--

INSERT INTO `clientorder_pt` (`ClientOrderId`, `ClientId`, `TourId`, `HotelId`, `EmployeeId`, `DiscountId`, `OrderDate`, `PeopleCount`, `BasePrice`, `DiscountPercent`, `FinalPrice`, `BonusPercent`, `Status`, `PaidAt`) VALUES
(1, 33, 7, 17, 6, NULL, '2026-03-24', 1, 1490.00, 0.00, 1490.00, 5.00, 'completed', '2026-03-24 15:45:25'),
(2, 20, 2, 6, 13, 1, '2026-03-29', 2, 1520.00, 5.00, 1444.00, 4.00, 'completed', '2026-05-01 14:00:11'),
(3, 20, 4, 3, 13, NULL, '2026-03-30', 2, 1680.00, 0.00, 1680.00, 4.00, 'completed', '2026-03-31 09:03:54'),
(4, 4, 3, 5, 4, NULL, '2026-04-08', 2, 1300.00, 0.00, 1300.00, 4.00, 'completed', '2026-04-09 09:00:19'),
(5, 39, 4, 3, 4, NULL, '2026-05-23', 4, 3360.00, 0.00, 3360.00, 4.00, 'completed', '2026-05-24 16:05:56'),
(6, 9, 3, 5, 2, NULL, '2026-05-31', 4, 2600.00, 0.00, 2600.00, 5.00, 'completed', '2026-05-31 14:58:22'),
(7, 1, 7, 17, 2, NULL, '2026-06-16', 3, 4470.00, 0.00, 4470.00, 5.00, 'completed', '2026-06-17 09:05:56'),
(8, 23, 14, 3, 10, NULL, '2026-06-29', 2, 1440.00, 0.00, 1440.00, 5.00, 'completed', '2026-07-09 17:30:01'),
(9, 19, 11, 26, 2, NULL, '2026-07-01', 2, 1500.00, 0.00, 1500.00, 5.00, 'completed', '2026-07-21 14:47:56'),
(10, 35, 6, 5, 8, NULL, '2026-07-02', 4, 4120.00, 0.00, 4120.00, 4.50, 'completed', '2026-07-13 14:32:26'),
(11, 22, 14, 3, 2, NULL, '2026-07-21', 2, 1440.00, 0.00, 1440.00, 5.00, 'completed', '2026-07-21 11:52:37'),
(12, 29, 15, 22, 11, NULL, '2026-08-03', 2, 1580.00, 0.00, 1580.00, 4.00, 'new', NULL),
(13, 27, 23, 38, 5, 5, '2026-08-14', 2, 740.00, 3.00, 717.80, 4.50, 'paid', '2026-09-22 17:52:21'),
(14, 35, 17, 21, 11, NULL, '2026-08-18', 3, 1710.00, 0.00, 1710.00, 4.00, 'paid', '2026-08-20 09:27:25'),
(15, 23, 14, 3, 2, 10, '2026-08-23', 2, 1440.00, 12.00, 1267.20, 5.00, 'completed', '2026-09-06 15:57:52'),
(16, 38, 23, 38, 12, 6, '2026-09-02', 2, 740.00, 10.00, 666.00, 4.00, 'paid', '2026-09-05 12:16:35'),
(17, 31, 30, 20, 12, NULL, '2026-09-12', 4, 5320.00, 0.00, 5320.00, 4.00, 'paid', '2026-09-27 15:24:16'),
(18, 21, 15, 22, 10, NULL, '2026-09-19', 3, 2370.00, 0.00, 2370.00, 5.00, 'cancelled', NULL),
(19, 23, 23, 38, 3, NULL, '2026-09-21', 3, 1110.00, 0.00, 1110.00, 4.00, 'paid', '2026-10-01 15:45:46'),
(20, 34, 29, 8, 3, NULL, '2026-09-23', 1, 880.00, 0.00, 880.00, 4.00, 'new', NULL),
(21, 39, 30, 20, 15, 5, '2026-10-03', 1, 1330.00, 3.00, 1290.10, 2.00, 'new', NULL),
(22, 36, 28, 6, 6, 9, '2026-10-07', 2, 1920.00, 3.00, 1862.40, 5.00, 'paid', '2026-10-27 14:34:33'),
(23, 5, 15, 22, 10, 12, '2026-10-08', 1, 790.00, 7.00, 734.70, 5.00, 'cancelled', NULL),
(24, 16, 28, 6, 6, NULL, '2026-10-14', 2, 1920.00, 0.00, 1920.00, 5.00, 'cancelled', NULL),
(25, 30, 35, 40, 15, NULL, '2026-10-16', 2, 820.00, 0.00, 820.00, 2.00, 'cancelled', NULL),
(26, 34, 35, 40, 6, NULL, '2026-10-19', 2, 820.00, 0.00, 820.00, 5.00, 'new', NULL),
(27, 31, 38, 15, 14, 8, '2026-10-26', 2, 1540.00, 6.00, 1447.60, 4.50, 'new', NULL),
(28, 3, 38, 15, 9, 5, '2026-10-26', 2, 1540.00, 3.00, 1493.80, 2.00, 'cancelled', NULL),
(29, 9, 40, 11, 14, NULL, '2026-10-26', 2, 1600.00, 0.00, 1600.00, 4.50, 'paid', '2026-10-27 15:58:29'),
(30, 2, 40, 11, 12, NULL, '2026-10-26', 2, 1600.00, 0.00, 1600.00, 4.00, 'cancelled', NULL),
(31, 32, 41, 4, 15, NULL, '2026-10-26', 2, 1700.00, 0.00, 1700.00, 2.00, 'paid', '2026-10-27 10:44:54'),
(32, 18, 41, 4, 10, 5, '2026-10-26', 3, 2550.00, 3.00, 2473.50, 5.00, 'new', NULL),
(33, 18, 41, 4, 14, NULL, '2026-10-26', 4, 3400.00, 0.00, 3400.00, 4.50, 'new', NULL),
(34, 40, 43, 33, 8, NULL, '2026-10-26', 2, 3300.00, 0.00, 3300.00, 4.50, 'new', NULL),
(35, 13, 46, 31, 6, NULL, '2026-10-26', 1, 1780.00, 0.00, 1780.00, 5.00, 'paid', '2026-10-27 11:13:34'),
(36, 21, 46, 31, 14, NULL, '2026-10-26', 2, 3560.00, 0.00, 3560.00, 4.50, 'paid', '2026-10-27 14:13:16'),
(37, 13, 49, 14, 3, NULL, '2026-10-26', 2, 3240.00, 0.00, 3240.00, 4.00, 'new', NULL),
(38, 7, 49, 14, 5, 8, '2026-10-26', 1, 1620.00, 6.00, 1522.80, 4.50, 'paid', '2026-10-27 14:27:12'),
(39, 18, 49, 14, 8, 5, '2026-10-26', 2, 3240.00, 3.00, 3142.80, 4.50, 'paid', '2026-10-27 14:10:48'),
(40, 11, 49, 14, 2, NULL, '2026-10-26', 2, 3240.00, 0.00, 3240.00, 5.00, 'new', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `country`
--

CREATE TABLE `country` (
  `CountryId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `country`
--

INSERT INTO `country` (`CountryId`, `Name`) VALUES
(19, 'Албанія'),
(7, 'Болгарія'),
(3, 'Греція'),
(18, 'Грузія'),
(2, 'Єгипет'),
(4, 'Іспанія'),
(5, 'Італія'),
(10, 'Кіпр'),
(12, 'Мальдіви'),
(20, 'Мальта'),
(11, 'ОАЕ'),
(17, 'Польща'),
(14, 'Португалія'),
(13, 'Таїланд'),
(6, 'Туніс'),
(1, 'Туреччина'),
(15, 'Франція'),
(9, 'Хорватія'),
(16, 'Чехія'),
(8, 'Чорногорія');

-- --------------------------------------------------------

--
-- Структура таблицы `discount`
--

CREATE TABLE `discount` (
  `DiscountId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(100) NOT NULL,
  `DiscountPercent` decimal(5,2) NOT NULL,
  `StartDate` date NOT NULL,
  `EndDate` date NOT NULL
) ;

--
-- Дамп данных таблицы `discount`
--

INSERT INTO `discount` (`DiscountId`, `Name`, `DiscountPercent`, `StartDate`, `EndDate`) VALUES
(1, 'Раннє бронювання -5%', 5.00, '2026-01-01', '2026-12-31'),
(2, 'Раннє бронювання -10%', 10.00, '2026-01-01', '2026-08-31'),
(3, 'Постійний клієнт', 5.00, '2026-01-01', '2026-12-31'),
(4, 'Сімейний тур', 8.00, '2026-01-01', '2026-12-31'),
(5, 'Студентська знижка', 3.00, '2026-01-01', '2026-12-31'),
(6, 'Гаряча пропозиція', 10.00, '2026-09-01', '2026-10-31'),
(7, 'Літній сезон', 4.00, '2026-05-01', '2026-08-31'),
(8, 'Новорічна акція', 6.00, '2026-10-01', '2026-12-31'),
(9, 'День народження', 3.00, '2026-01-01', '2026-12-31'),
(10, 'Груповий тур', 12.00, '2026-01-01', '2026-12-31'),
(11, 'Весняна акція', 5.00, '2026-03-01', '2026-05-31'),
(12, 'Осінній бонус', 7.00, '2026-09-01', '2026-11-30');

-- --------------------------------------------------------

--
-- Структура таблицы `employee`
--

CREATE TABLE `employee` (
  `EmployeeId` tinyint(3) UNSIGNED NOT NULL,
  `BranchId` tinyint(3) UNSIGNED NOT NULL,
  `PositionId` tinyint(3) UNSIGNED NOT NULL,
  `FullName` varchar(100) NOT NULL,
  `HireDate` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `employee`
--

INSERT INTO `employee` (`EmployeeId`, `BranchId`, `PositionId`, `FullName`, `HireDate`) VALUES
(1, 1, 1, 'Шевченко Юрій Петрович', '2023-09-12'),
(2, 1, 2, 'Олійник Людмила Михайлівна', '2023-12-02'),
(3, 1, 3, 'Ковальська Анна Миколаївна', '2023-04-13'),
(4, 1, 3, 'Остапенко Богдан Петрович', '2023-04-25'),
(5, 1, 4, 'Шевчук Тетяна Василівна', '2022-04-21'),
(6, 2, 2, 'Клименко Олена Сергіївна', '2023-11-04'),
(7, 2, 3, 'Кравченко Ірина Богданівна', '2024-10-30'),
(8, 2, 4, 'Павленко Андрій Олегович', '2023-02-18'),
(9, 2, 5, 'Петренко Андрій Іванович', '2020-11-27'),
(10, 3, 2, 'Гриценко Оксана Миколаївна', '2023-08-31'),
(11, 3, 3, 'Поліщук Наталія Олегівна', '2019-07-29'),
(12, 3, 3, 'Тимошенко Іван Петрович', '2021-12-27'),
(13, 4, 3, 'Олійник Катерина Олегівна', '2019-05-29'),
(14, 4, 4, 'Назаренко Тарас Олександрович', '2020-04-18'),
(15, 5, 5, 'Назаренко Вікторія Михайлівна', '2022-12-27');

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `employee_salary`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `employee_salary` (
`BaseSalary` decimal(10,2)
,`Bonus` decimal(36,2)
,`EmployeeId` tinyint(3) unsigned
,`FullName` varchar(100)
,`Period` varchar(7)
,`Total` decimal(37,2)
);

-- --------------------------------------------------------

--
-- Структура таблицы `hotel`
--

CREATE TABLE `hotel` (
  `HotelId` smallint(5) UNSIGNED NOT NULL,
  `CityId` smallint(5) UNSIGNED NOT NULL,
  `HotelTypeId` tinyint(3) UNSIGNED NOT NULL,
  `Address` varchar(200) NOT NULL,
  `Name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `hotel`
--

INSERT INTO `hotel` (`HotelId`, `CityId`, `HotelTypeId`, `Address`, `Name`) VALUES
(1, 1, 1, 'Konyaaltı Cd. 25', 'Blue Sea Resort'),
(2, 1, 1, 'Lara Cd. 112', 'Lara Palace'),
(3, 1, 2, 'Atatürk Blv. 48', 'Kemer Pine Apartments'),
(4, 2, 1, 'Kleopatra Cd. 7', 'Alanya Sunset Hotel'),
(5, 2, 4, 'Mahmutlar Mh. 31', 'Pansiyon Olive'),
(6, 3, 5, 'Gümbet Cd. 14', 'Villa Aegean'),
(7, 4, 1, 'Sheraton Rd. 60', 'Red Coral Beach'),
(8, 4, 1, 'El Mamsha St. 18', 'Sunny Days Resort'),
(9, 5, 1, 'Naama Bay 5', 'Naama Bay Hotel'),
(10, 5, 2, 'Peace Rd. 22', 'Dahab Residence'),
(11, 6, 1, 'Dionysiou Areopagitou 9', 'Acropolis View Hotel'),
(12, 7, 1, 'Leoforos Dimokratias 41', 'Cretan Dream Resort'),
(13, 8, 1, 'Ialysos 15', 'Rhodes Bay Hotel'),
(14, 9, 1, 'Carrer de Mallorca 200', 'Gaudí Central Hotel'),
(15, 9, 3, 'Carrer de Provença 310', 'Sagrada Hostel'),
(16, 10, 2, 'Paseo Marítimo 18', 'Costa del Sol Apartments'),
(17, 11, 1, 'Passeig Marítim 44', 'Mallorca Palm Hotel'),
(18, 12, 1, 'Via Cavour 80', 'Colosseo Boutique Hotel'),
(19, 13, 1, 'Viale Regina Elena 23', 'Adriatica Beach Hotel'),
(20, 14, 2, 'Fondamenta Nuove 12', 'Canal Grande Apartments'),
(21, 15, 1, 'Avenue Habib Bourguiba 70', 'Medina Beach Hotel'),
(22, 16, 4, 'Rue de Marrakech 6', 'Dar Sousse'),
(23, 17, 1, 'Zlatni Pyasatsi 3', 'Golden Sands Palace'),
(24, 18, 2, 'ul. Cherno More 28', 'Sunny Beach Apartments'),
(25, 19, 1, 'Mediteranska 17', 'Adriatic Pearl Hotel'),
(26, 20, 5, 'Dobrota 52', 'Villa Boka'),
(27, 21, 1, 'Obala Hrvatskog narodnog preporoda 8', 'Diocletian Hotel'),
(28, 22, 1, 'Ul. Pred Dvorom 3', 'Old Town Palace'),
(29, 23, 1, 'Nissi Avenue 33', 'Nissi Coast Resort'),
(30, 24, 1, 'Amathus Ave. 90', 'Limassol Marina Hotel'),
(31, 25, 1, 'Al Marsa St. 14', 'Marina Skyline Hotel'),
(32, 26, 5, 'Hulhumale 27', 'Coral Lagoon Villa'),
(33, 27, 1, 'Thaweewong Rd. 120', 'Patong Bay Resort'),
(34, 28, 2, 'Beach Rd. 301', 'Pattaya Seaside Apartments'),
(35, 29, 1, 'Rua de São Tomé 45', 'Alfama Heritage Hotel'),
(36, 30, 1, 'Promenade des Anglais 190', 'Promenade Riviera Hotel'),
(37, 31, 3, 'Dlouhá 33', 'Vltava Hostel'),
(38, 32, 1, 'ul. Grodzka 42', 'Wawel Royal Hotel'),
(39, 33, 1, 'Gorgiladze St. 6', 'Black Sea Tower Hotel'),
(40, 34, 4, 'Rruga Taulantia 19', 'Pansion Adriatiku'),
(41, 35, 1, 'Merchants St. 56', 'Valletta Harbour Hotel');

-- --------------------------------------------------------

--
-- Структура таблицы `hoteltype`
--

CREATE TABLE `hoteltype` (
  `HotelTypeId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `hoteltype`
--

INSERT INTO `hoteltype` (`HotelTypeId`, `Name`) VALUES
(2, 'апартаменти'),
(5, 'вілла'),
(1, 'готель'),
(4, 'пансіонат'),
(6, 'санаторій'),
(3, 'хостел');

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `hotel_rating`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `hotel_rating` (
`Hotel` varchar(100)
,`HotelId` smallint(5) unsigned
,`Rating` bigint(21) unsigned
,`ToursCount` bigint(21)
);

-- --------------------------------------------------------

--
-- Структура таблицы `payment`
--

CREATE TABLE `payment` (
  `PaymentId` int(10) UNSIGNED NOT NULL,
  `ClientOrderId` int(10) UNSIGNED NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `PaymentDateTime` datetime NOT NULL,
  `ReceiptNumber` varchar(30) NOT NULL DEFAULT ''
) ;

--
-- Дамп данных таблицы `payment`
--

INSERT INTO `payment` (`PaymentId`, `ClientOrderId`, `Amount`, `PaymentDateTime`, `ReceiptNumber`) VALUES
(1, 1, 1490.00, '2026-03-24 15:45:25', 'RC-2026-000001'),
(2, 2, 433.20, '2026-03-30 10:22:05', 'RC-2026-000002'),
(3, 3, 1680.00, '2026-03-31 09:03:54', 'RC-2026-000003'),
(4, 4, 1300.00, '2026-04-09 09:00:19', 'RC-2026-000004'),
(5, 2, 1010.80, '2026-05-01 14:00:11', 'RC-2026-000005'),
(6, 5, 3360.00, '2026-05-24 16:05:56', 'RC-2026-000006'),
(7, 6, 2600.00, '2026-05-31 14:58:22', 'RC-2026-000007'),
(8, 7, 4470.00, '2026-06-17 09:05:56', 'RC-2026-000008'),
(9, 8, 576.00, '2026-06-30 09:50:09', 'RC-2026-000009'),
(10, 9, 600.00, '2026-07-03 10:13:38', 'RC-2026-000010'),
(11, 10, 1236.00, '2026-07-03 10:31:43', 'RC-2026-000011'),
(12, 8, 864.00, '2026-07-09 17:30:01', 'RC-2026-000012'),
(13, 10, 2884.00, '2026-07-13 14:32:26', 'RC-2026-000013'),
(14, 11, 1440.00, '2026-07-21 11:52:37', 'RC-2026-000014'),
(15, 9, 900.00, '2026-07-21 14:47:56', 'RC-2026-000015'),
(16, 13, 215.34, '2026-08-15 09:42:25', 'RC-2026-000016'),
(17, 14, 1710.00, '2026-08-20 09:27:25', 'RC-2026-000017'),
(18, 15, 380.16, '2026-08-24 12:31:26', 'RC-2026-000018'),
(19, 16, 666.00, '2026-09-05 12:16:35', 'RC-2026-000019'),
(20, 15, 887.04, '2026-09-06 15:57:52', 'RC-2026-000020'),
(21, 17, 1596.00, '2026-09-13 12:57:57', 'RC-2026-000021'),
(22, 18, 711.00, '2026-09-22 15:51:09', 'RC-2026-000022'),
(23, 13, 502.46, '2026-09-22 17:52:21', 'RC-2026-000023'),
(24, 19, 333.00, '2026-09-23 10:00:33', 'RC-2026-000024'),
(25, 20, 352.00, '2026-09-24 09:47:18', 'RC-2026-000025'),
(26, 17, 3724.00, '2026-09-27 15:24:16', 'RC-2026-000026'),
(27, 19, 777.00, '2026-10-01 15:45:46', 'RC-2026-000027'),
(28, 21, 258.02, '2026-10-04 16:44:01', 'RC-2026-000028'),
(29, 22, 931.20, '2026-10-09 09:24:03', 'RC-2026-000029'),
(30, 25, 246.00, '2026-10-16 14:07:29', 'RC-2026-000030'),
(31, 38, 456.84, '2026-10-26 11:07:03', 'RC-2026-000031'),
(32, 31, 1700.00, '2026-10-27 10:44:54', 'RC-2026-000032'),
(33, 35, 1780.00, '2026-10-27 11:13:34', 'RC-2026-000033'),
(34, 39, 1571.40, '2026-10-27 12:04:41', 'RC-2026-000034'),
(35, 29, 640.00, '2026-10-27 12:33:52', 'RC-2026-000035'),
(36, 27, 289.52, '2026-10-27 12:47:40', 'RC-2026-000036'),
(37, 39, 1571.40, '2026-10-27 14:10:48', 'RC-2026-000037'),
(38, 36, 3560.00, '2026-10-27 14:13:16', 'RC-2026-000038'),
(39, 38, 1065.96, '2026-10-27 14:27:12', 'RC-2026-000039'),
(40, 22, 931.20, '2026-10-27 14:34:33', 'RC-2026-000040'),
(41, 34, 660.00, '2026-10-27 15:03:29', 'RC-2026-000041'),
(42, 28, 448.14, '2026-10-27 15:37:23', 'RC-2026-000042'),
(43, 37, 972.00, '2026-10-27 15:55:20', 'RC-2026-000043'),
(44, 29, 960.00, '2026-10-27 15:58:29', 'RC-2026-000044'),
(45, 41, 500.00, '2026-11-11 10:00:00', 'RC-2026-000045'),
(47, 42, 714.40, '2026-12-11 09:16:00', 'RC-2026-000046');

--
-- Триггеры `payment`
--
DELIMITER $$
CREATE TRIGGER `payment_AD` AFTER DELETE ON `payment` FOR EACH ROW BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_final  DECIMAL(10,2);
    DECLARE v_paid   DECIMAL(10,2) DEFAULT 0;

    SELECT Status, FinalPrice INTO v_status, v_final
      FROM `clientorder` WHERE ClientOrderId = OLD.ClientOrderId;
    SELECT COALESCE(SUM(Amount), 0) INTO v_paid
      FROM `payment` WHERE ClientOrderId = OLD.ClientOrderId;

    IF v_status = 'paid' AND v_paid < v_final THEN
        UPDATE `clientorder` SET Status = 'new', PaidAt = NULL
         WHERE ClientOrderId = OLD.ClientOrderId;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `payment_AI` AFTER INSERT ON `payment` FOR EACH ROW BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_final  DECIMAL(10,2);
    DECLARE v_paid   DECIMAL(10,2) DEFAULT 0;
    DECLARE v_last   DATETIME;

    SELECT Status, FinalPrice INTO v_status, v_final
      FROM `clientorder` WHERE ClientOrderId = NEW.ClientOrderId;
    SELECT COALESCE(SUM(Amount), 0), MAX(PaymentDateTime) INTO v_paid, v_last
      FROM `payment` WHERE ClientOrderId = NEW.ClientOrderId;

    IF v_status = 'new' AND v_paid >= v_final THEN
        UPDATE `clientorder` SET Status = 'paid', PaidAt = v_last
         WHERE ClientOrderId = NEW.ClientOrderId;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `payment_AU` AFTER UPDATE ON `payment` FOR EACH ROW BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_final  DECIMAL(10,2);
    DECLARE v_paid   DECIMAL(10,2) DEFAULT 0;
    DECLARE v_last   DATETIME;

    SELECT Status, FinalPrice INTO v_status, v_final
      FROM `clientorder` WHERE ClientOrderId = NEW.ClientOrderId;
    SELECT COALESCE(SUM(Amount), 0), MAX(PaymentDateTime) INTO v_paid, v_last
      FROM `payment` WHERE ClientOrderId = NEW.ClientOrderId;

    IF v_status = 'new' AND v_paid >= v_final THEN
        UPDATE `clientorder` SET Status = 'paid', PaidAt = v_last
         WHERE ClientOrderId = NEW.ClientOrderId;
    ELSEIF v_status = 'paid' AND v_paid < v_final THEN
        UPDATE `clientorder` SET Status = 'new', PaidAt = NULL
         WHERE ClientOrderId = NEW.ClientOrderId;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `payment_BI` BEFORE INSERT ON `payment` FOR EACH ROW BEGIN
    DECLARE v_status VARCHAR(20);
    DECLARE v_final  DECIMAL(10,2);
    DECLARE v_paid   DECIMAL(10,2) DEFAULT 0;

    SELECT Status, FinalPrice INTO v_status, v_final
      FROM `clientorder` WHERE ClientOrderId = NEW.ClientOrderId FOR UPDATE;
    IF v_status = 'cancelled' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Скасоване замовлення не приймає платежів';
    END IF;

    SELECT COALESCE(SUM(Amount), 0) INTO v_paid
      FROM `payment` WHERE ClientOrderId = NEW.ClientOrderId;
    IF v_paid + NEW.Amount > v_final THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Сума платежів перевищує вартість замовлення';
    END IF;

    IF NEW.ReceiptNumber IS NULL OR NEW.ReceiptNumber = '' THEN
        SET NEW.ReceiptNumber = fn_next_receipt();
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `payment_BU` BEFORE UPDATE ON `payment` FOR EACH ROW BEGIN
    DECLARE v_final  DECIMAL(10,2);
    DECLARE v_others DECIMAL(10,2) DEFAULT 0;

    IF NEW.ClientOrderId <> OLD.ClientOrderId THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Переносити платіж в інше замовлення заборонено';
    END IF;

    SELECT FinalPrice INTO v_final
      FROM `clientorder` WHERE ClientOrderId = OLD.ClientOrderId;
    SELECT COALESCE(SUM(Amount), 0) INTO v_others
      FROM `payment`
     WHERE ClientOrderId = OLD.ClientOrderId AND PaymentId <> OLD.PaymentId;
    IF v_others + NEW.Amount > v_final THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Сума платежів перевищує вартість замовлення';
    END IF;

    CALL sp_log_payment(OLD.PaymentId);
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `payment_log`
--

CREATE TABLE `payment_log` (
  `LogId` int(10) UNSIGNED NOT NULL,
  `PaymentId` int(10) UNSIGNED NOT NULL,
  `ClientOrderId` int(10) UNSIGNED NOT NULL,
  `Amount` decimal(10,2) NOT NULL,
  `PaymentDateTime` datetime NOT NULL,
  `ModifiedTime` datetime NOT NULL,
  `ModifiedBy` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп данных таблицы `payment_log`
--

INSERT INTO `payment_log` (`LogId`, `PaymentId`, `ClientOrderId`, `Amount`, `PaymentDateTime`, `ModifiedTime`, `ModifiedBy`) VALUES
(1, 46, 41, 761.00, '2026-11-11 12:00:00', '2026-11-11 18:52:04', 'root@localhost'),
(2, 46, 41, 700.00, '2026-11-11 12:00:00', '2026-11-11 18:52:04', 'root@localhost');

-- --------------------------------------------------------

--
-- Структура таблицы `position`
--

CREATE TABLE `position` (
  `PositionId` tinyint(3) UNSIGNED NOT NULL,
  `Name` varchar(100) NOT NULL,
  `BaseSalary` decimal(10,2) NOT NULL,
  `BonusPercent` decimal(5,2) NOT NULL
) ;

--
-- Дамп данных таблицы `position`
--

INSERT INTO `position` (`PositionId`, `Name`, `BaseSalary`, `BonusPercent`) VALUES
(1, 'Директор', 40000.00, 1.00),
(2, 'Старший тур-агент', 22000.00, 5.00),
(3, 'Тур-агент', 16000.00, 4.00),
(4, 'Менеджер з продажу', 18000.00, 4.50),
(5, 'Стажист', 9000.00, 2.00);

-- --------------------------------------------------------

--
-- Структура таблицы `tour`
--

CREATE TABLE `tour` (
  `TourId` smallint(5) UNSIGNED NOT NULL,
  `HotelId` smallint(5) UNSIGNED NOT NULL,
  `Name` varchar(150) NOT NULL,
  `DurationDays` smallint(5) UNSIGNED NOT NULL,
  `PricePerPerson` decimal(10,2) NOT NULL,
  `DepartureDate` date NOT NULL,
  `SeatsCount` smallint(5) UNSIGNED NOT NULL
) ;

--
-- Дамп данных таблицы `tour`
--

INSERT INTO `tour` (`TourId`, `HotelId`, `Name`, `DurationDays`, `PricePerPerson`, `DepartureDate`, `SeatsCount`) VALUES
(1, 19, 'Ріміні: відпочинок (без харчування), 10 ночей', 10, 960.00, '2026-06-10', 50),
(2, 6, 'Бодрум: відпочинок у віллі, 10 ночей', 10, 760.00, '2026-06-16', 8),
(3, 5, 'Аланья: відпочинок (все включено), 7 ночей', 7, 650.00, '2026-06-22', 50),
(4, 3, 'Анталія: відпочинок (напівпансіон), 14 ночей', 14, 840.00, '2026-07-10', 20),
(5, 41, 'Валлетта: екскурсійний тур, 6 ночей', 6, 910.00, '2026-07-19', 60),
(6, 5, 'Аланья: відпочинок (без харчування), 14 ночей', 14, 1030.00, '2026-07-25', 30),
(7, 17, 'Пальма-де-Майорка: відпочинок (сніданки), 14 ночей', 14, 1490.00, '2026-07-28', 40),
(8, 2, 'Анталія: відпочинок (сніданки), 7 ночей', 7, 740.00, '2026-07-31', 30),
(9, 27, 'Спліт: екскурсійний тур, 5 ночей', 5, 1360.00, '2026-08-03', 60),
(10, 37, 'Прага: екскурсійний тур, 5 ночей', 5, 150.00, '2026-09-08', 16),
(11, 26, 'Котор: відпочинок у віллі, 14 ночей', 14, 750.00, '2026-09-11', 8),
(12, 13, 'Родос: відпочинок (сніданки), 7 ночей', 7, 1350.00, '2026-09-17', 20),
(13, 1, 'Анталія: відпочинок (сніданки), 7 ночей', 7, 1060.00, '2026-09-20', 50),
(14, 3, 'Анталія: відпочинок (все включено), 7 ночей', 7, 720.00, '2026-10-05', 12),
(15, 22, 'Сус: відпочинок (напівпансіон), 10 ночей', 10, 790.00, '2026-11-05', 20),
(16, 33, 'Пхукет: відпочинок (напівпансіон), 7 ночей', 7, 1420.00, '2026-11-08', 20),
(17, 21, 'Хаммамет: відпочинок (все включено), 10 ночей', 10, 570.00, '2026-11-11', 50),
(18, 36, 'Ніцца: екскурсійний тур, 5 ночей', 5, 1300.00, '2026-11-20', 20),
(19, 10, 'Шарм-ель-Шейх: відпочинок (без харчування), 10 ночей', 10, 700.00, '2026-11-26', 12),
(20, 19, 'Ріміні: відпочинок (без харчування), 10 ночей', 10, 1420.00, '2026-12-02', 50),
(21, 18, 'Рим: екскурсійний тур, 5 ночей', 5, 1270.00, '2026-12-08', 50),
(22, 9, 'Шарм-ель-Шейх: відпочинок (напівпансіон), 14 ночей', 14, 500.00, '2026-12-17', 20),
(23, 38, 'Краків: екскурсійний тур, 7 ночей', 7, 370.00, '2026-12-20', 40),
(24, 7, 'Хургада: відпочинок (все включено), 10 ночей', 10, 870.00, '2026-12-23', 50),
(25, 35, 'Лісабон: екскурсійний тур, 4 ночей', 4, 840.00, '2026-12-26', 50),
(26, 39, 'Батумі: відпочинок (все включено), 10 ночей', 10, 790.00, '2027-01-01', 40),
(27, 24, 'Сонячний берег: відпочинок (все включено), 7 ночей', 7, 620.00, '2027-01-07', 16),
(28, 6, 'Бодрум: відпочинок у віллі, 10 ночей', 10, 960.00, '2027-01-10', 10),
(29, 8, 'Хургада: відпочинок (напівпансіон), 7 ночей', 7, 880.00, '2027-01-16', 20),
(30, 20, 'Венеція: екскурсійний тур, 6 ночей', 6, 1330.00, '2027-02-06', 16),
(31, 29, 'Айя-Напа: відпочинок (сніданки), 10 ночей', 10, 1220.00, '2027-02-09', 40),
(32, 12, 'Іракліон: відпочинок (напівпансіон), 7 ночей', 7, 1410.00, '2027-02-21', 30),
(33, 4, 'Аланья: відпочинок (напівпансіон), 7 ночей', 7, 590.00, '2027-02-24', 20),
(34, 11, 'Афіни: екскурсійний тур, 7 ночей', 7, 1330.00, '2027-03-08', 50),
(35, 40, 'Дуррес: відпочинок (все включено), 7 ночей', 7, 410.00, '2027-03-11', 50),
(36, 31, 'Дубай: відпочинок (все включено), 14 ночей', 14, 1730.00, '2027-03-14', 30),
(37, 32, 'Мале: відпочинок у віллі, 10 ночей', 10, 2730.00, '2027-03-17', 8),
(38, 15, 'Барселона: екскурсійний тур, 6 ночей', 6, 770.00, '2027-03-26', 20),
(39, 28, 'Дубровник: екскурсійний тур, 5 ночей', 5, 1130.00, '2027-03-29', 20),
(40, 11, 'Афіни: екскурсійний тур, 4 ночей', 4, 800.00, '2027-04-13', 20),
(41, 4, 'Аланья: відпочинок (все включено), 10 ночей', 10, 850.00, '2027-05-01', 60),
(42, 30, 'Лімасол: відпочинок (напівпансіон), 10 ночей', 10, 1040.00, '2027-05-04', 40),
(43, 33, 'Пхукет: відпочинок (все включено), 7 ночей', 7, 1650.00, '2027-05-13', 30),
(44, 13, 'Родос: відпочинок (без харчування), 7 ночей', 7, 1120.00, '2027-05-22', 20),
(45, 16, 'Малага: відпочинок (напівпансіон), 14 ночей', 14, 1350.00, '2027-06-03', 12),
(46, 31, 'Дубай: відпочинок (напівпансіон), 10 ночей', 10, 1780.00, '2027-06-06', 50),
(47, 25, 'Будва: відпочинок (все включено), 7 ночей', 7, 930.00, '2027-06-09', 40),
(48, 34, 'Паттайя: відпочинок (все включено), 7 ночей', 7, 2070.00, '2027-06-24', 16),
(49, 14, 'Барселона: екскурсійний тур, 4 ночей', 4, 1620.00, '2027-06-27', 40),
(50, 23, 'Золоті Піски: відпочинок (без харчування), 14 ночей', 14, 640.00, '2027-07-09', 40);

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `tour_seats`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `tour_seats` (
`DepartureDate` date
,`FreeSeats` decimal(26,0)
,`SeatsCount` smallint(5) unsigned
,`Tour` varchar(150)
,`TourId` smallint(5) unsigned
);

-- --------------------------------------------------------

--
-- Дублирующая структура для представления `tour_view`
-- (См. Ниже фактическое представление)
--
CREATE TABLE `tour_view` (
`City` varchar(100)
,`Country` varchar(100)
,`DepartureDate` date
,`DurationDays` smallint(5) unsigned
,`Hotel` varchar(100)
,`HotelType` varchar(50)
,`PricePerPerson` decimal(10,2)
,`SeatsCount` smallint(5) unsigned
,`Tour` varchar(150)
);

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `branch`
--
ALTER TABLE `branch`
  ADD PRIMARY KEY (`BranchId`);

--
-- Индексы таблицы `city`
--
ALTER TABLE `city`
  ADD PRIMARY KEY (`CityId`),
  ADD UNIQUE KEY `uq_city_country_name` (`CountryId`,`Name`) USING BTREE;

--
-- Индексы таблицы `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`ClientId`),
  ADD UNIQUE KEY `Passport` (`Passport`),
  ADD KEY `idx_client_fullname` (`FullName`);

--
-- Индексы таблицы `clientorder`
--
ALTER TABLE `clientorder`
  ADD PRIMARY KEY (`ClientOrderId`),
  ADD KEY `fk_order_client` (`ClientId`),
  ADD KEY `fk_order_discount` (`DiscountId`),
  ADD KEY `fk_order_tour` (`TourId`),
  ADD KEY `idx_order_hotel_status` (`HotelId`,`Status`),
  ADD KEY `idx_order_employee_paid` (`EmployeeId`,`Status`,`PaidAt`);

--
-- Индексы таблицы `clientorder_log`
--
ALTER TABLE `clientorder_log`
  ADD PRIMARY KEY (`LogId`),
  ADD KEY `fk_log_order_idx` (`ClientOrderId`);

--
-- Индексы таблицы `clientorder_pt`
--
ALTER TABLE `clientorder_pt`
  ADD PRIMARY KEY (`ClientOrderId`);

--
-- Индексы таблицы `country`
--
ALTER TABLE `country`
  ADD PRIMARY KEY (`CountryId`),
  ADD UNIQUE KEY `Name` (`Name`);

--
-- Индексы таблицы `discount`
--
ALTER TABLE `discount`
  ADD PRIMARY KEY (`DiscountId`),
  ADD KEY `idx_discount_period` (`StartDate`,`EndDate`) USING BTREE;

--
-- Индексы таблицы `employee`
--
ALTER TABLE `employee`
  ADD PRIMARY KEY (`EmployeeId`),
  ADD KEY `fk_employee_branch` (`BranchId`),
  ADD KEY `fk_employee_position` (`PositionId`);

--
-- Индексы таблицы `hotel`
--
ALTER TABLE `hotel`
  ADD PRIMARY KEY (`HotelId`),
  ADD KEY `fk_hotel_city` (`CityId`),
  ADD KEY `fk_hotel_type` (`HotelTypeId`);

--
-- Индексы таблицы `hoteltype`
--
ALTER TABLE `hoteltype`
  ADD PRIMARY KEY (`HotelTypeId`),
  ADD UNIQUE KEY `Name` (`Name`);

--
-- Индексы таблицы `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`PaymentId`),
  ADD UNIQUE KEY `ReceiptNumber` (`ReceiptNumber`),
  ADD KEY `fk_payment_order` (`ClientOrderId`),
  ADD KEY `idx_payment_datetime` (`PaymentDateTime`);

--
-- Индексы таблицы `payment_log`
--
ALTER TABLE `payment_log`
  ADD PRIMARY KEY (`LogId`),
  ADD KEY `idx_paylog_payment` (`PaymentId`);

--
-- Индексы таблицы `position`
--
ALTER TABLE `position`
  ADD PRIMARY KEY (`PositionId`),
  ADD UNIQUE KEY `Name` (`Name`);

--
-- Индексы таблицы `tour`
--
ALTER TABLE `tour`
  ADD PRIMARY KEY (`TourId`),
  ADD KEY `idx_tour_departure` (`DepartureDate`),
  ADD KEY `idx_tour_hotel_departure` (`HotelId`,`DepartureDate`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `branch`
--
ALTER TABLE `branch`
  MODIFY `BranchId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `city`
--
ALTER TABLE `city`
  MODIFY `CityId` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT для таблицы `client`
--
ALTER TABLE `client`
  MODIFY `ClientId` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `clientorder`
--
ALTER TABLE `clientorder`
  MODIFY `ClientOrderId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `clientorder_log`
--
ALTER TABLE `clientorder_log`
  MODIFY `LogId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `clientorder_pt`
--
ALTER TABLE `clientorder_pt`
  MODIFY `ClientOrderId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT для таблицы `country`
--
ALTER TABLE `country`
  MODIFY `CountryId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT для таблицы `discount`
--
ALTER TABLE `discount`
  MODIFY `DiscountId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `employee`
--
ALTER TABLE `employee`
  MODIFY `EmployeeId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT для таблицы `hotel`
--
ALTER TABLE `hotel`
  MODIFY `HotelId` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT для таблицы `hoteltype`
--
ALTER TABLE `hoteltype`
  MODIFY `HotelTypeId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `payment`
--
ALTER TABLE `payment`
  MODIFY `PaymentId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `payment_log`
--
ALTER TABLE `payment_log`
  MODIFY `LogId` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблицы `position`
--
ALTER TABLE `position`
  MODIFY `PositionId` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `tour`
--
ALTER TABLE `tour`
  MODIFY `TourId` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT;

-- --------------------------------------------------------

--
-- Структура для представления `employee_salary`
--
DROP TABLE IF EXISTS `employee_salary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `employee_salary`  AS SELECT `e`.`EmployeeId` AS `EmployeeId`, `e`.`FullName` AS `FullName`, date_format(`co`.`PaidAt`,'%Y-%m') AS `Period`, `p`.`BaseSalary` AS `BaseSalary`, round(coalesce(sum(((`co`.`FinalPrice` * `co`.`BonusPercent`) / 100)),0),2) AS `Bonus`, round((`p`.`BaseSalary` + coalesce(sum(((`co`.`FinalPrice` * `co`.`BonusPercent`) / 100)),0)),2) AS `Total` FROM ((`employee` `e` join `position` `p` on((`p`.`PositionId` = `e`.`PositionId`))) left join `clientorder` `co` on(((`co`.`EmployeeId` = `e`.`EmployeeId`) and (`co`.`Status` in ('paid','completed'))))) GROUP BY `e`.`EmployeeId`, `e`.`FullName`, `p`.`BaseSalary`, date_format(`co`.`PaidAt`,'%Y-%m') ;

-- --------------------------------------------------------

--
-- Структура для представления `hotel_rating`
--
DROP TABLE IF EXISTS `hotel_rating`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `hotel_rating`  AS SELECT `h`.`HotelId` AS `HotelId`, `h`.`Name` AS `Hotel`, count(`co`.`ClientOrderId`) AS `ToursCount`, rank() OVER (ORDER BY count(`co`.`ClientOrderId`) desc ) AS `Rating` FROM (`hotel` `h` left join `clientorder` `co` on(((`h`.`HotelId` = `co`.`HotelId`) and (`co`.`Status` <> 'cancelled')))) GROUP BY `h`.`HotelId`, `h`.`Name` ;

-- --------------------------------------------------------

--
-- Структура для представления `tour_seats`
--
DROP TABLE IF EXISTS `tour_seats`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `tour_seats`  AS SELECT `t`.`TourId` AS `TourId`, `t`.`Name` AS `Tour`, `t`.`DepartureDate` AS `DepartureDate`, `t`.`SeatsCount` AS `SeatsCount`, (`t`.`SeatsCount` - coalesce(sum((case when (`co`.`Status` <> 'cancelled') then `co`.`PeopleCount` else 0 end)),0)) AS `FreeSeats` FROM (`tour` `t` left join `clientorder` `co` on((`t`.`TourId` = `co`.`TourId`))) GROUP BY `t`.`TourId`, `t`.`Name`, `t`.`DepartureDate`, `t`.`SeatsCount` ;

-- --------------------------------------------------------

--
-- Структура для представления `tour_view`
--
DROP TABLE IF EXISTS `tour_view`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `tour_view`  AS SELECT `c`.`Name` AS `Country`, `ci`.`Name` AS `City`, `h`.`Name` AS `Hotel`, `ht`.`Name` AS `HotelType`, `t`.`Name` AS `Tour`, `t`.`DurationDays` AS `DurationDays`, `t`.`PricePerPerson` AS `PricePerPerson`, `t`.`DepartureDate` AS `DepartureDate`, `t`.`SeatsCount` AS `SeatsCount` FROM ((((`tour` `t` join `hotel` `h` on((`t`.`HotelId` = `h`.`HotelId`))) join `hoteltype` `ht` on((`h`.`HotelTypeId` = `ht`.`HotelTypeId`))) join `city` `ci` on((`h`.`CityId` = `ci`.`CityId`))) join `country` `c` on((`ci`.`CountryId` = `c`.`CountryId`))) ;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `city`
--
ALTER TABLE `city`
  ADD CONSTRAINT `fk_city_country` FOREIGN KEY (`CountryId`) REFERENCES `country` (`CountryId`);

--
-- Ограничения внешнего ключа таблицы `clientorder`
--
ALTER TABLE `clientorder`
  ADD CONSTRAINT `fk_order_client` FOREIGN KEY (`ClientId`) REFERENCES `client` (`ClientId`),
  ADD CONSTRAINT `fk_order_discount` FOREIGN KEY (`DiscountId`) REFERENCES `discount` (`DiscountId`),
  ADD CONSTRAINT `fk_order_employee` FOREIGN KEY (`EmployeeId`) REFERENCES `employee` (`EmployeeId`),
  ADD CONSTRAINT `fk_order_hotel` FOREIGN KEY (`HotelId`) REFERENCES `hotel` (`HotelId`),
  ADD CONSTRAINT `fk_order_tour` FOREIGN KEY (`TourId`) REFERENCES `tour` (`TourId`);

--
-- Ограничения внешнего ключа таблицы `clientorder_log`
--
ALTER TABLE `clientorder_log`
  ADD CONSTRAINT `fk_log_order` FOREIGN KEY (`ClientOrderId`) REFERENCES `clientorder` (`ClientOrderId`);

--
-- Ограничения внешнего ключа таблицы `employee`
--
ALTER TABLE `employee`
  ADD CONSTRAINT `fk_employee_branch` FOREIGN KEY (`BranchId`) REFERENCES `branch` (`BranchId`),
  ADD CONSTRAINT `fk_employee_position` FOREIGN KEY (`PositionId`) REFERENCES `position` (`PositionId`);

--
-- Ограничения внешнего ключа таблицы `hotel`
--
ALTER TABLE `hotel`
  ADD CONSTRAINT `fk_hotel_city` FOREIGN KEY (`CityId`) REFERENCES `city` (`CityId`),
  ADD CONSTRAINT `fk_hotel_type` FOREIGN KEY (`HotelTypeId`) REFERENCES `hoteltype` (`HotelTypeId`);

--
-- Ограничения внешнего ключа таблицы `payment`
--
ALTER TABLE `payment`
  ADD CONSTRAINT `fk_payment_order` FOREIGN KEY (`ClientOrderId`) REFERENCES `clientorder` (`ClientOrderId`);

--
-- Ограничения внешнего ключа таблицы `tour`
--
ALTER TABLE `tour`
  ADD CONSTRAINT `fk_tour_hotel` FOREIGN KEY (`HotelId`) REFERENCES `hotel` (`HotelId`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

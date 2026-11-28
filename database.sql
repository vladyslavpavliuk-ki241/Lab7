CREATE DATABASE IF NOT EXISTS cpp_reference CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cpp_reference;

CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE parameters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    units VARCHAR(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE operators (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    cppVersion INT NOT NULL,
    categoryId INT NOT NULL,
    photo VARCHAR(255) NULL,
    FOREIGN KEY (categoryId) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE operatorParameters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    parameterId INT NOT NULL,
    operatorId INT NOT NULL,
    value VARCHAR(255) NOT NULL,
    FOREIGN KEY (parameterId) REFERENCES parameters(id) ON DELETE CASCADE,
    FOREIGN KEY (operatorId) REFERENCES operators(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Тестові дані
INSERT INTO categories (id, name) VALUES
(1, 'Цикли'),
(2, 'Умовні конструкції'),
(3, 'Арифметичні та логічні оператори');

INSERT INTO parameters (id, name, units) VALUES
(1, 'Кількість операндів', 'шт.'),
(2, 'Пріоритет виконання', 'рівень');

INSERT INTO operators (id, name, description, cppVersion, categoryId, photo) VALUES
(1, 'for', 'Цикл з лічильником для багаторазового виконання блоку коду', 11, 1, ''),
(2, 'if', 'Умовний оператор розгалуження потоку виконання', 11, 2, ''),
(3, 'co_await', 'Оператор призупинення виконання корутини до завершення операції', 20, 3, '');

INSERT INTO operatorParameters (parameterId, operatorId, value) VALUES
(1, 1, '3'),
(2, 1, '1'),
(1, 2, '1'),
(2, 2, '1'),
(1, 3, '1'),
(2, 3, '3');
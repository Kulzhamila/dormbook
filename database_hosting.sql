-- DormBook — хостингке арналған дерекқор скрипті (15-апта)
-- InfinityFree сияқты тегін хостингте дерекқорды SQL арқылы құруға болмайды:
-- дерекқор Control Panel → MySQL Databases бөлімінде құрылады, ал бұл файл
-- phpMyAdmin → Import арқылы сол дерекқордың ішіне жүктеледі.
-- Компьютердегі XAMPP үшін database.sql файлын қолданыңыз.

SET NAMES utf8mb4;

-- Қайта импорттауға болатындай ескі кестелерді өшіру
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS reviews, bookings, rooms, users, dormitories, benefits;
SET FOREIGN_KEY_CHECKS = 1;

-- 0. Жеңілдік санаттары (14-апта)
CREATE TABLE IF NOT EXISTS benefits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    discount INT NOT NULL DEFAULT 0          -- жеңілдік пайызы: 0–100
);

-- 1. Пайдаланушылар (студенттер мен әкімшілер)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    student_id VARCHAR(20) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
    gender ENUM('female', 'male') NOT NULL DEFAULT 'female',                       -- 14-апта
    benefit_id INT NOT NULL DEFAULT 1,                                             -- 14-апта
    benefit_status ENUM('none', 'pending', 'approved', 'rejected') NOT NULL DEFAULT 'none',
    benefit_document VARCHAR(255) NULL,                                            -- жүктелген құжаттың файл аты
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (benefit_id) REFERENCES benefits(id)
);

-- 2. Жатақханалар
CREATE TABLE IF NOT EXISTS dormitories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    address VARCHAR(255) NOT NULL,
    floors INT NOT NULL,
    gender ENUM('female', 'male') NOT NULL DEFAULT 'female'   -- 14-апта: қыздар / ұлдар жатақханасы
);

-- 3. Бөлмелер
CREATE TABLE IF NOT EXISTS rooms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dormitory_id INT NOT NULL,
    room_number VARCHAR(10) NOT NULL,
    floor INT NOT NULL,
    capacity INT NOT NULL,
    free_places INT NOT NULL,
    price_per_month DECIMAL(10, 2) NOT NULL,
    description TEXT,
    UNIQUE (dormitory_id, room_number),
    FOREIGN KEY (dormitory_id) REFERENCES dormitories(id) ON DELETE CASCADE
);

-- 4. Брондаулар
CREATE TABLE IF NOT EXISTS bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    room_id INT NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    discount INT NOT NULL DEFAULT 0,                    -- 14-апта: брондаған кездегі жеңілдік, %
    monthly_price DECIMAL(10, 2) NULL,                  -- 14-апта: жеңілдікпен айлық баға
    status ENUM('pending', 'approved', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id) REFERENCES rooms(id) ON DELETE CASCADE
);

-- 5. Пікірлер (14-апта): әр студент әр жатақханаға бір пікір қалдырады
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    dormitory_id INT NOT NULL,
    rating INT NOT NULL,                     -- 1–5 жұлдыз
    comment TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (user_id, dormitory_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (dormitory_id) REFERENCES dormitories(id) ON DELETE CASCADE
);

-- Тестілік деректер
INSERT INTO benefits (id, name, discount) VALUES
(1, 'Жеңілдік жоқ', 0),
(2, 'Мүгедектігі бар студент', 50),
(3, 'Толық жетім', 100),
(4, 'Жартылай жетім', 50),
(5, 'Көп балалы отбасынан', 30);

INSERT INTO dormitories (name, address, floors, gender) VALUES
('№1 жатақхана', 'Алматы қ., Гоголь к-сі, 114', 5, 'female'),
('№2 жатақхана', 'Алматы қ., Абай д-лы, 50', 6, 'male'),
('№3 жатақхана', 'Алматы қ., Сейфуллин д-лы, 200', 5, 'female');

INSERT INTO rooms (dormitory_id, room_number, floor, capacity, free_places, price_per_month, description) VALUES
(1, '101', 1, 2, 1, 25000, 'Екі орындық бөлме, жеке жуынатын бөлмесі бар'),
(1, '205', 2, 3, 2, 20000, 'Үш орындық бөлме, терезесі оңтүстікке қарайды'),
(2, '312', 3, 4, 0, 18000, 'Төрт орындық бөлме'),
(2, '118', 1, 2, 2, 27000, 'Екі орындық, жөндеуден кейін'),
(3, '407', 4, 3, 1, 21000, 'Үш орындық бөлме, оқу үстелдері бар'),
(3, '220', 2, 4, 3, 17000, 'Төрт орындық бөлме');

-- Тестілік пайдаланушы (email: test@dormbook.kz, құпиясөз: 12345678)
INSERT INTO users (full_name, email, student_id, phone, password_hash, role) VALUES
('Тест Студент', 'test@dormbook.kz', '22010001', '+77001112233',
 '$2y$10$oqimcsOWo9oTPzgv308XMei2EfWZssDALZ0UEyOR534f6aAmP9VL6', 'student');

-- Әкімші аккаунты (email: admin@dormbook.kz, құпиясөз: admin12345)
INSERT INTO users (full_name, email, student_id, phone, password_hash, role) VALUES
('Әкімші', 'admin@dormbook.kz', '00000001', '+77000000000',
 '$2y$10$QuzRj5WxrhJJPRHMpxBlZ.1esZWuTAoepyQlJTj/G7cDMlMmlaJdO', 'admin');

-- 13-апта: пагинацияны көрсету үшін қосымша бөлмелер
INSERT INTO rooms (dormitory_id, room_number, floor, capacity, free_places, price_per_month, description) VALUES
(1, '102', 1, 2, 2, 25000, 'Екі орындық бөлме, терезесі аулаға қарайды'),
(1, '210', 2, 4, 3, 18500, 'Төрт орындық бөлме, ортақ ас үйге жақын'),
(1, '318', 3, 3, 1, 21500, 'Үш орындық бөлме, жөндеуден кейін'),
(1, '404', 4, 2, 0, 26000, 'Екі орындық, балконы бар'),
(2, '120', 1, 3, 3, 19500, 'Үш орындық бөлме'),
(2, '215', 2, 2, 1, 28000, 'Екі орындық, жеке жуынатын бөлмесі бар'),
(2, '407', 4, 4, 4, 16500, 'Төрт орындық бөлме, кең'),
(2, '512', 5, 3, 2, 20500, 'Үш орындық, жоғарғы қабат'),
(3, '105', 1, 2, 1, 24000, 'Екі орындық бөлме'),
(3, '310', 3, 4, 2, 16000, 'Төрт орындық, оқу бөлмесіне жақын'),
(3, '315', 3, 3, 0, 20000, 'Үш орындық бөлме'),
(3, '502', 5, 2, 2, 26500, 'Екі орындық, жаңа жиһаз');

-- 13-апта: қосымша студенттер (құпиясөздері: 12345678)
INSERT INTO users (full_name, email, student_id, phone, password_hash, role) VALUES
('Айгерім Сәрсенова', 'aigerim@mail.kz', '22010111', '+77011234567', '$2y$10$fhotUbtq/K.9lKQ4eruw/evA2G6uaxMRIlnZor9jl3zvI9dT58SZK', 'student'),
('Дана Нұрланқызы', 'dana@mail.kz', '22010222', '+77021234567', '$2y$10$fhotUbtq/K.9lKQ4eruw/evA2G6uaxMRIlnZor9jl3zvI9dT58SZK', 'student'),
('Мадина Ерланқызы', 'madina@mail.kz', '22010333', '+77031234567', '$2y$10$fhotUbtq/K.9lKQ4eruw/evA2G6uaxMRIlnZor9jl3zvI9dT58SZK', 'student');

-- 14-апта: ұлдар жатақханасын көрсету үшін ер студенттер (құпиясөздері: 12345678)
INSERT INTO users (full_name, email, student_id, phone, password_hash, role, gender) VALUES
('Дәулет Нұрланов', 'daulet@mail.kz', '22010444', '+77041234567', '$2y$10$fhotUbtq/K.9lKQ4eruw/evA2G6uaxMRIlnZor9jl3zvI9dT58SZK', 'student', 'male'),
('Ерлан Сапаров', 'erlan@mail.kz', '22010555', '+77051234567', '$2y$10$fhotUbtq/K.9lKQ4eruw/evA2G6uaxMRIlnZor9jl3zvI9dT58SZK', 'student', 'male');

-- 14-апта: жеңілдіктер (Дана — мүгедектік 50%, расталған; Дәулет — көп балалы 30%, расталған)
UPDATE users SET benefit_id = 2, benefit_status = 'approved' WHERE email = 'dana@mail.kz';
UPDATE users SET benefit_id = 5, benefit_status = 'approved' WHERE email = 'daulet@mail.kz';

-- 13-апта: күн бойынша сүзгіні көрсету үшін тестілік өтінімдер
INSERT INTO bookings (user_id, room_id, start_date, end_date, status, created_at) VALUES
(1, 2, '2026-09-01', '2027-01-31', 'approved', '2026-08-20 10:15:00'),
(3, 1, '2026-09-01', '2027-05-31', 'approved', '2026-08-21 09:00:00'),
(4, 9, '2026-10-01', '2027-05-31', 'rejected', '2026-09-15 14:30:00'),
(5, 7, '2026-11-01', '2027-05-31', 'approved', '2026-10-05 11:45:00'),
(6, 12, '2026-12-01', '2027-06-30', 'pending', '2026-11-02 16:20:00'),
(4, 15, '2026-12-15', '2027-06-30', 'pending', '2026-11-05 12:00:00'),
(5, 18, '2027-01-10', '2027-06-30', 'pending', '2026-11-08 18:40:00'),
(7, 14, '2027-02-01', '2027-06-30', 'cancelled', '2026-11-09 08:10:00'),
(4, 5, '2027-02-01', '2027-06-30', 'pending', '2026-11-10 13:25:00'),
(3, 16, '2027-02-15', '2027-07-31', 'pending', '2026-11-11 10:05:00'),
(6, 11, '2027-02-01', '2027-06-30', 'approved', '2026-10-28 15:50:00'),
(1, 8, '2027-03-01', '2027-06-30', 'pending', '2026-11-11 19:30:00');

-- 14-апта: брондаулардағы бағаны толтыру (ескі өтінімдерге жеңілдік жоқ)
UPDATE bookings SET monthly_price = (SELECT price_per_month FROM rooms WHERE rooms.id = bookings.room_id);

-- 14-апта: тестілік пікірлер
INSERT INTO reviews (user_id, dormitory_id, rating, comment, created_at) VALUES
(3, 1, 5, 'Бөлмелер таза, Wi-Fi жақсы жұмыс істейді. Вахтер апай өте мейірімді.', '2026-11-20 18:30:00'),
(5, 1, 4, 'Жалпы ұнайды, тек кешке ас үйде кезек болады.', '2026-11-25 20:10:00'),
(6, 2, 4, 'Университетке жақын, оқу залы бар. Душта кейде ыстық су болмайды.', '2026-11-28 09:45:00'),
(4, 3, 3, 'Бөлме жылы, бірақ жиһаз ескі. Жөндеу керек.', '2026-12-01 14:00:00');

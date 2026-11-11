CREATE DATABASE IF NOT EXISTS practicum4 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE practicum4;

CREATE TABLE IF NOT EXISTS articles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    author VARCHAR(100) NOT NULL,
    published_at DATE NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO articles (title, content, author, published_at) VALUES
('Фізика: Закони Ньютона', 'Базові поняття механіки та класичної сили.', 'Юра', '2026-11-01'),
('Алгебра: Квадратні рівняння', 'Формула дискримінанта та пошуку коренів.', 'Макс', '2026-11-05'),
('Історія: Київська Русь', 'Виникнення держави та перші князі.', 'Дмитро', '2026-11-10');
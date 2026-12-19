CREATE TABLE IF NOT EXISTS articles (
    id           INTEGER GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    title        VARCHAR(255) NOT NULL,
    content      TEXT         NOT NULL,
    author       VARCHAR(100) NOT NULL,
    published_at DATE         NOT NULL
);

CREATE INDEX IF NOT EXISTS idx_articles_author ON articles (author);
CREATE INDEX IF NOT EXISTS idx_articles_published ON articles (published_at);

INSERT INTO articles (title, content, author, published_at) VALUES
('Фізика: Закони Ньютона', 'Базові поняття механіки та класичної сили.', 'Юра', '2026-11-01'),
('Алгебра: Квадратні рівняння', 'Формула дискримінанта та пошуку коренів.', 'Макс', '2026-11-05'),
('Історія: Київська Русь', 'Виникнення держави та перші князі.', 'Дмитро', '2026-11-10'),
('Фізика: Закон Ома', 'Зв’язок напруги, струму та опору.', 'Юра', '2026-11-12');

CREATE TABLE IF NOT EXISTS articles (
    id SERIAL PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    author VARCHAR(100) NOT NULL,
    published_at DATE NOT NULL DEFAULT CURRENT_DATE
);

TRUNCATE TABLE articles RESTART IDENTITY;

INSERT INTO articles (title, content, author, published_at)
SELECT
    'Тестова стаття №' || g,
    'Зміст статті для експериментів із навантаженням та оптимізацією SQL-запитів №' || g,
    'Автор_' || (g % 10 + 1),
    CURRENT_DATE - (g % 30)
FROM generate_series(1, 500) AS g;
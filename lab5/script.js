document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('searchInput');
    const articlesContainer = document.getElementById('articlesContainer');
    const addArticleForm = document.getElementById('addArticleForm');
    const statusMessage = document.getElementById('statusMessage');

    document.getElementById('published_at').value = new Date().toISOString().split('T')[0];

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    async function loadArticles(query = '') {
        try {
            const response = await fetch(`api_list.php?q=${encodeURIComponent(query)}`);
            
            if (!response.ok) {
                throw new Error(`Помилка сервера: ${response.status}`);
            }

            const articles = await response.json();
            renderArticles(articles);
        } catch (error) {
            console.error('Помилка завантаження:', error);
            articlesContainer.innerHTML = `<tr><td colspan="4" class="text-error">Не вдалося завантажити дані: ${escapeHtml(error.message)}</td></tr>`;
        }
    }

    function renderArticles(articles) {
        if (!articles || articles.length === 0) {
            articlesContainer.innerHTML = '<tr><td colspan="4" class="text-muted">Статей не знайдено</td></tr>';
            return;
        }

        articlesContainer.innerHTML = articles.map(article => `
            <tr>
                <td>${escapeHtml(String(article.id))}</td>
                <td><strong>${escapeHtml(article.title)}</strong></td>
                <td>${escapeHtml(article.author)}</td>
                <td>${escapeHtml(article.published_at)}</td>
            </tr>
        `).join('');
    }

    // Живий пошук без перезавантаження сторінки
    searchInput.addEventListener('input', (e) => {
        loadArticles(e.target.value.trim());
    });

    // Відправка форми через AJAX POST
    addArticleForm.addEventListener('submit', async (e) => {
        e.preventDefault();

        const newArticle = {
            title: document.getElementById('title').value.trim(),
            author: document.getElementById('author').value.trim(),
            published_at: document.getElementById('published_at').value,
            content: document.getElementById('content').value.trim()
        };

        try {
            statusMessage.className = 'status-message';
            statusMessage.textContent = 'Збереження...';

            const response = await fetch('api_add.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify(newArticle)
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.error || 'Помилка при збереженні');
            }

            statusMessage.className = 'status-message status-success';
            statusMessage.textContent = 'Статтю успішно додано!';
            
            addArticleForm.reset();
            document.getElementById('published_at').value = new Date().toISOString().split('T')[0];

            // Оновлення списку в DOM без перезавантаження сторінки
            loadArticles(searchInput.value.trim());

        } catch (error) {
            console.error('Помилка додавання:', error);
            statusMessage.className = 'status-message status-error';
            statusMessage.textContent = error.message;
        }
    });

    loadArticles();
});
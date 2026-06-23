    const storedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-bs-theme', storedTheme);

    function toggleTheme() {
    const html = document.documentElement;
    const currentTheme = html.getAttribute('data-bs-theme');
    const nextTheme = currentTheme === 'dark' ? 'light' : 'dark';

    html.setAttribute('data-bs-theme', nextTheme);
    localStorage.setItem('theme', nextTheme);

    const icon = document.querySelector('#theme-toggle-icon');
        if (icon) {
            icon.className = nextTheme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        }
}

    document.addEventListener('DOMContentLoaded', () => {
    const currentTheme = document.documentElement.getAttribute('data-bs-theme');
    const icon = document.querySelector('#theme-toggle-icon');
        if (icon) {
            icon.className = currentTheme === 'dark' ? 'bi bi-sun' : 'bi bi-moon-stars';
        }
});

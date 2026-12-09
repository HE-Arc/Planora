// Apply the saved theme before styles and page content load.
try {
    document.documentElement.dataset.theme = localStorage.getItem('planora-theme')
        || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
} catch (_) {}

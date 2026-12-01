(() => {
  const root = document.documentElement;
  const key = 'itam-theme';
  const saved = localStorage.getItem(key);
  const systemDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  const apply = theme => {
    root.dataset.theme = theme;
    localStorage.setItem(key, theme);
    document.querySelectorAll('[data-theme-label]').forEach(el => el.textContent = theme === 'dark' ? 'Light mode' : 'Dark mode');
    document.querySelectorAll('[data-theme-icon]').forEach(el => el.textContent = theme === 'dark' ? '☼' : '☾');
  };
  apply(saved || (systemDark ? 'dark' : 'light'));
  document.querySelectorAll('[data-theme-toggle]').forEach(btn => btn.addEventListener('click', () => apply(root.dataset.theme === 'dark' ? 'light' : 'dark')));
})();

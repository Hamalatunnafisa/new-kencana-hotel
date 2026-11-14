(function () {
  const root = document.documentElement;
  const btns = document.querySelectorAll('[data-theme-toggle]');

  function setTheme(t) {
    root.dataset.theme = t;
    try { localStorage.setItem('theme', t); } catch (e) {}
    btns.forEach(b => b.textContent = t === 'dark' ? '☀' : '☾');
  }
  setTheme(root.dataset.theme || 'dark');
  btns.forEach(b => b.addEventListener('click', () => setTheme(root.dataset.theme === 'dark' ? 'light' : 'dark')));

  document.querySelectorAll('[data-toggle-pass]').forEach(b => {
    b.addEventListener('click', () => {
      const i = document.getElementById(b.dataset.togglePass);
      i.type = i.type === 'password' ? 'text' : 'password';
    });
  });
})();
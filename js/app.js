const root = document.documentElement;
const storedTheme = localStorage.getItem('taskpro-theme');

if (storedTheme === 'dark') {
  root.classList.add('dark');
}

function syncThemeIcons() {
  const isDark = root.classList.contains('dark');
  document.querySelectorAll('.theme-toggle i').forEach((icon) => {
    icon.className = isDark ? 'fa fa-sun' : 'fa fa-moon';
  });
}

document.querySelectorAll('.theme-toggle').forEach((button) => {
  button.addEventListener('click', () => {
    root.classList.toggle('dark');
    localStorage.setItem('taskpro-theme', root.classList.contains('dark') ? 'dark' : 'light');
    syncThemeIcons();
  });
});
syncThemeIcons();

const params = new URLSearchParams(window.location.search);
document.querySelectorAll('select[name="status"]').forEach((select) => {
  const selected = params.get('status');
  if (selected) select.value = selected;
});
document.querySelectorAll('select[name="priority"]').forEach((select) => {
  const selected = params.get('priority');
  if (selected) select.value = selected;
});

document.querySelectorAll('.alert').forEach((alert) => {
  setTimeout(() => {
    alert.classList.add('is-hidden');
    setTimeout(() => alert.remove(), 220);
  }, 4200);
});

document.addEventListener('click', (event) => {
  document.querySelectorAll('.row-editor[open]').forEach((details) => {
    if (!details.contains(event.target)) {
      details.removeAttribute('open');
    }
  });
});

document.querySelectorAll('[data-confirm]').forEach((element) => {
  element.addEventListener('submit', (event) => {
    if (!confirm(element.dataset.confirm)) {
      event.preventDefault();
    }
  });
});

const searchInput = document.querySelector('.filters input[name="q"]');
const taskCards = [...document.querySelectorAll('.task-grid .task-card')];
if (searchInput && taskCards.length) {
  const empty = document.createElement('p');
  empty.className = 'alert';
  empty.textContent = 'Aucune tache ne correspond a cette recherche.';
  empty.style.display = 'none';
  document.querySelector('.task-grid').after(empty);

  searchInput.addEventListener('input', () => {
    const query = searchInput.value.trim().toLowerCase();
    let visible = 0;
    taskCards.forEach((card) => {
      const matches = card.textContent.toLowerCase().includes(query);
      card.style.display = matches ? '' : 'none';
      if (matches) visible += 1;
    });
    empty.style.display = visible ? 'none' : '';
  });
}

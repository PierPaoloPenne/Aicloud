/* CloudAI Catalogue – main.js */

// Mobile nav toggle
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.nav-toggle');
  const links  = document.querySelector('.nav-links');
  if (toggle && links) {
    toggle.addEventListener('click', () => links.classList.toggle('open'));
  }

  // Auto-dismiss flash messages
  const flash = document.querySelector('.flash');
  if (flash) {
    setTimeout(() => flash.style.opacity = '0', 4000);
    setTimeout(() => flash.remove(), 4500);
  }

  // Confirm delete
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });

  // Live search filter (catalogue page)
  const liveSearch = document.getElementById('live-search');
  if (liveSearch) {
    liveSearch.addEventListener('input', () => {
      const q = liveSearch.value.toLowerCase();
      document.querySelectorAll('.card[data-name]').forEach(card => {
        const name = card.dataset.name.toLowerCase();
        card.style.display = name.includes(q) ? '' : 'none';
      });
    });
  }
});

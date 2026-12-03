document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.querySelector('.admin-sidebar');
  const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
  if (sidebar && sidebarToggle) {
    sidebar.classList.add('has-toggle');
    sidebarToggle.addEventListener('click', () => {
      const expanded = sidebarToggle.getAttribute('aria-expanded') !== 'true';
      sidebar.classList.toggle('is-open', expanded);
      sidebarToggle.setAttribute('aria-expanded', String(expanded));
      sidebarToggle.setAttribute('aria-label', expanded ? 'Hide navigation' : 'Show navigation');
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && sidebarToggle.getAttribute('aria-expanded') === 'true') {
        sidebar.classList.remove('is-open');
        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Show navigation');
        sidebarToggle.focus();
      }
    });
  }

  const accountMenu = document.querySelector('[data-admin-account-menu]');
  const accountToggle = document.querySelector('[data-account-toggle]');
  const accountDropdown = document.querySelector('#admin-account-dropdown');
  if (accountMenu && accountToggle && accountDropdown) {
    const setAccountMenuOpen = open => {
      accountToggle.setAttribute('aria-expanded', String(open));
      accountToggle.setAttribute('aria-label', open ? 'Hide account menu' : 'Show account menu');
      accountDropdown.hidden = !open;
    };
    accountToggle.addEventListener('click', () => {
      setAccountMenuOpen(accountToggle.getAttribute('aria-expanded') !== 'true');
    });
    document.addEventListener('click', event => {
      if (!accountMenu.contains(event.target)) setAccountMenuOpen(false);
    });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && accountToggle.getAttribute('aria-expanded') === 'true') {
        setAccountMenuOpen(false);
        accountToggle.focus();
      }
    });
  }

  const search = document.querySelector('[data-table-filter]');
  const rows = [...document.querySelectorAll('[data-content-row]')];
  const emptyRow = document.querySelector('[data-no-content]');
  if (!search || rows.length === 0 || !emptyRow) return;

  search.addEventListener('input', () => {
    const query = search.value.trim().toLowerCase();
    let visibleRows = 0;
    rows.forEach(row => {
      const matches = row.textContent.toLowerCase().includes(query);
      row.hidden = !matches;
      if (matches) visibleRows += 1;
    });
    emptyRow.hidden = visibleRows > 0;
  });
});

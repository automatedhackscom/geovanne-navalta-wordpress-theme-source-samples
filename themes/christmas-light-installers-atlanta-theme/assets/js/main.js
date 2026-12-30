/** Christmas Light Installers Atlanta: keyboard- and touch-friendly navigation (no dependencies). */
document.addEventListener('DOMContentLoaded', () => {
  const header = document.querySelector('#site-header');
  const nav = document.querySelector('#primary-nav');
  const menuButton = document.querySelector('.menu-toggle');
  const isMobile = window.matchMedia('(max-width: 1024px)');
  const submenuButtons = nav ? Array.from(nav.querySelectorAll('.submenu-toggle')) : [];

  function closeSubmenus(except = null) {
    submenuButtons.forEach((button) => {
      if (button === except) return;
      button.setAttribute('aria-expanded', 'false');
      button.closest('li')?.classList.remove('is-submenu-open');
    });
  }

  function closeMenu(restoreFocus = false) {
    if (!nav || !menuButton) return;
    const wasOpen = nav.classList.contains('is-open');
    nav.classList.remove('is-open');
    menuButton.setAttribute('aria-expanded', 'false');
    menuButton.setAttribute('aria-label', 'Open navigation menu');
    document.body.classList.remove('mobile-nav-open');
    closeSubmenus();
    if (restoreFocus && wasOpen) menuButton.focus();
  }

  if (nav && menuButton) {
    menuButton.addEventListener('click', () => {
      const nextOpen = !nav.classList.contains('is-open');
      if (!nextOpen) {
        closeMenu();
        return;
      }
      nav.classList.add('is-open');
      menuButton.setAttribute('aria-expanded', 'true');
      menuButton.setAttribute('aria-label', 'Close navigation menu');
      document.body.classList.add('mobile-nav-open');
    });

    submenuButtons.forEach((button, index) => {
      const listItem = button.closest('li');
      const submenu = listItem?.querySelector(':scope > .sub-menu');
      if (!listItem || !submenu) return;
      const submenuId = `atlanta-submenu-${index + 1}`;
      submenu.id = submenuId;
      button.setAttribute('aria-controls', submenuId);

      button.addEventListener('click', () => {
        const open = button.getAttribute('aria-expanded') === 'true';
        closeSubmenus(button);
        listItem.classList.toggle('is-submenu-open', !open);
        button.setAttribute('aria-expanded', String(!open));
      });
    });

    document.addEventListener('click', (event) => {
      if (!header?.contains(event.target)) {
        closeMenu();
      }
    });

    document.addEventListener('keydown', (event) => {
      if (event.key !== 'Escape') return;
      const openSubmenuButton = submenuButtons.find((button) => button.getAttribute('aria-expanded') === 'true');
      if (isMobile.matches && nav.classList.contains('is-open')) {
        closeMenu(true);
      } else if (openSubmenuButton) {
        closeSubmenus();
        openSubmenuButton.focus();
      }
    });

    nav.addEventListener('click', (event) => {
      if (isMobile.matches && event.target.closest('a')) closeMenu();
    });

    const onBreakpointChange = () => closeMenu();
    if (typeof isMobile.addEventListener === 'function') {
      isMobile.addEventListener('change', onBreakpointChange);
    } else if (typeof isMobile.addListener === 'function') {
      isMobile.addListener(onBreakpointChange);
    }
  }

  if (header) {
    const updateHeader = () => header.classList.toggle('scrolled', window.scrollY > 12);
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
  }
});

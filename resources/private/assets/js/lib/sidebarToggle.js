// Folding the sidebar on wide screens (button in Sidebar.svelte): the class
// "sidebar-hidden" on <body> narrows it to the button (agendav.css). On
// phones the sidebar is below the calendar and can not be folded. The
// browser remembers the choice.

const STORAGE_KEY = 'agendav.sidebar_hidden';

export function isSidebarHidden() {
  return document.body.classList.contains('sidebar-hidden');
}

export function setSidebarHidden(hidden) {
  document.body.classList.toggle('sidebar-hidden', hidden);
  try {
    localStorage.setItem(STORAGE_KEY, hidden ? '1' : '0');
  } catch (error) {
    // Storage blocked: the choice is only kept until the next page load
  }
}

/**
 * The remembered state, set once before the sidebar is shown (no animation)
 */
export function restoreSidebarState() {
  let hidden = false;
  try {
    hidden = localStorage.getItem(STORAGE_KEY) === '1';
  } catch (error) {
    // Storage blocked: the sidebar is shown
  }
  document.body.classList.toggle('sidebar-hidden', hidden);
}

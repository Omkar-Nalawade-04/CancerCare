// CancerCare AI — Global Portal Utilities
document.addEventListener('DOMContentLoaded', () => {
  const sidebar = document.getElementById('portalSidebar');
  const toggleBtn = document.getElementById('sidebarToggle');
  if (sidebar && toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      sidebar.classList.toggle('open');
    });
  }
});


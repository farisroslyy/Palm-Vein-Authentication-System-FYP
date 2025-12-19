// 8.viewProfile.js

document.addEventListener('DOMContentLoaded', function () {
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Sidebar toggle (same behaviour as other pages)
    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // You can add JS for dynamic status changes, AJAX loading of logs, etc.
});

// 3.dashboardAdmin.js

document.addEventListener('DOMContentLoaded', function () {
    // Sidebar toggle
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.querySelector('.sidebar-toggle');

    if (layout && sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // Clickable cards (Dashboard → Manage User / View History)
    document.querySelectorAll('.clickable-card').forEach(card => {
        card.addEventListener('click', function (e) {
            // If click came from an <a> inside the card, don't override it
            if (e.target.closest('a')) return;

            const href = card.dataset.href;
            if (href) {
                window.location.href = href;
            }
        });
    });
});

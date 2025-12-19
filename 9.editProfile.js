// 9.editProfile.js

document.addEventListener('DOMContentLoaded', () => {
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Sidebar toggle (same behaviour as other pages)
    if (layout && sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // Optional: tiny visual feedback when form is submitted (handled by PHP as well)
    const form = document.getElementById('editProfileForm');
    if (form) {
        form.addEventListener('submit', () => {
            // let the normal submit happen; PHP will refresh with save-banner message
        });
    }
});

document.addEventListener("DOMContentLoaded", () => {
    const statusSelect = document.getElementById("statusSelect");

    function updateStatusColor() {
        statusSelect.classList.remove("status-active", "status-temp", "status-leave");
        if (statusSelect.value === "Active") {
            statusSelect.classList.add("status-active");
        } else if (statusSelect.value === "Temporary") {
            statusSelect.classList.add("status-temp");
        } else if (statusSelect.value === "On Leave") {
            statusSelect.classList.add("status-leave");
        }
    }

    statusSelect.addEventListener("change", updateStatusColor);
    updateStatusColor(); // set initial
});

(function () {
  const sel = document.getElementById('statusSelect');
  if (!sel) return;

  function applyStatusClass() {
    sel.classList.remove('status-active', 'status-temporary', 'status-on-leave');

    const v = (sel.value || '').toLowerCase();
    if (v === 'active') sel.classList.add('status-active');
    else if (v === 'temporary') sel.classList.add('status-temporary');
    else if (v === 'on leave') sel.classList.add('status-on-leave');
  }

  sel.addEventListener('change', applyStatusClass);
  applyStatusClass(); // run on page load
})();


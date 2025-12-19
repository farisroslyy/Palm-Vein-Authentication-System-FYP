// 12.addRoom.js

document.addEventListener('DOMContentLoaded', function () {
    // Sidebar toggle
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // Close button → back to maintenance list
    const closeBtn = document.getElementById('closeAddRoom');
    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            window.location.href = '11.maintenanceRoom.php';
        });
    }

    // Show selected file name
    const fileInput = document.getElementById('roomPhoto');
    const fileNameLabel = document.getElementById('uploadFileName');

    if (fileInput && fileNameLabel) {
        fileInput.addEventListener('change', () => {
            if (fileInput.files && fileInput.files.length > 0) {
                fileNameLabel.textContent = fileInput.files[0].name;
            } else {
                fileNameLabel.textContent = 'No file chosen';
            }
        });
    }
});

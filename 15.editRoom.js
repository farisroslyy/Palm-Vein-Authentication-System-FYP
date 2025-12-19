// 15.editRoom.js
document.addEventListener('DOMContentLoaded', () => {
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    if (layout && sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    const form = document.getElementById('editRoomForm');
    const saveBtn = document.getElementById('saveRoomBtn');

    if (form && saveBtn) {
        saveBtn.addEventListener('click', () => {
            form.submit();    // actually submit the PHP form
        });
    }

    // status color behaviour like 9.editProfile
    const statusSelect = document.getElementById('statusSelect');
    if (statusSelect) {
        const updateStatusColor = () => {
            statusSelect.classList.remove('status-active', 'status-temp', 'status-leave');
            if (statusSelect.value === 'Active') {
                statusSelect.classList.add('status-active');
            } else if (statusSelect.value === 'Temporary') {
                statusSelect.classList.add('status-temp');
            } else {
                statusSelect.classList.add('status-leave');
            }
        };

        statusSelect.addEventListener('change', updateStatusColor);
        updateStatusColor();
    }
});

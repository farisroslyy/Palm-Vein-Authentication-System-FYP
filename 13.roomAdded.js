// 13.roomAdded.js
document.addEventListener('DOMContentLoaded', function () {
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const btnSuccessContinue = document.getElementById('successContinue');

    // Sidebar toggle
    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // Where to go after success – adjust if you prefer a different page
    function goBackAfterEdit() {
        // e.g. back to view profile or manage user list
        window.location.href = '11.maintenanceRoom.php';
        // or: window.location.href = '4.manageUser.php';
    }

    if (btnSuccessContinue) {
        btnSuccessContinue.addEventListener('click', goBackAfterEdit);
    }
});

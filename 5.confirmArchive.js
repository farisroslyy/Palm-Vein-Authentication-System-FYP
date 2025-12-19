// 5.confirmArchive.js
document.addEventListener('DOMContentLoaded', function () {
    const layout = document.querySelector('.dashboard-layout');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Sidebar toggle
    if (sidebarToggle && layout) {
        sidebarToggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-collapsed');
        });
    }

    // Cards
    const warningCard = document.getElementById('warningCard');
    const successCard = document.getElementById('successCard');

    // Buttons
    const btnCancel = document.getElementById('confirmCancel');
    const btnCloseWarning = document.getElementById('confirmCloseWarning');
    if (btnContinue) {
        btnContinue.addEventListener('click', function () {
            // Call PHP to archive the user
            fetch("", {
                method: "POST",
                headers: {
                    "Content-Type": "application/x-www-form-urlencoded"
                },
                body: "archive=1"
            })
            .then(response => response.text())
            .then(result => {
                if (result.trim() === "OK") {
                    // Now show success card
                    showSuccess();
                } else {
                    alert("Failed to archive user.");
                }
            })
            .catch(err => {
                console.error(err);
                alert("Error connecting to server.");
            });
        });
    }

    const btnSuccessContinue = document.getElementById('successContinue');
    const btnSuccessClose = document.getElementById('successClose');

    // Navigation function
    function goBackToManage() {
        window.location.href = '4.manageUser.php';
    }

    // Function to switch cards
    function showSuccess() {
        console.log("✅ showSuccess triggered"); // debug check
        if (warningCard) warningCard.style.display = 'none';
        if (successCard) successCard.style.display = 'flex';
    }

    // Attach listeners
    if (btnCancel) btnCancel.addEventListener('click', goBackToManage);
    if (btnCloseWarning) btnCloseWarning.addEventListener('click', goBackToManage);
    if (btnContinue) btnContinue.addEventListener('click', showSuccess);
    if (btnSuccessContinue) btnSuccessContinue.addEventListener('click', goBackToManage);
    if (btnSuccessClose) btnSuccessClose.addEventListener('click', goBackToManage);
});

// 6.confirmRestore.js (improved)
document.addEventListener("DOMContentLoaded", () => {
  const layout = document.querySelector(".dashboard-layout");
  const sidebarToggle = document.getElementById("sidebarToggle");

  // Sidebar toggle
  if (sidebarToggle && layout) {
    sidebarToggle.addEventListener("click", () => {
      layout.classList.toggle("sidebar-collapsed");
    });
  }

  // Cards
  const warningCard = document.getElementById("warningCard");
  const successCard = document.getElementById("successCard");

  // Buttons
  const btnCancel = document.getElementById("confirmCancel");
  const btnCloseWarning = document.getElementById("confirmCloseWarning");
  const btnContinue = document.getElementById("confirmContinue"); // ✅ make sure your HTML uses this id
  const btnSuccessContinue = document.getElementById("successContinue");
  const btnSuccessClose = document.getElementById("successClose");

  function goBackToManage() {
    window.location.href = "4.manageUser.php";
  }

  function showSuccess() {
    if (warningCard) warningCard.style.display = "none";
    if (successCard) successCard.style.display = "flex";
  }

  async function archiveUser() {
    if (!btnContinue) return;

    // simple loading lock
    btnContinue.disabled = true;
    const oldText = btnContinue.textContent;
    btnContinue.textContent = "Processing...";

    try {
      const res = await fetch(window.location.href, {
        method: "POST",
        headers: { "Content-Type": "application/x-www-form-urlencoded" },
        body: "archive=1",
      });

      const text = (await res.text()).trim();

      if (text === "OK") {
        showSuccess();
      } else {
        alert("Failed to archive user.");
        console.log("Server response:", text);
      }
    } catch (err) {
      console.error(err);
      alert("Error connecting to server.");
    } finally {
      btnContinue.disabled = false;
      btnContinue.textContent = oldText;
    }
  }

  // Attach listeners
  if (btnCancel) btnCancel.addEventListener("click", goBackToManage);
  if (btnCloseWarning) btnCloseWarning.addEventListener("click", goBackToManage);

  if (btnContinue) btnContinue.addEventListener("click", archiveUser); // ✅ only ONE listener

  if (btnSuccessContinue) btnSuccessContinue.addEventListener("click", goBackToManage);
  if (btnSuccessClose) btnSuccessClose.addEventListener("click", goBackToManage);
});

document.addEventListener("DOMContentLoaded", () => {
  /* ===== Sidebar toggle ===== */
  const layout = document.querySelector(".dashboard-layout");
  const sidebarToggle = document.getElementById("sidebarToggle");
  if (sidebarToggle && layout) {
    sidebarToggle.addEventListener("click", () => {
      layout.classList.toggle("sidebar-collapsed");
    });
  }

  /* ===== Temporary expiry toggle ===== */
  const tempChk = document.getElementById("isTemporary");
  const expiryGroup = document.getElementById("expiryGroup");
  const expiryInput = document.getElementById("tempExpiry");

  function toggleExpiry() {
    if (!tempChk || !expiryGroup || !expiryInput) return;
    if (tempChk.checked) {
      expiryGroup.style.display = "block";
      expiryInput.required = true;
    } else {
      expiryGroup.style.display = "none";
      expiryInput.required = false;
      expiryInput.value = "";
    }
  }
  if (tempChk) {
    tempChk.addEventListener("change", toggleExpiry);
    toggleExpiry();
  }

  /* ===== Upload Profile Photo + Preview Placeholder ===== */
  const uploadProfileBtn = document.getElementById("uploadProfileBtn");
  const profilePicInput = document.getElementById("profilePicInput");
  const profilePicName = document.getElementById("profilePicName");

  const photoPlaceholder = document.getElementById("photoPlaceholder");
  const profilePreviewImg = document.getElementById("profilePreviewImg");
  const photoPlaceholderText = document.getElementById("photoPlaceholderText");

  function openFilePicker() {
    if (profilePicInput) profilePicInput.click();
  }

  function updatePreview(file) {
    if (!profilePreviewImg || !photoPlaceholderText) return;

    if (!file) {
      profilePreviewImg.removeAttribute("src");
      profilePreviewImg.style.display = "none";
      photoPlaceholderText.style.display = "block";
      return;
    }

    const url = URL.createObjectURL(file);
    profilePreviewImg.src = url;
    profilePreviewImg.style.display = "block";
    photoPlaceholderText.style.display = "none";
  }

  uploadProfileBtn?.addEventListener("click", openFilePicker);

  // click placeholder to upload
  photoPlaceholder?.addEventListener("click", openFilePicker);
  photoPlaceholder?.addEventListener("keydown", (e) => {
    if (e.key === "Enter" || e.key === " ") openFilePicker();
  });

  profilePicInput?.addEventListener("change", () => {
    const file = profilePicInput.files && profilePicInput.files[0];
    if (profilePicName) profilePicName.textContent = file ? file.name : "";
    updatePreview(file || null);
  });

  /* ===== Palm modal + gated capture (wait hand detected) ===== */
  const palmModal = document.getElementById("palmModal");
  const closePalmBtn = document.getElementById("closePalmBtn");
  const video = document.getElementById("camera");
  const canvas = document.getElementById("snapCanvas");
  const palmStatus = document.getElementById("palmStatus");
  const modalText = document.getElementById("modalPalmText");
  const modalTitle = document.getElementById("modalTitle");

  const PENDING = window.PENDING === true;
  const PENDING_BATCH = window.PENDING_BATCH || "";

  let stream = null;
  let cameraRunner = null;

  let handStableCount = 0;

  function setMsg(title, text) {
    if (modalTitle) modalTitle.textContent = title || "";
    if (modalText) modalText.textContent = text || "";
  }

  async function openModalCamera() {
    if (!palmModal || !video) return;

    palmModal.classList.remove("hidden");
    setMsg("Position your palm within the frame.", "Starting camera...");

    stream = await navigator.mediaDevices.getUserMedia({
      video: { facingMode: "user" },
      audio: false
    });
    video.srcObject = stream;

    await new Promise((r) => setTimeout(r, 250));

    if (!window.Hands || !window.Camera) {
      setMsg("Palm scan error", "MediaPipe scripts not loaded.");
      throw new Error("MediaPipe not loaded");
    }

    const hands = new window.Hands({
      locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${file}`
    });

    hands.setOptions({
      maxNumHands: 1,
      modelComplexity: 1,
      minDetectionConfidence: 0.6,
      minTrackingConfidence: 0.6
    });

    hands.onResults((results) => {
      const ok = results.multiHandLandmarks && results.multiHandLandmarks.length > 0;
      if (ok) handStableCount++;
      else handStableCount = 0;
    });

    cameraRunner = new window.Camera(video, {
      onFrame: async () => {
        await hands.send({ image: video });
      },
      width: 640,
      height: 480
    });

    await cameraRunner.start();
    setMsg("Position your palm within the frame.", "Show your palm clearly. Scan will start when detected...");
  }

  function stopCamera() {
    try { cameraRunner && cameraRunner.stop && cameraRunner.stop(); } catch(e) {}
    cameraRunner = null;

    if (stream) {
      stream.getTracks().forEach((t) => t.stop());
      stream = null;
    }
    if (video) video.srcObject = null;

    handStableCount = 0;
  }

  function closeModal() {
    stopCamera();
    palmModal?.classList.add("hidden");
  }

  closePalmBtn?.addEventListener("click", closeModal);
  palmModal?.addEventListener("click", (e) => {
    if (e.target === palmModal) closeModal();
  });

  async function captureFrameDataURL() {
    const w = 640, h = 480;
    if (!canvas || !video) return "";
    canvas.width = w;
    canvas.height = h;
    const ctx = canvas.getContext("2d");
    ctx.drawImage(video, 0, 0, w, h);
    return canvas.toDataURL("image/jpeg", 0.85);
  }

  async function startPalmRegister(batchId) {
    setMsg("Position your palm within the frame.", "Waiting for palm detection...");

    // wait stable palm (8 frames)
    while (handStableCount < 8) {
      if (!palmModal || palmModal.classList.contains("hidden")) throw new Error("Scan cancelled");
      await new Promise((r) => setTimeout(r, 80));
    }

    setMsg("Palm detected ✅", "Initializing capture...");

    const initRes = await fetch("6.registerUser.php?action=palm_init");
    const initData = await initRes.json();
    if (initData.status !== "success") throw new Error(initData.message || "Init failed");
    const token = initData.token;

    const TOTAL = 80;
    for (let i = 0; i < TOTAL; i++) {
      // keep progress in modal only
      setMsg("Capturing palm...", `Hold steady...`);
      const frame = await captureFrameDataURL();
      if (!frame) throw new Error("Frame capture failed");

      const fd = new FormData();
      fd.append("token", token);
      fd.append("idx", String(i));
      fd.append("frame", frame);

      const upRes = await fetch("6.registerUser.php?action=palm_upload", {
        method: "POST",
        body: fd
      });
      const upData = await upRes.json();
      if (upData.status !== "success") throw new Error(upData.message || "Upload failed");

      await new Promise((r) => setTimeout(r, 90));
    }

    setMsg("Processing...", "Training model, please wait...");

    const fd2 = new FormData();
    fd2.append("token", token);
    fd2.append("batch_id", batchId);

    const finRes = await fetch("6.registerUser.php?action=palm_finalize", {
      method: "POST",
      body: fd2
    });
    return await finRes.json();
  }

  (async () => {
    if (!PENDING || !PENDING_BATCH) return;

    try {
      await openModalCamera();
      const result = await startPalmRegister(PENDING_BATCH);

      closeModal();

      if (result.status === "success") {
        if (palmStatus) palmStatus.textContent = `Palm registered ✅`;
      } else {
        if (palmStatus) palmStatus.textContent = `Palm failed: ${result.message || "Unknown error"}`;
      }
    } catch (err) {
      closeModal();
      if (palmStatus) palmStatus.textContent = "Palm error: " + (err?.message || err);
    }
  })();
});

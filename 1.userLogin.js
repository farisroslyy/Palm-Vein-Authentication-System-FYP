document.addEventListener("DOMContentLoaded", () => {
  const statusEl = document.getElementById("status");
  const video = document.getElementById("camera");
  const videoFail = document.getElementById("cameraFail");
  const canvas = document.getElementById("snapCanvas");

  const scanCard = document.getElementById("scanCard");
  const successCard = document.getElementById("successCard");
  const failureCard = document.getElementById("failureCard");

  const btnRetry = document.getElementById("btnRetry");
  const btnManual = document.getElementById("btnManual");

  let token = null;
  let uploading = false;
  let camera = null;

  // gate: only start capture when we detect hand steadily
  let handStableCount = 0;
  const STABLE_NEED = 3; // require 5 consecutive detections
  let scanStarted = false;

  // speed tuning
  const TOTAL_FRAMES = 10;     // faster than 45
  const FRAME_DELAY = 60;      // ms (smaller = faster)

  function sleep(ms) { return new Promise(r => setTimeout(r, ms)); }

  async function initToken() {
    const initRes = await fetch("1.userLogin.php?action=scan_init");
    const initData = await initRes.json();
    if (initData.status !== "success") throw new Error("Init failed");
    token = initData.token;
  }

  function captureFrameDataURL() {
    const w = 640, h = 480;
    canvas.width = w; canvas.height = h;
    const ctx = canvas.getContext("2d");
    ctx.drawImage(video, 0, 0, w, h);
    return canvas.toDataURL("image/jpeg", 0.85);
  }

  async function uploadFrame(i) {
    const frame = captureFrameDataURL();
    const fd = new FormData();
    fd.append("token", token);
    fd.append("idx", String(i));
    fd.append("frame", frame);

    await fetch("1.userLogin.php?action=scan_upload", {
      method: "POST",
      body: fd
    });
  }

  async function finalizeScan() {
    statusEl.textContent = "Verifying...";

    const fd = new FormData();
    fd.append("token", token);

    const finRes = await fetch("1.userLogin.php?action=scan_finalize", {
      method: "POST",
      body: fd
    });

    const data = await finRes.json();

    if (data.status === "success") {
      scanCard.classList.add("hidden");
      successCard.classList.remove("hidden");
      document.getElementById("successName").textContent = data.name;
    
    const now = new Date();
    const formatted =
    now.toLocaleDateString("en-GB") +
    " – " +
    now.toLocaleTimeString("en-GB", { hour12: false });
    document.getElementById("successTime").textContent = "Time: " + formatted;


      // optional: stop camera now
      if (camera) camera.stop();

      setTimeout(() => window.location.href = "3.dashboardAdmin.php", 3000);
    } else {
      scanCard.classList.add("hidden");
      failureCard.classList.remove("hidden");

      // show camera in failure card too (optional)
      if (videoFail) videoFail.srcObject = video.srcObject;
      statusEl.textContent = "";
      scanStarted = false;
      uploading = false;
      handStableCount = 0;
    }
  }

  async function startUploadLoop() {
    if (uploading || scanStarted) return;
    scanStarted = true;
    uploading = true;

    try {
      await initToken();

      for (let i = 0; i < TOTAL_FRAMES; i++) {
        statusEl.textContent = "Scanning...";
        await uploadFrame(i);
        await sleep(FRAME_DELAY);
      }

      uploading = false;
      await finalizeScan();
    } catch (e) {
      uploading = false;
      statusEl.textContent = "Error: " + e.message;
    }
  }

  async function startCameraAndDetect() {
    statusEl.textContent = "Show your palm to start...";

    const hands = new Hands({
      locateFile: (file) => `https://cdn.jsdelivr.net/npm/@mediapipe/hands/${file}`
    });

    hands.setOptions({
      maxNumHands: 1,
      modelComplexity: 0,               // faster
      minDetectionConfidence: 0.6,
      minTrackingConfidence: 0.6
    });

    hands.onResults((results) => {
      const hasHand = results.multiHandLandmarks && results.multiHandLandmarks.length > 0;

      if (!scanStarted) {
        if (hasHand) {
          handStableCount++;
          statusEl.textContent = `Palm detected... hold steady (${handStableCount}/${STABLE_NEED})`;
          if (handStableCount >= STABLE_NEED) {
            // ✅ only now start scanning/uploading
            startUploadLoop();
          }
        } else {
          handStableCount = 0;
          statusEl.textContent = "Show your palm to start...";
        }
      }
    });

    camera = new Camera(video, {
      onFrame: async () => {
        await hands.send({ image: video });
      },
      width: 640,
      height: 480
    });

    await camera.start();
  }

  btnRetry?.addEventListener("click", () => location.reload());
  btnManual?.addEventListener("click", () => window.location.href = "2.manualLogin.php");

  // start immediately
  startCameraAndDetect().catch((e) => {
    statusEl.textContent = "Camera error: " + e.message;
  });
});

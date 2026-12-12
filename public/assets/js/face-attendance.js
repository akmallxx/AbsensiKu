(function (global) {
  'use strict';

  let modelsPromise = null;

  function loadModels(modelUrl) {
    if (!modelsPromise) {
      modelsPromise = Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(modelUrl),
        faceapi.nets.faceLandmark68Net.loadFromUri(modelUrl),
        faceapi.nets.faceRecognitionNet.loadFromUri(modelUrl),
      ]);
    }
    return modelsPromise;
  }

  function euclidean(a, b) {
    let sum = 0;
    for (let i = 0; i < a.length && i < b.length; i++) {
      const d = a[i] - b[i];
      sum += d * d;
    }
    return Math.sqrt(sum);
  }

  function dist2d(p1, p2) {
    const dx = p1.x - p2.x;
    const dy = p1.y - p2.y;
    return Math.sqrt(dx * dx + dy * dy);
  }

  function eyeAspectRatio(eye) {
    if (!eye || eye.length < 6) return 0.3;
    const v1 = dist2d(eye[1], eye[5]);
    const v2 = dist2d(eye[2], eye[4]);
    const h = dist2d(eye[0], eye[3]) || 1;
    return (v1 + v2) / (2.0 * h);
  }

  function computeEAR(landmarks) {
    const left = eyeAspectRatio(landmarks.getLeftEye());
    const right = eyeAspectRatio(landmarks.getRightEye());
    return (left + right) / 2.0;
  }

  function computeYawRatio(landmarks) {
    const leftEye = landmarks.getLeftEye();
    const rightEye = landmarks.getRightEye();
    const nose = landmarks.getNose();
    if (!leftEye.length || !rightEye.length || !nose.length) return 0;
    const leftOuter = leftEye[0];
    const rightOuter = rightEye[3];
    const eyeSpan = dist2d(leftOuter, rightOuter) || 1;
    const midX = (leftOuter.x + rightOuter.x) / 2.0;
    const noseTip = nose[Math.min(3, nose.length - 1)];
    return (noseTip.x - midX) / eyeSpan;
  }

  function detectorOptions() {
    return new faceapi.TinyFaceDetectorOptions({ inputSize: 320, scoreThreshold: 0.5 });
  }

  async function extractSingleDescriptor(sourceEl, modelUrl) {
    await loadModels(modelUrl);
    const detections = await faceapi
      .detectAllFaces(sourceEl, detectorOptions())
      .withFaceLandmarks()
      .withFaceDescriptors();

    if (!detections || detections.length === 0) {
      return { ok: false, error: 'Wajah tidak terdeteksi pada gambar. Gunakan foto menghadap kamera dengan cahaya cukup.' };
    }
    if (detections.length > 1) {
      return { ok: false, error: 'Terdeteksi lebih dari 1 wajah. Pastikan hanya ada 1 wajah pada gambar.' };
    }
    return {
      ok: true,
      descriptor: Array.from(detections[0].descriptor),
    };
  }

  async function startVerificationLoop(opts) {
    const {
      video,
      canvas,
      modelUrl,
      enrolledDescriptors,
      employeeName,
      threshold = 0.50,
      onUpdate,
    } = opts;

    await loadModels(modelUrl);

    let stopped = false;
    let livenessPassed = false;
    let baselineEar = null;
    let sawEyeClose = false;
    let minYaw = 0;
    let maxYaw = 0;
    let yawSamples = 0;

    function resetLiveness() {
      livenessPassed = false;
      baselineEar = null;
      sawEyeClose = false;
      minYaw = 0;
      maxYaw = 0;
      yawSamples = 0;
    }

    function drawBox(box, label, color) {
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      if (!box) return;
      ctx.strokeStyle = color;
      ctx.lineWidth = 2.5;
      ctx.strokeRect(box.x, box.y, box.width, box.height);
      if (label) {
        ctx.font = '600 13px Inter, sans-serif';
        const padX = 8;
        const textW = ctx.measureText(label).width;
        const labelY = Math.max(22, box.y - 6);
        ctx.fillStyle = color;
        ctx.fillRect(box.x, labelY - 18, textW + padX * 2, 22);
        ctx.fillStyle = '#ffffff';
        ctx.fillText(label, box.x + padX, labelY - 3);
      }
    }

    async function tick() {
      if (stopped) return;
      if (!video || video.readyState < 2 || video.videoWidth === 0) {
        setTimeout(tick, 180);
        return;
      }

      if (canvas && (canvas.width !== video.videoWidth || canvas.height !== video.videoHeight)) {
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
      }

      try {
        const detections = await faceapi
          .detectAllFaces(video, detectorOptions())
          .withFaceLandmarks()
          .withFaceDescriptors();

        if (!detections || detections.length === 0) {
          drawBox(null);
          resetLiveness();
          onUpdate({
            ready: true,
            matched: false,
            livenessPassed: false,
            confidence: null,
            descriptor: null,
            tone: 'warning',
            statusText: 'Arahkan wajah Anda ke kamera dengan pencahayaan cukup.',
          });
        } else if (detections.length > 1) {
          drawBox(detections[0].detection.box, 'Terdeteksi > 1 wajah', '#B91C1C');
          resetLiveness();
          onUpdate({
            ready: true,
            matched: false,
            livenessPassed: false,
            confidence: null,
            descriptor: null,
            tone: 'danger',
            statusText: 'Terdeteksi lebih dari 1 wajah di kamera. Pastikan hanya Anda sendiri di frame.',
          });
        } else {
          const det = detections[0];
          const box = det.detection.box;
          const liveDesc = Array.from(det.descriptor);

          let bestDist = Infinity;
          for (const refDesc of enrolledDescriptors) {
            const d = euclidean(liveDesc, refDesc);
            if (d < bestDist) bestDist = d;
          }

          const confidence = Number.isFinite(bestDist)
            ? Math.max(0, Math.min(100, Math.round((1 - bestDist) * 100)))
            : 0;
          const matched = Number.isFinite(bestDist) && bestDist <= threshold;

          if (!matched) {
            resetLiveness();
            drawBox(box, `Tidak cocok (${confidence}%)`, '#B91C1C');
            onUpdate({
              ready: true,
              matched: false,
              livenessPassed: false,
              confidence,
              descriptor: null,
              tone: 'danger',
              statusText: `Wajah tidak cocok dengan akun ${employeeName} (kecocokan ${confidence}%).`,
            });
          } else {
            // Liveness check: eye blink (EAR dip + reopen) OR gentle head turn
            const ear = computeEAR(det.landmarks);
            const yaw = computeYawRatio(det.landmarks);

            if (baselineEar === null) {
              baselineEar = ear;
            } else if (ear > baselineEar) {
              baselineEar = baselineEar * 0.85 + ear * 0.15;
            }

            if (ear < Math.min(0.225, baselineEar * 0.80)) {
              sawEyeClose = true;
            } else if (sawEyeClose && ear >= Math.max(0.23, baselineEar * 0.88)) {
              livenessPassed = true;
            }

            if (yawSamples === 0) {
              minYaw = yaw;
              maxYaw = yaw;
            } else {
              minYaw = Math.min(minYaw, yaw);
              maxYaw = Math.max(maxYaw, yaw);
            }
            yawSamples++;
            if ((maxYaw - minYaw) >= 0.14 && Math.abs(yaw) <= 0.12) {
              livenessPassed = true;
            }

            if (livenessPassed) {
              drawBox(box, `${employeeName} (${confidence}%) ✓`, '#15803D');
              onUpdate({
                ready: true,
                matched: true,
                livenessPassed: true,
                confidence,
                descriptor: liveDesc,
                tone: 'success',
                statusText: `Terverifikasi: ${employeeName} (${confidence}%) · Liveness lulus.`,
              });
            } else {
              drawBox(box, `${employeeName} (${confidence}%) — Kedip 1x`, '#B45309');
              onUpdate({
                ready: true,
                matched: true,
                livenessPassed: false,
                confidence,
                descriptor: liveDesc,
                tone: 'warning',
                statusText: `Wajah dikenali sebagai ${employeeName} (${confidence}%). Silakan berkedip 1x atau tolehkan kepala sedikit untuk verifikasi liveness.`,
              });
            }
          }
        }
      } catch (e) {
        // Ignore transient frame errors
      }

      if (!stopped) {
        setTimeout(tick, 180);
      }
    }

    tick();

    return {
      stop() {
        stopped = true;
      },
    };
  }

  global.ErpFaceAttendance = {
    loadModels,
    extractSingleDescriptor,
    startVerificationLoop,
  };
})(window);

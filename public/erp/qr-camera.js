const cameraForm = document.getElementById('qr-checkin-form');
const cameraToggle = document.getElementById('qr-cam-btn');
const cameraWrap = document.getElementById('qr-cam-wrap');
const cameraVideo = document.getElementById('qr-cam-video');
const cameraStatus = document.getElementById('qr-cam-status');
const admissionInput = document.getElementById('qr-admission-input');
const frame = document.createElement('canvas');
const frameContext = frame.getContext('2d', { willReadFrequently: true });

let cameraStream = null;
let scanTimer = null;

function stopCamera() {
    clearTimeout(scanTimer);
    cameraStream?.getTracks().forEach(track => track.stop());
    cameraStream = null;
    cameraVideo.srcObject = null;
    cameraWrap.style.display = 'none';
    cameraToggle.textContent = 'Scan QR with Camera';
}

function cameraMessage(message) {
    cameraWrap.style.display = 'block';
    cameraVideo.style.display = 'none';
    cameraStatus.textContent = message;
}

function scanFrame() {
    if (!cameraStream) return;

    if (cameraVideo.readyState >= HTMLMediaElement.HAVE_CURRENT_DATA) {
        frameContext.drawImage(cameraVideo, 0, 0, frame.width, frame.height);
        const pixels = frameContext.getImageData(0, 0, frame.width, frame.height);
        const code = window.jsQR(pixels.data, pixels.width, pixels.height, {
            inversionAttempts: 'dontInvert',
        });
        const admission = code?.data.trim();
        if (admission) {
            admissionInput.value = admission;
            stopCamera();
            cameraForm.requestSubmit();
            return;
        }
    }

    scanTimer = setTimeout(scanFrame, 180);
}

async function toggleCamera() {
    if (cameraStream) {
        stopCamera();
        return;
    }

    if (!navigator.mediaDevices?.getUserMedia || !frameContext || typeof window.jsQR !== 'function') {
        cameraMessage('Camera scanning requires a secure page and a supported browser. Enter the admission number to check in.');
        return;
    }

    cameraToggle.disabled = true;
    try {
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 960 },
                height: { ideal: 720 },
            },
        });
        cameraVideo.srcObject = cameraStream;
        cameraWrap.style.display = 'block';
        cameraVideo.style.display = 'block';
        cameraStatus.textContent = 'Point the camera at a student QR pass.';
        await cameraVideo.play();

        const scale = Math.min(1, 960 / cameraVideo.videoWidth);
        frame.width = Math.round(cameraVideo.videoWidth * scale);
        frame.height = Math.round(cameraVideo.videoHeight * scale);
        cameraToggle.textContent = 'Stop Camera';
        scanTimer = setTimeout(scanFrame, 0);
    } catch {
        stopCamera();
        cameraMessage('Camera access was denied or unavailable. Check your browser camera permission or enter the admission number.');
    } finally {
        cameraToggle.disabled = false;
    }
}

if (cameraToggle) {
    cameraToggle.addEventListener('click', toggleCamera);
    window.addEventListener('pagehide', stopCamera);
}

const form = document.querySelector('[data-asset-search]');
if (form) {
    const button = form.querySelector('[data-scan]');
    const dialog = document.getElementById('asset-camera');
    const message = dialog.querySelector('[role=status]');
    const reader = document.getElementById('asset-reader');
    let scanner, pending, finished = true;

    async function finish(code = '') {
        if (finished) return;
        finished = true;
        dialog.close();
        try {
            await pending;
            if (scanner?.isScanning) await scanner.stop();
        } catch (error) {
            console.warn('Camera stopped or unavailable', error);
        } finally {
            reader.querySelectorAll('video').forEach(video =>
                video.srcObject?.getTracks().forEach(track => track.stop()));
            reader.replaceChildren();
            scanner = pending = null;
            button.disabled = false;
        }
        if (code) {
            form.elements.namedItem('search').value = code;
            form.requestSubmit();
        }
    }

    dialog.querySelector('button').addEventListener('click', () => finish());
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        finish();
    });
    window.addEventListener('pagehide', () => finish());
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) finish();
    });

    button.addEventListener('click', async () => {
        if (button.disabled) return;
        button.disabled = true;
        finished = false;
        dialog.showModal();
        message.textContent = 'Opening camera…';
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            message.textContent = 'Open this page over HTTPS in a browser with camera support, or type the number manually.';
            return;
        }
        try {
            pending = import('html5-qrcode');
            const { Html5Qrcode, Html5QrcodeSupportedFormats: F } = await pending;
            if (finished) return;
            scanner = new Html5Qrcode(reader.id, {
                formatsToSupport: [F.QR_CODE, F.CODE_128],
                verbose: false
            });
            message.textContent = 'Fit the entire QR code or barcode in the camera view.';
            pending = scanner.start({ facingMode: 'environment' }, { fps: 10 }, raw => {
                if (finished) return;
                const code = raw.trim();
                if (!code || code.length > 255 || /^(?:[a-z][a-z0-9+.-]*:|\/\/)/i.test(code)) {
                    message.textContent = 'Scan the Code 128 bars or a QR containing the asset number. Links are ignored.';
                    return;
                }
                finish(code);
            }, () => {});
            await pending;
        } catch (error) {
            if (!finished) {
                message.textContent = 'Camera unavailable. Check camera permissions and connection, then close and retry or type the number.';
                console.warn(error);
            }
        }
    });
}

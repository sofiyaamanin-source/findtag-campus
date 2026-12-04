/* FindTag Campus – QR scanner (live camera + photo fallback) using jsQR.
 *
 *   const s = FTScanner({
 *       video: videoElement,
 *       match: text => code or null,      // pick the code out of the QR text
 *       onCode: code => { ... },          // called once when a matching QR is read
 *       onMessage: text => { ... },       // status messages for the user
 *       onLive: isLive => { ... }         // camera started / stopped
 *   });
 *   s.start();                // live camera (needs https or localhost)
 *   s.fromFile(file).then(code => ...);   // decode a photo (works everywhere)
 */
window.FTScanner = function (o) {
    'use strict';
    var stream = null, raf = 0, last = '';
    var canvas = document.createElement('canvas');
    var ctx = canvas.getContext('2d', { willReadFrequently: true });
    var say = o.onMessage || function () {};
    var live = o.onLive || function () {};

    function decode(src, w, h) {
        canvas.width = w; canvas.height = h;
        ctx.drawImage(src, 0, 0, w, h);
        var d = ctx.getImageData(0, 0, w, h);
        return window.jsQR ? jsQR(d.data, w, h, { inversionAttempts: 'attemptBoth' }) : null;
    }

    function stop() {
        if (stream) { stream.getTracks().forEach(function (t) { t.stop(); }); stream = null; }
        cancelAnimationFrame(raf);
        live(false);
    }

    function start() {
        if (!window.isSecureContext) {
            say('The live camera only works on a secure (https) link or on localhost. Use "Take a photo of the QR" instead.');
            return Promise.resolve(false);
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            say('This browser cannot open the live camera. Use "Take a photo of the QR" instead.');
            return Promise.resolve(false);
        }
        stop();
        return navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
            .then(function (s) {
                stream = s;
                o.video.setAttribute('playsinline', '');
                o.video.muted = true;
                o.video.srcObject = s;
                return o.video.play();
            })
            .then(function () {
                live(true);
                say('Looking for a QR code…');
                var loop = function () {
                    if (!stream) return;
                    var v = o.video;
                    if (v.readyState >= 2 && v.videoWidth) {
                        var w = Math.min(640, v.videoWidth), h = Math.round(v.videoHeight * w / v.videoWidth);
                        var r = decode(v, w, h);
                        if (r && r.data) {
                            var code = o.match(r.data);
                            if (code) {
                                if (navigator.vibrate) navigator.vibrate(60);
                                stop();
                                o.onCode(code);
                                return;
                            }
                            if (r.data !== last) { last = r.data; say(o.wrongMessage || 'That QR code is not a FindTag code.'); }
                        }
                    }
                    raf = requestAnimationFrame(loop);
                };
                loop();
                return true;
            })
            .catch(function () {
                stop();
                say('Camera access was blocked. Allow the camera for this site, or use "Take a photo of the QR".');
                return false;
            });
    }

    function fromFile(file) {
        return new Promise(function (resolve) {
            if (!file) return resolve(null);
            var img = new Image(), url = URL.createObjectURL(file);
            img.onload = function () {
                var k = Math.min(1, 1400 / Math.max(img.width, img.height));
                var r = decode(img, Math.round(img.width * k), Math.round(img.height * k));
                URL.revokeObjectURL(url);
                resolve(r && r.data ? o.match(r.data) : null);
            };
            img.onerror = function () { resolve(null); };
            img.src = url;
        });
    }

    window.addEventListener('pagehide', stop);
    return { start: start, stop: stop, fromFile: fromFile };
};

/* Pull a tag code (FT + 10 characters) out of a scanned QR text. */
window.FTScanner.tagFrom = function (text) {
    var t = String(text || '').toUpperCase();
    var m = t.match(/TAG=(FT[A-Z0-9]{10})\b/) || t.match(/^(FT[A-Z0-9]{10})$/);
    return m ? m[1] : null;
};

/* Pull a collection reference code (FTC-XXXX-XXXX-XXXX) out of a scanned QR text. */
window.FTScanner.refFrom = function (text) {
    var m = String(text || '').toUpperCase().match(/FTC-?([A-Z0-9]{4})-?([A-Z0-9]{4})-?([A-Z0-9]{4})/);
    return m ? 'FTC-' + m[1] + '-' + m[2] + '-' + m[3] : null;
};

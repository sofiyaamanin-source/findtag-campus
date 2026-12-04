/* FindTag Campus – front-end helpers (no build step needed) */
(function () {
    'use strict';

    /* ---------- QR codes (qrcode-generator library) ----------
       <div data-qr="https://..."></div>  → renders an SVG QR code */
    function makeQr(text) {
        var qr = qrcode(0, 'M'); // auto version, medium error correction
        qr.addData(text);
        qr.make();
        return qr;
    }

    document.querySelectorAll('[data-qr]').forEach(function (el) {
        if (typeof qrcode === 'undefined') return;
        var qr = makeQr(el.getAttribute('data-qr'));
        el.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
        el.setAttribute('role', 'img');
        el.setAttribute('aria-label', 'QR code');
    });

    /* ---------- Download a printable PNG tag ----------
       <button data-qr-download data-url="..." data-code="FT..." data-name="Water bottle"> */
    document.querySelectorAll('[data-qr-download]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var url = btn.getAttribute('data-url');
            var code = btn.getAttribute('data-code');
            var qr = makeQr(url);
            var n = qr.getModuleCount();
            var W = 600, H = 800, pad = 70, qrSize = W - pad * 2;
            var cell = qrSize / (n + 4);
            var c = document.createElement('canvas');
            c.width = W; c.height = H;
            var g = c.getContext('2d');

            // card
            g.fillStyle = '#ffffff'; g.fillRect(0, 0, W, H);
            g.fillStyle = '#0B1F3A'; g.fillRect(0, 0, W, 110);
            g.fillStyle = '#14B8A6'; g.fillRect(0, 110, W, 8);
            g.fillStyle = '#ffffff'; g.font = '700 38px Jakarta, Segoe UI, sans-serif';
            g.textAlign = 'center';
            g.fillText('FindTag Campus', W / 2, 68);

            // QR modules
            var top = 150;
            g.fillStyle = '#0B1F3A';
            for (var r = 0; r < n; r++) {
                for (var col = 0; col < n; col++) {
                    if (qr.isDark(r, col)) {
                        g.fillRect(Math.floor(pad + (col + 2) * cell), Math.floor(top + (r + 2) * cell), Math.ceil(cell), Math.ceil(cell));
                    }
                }
            }

            var y = top + qrSize + 55;
            g.fillStyle = '#0B1F3A'; g.font = '700 34px Jakarta, Segoe UI, sans-serif';
            g.fillText('Found this? Scan to return it.', W / 2, y);
            g.fillStyle = '#64748B'; g.font = '500 22px Jakarta, Segoe UI, sans-serif';
            g.fillText('No app or account needed', W / 2, y + 36);
            g.fillStyle = '#0D9488'; g.font = '700 30px Consolas, monospace';
            g.fillText(code, W / 2, y + 82);

            var a = document.createElement('a');
            a.download = 'findtag-' + code + '.png';
            a.href = c.toDataURL('image/png');
            document.body.appendChild(a);
            a.click();
            a.remove();
        });
    });

    /* ---------- Copy to clipboard ---------- */
    document.querySelectorAll('[data-copy]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var text = btn.getAttribute('data-copy');
            var done = function () {
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> Copied';
                setTimeout(function () { btn.innerHTML = old; }, 1600);
            };
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done);
            } else {
                var t = document.createElement('textarea');
                t.value = text; document.body.appendChild(t); t.select();
                try { document.execCommand('copy'); done(); } catch (e) {}
                t.remove();
            }
        });
    });

    /* ---------- Show / hide reference codes ---------- */
    document.querySelectorAll('[data-reveal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.querySelector(btn.getAttribute('data-reveal'));
            if (!target) return;
            var hidden = target.classList.toggle('blurred');
            btn.innerHTML = hidden ? '<i class="bi bi-eye"></i> Show' : '<i class="bi bi-eye-slash"></i> Hide';
        });
    });

    /* ---------- Photo upload preview ---------- */
    document.querySelectorAll('[data-upload-zone]').forEach(function (zone) {
        var input = document.querySelector(zone.getAttribute('data-upload-zone'));
        var preview = zone.querySelector('img');
        var label = zone.querySelector('[data-upload-label]');
        zone.addEventListener('click', function () { input.click(); });
        zone.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); input.click(); } });
        input.addEventListener('change', function () {
            var f = input.files && input.files[0];
            if (!f) return;
            if (f.size > 3 * 1024 * 1024) {
                alert('Please choose an image smaller than 3 MB.');
                input.value = '';
                return;
            }
            label.textContent = f.name;
            var reader = new FileReader();
            reader.onload = function (ev) { preview.src = ev.target.result; preview.classList.remove('d-none'); };
            reader.readAsDataURL(f);
        });
    });

    /* ---------- Confirmation prompts ---------- */
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!confirm(form.getAttribute('data-confirm'))) e.preventDefault();
        });
    });

    /* ---------- Bootstrap client-side validation styling ---------- */
    document.querySelectorAll('form.needs-validation').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!form.checkValidity()) { e.preventDefault(); e.stopPropagation(); }
            form.classList.add('was-validated');
        });
    });
})();

/* ---------- Live updates: bell badge + banner (polls api/poll.php) ---------- */
(function () {
    'use strict';
    var url = document.body.getAttribute('data-poll');
    if (!url || !window.fetch) return;
    var toast = document.getElementById('liveToast');
    var logo = (document.querySelector('link[rel="apple-touch-icon"]') || {}).href || '';
    var KEY = 'findtag-seen';
    var seen = 0;
    try { seen = parseInt(sessionStorage.getItem(KEY) || '0', 10); } catch (e) {}
    var first = true;

    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function setCount(n) {
        document.querySelectorAll('[data-bell-count]').forEach(function (el) {
            el.textContent = n > 9 ? '9+' : n;
            el.classList.toggle('d-none', !n);
        });
    }
    function show(n) {
        if (!toast) return;
        toast.href = n.link;
        toast.innerHTML = (logo ? '<img src="' + esc(logo) + '" alt="">' : '') + '<div><strong>' + esc(n.title) + '</strong><span>' + esc(n.message) + '</span></div>';
        toast.classList.add('show');
        if (navigator.vibrate) navigator.vibrate([40, 60, 40]);
        clearTimeout(show.t);
        show.t = setTimeout(function () { toast.classList.remove('show'); }, 7000);
    }
    function poll() {
        fetch(url, { credentials: 'same-origin', cache: 'no-store' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (d) {
                if (!d) return;
                setCount(d.count || 0);
                var n = d.latest;
                // Don't pop a banner for things already waiting when the page first loads.
                if (n && n.id > seen && !first) show(n);
                if (n && n.id > seen) { seen = n.id; try { sessionStorage.setItem(KEY, String(seen)); } catch (e) {} }
                first = false;
            })
            .catch(function () {});
    }
    poll();
    setInterval(function () { if (!document.hidden) poll(); }, 15000);
    document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
})();

/* ---------- Full-screen collection code with QR ----------
   <button data-show-code="FTC-..." data-item="Water bottle" data-point="Library Counter" data-sid="2024..."> */
(function () {
    'use strict';
    var box = document.getElementById('codeScreen');
    if (!box) return;
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
    function close() { box.classList.remove('open'); box.innerHTML = ''; }
    document.addEventListener('click', function (e) {
        var b = e.target.closest('[data-show-code]');
        if (b) {
            var code = b.getAttribute('data-show-code');
            var qr = '';
            if (typeof qrcode !== 'undefined') { var q = qrcode(0, 'M'); q.addData(code); q.make(); qr = q.createSvgTag({ cellSize: 6, margin: 1, scalable: true }); }
            box.innerHTML =
                '<div class="cs-top"><span class="cs-label">Collection code</span>' +
                '<button type="button" class="btn btn-ghost-light btn-sm" data-close-code aria-label="Close"><i class="bi bi-x-lg"></i></button></div>' +
                '<div class="cs-mid"><p class="mb-3" style="color:#C9D6E8">Show this to the staff at the counter</p>' +
                '<div class="cs-qr">' + qr + '</div><div class="cs-code">' + esc(code) + '</div>' +
                '<div class="cs-item"><strong class="d-block">' + esc(b.getAttribute('data-item')) + '</strong>' +
                '<span class="small text-muted">' + esc(b.getAttribute('data-point')) + '</span></div>' +
                '<p class="cs-note mt-3"><i class="bi bi-person-vcard me-1"></i>Bring your student card. Staff will check it matches ' + esc(b.getAttribute('data-sid')) + '.</p></div>' +
                '<p class="cs-note mb-0">Keep this code private. It works once.</p>';
            box.classList.add('open');
            return;
        }
        if (e.target.closest('[data-close-code]')) close();
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') close(); });
})();

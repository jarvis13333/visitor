/**
 * Entrance QR scanner: scan the entrance QR code, then redirect to show the check-in form.
 * Used on checkin.php when visitor has not yet "scanned" (no session).
 */
(function() {
  var readerEl = document.getElementById('entranceReader');
  var btnStart = document.getElementById('btnStartEntranceScan');
  var statusEl = document.getElementById('entranceScanStatus');
  if (!readerEl) return;

  var scanner = null;
  var token = (window.CHECKIN_ENTRANCE_TOKEN || 'entrance').trim();
  var baseUrl = (window.CHECKIN_PAGE_URL || '').replace(/\/$/, '');
  var langQ = (window.CHECKIN_LANG || '') ? '&lang=' + window.CHECKIN_LANG : '';

  function acceptAndRedirect(decodedText) {
    var t = (decodedText || '').trim();
    var go = null;
    if (t === token) {
      go = baseUrl + '?e=' + encodeURIComponent(token) + langQ;
    } else if (t.indexOf('checkin.php') !== -1 && t.indexOf('e=') !== -1) {
      var match = t.match(/e=([^&\s#]+)/);
      if (match && match[1] === token) go = baseUrl + '?e=' + encodeURIComponent(token) + langQ;
      else go = t;
    }
    if (go) {
      if (statusEl) statusEl.textContent = '✓';
      window.location.href = go;
    }
  }

  function startCamera() {
    if (scanner && scanner.isScanning()) return;
    if (!window.Html5Qrcode) {
      if (statusEl) statusEl.textContent = 'QR library not loaded.';
      return;
    }
    if (statusEl) statusEl.textContent = 'Starting camera...';
    scanner = new Html5Qrcode('entranceReader');
    var config = { fps: 8, qrbox: { width: 220, height: 220 } };
    scanner.start(
      { facingMode: 'environment' },
      config,
      function(decodedText) { acceptAndRedirect(decodedText); },
      function() {}
    ).then(function() {
      if (statusEl) statusEl.textContent = 'Point at the entrance QR code.';
      if (btnStart) btnStart.textContent = 'Camera on';
    }).catch(function(err) {
      if (statusEl) statusEl.textContent = (err && err.message) ? err.message : 'Camera error.';
    });
  }

  if (btnStart) btnStart.addEventListener('click', startCamera);
  startCamera();
})();

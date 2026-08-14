/**
 * QR Scanner - uses html5-qrcode, sends token to scan_process.php
 */
(function() {
  var scanner = null;
  var lastScanned = '';
  var cooldownMs = 2500;
  var lastScanTime = 0;

  var readerEl = document.getElementById('reader');
  var resultEl = document.getElementById('scanResult');
  var btnStart = document.getElementById('btnStart');
  var btnStop = document.getElementById('btnStop');

  function showResult(success, message, data) {
    resultEl.className = 'card-body scan-result ' + (success ? 'scan-success' : 'scan-error');
    var html = '<p class="mb-1"><strong>' + (success ? '✓ ' : '') + escapeHtml(message) + '</strong></p>';
    if (data && data.visitor) {
      html += '<p class="mb-0 small">' + escapeHtml(data.visitor.full_name || '') + (data.visitor.company ? ' · ' + escapeHtml(data.visitor.company) : '') + '</p>';
    }
    resultEl.innerHTML = html;
    if (success && typeof window.playSuccessBeep === 'function') {
      window.playSuccessBeep();
    }
  }

  function escapeHtml(s) {
    if (s == null) return '';
    var div = document.createElement('div');
    div.textContent = s;
    return div.innerHTML;
  }

  function processScan(decodedText) {
    var now = Date.now();
    if (decodedText === lastScanned && (now - lastScanTime) < cooldownMs) return;
    lastScanned = decodedText;
    lastScanTime = now;

    resultEl.className = 'card-body scan-result';
    resultEl.innerHTML = '<p class="text-muted mb-0">Processing...</p>';

    var apiUrl = (window.APP_URL || '') + '/scan_process.php';
    fetch(apiUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      body: JSON.stringify({ token: decodedText })
    })
      .then(function(r) { return r.json(); })
      .then(function(res) {
        showResult(res.success, res.message || (res.success ? 'OK' : 'Error'), res);
      })
      .catch(function() {
        showResult(false, 'Network error. Please try again.');
      });
  }

  function startCamera() {
    if (scanner && scanner.isScanning()) return;
    if (!readerEl) return;
    resultEl.innerHTML = '<p class="text-muted mb-0">' + (window.SCAN_HINT || 'Point the camera at the visitor QR code.') + '</p>';
    resultEl.className = 'card-body scan-result';

    var config = { fps: 10, qrbox: { width: 250, height: 250 } };
    if (!window.Html5Qrcode) {
      resultEl.innerHTML = '<p class="text-danger">QR library not loaded.</p>';
      return;
    }
    scanner = new Html5Qrcode('reader');
    scanner.start(
      { facingMode: 'environment' },
      config,
      function(decodedText) { processScan(decodedText); },
      function() {}
    ).then(function() {
      if (btnStart) btnStart.style.display = 'none';
      if (btnStop) btnStop.style.display = 'inline-block';
    }).catch(function(err) {
      resultEl.innerHTML = '<p class="text-danger">Camera error: ' + escapeHtml(err && err.message ? err.message : 'Permission or not available') + '</p>';
    });
  }

  function stopCamera() {
    if (scanner) {
      scanner.stop().then(function() {
        if (btnStart) btnStart.style.display = 'inline-block';
        if (btnStop) btnStop.style.display = 'none';
      }).catch(function() {});
    }
  }

  if (btnStart) btnStart.addEventListener('click', startCamera);
  if (btnStop) btnStop.addEventListener('click', stopCamera);

  // Optional: play a short beep on success (user can add Audio)
  window.playSuccessBeep = function() {
    try {
      var ctx = new (window.AudioContext || window.webkitAudioContext)();
      var osc = ctx.createOscillator();
      var gain = ctx.createGain();
      osc.connect(gain);
      gain.connect(ctx.destination);
      osc.frequency.value = 800;
      gain.gain.setValueAtTime(0.3, ctx.currentTime);
      gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.15);
      osc.start(ctx.currentTime);
      osc.stop(ctx.currentTime + 0.15);
    } catch (e) {}
  };

  // Auto-start camera when page loads (optional)
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
      setTimeout(startCamera, 300);
    });
  } else {
    setTimeout(startCamera, 300);
  }
})();

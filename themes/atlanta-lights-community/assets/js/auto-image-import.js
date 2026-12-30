/* Admin-only progressive Media Library importer; reload-safe and idempotent. */
(function () {
  'use strict';
  if (typeof CLA_IMAGE_IMPORT === 'undefined') return;
  var notice = document.getElementById('cla-image-import-notice');
  var status = document.getElementById('cla-image-import-status');
  var button = document.getElementById('cla-image-import-retry');
  var busy = false;
  var stopped = false;
  function label(message, failed) {
    if (status) status.textContent = message;
    if (notice) {
      notice.classList.toggle('notice-error', !!failed);
      notice.classList.toggle('notice-info', !failed);
    }
  }
  function next() {
    if (busy || stopped) return;
    busy = true;
    var runNext = false;
    if (button) button.disabled = true;
    var body = new URLSearchParams({ action: 'cla_import_next_photo', nonce: CLA_IMAGE_IMPORT.nonce });
    fetch(CLA_IMAGE_IMPORT.url, {method:'POST', credentials:'same-origin', headers:{'Content-Type':'application/x-www-form-urlencoded; charset=UTF-8'}, body:body.toString()})
      .then(function (response) { return response.json(); })
      .then(function (json) {
        if (!json.success) throw new Error(json.data && json.data.message ? json.data.message : 'Media upload was not successful.');
        var p = json.data;
        if (p.complete) {
          label('Success: all ' + p.total + ' images are in the Media Library, assigned to their website sections, and their bundled theme copies were removed.', false);
          if (button) button.style.display = 'none';
          stopped = true;
          return;
        }
        label('Importing new images: ' + p.ready + ' / ' + p.total + ' verified in the Media Library. Bundled files remaining: ' + p.pending_files + '.', false);
        runNext = true;
      })
      .catch(function (error) {
        stopped = true;
        label('Import paused: ' + error.message + ' Use Resume / Retry after resolving the problem.', true);
      })
      .finally(function () {
        busy = false;
        if (button) button.disabled = false;
        if (runNext && !stopped) next();
      });
  }
  if (button) button.addEventListener('click', function () { stopped = false; next(); });
  next();
})();

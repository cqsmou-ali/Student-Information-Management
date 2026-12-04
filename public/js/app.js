// No inline scripts, so the Content-Security-Policy stays strict.
(function () {
  // Mobile sidebar toggle
  var btn = document.getElementById('menuToggle');
  var bar = document.getElementById('sidebar');
  if (btn && bar) {
    btn.addEventListener('click', function () {
      var open = bar.classList.toggle('open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }
  // Show / hide password buttons
  document.querySelectorAll('.pw-toggle').forEach(function (b) {
    b.addEventListener('click', function () {
      var input = document.getElementById(b.getAttribute('data-target'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      b.textContent = show ? 'Hide' : 'Show';
      b.setAttribute('aria-label', (show ? 'Hide' : 'Show') + ' password');
    });
  });
  // Print buttons (no inline onclick because of the CSP)
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });

  // Fetch a stored hash only after an Admin explicitly opens a row's reveal control.
  document.querySelectorAll('[data-password-hash-toggle]').forEach(function (button) {
    button.addEventListener('click', async function () {
      var cell = button.closest('td');
      var value = cell && cell.querySelector('[data-password-hash]');
      var mask = cell && cell.querySelector('[data-password-mask]');
      var eye = button.querySelector('[data-eye-open]');
      var eyeOff = button.querySelector('[data-eye-closed]');
      if (!value || !mask) return;

      if (button.getAttribute('aria-pressed') === 'true') {
        value.textContent = '';
        value.hidden = true;
        mask.hidden = false;
        cell.classList.remove('is-revealed');
        if (eye) eye.hidden = false;
        if (eyeOff) eyeOff.hidden = true;
        button.setAttribute('aria-pressed', 'false');
        button.setAttribute('aria-label', 'Reveal stored password hash');
        return;
      }

      var csrf = document.querySelector('meta[name="csrf-token"]');
      button.disabled = true;
      try {
        var response = await fetch(button.getAttribute('data-password-hash-url'), {
          method: 'POST',
          credentials: 'same-origin',
          cache: 'no-store',
          headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf ? csrf.content : ''
          }
        });
        if (!response.ok) throw new Error('Password hash request failed');
        var data = await response.json();
        if (!data || typeof data.hash !== 'string' || data.hash === '') {
          throw new Error('Password hash response was invalid');
        }
        value.textContent = data.hash;
        value.hidden = false;
        mask.hidden = true;
        cell.classList.add('is-revealed');
        if (eye) eye.hidden = true;
        if (eyeOff) eyeOff.hidden = false;
        button.setAttribute('aria-pressed', 'true');
        button.setAttribute('aria-label', 'Hide stored password hash');
      } catch (_) {
        button.setAttribute('aria-label', 'Unable to retrieve stored password hash');
      } finally {
        button.disabled = false;
      }
    });
  });

  // Admin enrollment forms use the database-backed section list, filtered by both selectors.
  document.querySelectorAll('[data-dependent-sections]').forEach(function (sectionSelect) {
    var form = sectionSelect.closest('form');
    var courseSelect = form && form.querySelector('[name="course_id"]');
    var yearSelect = form && form.querySelector('[name="year_level_id"]');
    if (!courseSelect || !yearSelect) return;

    var sections;
    try { sections = JSON.parse(sectionSelect.getAttribute('data-dependent-sections')); }
    catch (_) { return; }

    function refreshSections(reset) {
      var courseId = courseSelect.value;
      var yearLevelId = yearSelect.value;
      var selected = reset ? '' : sectionSelect.value;
      var matches = sections.filter(function (section) {
        return section.course_id === courseId && section.year_level_id === yearLevelId;
      });
      sectionSelect.replaceChildren();
      var placeholder = document.createElement('option');
      placeholder.value = '';
      placeholder.textContent = !courseId || !yearLevelId
        ? 'Select a course and year level first'
        : (matches.length ? 'Select a section' : 'No matching sections available');
      sectionSelect.appendChild(placeholder);
      matches.forEach(function (section) {
        var option = document.createElement('option');
        option.value = section.id;
        option.textContent = section.label;
        option.selected = section.id === selected;
        sectionSelect.appendChild(option);
      });
      sectionSelect.disabled = !courseId || !yearLevelId;
    }

    courseSelect.addEventListener('change', function () { refreshSections(true); });
    yearSelect.addEventListener('change', function () { refreshSections(true); });
    refreshSections(false);
  });

  // Revalidate a student page if a browser restores it from its back/forward cache.
  window.addEventListener('pageshow', function (event) {
    if (event.persisted && document.body.classList.contains('with-sidebar')) {
      window.location.reload();
    }
  });
})();

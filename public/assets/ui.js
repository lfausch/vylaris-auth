/* Auth-UI: Theme, Schublade, Schnellsuche, Bestätigungsdialog, Formular-Komfort. Kein Inline-Code (CSP). Keine Klick-Animationen. */
(function () {
  'use strict';
  var root = document.documentElement;
  root.classList.add('js');

  // Theme: dark (Standard) | light | system. Wird sofort angewendet (Skript im <head>), damit nichts flackert.
  function resolve(pref) {
    if (pref === 'system') {
      return window.matchMedia && window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'dark';
    }
    return pref === 'light' ? 'light' : 'dark';
  }
  function applyTheme() { root.setAttribute('data-theme', resolve(root.getAttribute('data-theme-pref'))); }
  applyTheme();
  if (window.matchMedia) {
    var mq = window.matchMedia('(prefers-color-scheme: light)');
    var onChange = function () { if (root.getAttribute('data-theme-pref') === 'system') { applyTheme(); } };
    if (mq.addEventListener) { mq.addEventListener('change', onChange); }
  }
  function saveTheme(v) {
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = 'vtheme=' + v + '; Path=/; Max-Age=31536000; SameSite=Lax' + secure;
  }

  document.addEventListener('DOMContentLoaded', function () {
    // Hell/Dunkel-Umschalter
    document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
        root.setAttribute('data-theme-pref', next);
        root.setAttribute('data-theme', next);
        saveTheme(next);
      });
    });

    // Passwort-Felder: "Passwort anzeigen"-Knopf (nur Anzeige im Browser, nichts wird gesendet oder gespeichert).
    var LAYOUT = /^(w-|min-w-|max-w-|flex$|flex-|grow|shrink|basis-|col-|mt-|mb-|ml-|mr-|my-|mx-|m-)/;
    document.querySelectorAll('input[type="password"]:not([data-no-toggle])').forEach(function (input) {
      if (input.parentNode.classList.contains('pw-wrap')) { return; }
      var wrap = document.createElement('span');
      wrap.className = 'pw-wrap';
      // Layout-Klassen (Breite/Abstand) wandern auf den Container, damit das Feld in Zeilen und Gittern unverändert passt.
      Array.prototype.slice.call(input.classList).forEach(function (c) {
        if (LAYOUT.test(c)) { wrap.classList.add(c); input.classList.remove(c); }
      });
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'pw-toggle';
      btn.setAttribute('aria-pressed', 'false');
      btn.setAttribute('aria-label', 'Passwort anzeigen');
      btn.title = 'Passwort anzeigen';
      var icon = document.createElement('i');
      icon.className = 'bx bx-show';
      icon.setAttribute('aria-hidden', 'true');
      btn.appendChild(icon);
      input.parentNode.insertBefore(wrap, input);
      wrap.appendChild(input);
      wrap.appendChild(btn);
      function set(show) {
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        var label = show ? 'Passwort verbergen' : 'Passwort anzeigen';
        btn.setAttribute('aria-label', label);
        btn.title = label;
        icon.className = 'bx ' + (show ? 'bx-hide' : 'bx-show');
      }
      btn.addEventListener('click', function () {
        set(input.type === 'password');
        input.focus();
      });
      // Nie sichtbar stehen lassen: beim Absenden und beim Verlassen/Zurückkehren (Seiten-Cache) wieder verbergen.
      if (input.form) { input.form.addEventListener('submit', function () { set(false); }); }
      window.addEventListener('pagehide', function () { set(false); });
    });


    // Kopieren: <button data-copy="Text"> oder data-copy-target="#id" (Einträge zeilenweise). Speichern: data-download-target + data-download-name.
    function textOf(sel) {
      var el = document.querySelector(sel);
      if (!el) { return ''; }
      var items = el.querySelectorAll('li');
      return items.length ? Array.prototype.map.call(items, function (li) { return li.textContent.trim(); }).join('\n') : el.textContent.trim();
    }
    function flash(btn, text) {
      var old = btn.innerHTML;
      btn.textContent = text;
      window.setTimeout(function () { btn.innerHTML = old; }, 1600);
    }
    document.querySelectorAll('[data-copy], [data-copy-target]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var text = btn.hasAttribute('data-copy') ? btn.getAttribute('data-copy') : textOf(btn.getAttribute('data-copy-target'));
        function fallback() {
          var ta = document.createElement('textarea');
          ta.value = text; ta.setAttribute('readonly', ''); ta.className = 'sr-only';
          document.body.appendChild(ta); ta.select();
          var ok = false;
          try { ok = document.execCommand('copy'); } catch (err) { ok = false; }
          document.body.removeChild(ta);
          flash(btn, ok ? 'Kopiert' : 'Nicht möglich');
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(function () { flash(btn, 'Kopiert'); }, fallback);
        } else { fallback(); }
      });
    });
    document.querySelectorAll('[data-download-target]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var blob = new Blob([textOf(btn.getAttribute('data-download-target')) + '\n'], { type: 'text/plain;charset=utf-8' });
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = btn.getAttribute('data-download-name') || 'download.txt';
        document.body.appendChild(a); a.click(); document.body.removeChild(a);
        window.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        flash(btn, 'Gespeichert');
      });
    });

    // Passwortstärke: reine Anzeige im Browser (Eingabe wird nirgends hin gesendet). Die verbindlichen Regeln prüft der Server.
    var COMMON = ['password', 'passwort', 'qwertz', 'qwerty', '123456', 'abcdef', 'letmein', 'welcome', 'admin', 'iloveyou', 'vylaris'];
    function strength(pw) {
      if (!pw) { return { s: -1, label: '' }; }
      var score = 0;
      var classes = (/[a-zäöü]/.test(pw) ? 1 : 0) + (/[A-ZÄÖÜ]/.test(pw) ? 1 : 0) + (/[0-9]/.test(pw) ? 1 : 0) + (/[^A-Za-z0-9äöüÄÖÜ]/.test(pw) ? 1 : 0);
      if (pw.length >= 12) { score++; }
      if (pw.length >= 16) { score++; }
      if (pw.length >= 20) { score++; }
      if (classes >= 3) { score++; }
      var low = pw.toLowerCase();
      var weak = COMMON.some(function (c) { return low.indexOf(c) !== -1; }) || /^(.)\1+$/.test(pw) || /(.)\1{3,}/.test(pw) || new Set(pw.split('')).size < 6;
      if (weak) { score = Math.min(score, 1); }
      if (pw.length < 12) { score = Math.min(score, 0); }
      score = Math.max(0, Math.min(4, score));
      return { s: score, label: ['Zu schwach', 'Schwach', 'Okay', 'Gut', 'Sehr stark'][score] };
    }
    document.querySelectorAll('input[data-strength]').forEach(function (input) {
      var host = input.parentNode.classList.contains('pw-wrap') ? input.parentNode : input;
      var meter = document.createElement('div');
      meter.className = 'pw-meter';
      meter.setAttribute('aria-live', 'polite');
      meter.hidden = true;
      var bar = document.createElement('span');
      bar.className = 'pw-meter-bar';
      var text = document.createElement('span');
      text.className = 'pw-meter-text';
      meter.appendChild(bar);
      meter.appendChild(text);
      host.parentNode.insertBefore(meter, host.nextSibling);
      var rules = [
        ['Mindestens 12 Zeichen', function (v) { return v.length >= 12; }],
        ['Groß- und Kleinbuchstaben', function (v) { return /[a-zäöü]/.test(v) && /[A-ZÄÖÜ]/.test(v); }],
        ['Eine Ziffer', function (v) { return /[0-9]/.test(v); }],
        ['Ein Sonderzeichen oder Leerzeichen', function (v) { return /[^A-Za-z0-9äöüÄÖÜ]/.test(v); }],
        ['Keine einfachen Muster oder Wiederholungen', function (v) { var l = v.toLowerCase(); return v.length > 0 && !COMMON.some(function (c) { return l.indexOf(c) !== -1; }) && !/(.)\1{3,}/.test(v); }]
      ];
      var list = document.createElement('ul');
      list.className = 'pw-rules';
      list.hidden = true;
      var items = rules.map(function (r) {
        var li = document.createElement('li');
        var ic = document.createElement('i');
        ic.className = 'bx bx-circle';
        ic.setAttribute('aria-hidden', 'true');
        li.appendChild(ic);
        li.appendChild(document.createTextNode(r[0]));
        list.appendChild(li);
        return { li: li, ic: ic, test: r[1] };
      });
      meter.parentNode.insertBefore(list, meter.nextSibling);
      input.addEventListener('input', function () {
        list.hidden = input.value === '';
        items.forEach(function (it) {
          var ok = it.test(input.value);
          it.li.classList.toggle('ok', ok);
          it.ic.className = ok ? 'bx bxs-check-circle' : 'bx bx-circle';
        });
      });
      input.addEventListener('input', function () {
        var r = strength(input.value);
        meter.hidden = r.s < 0;
        if (r.s < 0) { return; }
        meter.className = 'pw-meter s' + r.s;
        text.textContent = (input.value.length < 12 ? 'Mindestens 12 Zeichen · ' : '') + r.label;
      });
    });

    // Assistent: Formular mit Schritten (fieldset.wiz-step) -> eine Seite pro Schritt, Prüfung je Schritt, Zusammenfassung.
    // Ohne JavaScript sind alle Schritte sichtbar und das Formular funktioniert unverändert.
    document.querySelectorAll('form[data-wizard]').forEach(function (form) {
      var steps = Array.prototype.slice.call(form.querySelectorAll('fieldset.wiz-step'));
      var submit = form.querySelector('.wiz-submit');
      var nav = form.querySelector('.wiz-nav');
      if (steps.length < 2 || !submit || !nav) { return; }
      form.noValidate = true; // geprüft wird schrittweise per Skript (versteckte Felder lassen sich nicht fokussieren)
      var idx = 0;
      var progress = document.createElement('ol');
      progress.className = 'wiz-steps';
      progress.setAttribute('aria-label', 'Fortschritt');
      var dots = steps.map(function (s, i) {
        var li = document.createElement('li');
        li.className = 'wiz-dot';
        var num = document.createElement('span');
        num.className = 'wiz-num';
        num.textContent = String(i + 1);
        li.appendChild(num);
        li.appendChild(document.createTextNode(' ' + (s.getAttribute('data-step') || 'Schritt ' + (i + 1))));
        progress.appendChild(li);
        return li;
      });
      form.insertBefore(progress, steps[0]);
      var back = document.createElement('button');
      back.type = 'button';
      back.className = 'btn btn-secondary';
      back.textContent = 'Zurück';
      var next = document.createElement('button');
      next.type = 'button';
      next.className = 'btn btn-primary';
      next.textContent = 'Weiter';
      nav.insertBefore(back, nav.firstChild);
      nav.insertBefore(next, submit);

      function fields(step) { return Array.prototype.slice.call(step.querySelectorAll('input, select, textarea')); }
      function valid(step) {
        var f = fields(step);
        for (var i = 0; i < f.length; i++) {
          if (!f[i].checkValidity()) { f[i].reportValidity(); return false; }
        }
        return true;
      }
      function summarize(step) {
        var dl = step.querySelector('[data-wizard-summary]');
        if (!dl) { return; }
        while (dl.firstChild) { dl.removeChild(dl.firstChild); }
        form.querySelectorAll('[data-label]').forEach(function (f) {
          var v;
          if (f.type === 'checkbox') { v = f.checked ? 'ja' : 'nein'; }
          else if (f.tagName === 'SELECT') { v = f.options[f.selectedIndex] ? f.options[f.selectedIndex].text : ''; }
          else if (f.type === 'password' || f.hasAttribute('data-secret')) { v = f.value ? '••••••••' : '–'; }
          else { v = f.value.trim() === '' ? '–' : f.value.trim(); }
          var dt = document.createElement('dt');
          dt.textContent = f.getAttribute('data-label');
          var dd = document.createElement('dd');
          dd.textContent = v;
          dl.appendChild(dt);
          dl.appendChild(dd);
        });
      }
      function show(i) {
        idx = i;
        steps.forEach(function (s, n) { s.hidden = n !== i; });
        dots.forEach(function (d, n) {
          d.classList.toggle('current', n === i);
          d.classList.toggle('done', n < i);
          if (n === i) { d.setAttribute('aria-current', 'step'); } else { d.removeAttribute('aria-current'); }
        });
        var last = i === steps.length - 1;
        if (steps[i].hasAttribute('data-summary')) { summarize(steps[i]); }
        back.hidden = i === 0;
        next.hidden = last;
        submit.hidden = !last;
        var first = fields(steps[i])[0];
        if (first && !last) { first.focus(); }
      }
      next.addEventListener('click', function () { if (valid(steps[idx])) { show(idx + 1); } });
      back.addEventListener('click', function () { show(idx - 1); });
      // Enter springt zum nächsten Schritt statt vorzeitig abzusenden.
      form.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' && idx < steps.length - 1 && ev.target.tagName !== 'TEXTAREA' && ev.target.tagName !== 'BUTTON') {
          ev.preventDefault();
          next.click();
        }
      });
      // Beim Absenden alle Schritte prüfen; bei einem Fehler dorthin springen.
      form.addEventListener('submit', function (ev) {
        for (var i = 0; i < steps.length; i++) {
          if (!valid(steps[i])) { ev.preventDefault(); show(i); valid(steps[i]); return; }
        }
      });
      show(0);
    });

    // ---- Mobile Schublade
    var scrim = document.querySelector('.scrim');
    var opener = document.querySelector('[data-nav-open]');
    function drawer(open) {
      root.classList.toggle('nav-open', open);
      if (scrim) { scrim.hidden = !open; }
      if (opener) { opener.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    if (opener) { opener.addEventListener('click', function () { drawer(true); }); }
    document.querySelectorAll('[data-nav-close]').forEach(function (b) { b.addEventListener('click', function () { drawer(false); }); });
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape' && root.classList.contains('nav-open')) { drawer(false); if (opener) { opener.focus(); } }
    });
    if (window.matchMedia) {
      var wide = window.matchMedia('(min-width: 1024px)');
      if (wide.addEventListener) { wide.addEventListener('change', function () { if (wide.matches) { drawer(false); } }); }
    }

    // ---- Dialoge (nativ <dialog>; ohne Unterstützung fällt alles auf window.confirm zurück)
    var canDialog = typeof HTMLDialogElement === 'function';
    function el(tag, cls, text) {
      var n = document.createElement(tag);
      if (cls) { n.className = cls; }
      if (text) { n.textContent = text; }
      return n;
    }
    function ask(message, danger, done) {
      if (!canDialog) { done(window.confirm(message)); return; }
      var d = el('dialog', 'dlg');
      d.setAttribute('aria-label', 'Bestätigung');
      var body = el('div', 'dlg-body');
      var ic = el('span', 'dlg-icon');
      var i = el('i', 'bx bx-error');
      i.setAttribute('aria-hidden', 'true');
      ic.appendChild(i);
      body.appendChild(ic);
      body.appendChild(el('p', 'text-sm leading-relaxed', message));
      var acts = el('div', 'dlg-actions');
      var no = el('button', 'btn btn-secondary', 'Abbrechen');
      no.type = 'button';
      var yes = el('button', 'btn ' + (danger ? 'btn-danger' : 'btn-primary'), 'Bestätigen');
      yes.type = 'button';
      acts.appendChild(no);
      acts.appendChild(yes);
      d.appendChild(body);
      d.appendChild(acts);
      document.body.appendChild(d);
      var result = false;
      yes.addEventListener('click', function () { result = true; d.close(); });
      no.addEventListener('click', function () { d.close(); });
      d.addEventListener('close', function () { document.body.removeChild(d); done(result); });
      d.showModal();
      no.focus();
    }
    var confirmed = null;
    document.addEventListener('submit', function (ev) {
      var btn = ev.submitter;
      var msg = (btn && btn.getAttribute('data-confirm')) || ev.target.getAttribute('data-confirm');
      if (!msg || confirmed === ev.target) { return; }
      ev.preventDefault();
      var form = ev.target;
      var danger = !btn || !btn.classList.contains('btn-primary');
      ask(msg, danger, function (ok) {
        if (!ok) { return; }
        confirmed = form;
        if (form.requestSubmit) { form.requestSubmit(btn || undefined); } else { form.submit(); }
        confirmed = null;
      });
    }, true);

    // ---- Doppeltes Absenden verhindern, Ladezustand zeigen
    document.addEventListener('submit', function (ev) {
      if (ev.defaultPrevented) { return; }
      var form = ev.target;
      if (form.getAttribute('data-busy') === '1') { ev.preventDefault(); return; }
      form.setAttribute('data-busy', '1');
      if (ev.submitter && ev.submitter.classList.contains('btn')) { ev.submitter.classList.add('is-loading'); }
    });
    window.addEventListener('pageshow', function () {
      document.querySelectorAll('form[data-busy]').forEach(function (f) { f.removeAttribute('data-busy'); });
      document.querySelectorAll('.btn.is-loading').forEach(function (b) { b.classList.remove('is-loading'); });
    });

    // ---- Hinweise: Erfolgsmeldungen als Toast, alle Hinweise schließbar (data-keep = dauerhaft, data-dismiss-key = Schließen merken)
    var toasts = null;
    function remember(key) { try { window.localStorage.setItem('dismiss:' + key, '1'); } catch (err) { /* ignorieren */ } }
    function dismissed(key) { try { return window.localStorage.getItem('dismiss:' + key) === '1'; } catch (err) { return false; } }
    function toastHost() {
      if (!toasts) {
        toasts = el('div', 'toasts');
        toasts.setAttribute('aria-live', 'polite');
        document.body.appendChild(toasts);
      }
      return toasts;
    }
    // Blendet einen Toast nach ms aus; die Restzeit steht still, solange Maus oder Fokus darauf sind. Zeigt die Restzeit als Balken.
    function autoHide(node, ms, remove) {
      var left = ms, started = 0, timer = null;
      var bar = el('span', 'toast-bar');
      bar.setAttribute('aria-hidden', 'true');
      bar.style.setProperty('--toast-ms', ms + 'ms');
      node.appendChild(bar);
      function hide() { node.hidden = true; if (remove && node.parentNode) { node.parentNode.removeChild(node); } }
      function run() { started = Date.now(); timer = window.setTimeout(hide, Math.max(300, left)); }
      function pause() { window.clearTimeout(timer); left -= Date.now() - started; }
      node.addEventListener('mouseenter', pause);
      node.addEventListener('mouseleave', run);
      node.addEventListener('focusin', pause);
      node.addEventListener('focusout', run);
      run();
    }
    // Öffentliche Mini-API für Rückmeldungen aus Skripten: VylarisUI.toast('Text', 'ok' | 'err' | 'info', Dauer in ms; 0 = bleibt)
    function showToast(text, kind, ms) {
      var host = toastHost();
      while (host.children.length >= 4) { host.removeChild(host.firstChild); }
      var k = kind === 'err' ? 'err' : kind === 'info' ? 'info' : 'ok';
      var n = el('div', 'alert toast ' + (k === 'ok' ? 'alert-ok' : k === 'err' ? 'toast-err' : 'toast-info'));
      n.setAttribute('role', k === 'err' ? 'alert' : 'status');
      var ic = el('i', 'bx ' + (k === 'ok' ? 'bx-check-circle' : k === 'err' ? 'bx-error-circle' : 'bx-info-circle') + ' mt-0.5');
      ic.setAttribute('aria-hidden', 'true');
      n.appendChild(ic);
      n.appendChild(el('span', '', text));
      var x = el('button', 'alert-x');
      x.type = 'button';
      x.setAttribute('aria-label', 'Meldung schließen');
      var xi = el('i', 'bx bx-x');
      xi.setAttribute('aria-hidden', 'true');
      x.appendChild(xi);
      x.addEventListener('click', function () { if (n.parentNode) { n.parentNode.removeChild(n); } });
      n.appendChild(x);
      host.appendChild(n);
      if (ms !== 0) { autoHide(n, ms || (k === 'err' ? 9000 : 5000), true); }
      return n;
    }
    window.VylarisUI = { toast: showToast };
    document.querySelectorAll('main .alert').forEach(function (a) {
      var key = a.getAttribute('data-dismiss-key');
      if (key && dismissed(key)) { a.hidden = true; return; }
      var x = el('button', 'alert-x');
      x.type = 'button';
      x.setAttribute('aria-label', 'Hinweis schließen');
      var xi = el('i', 'bx bx-x');
      xi.setAttribute('aria-hidden', 'true');
      x.appendChild(xi);
      x.addEventListener('click', function () { a.hidden = true; if (key) { remember(key); } });
      a.appendChild(x);
      if (a.classList.contains('alert-ok') && !a.hasAttribute('data-keep') && a.getAttribute('role') === 'status') {
        a.classList.add('toast');
        toastHost().appendChild(a);
        autoHide(a, 7000, false);
      }
    });

    // ---- Zeitstempel in Ortszeit (<time class="ts" datetime="…Z">; ohne JS bleibt die UTC-Angabe stehen)
    var fmt = null, rtf = null;
    var lang = document.documentElement.lang === 'en' ? 'en-GB' : 'de-CH';
    try { fmt = new Intl.DateTimeFormat(lang, { dateStyle: 'medium', timeStyle: 'short' }); } catch (err) { fmt = null; }
    try { rtf = new Intl.RelativeTimeFormat(lang, { numeric: 'auto' }); } catch (err) { rtf = null; }
    // Relativ ("vor 5 Minuten") bis 7 Tage, außerhalb von Datentabellen; sonst absolute Ortszeit. Tooltip: absolute Ortszeit und UTC.
    function relative(d) {
      var s = (d.getTime() - Date.now()) / 1000, a = Math.abs(s);
      if (!rtf || a >= 604800) { return null; }
      if (a < 60) { return rtf.format(0, 'second'); }
      if (a < 3600) { return rtf.format(Math.round(s / 60), 'minute'); }
      if (a < 86400) { return rtf.format(Math.round(s / 3600), 'hour'); }
      return rtf.format(Math.round(s / 86400), 'day');
    }
    var relTimes = [];
    if (fmt) {
      document.querySelectorAll('time.ts[datetime]').forEach(function (t) {
        var d = new Date(t.getAttribute('datetime'));
        if (isNaN(d.getTime())) { return; }
        var abs = fmt.format(d);
        t.textContent = abs;
        t.title = abs + ' (lokal) · ' + t.getAttribute('datetime').replace('T', ' ').replace('Z', '') + ' UTC';
        if (!t.closest('.table-wrap') && relative(d)) {
          relTimes.push({ node: t, date: d });
          t.textContent = relative(d);
        }
      });
      if (relTimes.length) {
        window.setInterval(function () { relTimes.forEach(function (r) { var v = relative(r.date); r.node.textContent = v === null ? fmt.format(r.date) : v; }); }, 60000);
      }
    }

    // ---- Sammelauswahl in Tabellen (form[data-bulk])
    document.querySelectorAll('form[data-bulk]').forEach(function (form) {
      var rows = function () { return Array.prototype.slice.call(form.querySelectorAll('[data-select-row]')); };
      var all = form.querySelector('[data-select-all]');
      var count = form.querySelector('[data-bulk-count]');
      var go = form.querySelector('[data-bulk-submit]');
      function refresh() {
        var n = rows().filter(function (c) { return c.checked; }).length;
        if (count) { count.textContent = String(n); }
        if (go) { go.disabled = n === 0; }
        if (all) { all.checked = n > 0 && n === rows().length; all.indeterminate = n > 0 && n < rows().length; }
      }
      if (all) { all.addEventListener('change', function () { rows().forEach(function (c) { c.checked = all.checked; }); refresh(); }); }
      form.addEventListener('change', function (e) { if (e.target.hasAttribute('data-select-row')) { refresh(); } });
      refresh();
    });

    // ---- Tabellen als Karten (Mobil): Beschriftung aus der Kopfzeile
    document.querySelectorAll('.table-wrap table').forEach(function (t) {
      var heads = Array.prototype.map.call(t.querySelectorAll('thead th'), function (th) { return th.textContent.trim(); });
      t.querySelectorAll('tbody tr').forEach(function (tr) {
        Array.prototype.forEach.call(tr.children, function (td, i) { if (!td.hasAttribute('data-label')) { td.setAttribute('data-label', heads[i] || ''); } });
      });
    });

    // ---- Branding-Live-Vorschau
    var pv = document.querySelector('[data-brand-preview]');
    if (pv) {
      var data = {};
      try { data = JSON.parse(pv.getAttribute('data-preview') || '{}'); } catch (err) { data = {}; }
      var form = pv.closest('form');
      var field = function (n) { return form ? form.elements[n] : null; };
      var val = function (n) { var f = field(n); return f ? f.value : ''; };
      var setText = function (sel, t) { var n = pv.querySelector(sel); if (n) { n.textContent = t; } };
      var update = function () {
        setText('[data-pv-name]', val('name'));
        setText('[data-pv-title]', val('login_title').replace('{app}', val('name')).replace('{org}', val('org')));
        setText('[data-pv-sub]', val('login_subtitle').replace('{app}', val('name')).replace('{org}', val('org')));
        setText('[data-pv-footer]', val('footer').replace('{app}', val('name')).replace('{org}', val('org')));
        var hex = val('primary_hex');
        var brand = /^#[0-9a-fA-F]{6}$/.test(hex) ? hex : (/^#[0-9a-fA-F]{6}$/.test(val('primary')) ? val('primary') : ((data.brands || {})[val('primary')] || '#4f46e5'));
        pv.style.setProperty('--pv-brand', brand);
        var r = (data.radii || {})[val('radius')];
        if (r) { pv.style.setProperty('--pv-r', r[1]); }
        var f = (data.fonts || {})[val('font')];
        if (f) { pv.style.setProperty('--pv-font', f); }
      };
      var mode = function (m) {
        pv.setAttribute('data-mode', m);
        document.querySelectorAll('[data-pv-theme]').forEach(function (b) { b.setAttribute('aria-pressed', b.getAttribute('data-pv-theme') === m ? 'true' : 'false'); });
      };
      document.querySelectorAll('[data-pv-theme]').forEach(function (b) { b.addEventListener('click', function () { mode(b.getAttribute('data-pv-theme')); }); });
      if (form) { form.addEventListener('input', update); form.addEventListener('change', update); }
      mode(root.getAttribute('data-theme') === 'dark' ? 'dark' : 'light');
      update();
    }

    // ---- Caps-Lock-Hinweis bei Passwortfeldern
    document.querySelectorAll('input[type="password"], .pw-wrap input').forEach(function (input) {
      var host = input.parentNode.classList.contains('pw-wrap') ? input.parentNode : input;
      var hint = null;
      function set(on) {
        if (on && !hint) {
          hint = el('p', 'caps-hint');
          var ci = el('i', 'bx bx-up-arrow-alt');
          ci.setAttribute('aria-hidden', 'true');
          hint.appendChild(ci);
          hint.appendChild(document.createTextNode(' Feststelltaste ist aktiv'));
          host.parentNode.insertBefore(hint, host.nextSibling);
        } else if (!on && hint) { hint.parentNode.removeChild(hint); hint = null; }
      }
      input.addEventListener('keydown', function (e) { if (e.getModifierState) { set(e.getModifierState('CapsLock')); } });
      input.addEventListener('blur', function () { set(false); });
    });

    // ---- Zahlencodes (TOTP): bei 6 Ziffern automatisch absenden
    document.querySelectorAll('input[autocomplete="one-time-code"][inputmode="numeric"]').forEach(function (input) {
      input.addEventListener('input', function () {
        var digits = input.value.replace(/\D/g, '');
        if (digits.length === 6 && input.form && !input.form.hasAttribute('data-no-autosubmit') && !/^\s*$/.test(digits)) {
          if (input.form.requestSubmit) { input.form.requestSubmit(); } else { input.form.submit(); }
        }
      });
    });

    // ---- Ungespeicherte Änderungen (Formulare mit data-dirty-guard)
    document.querySelectorAll('form[data-dirty-guard]').forEach(function (form) {
      var dirty = false;
      form.addEventListener('input', function () { dirty = true; });
      form.addEventListener('change', function () { dirty = true; });
      form.addEventListener('submit', function () { dirty = false; });
      window.addEventListener('beforeunload', function (e) { if (dirty) { e.preventDefault(); e.returnValue = ''; } });
    });

    // ---- Schnellsuche (Strg/Cmd+K oder "/"): springt zu Seiten aus der Seitenleiste
    var links = Array.prototype.slice.call(document.querySelectorAll('.sidebar .side-link')).map(function (a) {
      return { href: a.getAttribute('href'), label: a.textContent.trim(), icon: (a.querySelector('i') || {}).className || 'bx bx-link' };
    });
    if (links.length && canDialog) {
      var pal = el('dialog', 'dlg palette');
      pal.setAttribute('aria-label', 'Schnellsuche');
      var q = el('input', 'palette-input');
      q.type = 'search';
      q.placeholder = 'Seite suchen …';
      q.setAttribute('aria-label', 'Seite suchen');
      var list = el('div', 'palette-list');
      list.setAttribute('role', 'listbox');
      pal.appendChild(q);
      pal.appendChild(list);
      document.body.appendChild(pal);
      var cur = 0;
      var shown = [];
      var recents = [];
      try { recents = (JSON.parse(window.localStorage.getItem('vy:recent') || '[]') || []).filter(function (r) { return r && typeof r.href === 'string' && typeof r.label === 'string' && r.href !== window.location.pathname + window.location.search; }); } catch (err) { recents = []; }
      var recCount = 0;
      var render = function () {
        var t = q.value.trim().toLowerCase();
        var rec = t === '' ? recents.map(function (r) { return { href: r.href, label: r.label, icon: 'bx bx-history' }; }) : [];
        recCount = rec.length;
        shown = rec.concat(links.filter(function (l) { return t === '' || l.label.toLowerCase().indexOf(t) !== -1; }));
        cur = Math.min(cur, Math.max(0, shown.length - 1));
        while (list.firstChild) { list.removeChild(list.firstChild); }
        if (!shown.length) { list.appendChild(el('p', 'p-3 text-sm text-slate-500', 'Keine Treffer')); }
        shown.forEach(function (l, n) {
          if (recCount && n === 0) { var h1 = el('p', 'palette-head', 'Zuletzt besucht'); h1.setAttribute('role', 'presentation'); list.appendChild(h1); }
          if (recCount && n === recCount) { var h2 = el('p', 'palette-head', 'Alle Seiten'); h2.setAttribute('role', 'presentation'); list.appendChild(h2); }
          var a = el('a', 'palette-item' + (n === cur ? ' on' : ''));
          a.href = l.href;
          a.setAttribute('role', 'option');
          var ico = el('i', l.icon);
          ico.setAttribute('aria-hidden', 'true');
          a.appendChild(ico);
          a.appendChild(document.createTextNode(l.label));
          list.appendChild(a);
        });
      };
      var openPal = function () { q.value = ''; cur = 0; render(); pal.showModal(); q.focus(); };
      q.addEventListener('input', function () { cur = 0; render(); });
      q.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowDown') { e.preventDefault(); cur = Math.min(cur + 1, shown.length - 1); render(); }
        else if (e.key === 'ArrowUp') { e.preventDefault(); cur = Math.max(cur - 1, 0); render(); }
        else if (e.key === 'Enter' && shown[cur]) { e.preventDefault(); window.location.href = shown[cur].href; }
      });
      pal.addEventListener('click', function (e) { if (e.target === pal) { pal.close(); } });
      document.querySelectorAll('[data-palette-open]').forEach(function (b) { b.addEventListener('click', openPal); });
      document.addEventListener('keydown', function (e) {
        var tag = (e.target.tagName || '').toLowerCase();
        var typing = tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable;
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); if (!pal.open) { openPal(); } }
        else if (e.key === '/' && !typing && !pal.open) { e.preventDefault(); openPal(); }
      });
    }

    // ---- Tastaturkürzel (? zeigt die Übersicht; "g" dann Buchstabe springt zu Bereichen)
    var navLinks = {};
    document.querySelectorAll('.sidebar .side-link').forEach(function (a) { navLinks[a.getAttribute('href')] = a.getAttribute('href'); });
    var gmap = { h: ['/admin', '/account'], u: ['/admin/users'], a: ['/admin/audit'], b: ['/admin/branding'], s: ['/account/sessions', '/admin/social'], p: ['/account/privacy'], k: ['/account/mfa/passkeys', '/admin/keys'], y: ['/admin/health'] };
    var gWait = false;
    var help = null;
    function showHelp() {
      if (!canDialog) { return; }
      if (!help) {
        help = el('dialog', 'dlg');
        help.setAttribute('aria-label', 'Tastaturkürzel');
        var head = el('div', 'flex items-center justify-between border-b border-slate-100 px-5 py-3 dark:border-slate-800');
        head.appendChild(el('h2', 'text-base font-semibold', 'Tastaturkürzel'));
        var close = el('button', 'icon-btn');
        close.type = 'button';
        close.setAttribute('aria-label', 'Schließen');
        var ci = el('i', 'bx bx-x');
        close.appendChild(ci);
        close.addEventListener('click', function () { help.close(); });
        head.appendChild(close);
        help.appendChild(head);
        var rows = [['Strg/Cmd + K oder /', 'Schnellsuche'], ['?', 'Diese Übersicht'], ['g dann h', 'Zur Übersicht'], ['g dann u', 'Benutzer (Admin)'], ['g dann a', 'Audit-Log (Admin)'], ['g dann b', 'Branding (Admin)'], ['g dann y', 'Systemstatus (Admin)'], ['g dann s', 'Sitzungen bzw. Social Login'], ['g dann k', 'Passkeys bzw. Schlüssel'], ['g dann p', 'Datenschutz'], ['Esc', 'Dialog oder Menü schließen']];
        var list = el('div', 'keys-list');
        rows.forEach(function (r) {
          var row = el('div');
          row.appendChild(el('span', '', r[1]));
          row.appendChild(el('kbd', '', r[0]));
          list.appendChild(row);
        });
        help.appendChild(list);
        help.addEventListener('click', function (e) { if (e.target === help) { help.close(); } });
        document.body.appendChild(help);
      }
      if (!help.open) { help.showModal(); }
    }
    document.addEventListener('keydown', function (e) {
      var tag = (e.target.tagName || '').toLowerCase();
      if (tag === 'input' || tag === 'textarea' || tag === 'select' || e.target.isContentEditable || e.ctrlKey || e.metaKey || e.altKey) { return; }
      if (document.querySelector('dialog[open]')) { return; }
      if (gWait) {
        gWait = false;
        var cands = gmap[e.key.toLowerCase()] || [];
        for (var i = 0; i < cands.length; i++) { if (navLinks[cands[i]]) { e.preventDefault(); window.location.href = cands[i]; return; } }
        return;
      }
      if (e.key === '?') { e.preventDefault(); showHelp(); }
      else if (e.key === 'g') { gWait = true; window.setTimeout(function () { gWait = false; }, 1200); }
    });

    // ---- Seitenwechsel: unbestimmte Fortschrittsanzeige, erst wenn die Antwort länger als 200 ms dauert
    var nb = el('div', 'navbar');
    nb.setAttribute('aria-hidden', 'true');
    document.body.appendChild(nb);
    var navTimer = null, navSafety = null;
    function navStart() {
      window.clearTimeout(navTimer); window.clearTimeout(navSafety);
      navTimer = window.setTimeout(function () { nb.classList.add('on'); document.body.classList.add('is-navigating'); }, 200);
      navSafety = window.setTimeout(navStop, 15000); // Downloads (Anhang) verlassen die Seite nicht
    }
    function navStop() { window.clearTimeout(navTimer); window.clearTimeout(navSafety); nb.classList.remove('on'); document.body.classList.remove('is-navigating'); }
    document.addEventListener('click', function (e) {
      if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) { return; }
      var a = e.target.closest ? e.target.closest('a[href]') : null;
      if (!a || a.target === '_blank' || a.hasAttribute('download')) { return; }
      var u;
      try { u = new URL(a.href, window.location.href); } catch (err) { return; }
      if (u.origin !== window.location.origin || (u.pathname === window.location.pathname && u.search === window.location.search && u.hash !== '')) { return; }
      navStart();
    });
    document.addEventListener('submit', function (e) { if (!e.defaultPrevented) { navStart(); } });
    window.addEventListener('pageshow', navStop);

    // ---- Verbindung: Hinweisleiste bei Offline; Formulare werden dann nicht gesendet (Eingaben bleiben erhalten)
    var netbar = null;
    function setNet(online) {
      if (!online && !netbar) {
        netbar = el('div', 'netbar');
        netbar.setAttribute('role', 'status');
        var ni = el('i', 'bx bx-wifi-off');
        ni.setAttribute('aria-hidden', 'true');
        netbar.appendChild(ni);
        netbar.appendChild(el('span', '', 'Keine Verbindung. Änderungen werden erst gesendet, wenn Sie wieder online sind.'));
        document.body.insertBefore(netbar, document.body.firstChild);
      } else if (online && netbar) {
        document.body.removeChild(netbar);
        netbar = null;
        showToast('Verbindung wiederhergestellt.', 'ok', 4000);
      }
    }
    window.addEventListener('offline', function () { setNet(false); });
    window.addEventListener('online', function () { setNet(true); });
    if (navigator.onLine === false) { setNet(false); }
    document.addEventListener('submit', function (e) {
      if (navigator.onLine === false) {
        e.preventDefault();
        showToast('Keine Verbindung: Das Formular wurde nicht gesendet. Ihre Eingaben bleiben erhalten.', 'err', 8000);
      }
    }, true);

    // ---- Fehlerseiten: Aktionen
    document.querySelectorAll('[data-reload]').forEach(function (b) { b.addEventListener('click', function () { window.location.reload(); }); });
    document.querySelectorAll('[data-back]').forEach(function (b) {
      if (window.history.length > 1) { b.hidden = false; b.addEventListener('click', function () { window.history.back(); }); }
    });

    // ---- Nach oben (erscheint erst bei längerem Scrollen)
    var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var toTop = el('button', 'to-top');
    toTop.type = 'button';
    toTop.hidden = true;
    toTop.setAttribute('aria-label', 'Nach oben');
    var topi = el('i', 'bx bx-chevron-up');
    topi.setAttribute('aria-hidden', 'true');
    toTop.appendChild(topi);
    toTop.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });
    document.body.appendChild(toTop);
    var topTick = false;
    window.addEventListener('scroll', function () {
      if (topTick) { return; }
      topTick = true;
      window.requestAnimationFrame(function () { toTop.hidden = window.scrollY < 700; topTick = false; });
    }, { passive: true });

    // ---- Formulare: Zeichenzähler (maxlength ab 20), selbstwachsende Textfelder, Fehlerhinweis in den Blick holen
    var counterId = 0;
    document.querySelectorAll('main input[maxlength], main textarea[maxlength]').forEach(function (f) {
      var max = parseInt(f.getAttribute('maxlength'), 10);
      var type = (f.getAttribute('type') || 'text').toLowerCase();
      if (!(max >= 20) || ['text', 'search', 'url', 'email'].indexOf(type) === -1 && f.tagName !== 'TEXTAREA') { return; }
      var c = el('p', 'counter');
      c.id = 'cnt' + (++counterId);
      var host = f.closest('.pw-wrap') || f;
      host.parentNode.insertBefore(c, host.nextSibling);
      f.setAttribute('aria-describedby', ((f.getAttribute('aria-describedby') || '') + ' ' + c.id).trim());
      var upd = function () { var n = f.value.length; c.textContent = n + ' / ' + max; c.classList.toggle('warn', n >= max * 0.9); };
      f.addEventListener('input', upd);
      upd();
    });
    document.querySelectorAll('main textarea').forEach(function (t) {
      var grow = function () { t.style.height = 'auto'; t.style.height = Math.min(t.scrollHeight + 2, 420) + 'px'; };
      t.addEventListener('input', grow);
      grow();
    });
    var firstErr = document.querySelector('main .alert-err[role="alert"]');
    if (firstErr && !firstErr.closest('dialog')) {
      firstErr.scrollIntoView({ block: 'nearest' });
      if (document.activeElement === document.body) { firstErr.setAttribute('tabindex', '-1'); firstErr.focus({ preventScroll: true }); }
    }

    // ---- Tabellen: Dichte (kompakt) merken, ab 6 Zeilen
    var dense = false;
    try { dense = window.localStorage.getItem('vy:density') === 'compact'; } catch (err) { dense = false; }
    root.classList.toggle('dense', dense);
    var firstTable = document.querySelector('main .table-wrap');
    if (firstTable && firstTable.querySelectorAll('tbody tr').length >= 6) {
      var db = el('button', 'btn btn-secondary btn-sm density-btn');
      db.type = 'button';
      db.setAttribute('aria-pressed', dense ? 'true' : 'false');
      var dbi = el('i', 'bx bx-list-ul');
      dbi.setAttribute('aria-hidden', 'true');
      db.appendChild(dbi);
      db.appendChild(document.createTextNode(' Kompakt'));
      db.addEventListener('click', function () {
        dense = !dense;
        root.classList.toggle('dense', dense);
        db.setAttribute('aria-pressed', dense ? 'true' : 'false');
        try { window.localStorage.setItem('vy:density', dense ? 'compact' : 'normal'); } catch (err) { /* ignorieren */ }
      });
      firstTable.parentNode.insertBefore(db, firstTable);
    }

    // ---- Zuletzt besuchte Seiten (nur im Konsolenbereich) für die Schnellsuche
    var h1 = document.querySelector('main h1');
    if (document.querySelector('.console') && h1) {
      try {
        var here = { href: window.location.pathname + window.location.search, label: h1.textContent.trim().slice(0, 60) };
        var list0 = (JSON.parse(window.localStorage.getItem('vy:recent') || '[]') || []).filter(function (r) { return r && r.href !== here.href; });
        list0.unshift(here);
        window.localStorage.setItem('vy:recent', JSON.stringify(list0.slice(0, 6)));
      } catch (err) { /* ignorieren */ }
    }
  });
})();

document.addEventListener('submit', function (e) {
  var f = e.target;
  if (f.dataset && f.dataset.confirm && !window.confirm(f.dataset.confirm)) e.preventDefault();
});
setTimeout(function () {
  document.querySelectorAll('.flash.success').forEach(function (el) {
    el.style.transition = 'opacity .5s'; el.style.opacity = '0';
    setTimeout(function () { el.remove(); }, 600);
  });
}, 4500);

var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;


(function () {
  var header = document.querySelector('.site-header');
  if (!header) return;
  function update() { header.classList.toggle('is-scrolled', window.scrollY > 40); }
  update();
  window.addEventListener('scroll', update, { passive: true });
})();

(function () {
  var reel = document.querySelector('[data-reel]');
  if (!reel) return;
  var track = document.querySelector('[data-track]');
  var ctl = document.querySelector('[data-reel-ctl]');
  var prev = document.querySelector('[data-prev]');
  var next = document.querySelector('[data-next]');

  function step() {
    var card = reel.querySelector('.reel-card');
    return card ? card.getBoundingClientRect().width + 16 : 260;
  }
  function update() {
    var max = reel.scrollWidth - reel.clientWidth;
    var scrollable = max > 4;
    if (track) track.hidden = !scrollable;
    if (ctl) ctl.hidden = !scrollable;
    var p = scrollable ? Math.min(1, Math.max(0, reel.scrollLeft / max)) : 0;
    if (track) track.style.setProperty('--p', p.toFixed(3));
    if (prev) prev.disabled = reel.scrollLeft <= 2;
    if (next) next.disabled = reel.scrollLeft >= max - 2;
  }
  function go(dx) { reel.scrollBy({ left: dx, behavior: reduceMotion ? 'auto' : 'smooth' }); }

  if (prev) prev.addEventListener('click', function () { go(-step()); });
  if (next) next.addEventListener('click', function () { go(step()); });
  if (track) track.addEventListener('click', function (e) {
    var r = track.getBoundingClientRect();
    var p = Math.min(1, Math.max(0, (e.clientX - r.left) / r.width));
    reel.scrollTo({ left: p * (reel.scrollWidth - reel.clientWidth), behavior: reduceMotion ? 'auto' : 'smooth' });
  });
  reel.addEventListener('scroll', update, { passive: true });
  window.addEventListener('resize', update);
  update();
})();

(function () {
  var bar = document.querySelector('[data-filter]');
  if (!bar) return;
  var tickets = document.querySelectorAll('.ticket[data-dir]');
  bar.hidden = false;
  bar.addEventListener('click', function (e) {
    var btn = e.target.closest('button[data-f]');
    if (!btn) return;
    bar.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'); });
    var f = btn.dataset.f;
    tickets.forEach(function (t) { t.hidden = !(f === 'all' || t.dataset.dir === f); });
  });
})();


(function () {
  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var checkUrl = form.dataset.checkUrl || '';
    function fields() {
      return Array.prototype.filter.call(form.elements, function (f) {
        return f.name && f.type !== 'hidden' && f.type !== 'submit' && f.type !== 'button' && !f.disabled;
      });
    }
    function problem(f) {
      var v = f.value, d = f.dataset, s = f.validity;
      if (f.required && v.trim() === '') return d.msgRequired || 'Заполните это поле.';
      if (v === '') return '';
      if (s.badInput) return d.msgBad || 'Значение указано неверно.';
      if (s.typeMismatch) return d.msgType || 'Значение указано неверно.';
      if (f.minLength > 0 && v.length < f.minLength) return d.msgShort || 'Слишком короткое значение.';
      if (s.rangeUnderflow) return d.msgMin || 'Значение слишком маленькое.';
      if (s.rangeOverflow) return d.msgMax || 'Значение слишком большое.';
      if (s.patternMismatch) return d.msgPattern || 'Значение указано в неверном формате.';
      if (d.digits && v.replace(/\D/g, '').length !== parseInt(d.digits, 10)) return d.msgDigits || 'Неверное количество цифр.';
      if (d.words && v.trim().split(/\s+/).length < parseInt(d.words, 10)) return d.msgWords || 'Укажите значение полностью.';
      if (d.match && form.elements[d.match] && form.elements[d.match].value !== v) return d.msgMatch || 'Значения не совпадают.';
      return '';
    }
    function show(f, msg) {
      var box = f.closest('.field');
      if (!box) return;
      var err = box.querySelector('.field-error');
      if (msg) {
        if (!err) { err = document.createElement('div'); err.className = 'field-error'; box.appendChild(err); }
        err.textContent = msg;
        box.classList.add('has-error');
        f.setAttribute('aria-invalid', 'true');
      } else {
        if (err) err.remove();
        box.classList.remove('has-error');
        f.removeAttribute('aria-invalid');
      }
    }
    function hasError(f) {
      var b = f.closest('.field');
      return !!(b && b.classList.contains('has-error'));
    }

    function wantsRemote(f) { return !!(f.dataset.remote && checkUrl && f.value.trim() !== ''); }
    function remote(f) {
      var v = f.value;
      if (f._rc && f._rc.v === v) return f._rc.p;
      var url = checkUrl + (checkUrl.indexOf('?') < 0 ? '?' : '&') + 'check=' + encodeURIComponent(f.dataset.remote) + '&v=' + encodeURIComponent(v);
      var p = fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
        .then(function (r) { return r.json(); })
        .then(function (j) { return (j && j.error) || ''; })
        .catch(function () { f._rc = null; return ''; });   
      f._rc = { v: v, p: p };
      return p;
    }
  
    function check(f) {
      var m = problem(f);
      if (m || !wantsRemote(f)) { show(f, m); return; }
      var v = f.value;
      remote(f).then(function (msg) { if (f.value === v && !problem(f)) show(f, msg); });
    }

    form.addEventListener('submit', function (e) {
      if (form._verified) return;                  
      e.preventDefault();
      if (form._busy) return;
      form._busy = true;
      var pending = [];
      fields().forEach(function (f) {
        var m = problem(f);
        if (m || !wantsRemote(f)) { show(f, m); return; }
        pending.push(remote(f).then(function (msg) { show(f, msg); }));
      });
      Promise.all(pending).then(function () {
        form._busy = false;
        var first = fields().filter(hasError)[0];
        if (first) { first.focus(); first.scrollIntoView({ block: 'center' }); }
        else { form._verified = true; form.submit(); }
      });
    });

    form.addEventListener('input', function (e) {
      var f = e.target;
      if (!f.name || !f.closest || !(hasError(f) || f._touched)) return;
      var m = problem(f);
      if (m || !wantsRemote(f)) { show(f, m); return; }
      clearTimeout(f._t);
      f._t = setTimeout(function () { check(f); }, 350);
    });
    form.addEventListener('change', function (e) {
      if (e.target.name && e.target.value !== '') check(e.target);
    });
    form.addEventListener('focusout', function (e) {
      if (!e.target.name) return;
      e.target._touched = true;
      if (e.target.value !== '') check(e.target);
    });
  });
})();

(function () {
  var form = document.querySelector('form[data-pay]');
  if (!form) return;

  var paneCard = form.querySelector('[data-pane="card"]');
  var paneSbp = form.querySelector('[data-pane="sbp"]');
  var subSaved = form.querySelector('[data-sub="saved"]');
  var subNew = form.querySelector('[data-sub="new"]');

  function toggle(el, on) {
    if (!el) return;
    el.hidden = !on;
    el.querySelectorAll('input').forEach(function (i) { i.disabled = !on; });
  }
  function sync() {
    var isCard = form.querySelector('input[name="method"]:checked').value === 'card';
    var src = form.querySelector('input[name="card_src"]:checked');
    src = src ? src.value : 'new';
    if (paneCard) paneCard.hidden = !isCard;
    form.querySelectorAll('input[name="card_src"]').forEach(function (i) { i.disabled = !isCard; });
    toggle(subSaved, isCard && src === 'saved');
    toggle(subNew, isCard && src === 'new');
    toggle(paneSbp, !isCard);
  }
  form.addEventListener('change', function (e) {
    if (e.target.name === 'method' || e.target.name === 'card_src') sync();
  });
  sync();

  var num = form.querySelector('input[name="card_number"]');
  if (num) num.addEventListener('input', function () {
    num.value = num.value.replace(/\D/g, '').slice(0, 19).replace(/(.{4})/g, '$1 ').trim();
  });
  var exp = form.querySelector('input[name="card_exp"]');
  if (exp) exp.addEventListener('input', function () {
    var d = exp.value.replace(/\D/g, '').slice(0, 4);
    exp.value = d.length > 2 ? d.slice(0, 2) + '/' + d.slice(2) : d;
  });
  form.querySelectorAll('input[name="card_cvc"], input[name="cvc_saved"]').forEach(function (i) {
    i.addEventListener('input', function () { i.value = i.value.replace(/\D/g, '').slice(0, 3); });
  });

  var dlg = document.getElementById('confirm-dialog');
  var flag = form.querySelector('[data-confirmed]');
  var btn = form.querySelector('[data-pay-submit]');
  form.addEventListener('submit', function (e) {
    if (dlg && flag.value !== '1') {
      e.preventDefault();
      dlg.showModal();
      return;
    }
    setTimeout(function () { if (btn) btn.disabled = true; }, 0);
  });
  if (dlg) {
    dlg.querySelector('[data-confirm-yes]').addEventListener('click', function () {
      flag.value = '1';
      dlg.close();
      form.requestSubmit();
    });
    dlg.querySelector('[data-confirm-no]').addEventListener('click', function () { dlg.close(); });
  }
  window.addEventListener('pageshow', function (e) {
    if (e.persisted) { if (btn) btn.disabled = false; if (flag) flag.value = '0'; }
  });
})();




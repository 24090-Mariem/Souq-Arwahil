/* Souq Arwahil — comportements d'interface.
   Toutes les fonctions sont des améliorations progressives : sans JavaScript,
   les formulaires fonctionnent par simple envoi et redirection. */
(function () {
  'use strict';

  var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function $(sel, root) { return (root || document).querySelector(sel); }
  function $all(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

  /* ---------------------------------------------------------------- Messages */
  function toast(message, type) {
    var stack = $('.flash-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'flash-stack';
      stack.setAttribute('role', 'status');
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }
    var el = document.createElement('div');
    el.className = 'alert alert-' + (type === 'error' ? 'error' : 'success');
    var p = document.createElement('p');
    p.textContent = message;
    el.appendChild(p);
    stack.appendChild(el);
    setTimeout(function () { el.remove(); }, 4500);
  }

  $all('.flash-stack .alert').forEach(function (el) {
    var btn = el.querySelector('button');
    if (btn) btn.addEventListener('click', function () { el.remove(); });
    if (!el.classList.contains('alert-error')) setTimeout(function () { el.remove(); }, 6000);
  });

  /* ---------------------------------------------------------------- Navigation mobile */
  $all('[data-toggle]').forEach(function (btn) {
    var target = document.getElementById(btn.getAttribute('data-toggle'));
    if (!target) return;
    btn.addEventListener('click', function () {
      var open = target.classList.toggle('is-open');
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      if (open && target.classList.contains('dash-side')) {
        var first = target.querySelector('a, button');
        if (first) first.focus();
      }
    });
  });
  document.addEventListener('keydown', function (e) {
    if (e.key !== 'Escape') return;
    $all('.dash-side.is-open, .site-nav.is-open').forEach(function (el) {
      el.classList.remove('is-open');
      var btn = $('[data-toggle="' + el.id + '"]');
      if (btn) { btn.setAttribute('aria-expanded', 'false'); btn.focus(); }
    });
  });

  /* ---------------------------------------------------------------- Requêtes AJAX (panier, favoris) */
  function postForm(form) {
    return fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf },
      credentials: 'same-origin'
    }).then(function (r) {
      return r.json().catch(function () { return { ok: false, message: 'Une erreur est survenue. Réessayez.' }; });
    });
  }

  function setCartCount(n) {
    $all('[data-cart-count]').forEach(function (el) {
      el.textContent = n > 0 ? String(n) : '';
      el.setAttribute('data-count', String(n));
    });
  }

  $all('form[data-ajax="cart"]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('[type="submit"]');
      if (btn) btn.disabled = true;
      postForm(form).then(function (res) {
        toast(res.message || (res.ok ? 'Article ajouté au panier.' : 'Action impossible.'), res.ok ? 'success' : 'error');
        if (typeof res.count === 'number') setCartCount(res.count);
      }).catch(function () {
        form.submit();
      }).finally(function () { if (btn) btn.disabled = false; });
    });
  });

  $all('form[data-ajax="favorite"]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      var btn = form.querySelector('button');
      postForm(form).then(function (res) {
        if (!res.ok) { toast(res.message || 'Action impossible.', 'error'); return; }
        btn.setAttribute('aria-pressed', res.favorite ? 'true' : 'false');
        btn.setAttribute('aria-label', res.favorite ? 'Retirer des favoris' : 'Ajouter aux favoris');
        toast(res.message, 'success');
      }).catch(function () { form.submit(); });
    });
  });

  /* ---------------------------------------------------------------- Quantité +/- */
  $all('.qty').forEach(function (box) {
    var input = box.querySelector('input');
    box.addEventListener('click', function (e) {
      var b = e.target.closest('button[data-step]');
      if (!b) return;
      e.preventDefault();
      var min = parseInt(input.min || '0', 10), max = parseInt(input.max || '99', 10);
      var v = (parseInt(input.value, 10) || 0) + parseInt(b.getAttribute('data-step'), 10);
      input.value = Math.max(min, Math.min(max, v));
      if (box.hasAttribute('data-autosubmit')) box.closest('form').requestSubmit();
    });
  });

  /* ---------------------------------------------------------------- Confirmation des actions destructives */
  var dialog = null;
  function confirmAction(message, onOk) {
    if (!window.HTMLDialogElement) { if (window.confirm(message)) onOk(); return; }
    if (!dialog) {
      dialog = document.createElement('dialog');
      dialog.className = 'confirm';
      dialog.setAttribute('aria-labelledby', 'confirm-title');
      dialog.innerHTML = '<h2 id="confirm-title">Confirmer l’action</h2><p></p><div class="actions">' +
        '<button type="button" class="btn btn-secondary" value="cancel">Annuler</button>' +
        '<button type="button" class="btn btn-danger" value="ok">Confirmer</button></div>';
      document.body.appendChild(dialog);
    }
    dialog.querySelector('p').textContent = message;
    var ok = dialog.querySelector('[value="ok"]');
    var cancel = dialog.querySelector('[value="cancel"]');
    var close = function () { dialog.close(); ok.onclick = cancel.onclick = null; };
    ok.onclick = function () { close(); onOk(); };
    cancel.onclick = close;
    dialog.showModal();
    cancel.focus();
  }
  $all('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
      if (form.dataset.confirmed === '1') return;
      e.preventDefault();
      confirmAction(form.getAttribute('data-confirm'), function () {
        form.dataset.confirmed = '1';
        form.requestSubmit ? form.requestSubmit() : form.submit();
      });
    });
  });

  /* ---------------------------------------------------------------- Anti double-soumission */
  $all('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var btn = form.querySelector('[type="submit"]');
      if (btn) { btn.disabled = true; btn.textContent = btn.getAttribute('data-busy') || 'Envoi en cours…'; }
    });
  });

  /* ---------------------------------------------------------------- Diaporama d'accueil */
  var slides = $all('.hero-slide');
  if (slides.length > 1) {
    var dots = $all('.hero-dots button');
    var current = 0, timer = null;
    var show = function (i) {
      slides[current].classList.remove('is-active');
      slides[current].setAttribute('aria-hidden', 'true');
      if (dots[current]) dots[current].removeAttribute('aria-current');
      current = (i + slides.length) % slides.length;
      slides[current].classList.add('is-active');
      slides[current].removeAttribute('aria-hidden');
      if (dots[current]) dots[current].setAttribute('aria-current', 'true');
    };
    dots.forEach(function (d, i) { d.addEventListener('click', function () { show(i); stop(); }); });
    var start = function () { if (!reduceMotion) timer = setInterval(function () { show(current + 1); }, 6000); };
    var stop = function () { clearInterval(timer); timer = null; };
    var hero = $('.hero-visual');
    hero.addEventListener('mouseenter', stop);
    hero.addEventListener('mouseleave', function () { if (!timer) start(); });
    hero.addEventListener('focusin', stop);
    start();
  }

  /* ---------------------------------------------------------------- Galerie produit */
  var mainImg = $('.gallery-main img');
  $all('.gallery-thumbs button').forEach(function (b, _, all) {
    b.addEventListener('click', function () {
      mainImg.src = b.getAttribute('data-src');
      mainImg.alt = b.querySelector('img').alt;
      all.forEach(function (x) { x.removeAttribute('aria-current'); });
      b.setAttribute('aria-current', 'true');
    });
  });

  /* ---------------------------------------------------------------- Graphiques (hauteurs via CSSOM, compatible CSP) */
  $all('[data-bar]').forEach(function (el) { el.style.setProperty('--h', Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-bar')))) + '%'); });
  $all('[data-width]').forEach(function (el) { el.style.setProperty('--w', Math.max(0, Math.min(100, parseFloat(el.getAttribute('data-width')))) + '%'); });

  /* ---------------------------------------------------------------- Aperçu des images avant envoi */
  $all('input[type="file"][data-preview]').forEach(function (input) {
    var box = document.getElementById(input.getAttribute('data-preview'));
    input.addEventListener('change', function () {
      if (!box) return;
      box.innerHTML = '';
      Array.prototype.slice.call(input.files || [], 0, 6).forEach(function (f) {
        if (!/^image\/(jpeg|png|webp)$/.test(f.type)) return;
        var img = document.createElement('img');
        img.alt = 'Aperçu de ' + f.name;
        img.src = URL.createObjectURL(f);
        img.onload = function () { URL.revokeObjectURL(img.src); };
        box.appendChild(img);
      });
    });
  });

  /* ---------------------------------------------------------------- Afficher / masquer le mot de passe */
  $all('[data-password-toggle]').forEach(function (btn) {
    var input = document.getElementById(btn.getAttribute('data-password-toggle'));
    btn.addEventListener('click', function () {
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
      btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    });
  });

  /* ---------------------------------------------------------------- Champs conditionnels (offres) */
  $all('[data-scope-select]').forEach(function (select) {
    var form = select.closest('form');
    var sync = function () {
      $all('[data-scope]', form).forEach(function (el) {
        var scopes = el.getAttribute('data-scope').split(' ');
        el.hidden = scopes.indexOf(select.value) === -1;
      });
    };
    select.addEventListener('change', sync);
    sync();
  });

  /* ---------------------------------------------------------------- Filtres et tri du catalogue */
  $all('select[data-autosubmit]').forEach(function (s) { s.addEventListener('change', function () { s.form.submit(); }); });
  $all('[data-fill-address]').forEach(function (select) {
    select.addEventListener('change', function () {
      var opt = select.selectedOptions[0];
      if (!opt || !opt.value) return;
      ['name', 'phone', 'city', 'address'].forEach(function (k) {
        var field = document.getElementById('ship-' + k);
        if (field && opt.dataset[k] !== undefined) field.value = opt.dataset[k];
      });
    });
  });
})();

/* Diran Naturals theme: cart drawer, product form, hero slider, reviews slider, recommendations. */
(function () {
  'use strict';

  var D = window.Diran || {};
  var root = (D.routes && D.routes.root) || '/';
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  function formatMoney(cents) {
    var fmt = D.moneyFormat || 'Rs {{amount_no_decimals}}';
    var n = Number(cents) / 100;
    function digits(v, d, thousands, decimal) {
      var s = v.toFixed(d).split('.');
      s[0] = s[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousands);
      return s[0] + (s[1] ? decimal + s[1] : '');
    }
    return fmt.replace(/\{\{\s*(\w+)\s*\}\}/, function (m, name) {
      switch (name) {
        case 'amount': return digits(n, 2, ',', '.');
        case 'amount_no_decimals': return digits(n, 0, ',', '.');
        case 'amount_with_comma_separator': return digits(n, 2, '.', ',');
        case 'amount_no_decimals_with_comma_separator': return digits(n, 0, '.', ',');
        case 'amount_with_apostrophe_separator': return digits(n, 2, "'", '.');
        default: return digits(n, 2, ',', '.');
      }
    });
  }

  /* ---------- Section rendering helpers ---------- */

  function refreshCart() {
    return fetch(root + '?sections=cart-drawer')
      .then(function (r) { return r.json(); })
      .then(function (data) {
        var html = data['cart-drawer'];
        if (!html) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var next = $('[data-cart-drawer]', doc);
        var current = $('[data-cart-drawer]');
        if (next && current) {
          $('[data-drawer-items]', current).innerHTML = $('[data-drawer-items]', next).innerHTML;
          $('[data-drawer-total]', current).textContent = $('[data-drawer-total]', next).textContent;
          $('[data-drawer-count]', current).textContent = $('[data-drawer-count]', next).textContent;
          var go = $('[data-drawer-checkout]', current), nextGo = $('[data-drawer-checkout]', next);
          if (go && nextGo) go.className = nextGo.className;
        }
        return fetch(root + 'cart.js').then(function (r) { return r.json(); }).then(function (cart) {
          $$('[data-cart-count]').forEach(function (el) { el.textContent = cart.item_count; });
        });
      });
  }

  /* ---------- Cart drawer ---------- */
  function openCart() {
    var drawer = $('[data-cart-drawer]'), backdrop = $('[data-cart-backdrop]');
    if (!drawer) return false;
    drawer.classList.add('open'); drawer.setAttribute('aria-hidden', 'false');
    if (backdrop) backdrop.classList.add('open');
    document.body.style.overflow = 'hidden';
    return true;
  }
  function closeCart() {
    var drawer = $('[data-cart-drawer]'), backdrop = $('[data-cart-backdrop]');
    if (!drawer) return;
    drawer.classList.remove('open'); drawer.setAttribute('aria-hidden', 'true');
    if (backdrop) backdrop.classList.remove('open');
    document.body.style.overflow = '';
  }

  function changeLine(key, quantity) {
    return fetch(root + 'cart/change.js', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ id: key, quantity: quantity })
    }).then(function (r) { return r.json(); });
  }

  function addToCart(id, quantity) {
    return fetch(root + 'cart/add.js', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
      body: JSON.stringify({ items: [{ id: Number(id), quantity: Number(quantity) || 1 }] })
    }).then(function (r) {
      return r.json().then(function (data) {
        if (!r.ok) throw new Error(data.description || data.message || 'Could not add to cart');
        return data;
      });
    });
  }

  document.addEventListener('click', function (event) {
    var t = event.target;

    var opener = t.closest('[data-open-cart]');
    if (opener) {
      if (openCart()) { event.preventDefault(); refreshCart(); }
      else if (opener.dataset.cartUrl) window.location.href = opener.dataset.cartUrl;
      return;
    }
    if (t.closest('[data-cart-close]') || t.closest('[data-cart-backdrop]')) { closeCart(); return; }

    var line = t.closest('[data-line-change]');
    if (line) {
      event.preventDefault();
      line.disabled = true;
      var onCartPage = document.body.classList.contains('template-cart');
      changeLine(line.dataset.lineChange, Number(line.dataset.quantity)).then(function () {
        if (onCartPage) window.location.reload(); else refreshCart();
      });
      return;
    }

    var card = t.closest('[data-add-to-cart-card]');
    if (card) {
      event.preventDefault();
      card.disabled = true;
      addToCart(card.dataset.variantId, 1).then(function () { return refreshCart(); })
        .then(function () { openCart(); })
        .catch(function (e) { alert(e.message); })
        .then(function () { card.disabled = false; });
      return;
    }

    var menu = t.closest('[data-chrome-menu]');
    if (menu) {
      var links = $('.nav-links');
      var open = links.classList.toggle('open');
      menu.setAttribute('aria-expanded', open);
      return;
    }

    var recover = t.closest('[data-show-recover]');
    if (recover) {
      var panel = document.getElementById('recover');
      if (panel) { panel.hidden = !panel.hidden; }
    }
  });

  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeCart(); });

  /* ---------- Sort ---------- */
  document.addEventListener('change', function (event) {
    var sort = event.target.closest('[data-sort-by]');
    if (!sort) return;
    var url = new URL(window.location.href);
    url.searchParams.set('sort_by', sort.value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
  });

  /* ---------- Product form ---------- */
  function initProduct(section) {
    var jsonEl = $('[data-product-json]', section);
    if (!jsonEl) return;
    var product = JSON.parse(jsonEl.textContent);
    var form = $('[data-product-form]', section);
    var idInput = $('[data-variant-id]', form);
    var qtyInput = $('[data-quantity-input]', form);
    var qtyLabel = $('[data-quantity]', form);
    var addBtn = $('[data-add-to-cart]', form);
    var addLabel = $('[data-add-label]', form);
    var totalEl = $('[data-cart-total]', form);
    var errorEl = $('[data-form-error]', form);
    var priceWrap = $('[data-product-price]', section);
    var mainImg = $('.main-product', section);
    var qty = 1;

    var selected = product.variants.filter(function (v) { return String(v.id) === idInput.value; })[0] || product.variants[0];
    var options = selected.options.slice();

    function findVariant(opts) {
      return product.variants.filter(function (v) {
        return v.options.every(function (o, i) { return o === opts[i]; });
      })[0];
    }

    function render() {
      var variant = findVariant(options);
      $$('[data-option-position]', section).forEach(function (btn) {
        var pos = Number(btn.dataset.optionPosition) - 1;
        var on = options[pos] === btn.dataset.optionValue;
        btn.classList.toggle(btn.classList.contains('bundle') ? 'active' : 'selected', on);
        btn.setAttribute('aria-pressed', on);
        // Bundle cards show the price for the chosen size + that pack.
        if (btn.classList.contains('bundle')) {
          var probe = options.slice(); probe[pos] = btn.dataset.optionValue;
          var match = findVariant(probe);
          var priceEl = $('[data-bundle-price]', btn);
          if (priceEl) priceEl.textContent = match ? formatMoney(match.price) : '';
          btn.disabled = !match || !match.available;
        }
      });

      if (!variant) {
        addBtn.disabled = true; addLabel.textContent = 'Unavailable'; return;
      }
      selected = variant;
      idInput.value = variant.id;
      var available = variant.available;
      addBtn.disabled = !available;
      addLabel.textContent = available ? (addBtn.dataset.label || 'ADD TO CART') : 'SOLD OUT';
      totalEl.textContent = formatMoney(variant.price * qty);
      if (priceWrap) {
        priceWrap.innerHTML = (variant.compare_at_price > variant.price
          ? '<s style="opacity:.55;margin-right:8px">' + formatMoney(variant.compare_at_price) + '</s>' : '')
          + '<span data-price-value>' + formatMoney(variant.price) + '</span>';
      }
      if (variant.featured_media && mainImg) {
        var thumb = $('[data-media-id="' + variant.featured_media.id + '"]', section);
        if (thumb) showGallery($$('.thumb-row img', section).indexOf(thumb));
      }
      var url = new URL(window.location.href);
      url.searchParams.set('variant', variant.id);
      window.history.replaceState({}, '', url.toString());
    }

    section.addEventListener('click', function (event) {
      var btn = event.target.closest('[data-option-value]');
      if (btn && !btn.disabled) {
        options[Number(btn.dataset.optionPosition) - 1] = btn.dataset.optionValue;
        // If the new combination does not exist, fall back to the first variant containing this value.
        if (!findVariant(options)) {
          var alt = product.variants.filter(function (v) { return v.options[Number(btn.dataset.optionPosition) - 1] === btn.dataset.optionValue; })[0];
          if (alt) options = alt.options.slice();
        }
        render();
      }
      if (event.target.closest('[data-qty-minus]')) { qty = Math.max(1, qty - 1); qtyLabel.textContent = qty; qtyInput.value = qty; render(); }
      if (event.target.closest('[data-qty-plus]')) { qty = Math.min(99, qty + 1); qtyLabel.textContent = qty; qtyInput.value = qty; render(); }
    });

    /* Gallery */
    var thumbs = $$('.thumb-row img', section), galleryIndex = Math.max(0, thumbs.findIndex(function (i) { return i.classList.contains('active'); }));
    function showGallery(i) {
      if (!thumbs.length) return;
      galleryIndex = (i + thumbs.length) % thumbs.length;
      thumbs.forEach(function (img, n) { img.classList.toggle('active', n === galleryIndex); });
      mainImg.src = thumbs[galleryIndex].dataset.large;
    }
    thumbs.forEach(function (img, i) { img.addEventListener('click', function () { showGallery(i); }); });
    var prev = $('[data-gallery-prev]', section), next = $('[data-gallery-next]', section);
    if (prev) prev.addEventListener('click', function () { showGallery(galleryIndex - 1); });
    if (next) next.addEventListener('click', function () { showGallery(galleryIndex + 1); });

    form.addEventListener('submit', function (event) {
      event.preventDefault();
      if (addBtn.disabled) return;
      errorEl.textContent = '';
      addBtn.disabled = true;
      addToCart(idInput.value, qty).then(function () { return refreshCart(); })
        .then(function () { if (!openCart()) window.location.href = (D.routes && D.routes.cart) || '/cart'; })
        .catch(function (e) { errorEl.textContent = e.message; })
        .then(function () { addBtn.disabled = !selected.available; });
    });

    render();
  }

  /* ---------- Hero slider ---------- */
  function initHero(hero) {
    var dataEl = $('[data-hero-slides]', hero);
    if (!dataEl) return;
    var slides = JSON.parse(dataEl.textContent), index = 0, timer;
    var copy = $('.hero-copy', hero), art = $('.hero-art', hero);
    function show(i) {
      index = (i + slides.length) % slides.length;
      var s = slides[index];
      copy.classList.add('is-changing'); art.classList.add('is-changing');
      setTimeout(function () {
        var h1 = $('h1', copy);
        h1.innerHTML = '';
        s.lines.forEach(function (line) { var span = document.createElement('span'); span.textContent = line.trim(); h1.appendChild(span); });
        $('p', copy).innerHTML = '';
        s.subheading.split('\n').forEach(function (line, n) {
          if (n) $('p', copy).appendChild(document.createElement('br'));
          $('p', copy).appendChild(document.createTextNode(line));
        });
        var link = $('.pill', copy);
        if (link) { link.textContent = s.label; link.href = s.link; }
        art.style.backgroundImage = 'url("' + s.image.replace(/["\\]/g, '') + '")';
        $$('[data-slide-dot]', hero).forEach(function (d) { d.classList.toggle('active', Number(d.dataset.slideDot) === index); });
        copy.classList.remove('is-changing'); art.classList.remove('is-changing');
      }, 180);
    }
    function restart() { clearInterval(timer); timer = setInterval(function () { show(index + 1); }, 6500); }
    var prev = $('[data-slide-prev]', hero), next = $('[data-slide-next]', hero);
    if (prev) prev.addEventListener('click', function () { show(index - 1); restart(); });
    if (next) next.addEventListener('click', function () { show(index + 1); restart(); });
    $$('[data-slide-dot]', hero).forEach(function (d) { d.addEventListener('click', function () { show(Number(d.dataset.slideDot)); restart(); }); });
    restart();
  }

  /* ---------- Reviews slider ---------- */
  function initReviews(slider) {
    var cards = $$('[data-review-card]', slider);
    if (cards.length <= 3) return;
    var offset = 0;
    function draw() { cards.forEach(function (c, i) { c.hidden = !((i - offset + cards.length) % cards.length < 3); }); }
    $$('.review-arrow', slider).forEach(function (b) {
      b.addEventListener('click', function () { offset = (offset + Number(b.dataset.direction) + cards.length) % cards.length; draw(); });
    });
    draw();
  }

  /* ---------- Product recommendations ---------- */
  function initRecommendations(el) {
    fetch(el.dataset.url).then(function (r) { return r.text(); }).then(function (html) {
      var doc = new DOMParser().parseFromString(html, 'text/html');
      var fresh = $('[data-recommendations]', doc);
      if (fresh && fresh.innerHTML.trim()) el.innerHTML = fresh.innerHTML;
    });
  }

  function init() {
    $$('[data-product-section]').forEach(initProduct);
    $$('[data-hero]').forEach(initHero);
    $$('[data-review-slider]').forEach(initReviews);
    $$('[data-recommendations]').forEach(initRecommendations);
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();

  document.addEventListener('shopify:section:load', init);
})();

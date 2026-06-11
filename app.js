/* ====================================================
   GRÂMASÉDUCTION — app.js
   Toutes les données viennent de l'API PHP/MySQL
   ==================================================== */

// ── Chemin API ────────────────────────────────────────────────────────
// Lit la variable window.GRAMAS_API définie dans index.html
// Fallback : détection automatique
const API = window.GRAMAS_API || (function() {
  const parts = window.location.pathname.replace(/\/+$/, '').split('/').filter(Boolean);
  const folder = parts[0] && parts[0] !== 'index.html' ? parts[0] : null;
  const base = folder ? '/' + folder + '/api/index.php' : '/api/index.php';
  return base;
})();

// ===== STATE =====
let cart         = JSON.parse(localStorage.getItem('grms_cart') || '[]');
let currentFilter = 'tous';
let currentPage   = 1;
let currentSlide  = 0;
let categories    = [];
const WHATSAPP_NUMBER = '22960585950'; // Le numéro de la propriétaire (sans + ni 00)

// ===== INIT =====
document.addEventListener('DOMContentLoaded', async () => {
  updateCartUI();
  initNavbar();
  initSlider();
  initCartDrawer();
  initModals();
  initContactForm();

  // Charger les données depuis l'API
  await loadCategories();
  await loadProducts();
  await loadNouveautes();
});

// ===== NAVBAR =====
function initNavbar() {
  const navbar = document.getElementById('navbar');
  window.addEventListener('scroll', () => {
    navbar.classList.toggle('scrolled', window.scrollY > 60);
  });
  const toggle   = document.getElementById('navToggle');
  const navLinks = document.getElementById('navLinks');
  toggle.addEventListener('click', () => navLinks.classList.toggle('mobile-open'));
  document.querySelectorAll('a[href^="#"]').forEach(a => {
    a.addEventListener('click', e => {
      const t = document.querySelector(a.getAttribute('href'));
      if (t) { e.preventDefault(); t.scrollIntoView({ behavior: 'smooth' }); }
      navLinks.classList.remove('mobile-open');
    });
  });
}

// ===== SLIDER =====
function initSlider() {
  const slides = document.querySelectorAll('.hero-slide');
  const dots   = document.querySelectorAll('.hero-dot');

  function goTo(n) {
    slides[currentSlide].classList.remove('active');
    dots[currentSlide].classList.remove('active');
    currentSlide = (n + slides.length) % slides.length;
    slides[currentSlide].classList.add('active');
    dots[currentSlide].classList.add('active');
  }

  document.getElementById('heroNext').addEventListener('click', () => goTo(currentSlide + 1));
  document.getElementById('heroPrev').addEventListener('click', () => goTo(currentSlide - 1));
  dots.forEach(d => d.addEventListener('click', () => goTo(+d.dataset.slide)));
  setInterval(() => goTo(currentSlide + 1), 5000);
}

// ===== CATEGORIES ─ chargées depuis l'API =====
async function loadCategories() {
  try {
    const res  = await fetch(`${API}/categories`);
    const data = await res.json();
    categories = data;
    renderCategoryCards(data);
    renderFilterTabs(data);
  } catch (e) {
  }
}

// Associe chaque slug à son icône SVG définie dans index.html
const CAT_ICONS = {
  brassieres:     '#icon-cat-brassiere',
  lingerie:       '#icon-cat-lingerie',
  antitranspirant:'#icon-cat-spray',
  savons:         '#icon-cat-savon',
  sacs:           '#icon-cat-sac',
};

function renderCategoryCards(cats) {
  const grid = document.getElementById('categoriesGrid');
  if (!grid) return;

  grid.innerHTML = cats.map((c, i) => {
    const iconRef  = CAT_ICONS[c.slug] || '#icon-bag';
    const featured = i === 1 ? ' featured' : ''; // 2e carte en avant
    return `
      <div class="cat-card${featured}" onclick="filterCategory('${c.slug}')">
        <div class="cat-icon">
          <svg width="28" height="28" viewBox="0 0 48 48"><use href="${iconRef}"/></svg>
        </div>
        <div class="cat-content">
          <h3>${c.nom}</h3>
          <p>${c.description || ''}</p>
          <span class="cat-count">${c.nb_produits} article${c.nb_produits > 1 ? 's' : ''}</span>
        </div>
        <div class="cat-hover-overlay">
          <button class="btn-outline">Voir tout</button>
        </div>
      </div>`;
  }).join('');

  // Mettre à jour les liens catégories dans le footer
  const footerList = document.getElementById('footerCatLinks');
  if (footerList) {
    footerList.innerHTML = cats.map(c =>
      `<li><a href="#boutique" onclick="filterCategory('${c.slug}')">${c.nom}</a></li>`
    ).join('');
  }
}

function renderFilterTabs(cats) {
  const tabs = document.getElementById('filterTabs');
  if (!tabs) return;
  const all = `<button class="filter-tab active" data-filter="tous" onclick="filterByTab(this,'tous')">Tous</button>`;
  const rest = cats.map(c =>
    `<button class="filter-tab" data-filter="${c.slug}" onclick="filterByTab(this,'${c.slug}')">${c.nom}</button>`
  ).join('');
  tabs.innerHTML = all + rest;
}

window.filterByTab = function(btn, slug) {
  document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  currentFilter = slug;
  currentPage   = 1;
  loadProducts();
};

window.filterCategory = function(slug) {
  currentFilter = slug;
  currentPage   = 1;
  document.querySelectorAll('.filter-tab').forEach(b => {
    b.classList.toggle('active', b.dataset.filter === slug);
  });
  loadProducts();
  document.getElementById('boutique').scrollIntoView({ behavior: 'smooth' });
};

// ===== PRODUITS ─ chargés depuis l'API =====
async function loadProducts() {
  const grid = document.getElementById('productsGrid');
  grid.innerHTML = '<div class="loading-spinner">Chargement...</div>';

  const sort   = document.getElementById('sortSelect')?.value || 'recent';
  const params = new URLSearchParams({ page: currentPage, sort });
  if (currentFilter !== 'tous') params.set('cat', currentFilter);

  try {
    const res  = await fetch(`${API}/produits?${params}`);
    const data = await res.json();

    if (!data.data || data.data.length === 0) {
      grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:var(--grey-text);padding:40px">Aucun produit trouvé.</p>';
      document.getElementById('pagination').innerHTML = '';
      return;
    }

    grid.innerHTML = data.data.map(p => productCard(p)).join('');
    renderPagination(data.pages, data.page);
  } catch (e) {
    grid.innerHTML = '<p style="grid-column:1/-1;text-align:center;color:#ef4444;padding:40px">Erreur de chargement. Vérifiez que le serveur PHP est démarré.</p>';
    console.error(e);
  }
}

async function loadNouveautes() {
  const grid = document.getElementById('nouveautesGrid');
  if (!grid) return;

  try {
    // Filtre côté PHP : uniquement les produits avec badge New ou Promo
    const res  = await fetch(`${API}/produits?badge=New,Promo&sort=recent&limit=50`);
    const data = await res.json();
    if (!data.data) return;

    // Double vérification côté JS (insensible à la casse)
    const badgesActifs = ['new', 'promo', 'nouveau'];
    const nouveaux = data.data.filter(p =>
      p.badge && badgesActifs.includes(p.badge.toLowerCase().trim())
    );

    if (nouveaux.length === 0) {
      // Aucun produit New/Promo → masquer la section entière
      const section = grid.closest('section');
      if (section) section.style.display = 'none';
      return;
    }

    // Max 6 articles, grid adaptée au nombre
    grid.innerHTML = nouveaux.slice(0, 6).map(p => productCard(p)).join('');
    if (nouveaux.length === 1)      grid.style.gridTemplateColumns = '320px';
    else if (nouveaux.length === 2) grid.style.gridTemplateColumns = 'repeat(2, 1fr)';
    else                            grid.style.gridTemplateColumns = '';

  } catch (e) { console.error('Erreur nouveautés', e); }
}

// ===== PRODUCT CARD =====
function productCard(p) {
  const iconRef = CAT_ICONS[p.categorie_slug] || '#icon-bag';
  const img = p.image_principale
    ? `<img src="${p.image_principale}" alt="${p.nom}" class="product-img">`
    : `<div class="product-no-img"><svg width="52" height="52" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.4" opacity=".3"><use href="${iconRef}"/></svg></div>`;
  const badge = p.badge ? `<span class="product-badge">${p.badge}</span>` : '';
  return `
    <div class="product-card" onclick="openProduct(${p.id})">
      <div class="product-img-wrap">
        ${badge}${img}
        <div class="product-actions">
          <button class="action-btn" onclick="event.stopPropagation();openProduct(${p.id})" title="Aperçu rapide">
            <svg width="15" height="15"><use href="#icon-eye"/></svg>
          </button>
        </div>
      </div>
      <div class="product-info">
        <span class="product-cat-label">${p.categorie || ''}</span>
        <h3>${p.nom}</h3>
        <p class="product-desc">${p.description || ''}</p>
        <div class="product-footer">
          <span class="product-price">${formatPrice(p.prix)}</span>
          <button class="add-cart-btn" onclick="event.stopPropagation();addToCart(${p.id},'${escHtml(p.nom)}',${p.prix},'${p.image_principale||''}')" title="Ajouter au panier">
            <svg width="14" height="14"><use href="#icon-plus"/></svg>
          </button>
        </div>
      </div>
    </div>`;
}

function escHtml(s) { return (s||'').replace(/'/g, "\\'"); }

// ===== PAGINATION =====
function renderPagination(pages, current) {
  const pag = document.getElementById('pagination');
  if (pages <= 1) { pag.innerHTML = ''; return; }
  let html = '';
  for (let i = 1; i <= pages; i++) {
    html += `<button class="page-btn ${i === current ? 'active' : ''}" onclick="gotoPage(${i})">${i}</button>`;
  }
  pag.innerHTML = html;
}

window.gotoPage = function(n) {
  currentPage = n;
  loadProducts();
  document.getElementById('boutique').scrollIntoView({ behavior: 'smooth' });
};

document.addEventListener('DOMContentLoaded', () => {
  document.getElementById('sortSelect')?.addEventListener('change', () => {
    currentPage = 1; loadProducts();
  });
});

// ===== PRODUCT DETAIL MODAL =====
window.openProduct = async function(id) {
  document.getElementById('productDetailContent').innerHTML =
    '<div style="grid-column:1/-1;text-align:center;padding:60px;color:var(--grey-text)">Chargement...</div>';
  document.getElementById('productModal').style.display = 'flex';

  try {
    const res = await fetch(`${API}/produits/${id}`);
    const p   = await res.json();
    if (p.error) { document.getElementById('productModal').style.display = 'none'; return; }

    const img = p.image_principale
      ? `<img src="${p.image_principale}" alt="${p.nom}" style="width:100%;height:100%;object-fit:cover;border-radius:16px">`
      : `<div class="product-no-img" style="height:100%;min-height:280px;display:flex;align-items:center;justify-content:center;background:var(--grey-light);border-radius:var(--radius)"><svg width="72" height="72" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="1.2" opacity=".25"><use href="${CAT_ICONS[p.categorie_slug]||'#icon-bag'}"/></svg></div>`;

    document.getElementById('productDetailContent').innerHTML = `
      <div class="product-detail-img">${img}</div>
      <div class="product-detail-info">
        <span class="product-cat-label">${p.categorie || ''}</span>
        <h2>${p.nom}</h2>
        <div class="product-detail-price">${formatPrice(p.prix)}</div>
        <p style="color:var(--grey-text);line-height:1.8">${p.description || ''}</p>
        <div class="stock-badge">${p.stock > 0 ? `En stock (${p.stock} disponibles)` : '<span style="color:#ef4444">Rupture de stock</span>'}</div>
        ${p.stock > 0 ? `<div style="margin-top:auto;padding-top:24px">
          <button class="btn-primary full-width" onclick="addToCart(${p.id},'${escHtml(p.nom)}',${p.prix},'${p.image_principale||''}');document.getElementById('productModal').style.display='none'">
            + Ajouter au panier
          </button>
        </div>` : ''}
      </div>`;
  } catch (e) {
    document.getElementById('productModal').style.display = 'none';
  }
};

// ===== SEARCH =====
document.addEventListener('DOMContentLoaded', () => {
  const overlay  = document.getElementById('searchOverlay');
  const input    = document.getElementById('searchInput');
  const results  = document.getElementById('searchResults');

  document.getElementById('searchBtn').addEventListener('click', () => {
    overlay.classList.add('open'); input.focus();
  });
  document.getElementById('searchClose').addEventListener('click', () => {
    overlay.classList.remove('open'); input.value = ''; results.innerHTML = '';
  });
  document.addEventListener('keydown', e => {
    if (e.key === 'Escape') { overlay.classList.remove('open'); }
  });

  input.addEventListener('input', debounce(async () => {
    const q = input.value.trim();
    if (!q) { results.innerHTML = ''; return; }
    try {
      const res  = await fetch(`${API}/produits?q=${encodeURIComponent(q)}&limit=5`);
      const data = await res.json();
      if (!data.data?.length) {
        results.innerHTML = '<p style="color:rgba(255,255,255,0.4);text-align:center;margin-top:16px">Aucun résultat.</p>';
        return;
      }
      results.innerHTML = data.data.map(p => `
        <div class="search-result-item" onclick="overlay.classList.remove('open');openProduct(${p.id})">
          <div class="search-result-thumb">${p.image_principale ? `<img src="${p.image_principale}" style="width:100%;height:100%;object-fit:cover;border-radius:8px">` : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href=\'#icon-bag\'/></svg>'}</div>
          <div class="search-result-info">
            <h4>${p.nom}</h4>
            <p>${formatPrice(p.prix)} · ${p.categorie}</p>
          </div>
        </div>`).join('');
      results.querySelectorAll('.search-result-item').forEach((el, i) => {
        el.onclick = () => { overlay.classList.remove('open'); openProduct(data.data[i].id); };
      });
    } catch (e) { console.error(e); }
  }, 350));
});

// ===== CART =====
window.addToCart = function(id, nom, prix, image) {
  const existing = cart.find(i => i.id === id);
  if (existing) {
    existing.qty++;
  } else {
    cart.push({ id, nom, prix: parseFloat(prix), image, qty: 1 });
  }
  saveCart();
  updateCartUI();
  showToast(`${nom} ajouté au panier 🛍`);
};

window.removeFromCart = function(id) {
  cart = cart.filter(i => i.id !== id);
  saveCart(); updateCartUI(); renderCartItems();
};

window.changeQty = function(id, delta) {
  const item = cart.find(i => i.id === id);
  if (!item) return;
  item.qty += delta;
  if (item.qty <= 0) { removeFromCart(id); return; }
  saveCart(); updateCartUI(); renderCartItems();
};

function saveCart()      { localStorage.setItem('grms_cart', JSON.stringify(cart)); }
function updateCartUI()  {
  document.getElementById('cartCount').textContent = cart.reduce((s, i) => s + i.qty, 0);
  const total = document.getElementById('cartTotal');
  if (total) total.textContent = formatPrice(cart.reduce((s, i) => s + i.prix * i.qty, 0));
}

function renderCartItems() {
  const container = document.getElementById('cartItems');
  const footer    = document.getElementById('cartFooter');
  if (!cart.length) {
    container.innerHTML = '<div class="cart-empty"><div class="empty-icon">🛍</div><p>Votre panier est vide</p></div>';
    footer.style.display = 'none';
    return;
  }
  footer.style.display = '';
  updateCartUI();
  container.innerHTML = cart.map(item => `
    <div class="cart-item">
      <div class="cart-item-thumb">
        ${item.image ? `<img src="${item.image}" style="width:100%;height:100%;object-fit:cover;border-radius:8px">` : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><use href=\'#icon-bag\'/></svg>'}
      </div>
      <div class="cart-item-info">
        <h4>${item.nom}</h4>
        <p>${formatPrice(item.prix)}</p>
      </div>
      <div class="cart-item-controls">
        <button class="qty-btn" onclick="changeQty(${item.id},-1)">−</button>
        <span class="qty-val">${item.qty}</span>
        <button class="qty-btn" onclick="changeQty(${item.id},1)">+</button>
        <button class="delete-btn" onclick="removeFromCart(${item.id})">🗑</button>
      </div>
    </div>`).join('');
}

function initCartDrawer() {
  const drawer  = document.getElementById('cartDrawer');
  const overlay = document.getElementById('drawerOverlay');
  document.getElementById('cartBtn').addEventListener('click', () => {
    drawer.classList.add('open'); overlay.classList.add('active'); renderCartItems();
  });
  document.getElementById('cartClose').addEventListener('click', closeCart);
  overlay.addEventListener('click', closeCart);
}
function closeCart() {
  document.getElementById('cartDrawer').classList.remove('open');
  document.getElementById('drawerOverlay').classList.remove('active');
}

// ===== CHECKOUT =====
window.showCheckout = function() {
  closeCart();
  const total = cart.reduce((s, i) => s + i.prix * i.qty, 0);
  document.getElementById('orderSummaryMini').innerHTML = `
    <div style="margin-bottom:10px;font-weight:500;color:var(--dark)">Récapitulatif</div>
    ${cart.map(i => `<div style="display:flex;justify-content:space-between;padding:4px 0">
      <span>${i.nom} ×${i.qty}</span><strong>${formatPrice(i.prix * i.qty)}</strong>
    </div>`).join('')}
    <div style="display:flex;justify-content:space-between;margin-top:10px;padding-top:10px;border-top:1px solid var(--grey-mid);font-weight:600;color:var(--dark)">
      <span>Total</span><span style="color:var(--violet-deep)">${formatPrice(total)}</span>
    </div>`;
  document.getElementById('checkoutModal').style.display = 'flex';
};

// ===== PASSER LA COMMANDE — envoi réel à l'API PHP =====
async function handleOrder(e) {
  e.preventDefault();
  const btn = e.target.querySelector('button[type=submit]');
  btn.textContent = 'Envoi...';
  btn.disabled = true;

  const formData = {
    nom:       document.getElementById('cNom').value.trim(),
    prenom:    document.getElementById('cPrenom').value.trim(),
    telephone: document.getElementById('cTel').value.trim(),
    adresse:   document.getElementById('cAdresse').value.trim(),
    ville:     document.getElementById('cVille').value.trim(),
    message:   document.getElementById('cMessage').value.trim(),
    email:     document.getElementById('cEmail')?.value.trim() || '',
    items:     cart.map(i => ({ id: i.id, qty: i.qty, price: i.prix })),
  };

  try {
    const res = await fetch(`${API}/commandes`, {
      method:  'POST',
      headers: { 'Content-Type': 'application/json' },
      body:    JSON.stringify(formData),
    });

    const data = await res.json();

    if (data.success) {
      // Préparation de la liste des articles pour le message
      const articlesText = cart.map(i => `• *${i.nom}* (Qté: ${i.qty}) - ${formatPrice(i.prix * i.qty)}`).join('\n');
      const total = cart.reduce((s, i) => s + i.prix * i.qty, 0);

      // Construction du message pré-rempli pour l'admin
      const messageText = 
`Bonjour GRÂMABUSINESS, je souhaite commander :

🛍 *DÉTAILS DE MA COMMANDE*
━━━━━━━━━━━━━━━━━
${articlesText}
━━━━━━━━━━━━━━━━━
💰 *TOTAL : ${formatPrice(total)}*

👤 *INFOS LIVRAISON*
• Nom : ${formData.prenom} ${formData.nom}
• Ville : ${formData.ville}
• Adresse : ${formData.adresse}
${formData.message ? '• Note : ' + formData.message : ''}

Merci de me confirmer la disponibilité !`;

      const waUrl = `https://wa.me/${WHATSAPP_NUMBER}?text=${encodeURIComponent(messageText)}`;
      
      // Rediriger directement le client vers WhatsApp
      window.location.href = waUrl;
      
      cart = []; saveCart(); updateCartUI();
      document.getElementById('checkoutModal').style.display = 'none';
      document.getElementById('checkoutForm').reset();
      showToast('Commande envoyée !');
    } else {
      showToast('Erreur: ' + data.error);
    }
  } catch (err) {
    showToast('Erreur de connexion.');
  } finally {
    btn.textContent = 'Confirmer la commande';
    btn.disabled = false;
  }
}

function initModals() {
  document.getElementById('checkoutClose').addEventListener('click', () => {
    document.getElementById('checkoutModal').style.display = 'none';
  });
  document.getElementById('checkoutModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) e.currentTarget.style.display = 'none';
  });
  document.getElementById('productClose').addEventListener('click', () => {
    document.getElementById('productModal').style.display = 'none';
  });
  document.getElementById('productModal').addEventListener('click', e => {
    if (e.target === e.currentTarget) e.currentTarget.style.display = 'none';
  });
  document.getElementById('checkoutForm').addEventListener('submit', handleOrder);
}

// ===== CONTACT =====
function initContactForm() {
  document.getElementById('contactForm')?.addEventListener('submit', e => {
    e.preventDefault();
    showToast('✉️ Message envoyé ! Nous vous répondrons sous 24h.', 4000);
    e.target.reset();
  });
}

// ===== UTILS =====
function formatPrice(price) {
  return Number(price).toLocaleString('fr-FR') + ' FCFA';
}
function showToast(msg, duration = 3000) {
  const t = document.getElementById('toast');
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), duration);
}
function debounce(fn, ms) {
  let t;
  return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), ms); };
}
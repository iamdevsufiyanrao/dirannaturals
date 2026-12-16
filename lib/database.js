const fs = require('node:fs');
const path = require('node:path');
const { DatabaseSync } = require('node:sqlite');

const DATA_DIR = process.env.DATA_DIR || path.join(__dirname, '..', 'data');
fs.mkdirSync(DATA_DIR, { recursive: true });
const db = new DatabaseSync(path.join(DATA_DIR, 'diran.sqlite'));

db.exec(`
  PRAGMA journal_mode = WAL;
  PRAGMA foreign_keys = ON;
  CREATE TABLE IF NOT EXISTS admins (
    id INTEGER PRIMARY KEY, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS categories (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL UNIQUE, slug TEXT NOT NULL UNIQUE,
    parent_id INTEGER, description TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '',
    seo_title TEXT NOT NULL DEFAULT '', seo_description TEXT NOT NULL DEFAULT '',
    nav_visible INTEGER NOT NULL DEFAULT 1, featured INTEGER NOT NULL DEFAULT 0,
    active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS products (
    id INTEGER PRIMARY KEY, slug TEXT NOT NULL UNIQUE, name TEXT NOT NULL,
    short_description TEXT NOT NULL DEFAULT '', description TEXT NOT NULL DEFAULT '',
    category TEXT NOT NULL DEFAULT 'General', category_id INTEGER,
    price INTEGER NOT NULL CHECK(price >= 0), image TEXT NOT NULL,
    gallery_json TEXT NOT NULL DEFAULT '[]', bundles_json TEXT NOT NULL DEFAULT '[]',
    stock INTEGER NOT NULL DEFAULT 0 CHECK(stock >= 0), section TEXT NOT NULL DEFAULT 'best',
    active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS product_variants (
    id INTEGER PRIMARY KEY, product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    name TEXT NOT NULL, sku TEXT NOT NULL UNIQUE, price INTEGER NOT NULL CHECK(price >= 0),
    stock INTEGER NOT NULL DEFAULT 0 CHECK(stock >= 0), active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0
  );
  CREATE TABLE IF NOT EXISTS product_bundles (
    id INTEGER PRIMARY KEY, product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    name TEXT NOT NULL, quantity INTEGER NOT NULL DEFAULT 1 CHECK(quantity > 0),
    price INTEGER NOT NULL CHECK(price >= 0), badge TEXT NOT NULL DEFAULT '',
    active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0
  );
  CREATE TABLE IF NOT EXISTS hero_slides (
    id INTEGER PRIMARY KEY, title TEXT NOT NULL, subtitle TEXT NOT NULL DEFAULT '',
    button_label TEXT NOT NULL DEFAULT 'SHOP NOW', button_url TEXT NOT NULL DEFAULT '#products',
    image TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS announcements (
    id INTEGER PRIMARY KEY, text TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1,
    sort_order INTEGER NOT NULL DEFAULT 0, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS media_files (
    id INTEGER PRIMARY KEY, filename TEXT NOT NULL UNIQUE, path TEXT NOT NULL UNIQUE,
    alt_text TEXT NOT NULL DEFAULT '', width INTEGER NOT NULL DEFAULT 0, height INTEGER NOT NULL DEFAULT 0,
    purpose TEXT NOT NULL DEFAULT 'general', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS coupons (
    id INTEGER PRIMARY KEY, code TEXT NOT NULL UNIQUE, type TEXT NOT NULL DEFAULT 'percent',
    value INTEGER NOT NULL DEFAULT 0, minimum_order INTEGER NOT NULL DEFAULT 0,
    usage_limit INTEGER NOT NULL DEFAULT 0, used_count INTEGER NOT NULL DEFAULT 0,
    expires_at TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS reviews (
    id INTEGER PRIMARY KEY, product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE CASCADE,
    customer_name TEXT NOT NULL, rating INTEGER NOT NULL DEFAULT 5, review_text TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending', verified INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS catalog_bundles (
    id INTEGER PRIMARY KEY, name TEXT NOT NULL, slug TEXT NOT NULL UNIQUE,
    description TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '', price INTEGER NOT NULL DEFAULT 0,
    badge TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS catalog_bundle_items (
    id INTEGER PRIMARY KEY, bundle_id INTEGER NOT NULL REFERENCES catalog_bundles(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL REFERENCES products(id), quantity INTEGER NOT NULL DEFAULT 1,
    UNIQUE(bundle_id,product_id)
  );
  CREATE TABLE IF NOT EXISTS customers (
    id INTEGER PRIMARY KEY, first_name TEXT NOT NULL, last_name TEXT NOT NULL DEFAULT '',
    email TEXT NOT NULL UNIQUE, phone TEXT NOT NULL DEFAULT '', password_hash TEXT NOT NULL,
    address TEXT NOT NULL DEFAULT '', city TEXT NOT NULL DEFAULT '', postal_code TEXT NOT NULL DEFAULT '',
    active INTEGER NOT NULL DEFAULT 1, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id INTEGER PRIMARY KEY, customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE, expires_at TEXT NOT NULL, used_at TEXT NOT NULL DEFAULT '',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS order_status_history (
    id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    status TEXT NOT NULL, note TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS email_outbox (
    id INTEGER PRIMARY KEY, order_id INTEGER REFERENCES orders(id) ON DELETE SET NULL,
    recipient TEXT NOT NULL, subject TEXT NOT NULL, html TEXT NOT NULL, event TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'pending', attempts INTEGER NOT NULL DEFAULT 0,
    last_error TEXT NOT NULL DEFAULT '', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sent_at TEXT NOT NULL DEFAULT ''
  );
  CREATE TABLE IF NOT EXISTS articles (
    id INTEGER PRIMARY KEY, title TEXT NOT NULL, slug TEXT NOT NULL UNIQUE, excerpt TEXT NOT NULL DEFAULT '',
    content TEXT NOT NULL DEFAULT '', image TEXT NOT NULL DEFAULT '', category TEXT NOT NULL DEFAULT 'Wellness',
    tags TEXT NOT NULL DEFAULT '', author TEXT NOT NULL DEFAULT 'Diran Naturals', publish_date TEXT NOT NULL DEFAULT '',
    seo_title TEXT NOT NULL DEFAULT '', seo_description TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS instagram_reels (
    id INTEGER PRIMARY KEY, reel_url TEXT NOT NULL UNIQUE, caption TEXT NOT NULL DEFAULT '',
    thumbnail TEXT NOT NULL DEFAULT '', active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS promo_blocks (
    id INTEGER PRIMARY KEY, category_id INTEGER NOT NULL REFERENCES categories(id), title TEXT NOT NULL,
    image TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, sort_order INTEGER NOT NULL DEFAULT 0,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS settings (
    key TEXT PRIMARY KEY, value TEXT NOT NULL DEFAULT '', updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS orders (
    id INTEGER PRIMARY KEY, order_number TEXT NOT NULL UNIQUE, first_name TEXT NOT NULL,
    last_name TEXT NOT NULL, phone TEXT NOT NULL, email TEXT NOT NULL DEFAULT '',
    address TEXT NOT NULL, city TEXT NOT NULL, postal_code TEXT NOT NULL DEFAULT '',
    payment_method TEXT NOT NULL DEFAULT 'cod', subtotal INTEGER NOT NULL, delivery INTEGER NOT NULL DEFAULT 0,
    total INTEGER NOT NULL, status TEXT NOT NULL DEFAULT 'new', created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
  );
  CREATE TABLE IF NOT EXISTS order_items (
    id INTEGER PRIMARY KEY, order_id INTEGER NOT NULL REFERENCES orders(id) ON DELETE CASCADE,
    product_id INTEGER NOT NULL, product_name TEXT NOT NULL, size TEXT NOT NULL DEFAULT '',
    pack INTEGER NOT NULL DEFAULT 1, unit_price INTEGER NOT NULL, quantity INTEGER NOT NULL,
    line_total INTEGER NOT NULL
  );
`);

function ensureColumn(table, name, definition) {
  const columns = db.prepare(`PRAGMA table_info(${table})`).all();
  if (!columns.some(column => column.name === name)) db.exec(`ALTER TABLE ${table} ADD COLUMN ${name} ${definition}`);
}

ensureColumn('products', 'category_id', 'INTEGER');
ensureColumn('categories', 'parent_id', 'INTEGER');
ensureColumn('categories', 'description', "TEXT NOT NULL DEFAULT ''");
ensureColumn('categories', 'image', "TEXT NOT NULL DEFAULT ''");
ensureColumn('categories', 'seo_title', "TEXT NOT NULL DEFAULT ''");
ensureColumn('categories', 'seo_description', "TEXT NOT NULL DEFAULT ''");
ensureColumn('categories', 'nav_visible', 'INTEGER NOT NULL DEFAULT 1');
ensureColumn('categories', 'featured', 'INTEGER NOT NULL DEFAULT 0');
ensureColumn('products', 'seo_title', "TEXT NOT NULL DEFAULT ''");
ensureColumn('products', 'seo_description', "TEXT NOT NULL DEFAULT ''");
ensureColumn('products', 'og_image', "TEXT NOT NULL DEFAULT ''");
ensureColumn('products', 'canonical_url', "TEXT NOT NULL DEFAULT ''");
ensureColumn('products', 'search_visible', 'INTEGER NOT NULL DEFAULT 1');
ensureColumn('products', 'sale_price', 'INTEGER');
ensureColumn('media_files', 'width', 'INTEGER NOT NULL DEFAULT 0');
ensureColumn('media_files', 'height', 'INTEGER NOT NULL DEFAULT 0');
ensureColumn('media_files', 'purpose', "TEXT NOT NULL DEFAULT 'general'");
ensureColumn('order_items', 'variant_id', 'INTEGER');
ensureColumn('order_items', 'variant_name', "TEXT NOT NULL DEFAULT ''");
ensureColumn('order_items', 'bundle_id', 'INTEGER');
ensureColumn('order_items', 'bundle_name', "TEXT NOT NULL DEFAULT ''");
ensureColumn('order_items', 'units', 'INTEGER NOT NULL DEFAULT 1');
ensureColumn('orders', 'discount', 'INTEGER NOT NULL DEFAULT 0');
ensureColumn('orders', 'coupon_code', "TEXT NOT NULL DEFAULT ''");
ensureColumn('orders', 'customer_id', 'INTEGER');
ensureColumn('orders', 'tracking_number', "TEXT NOT NULL DEFAULT ''");
ensureColumn('orders', 'admin_note', "TEXT NOT NULL DEFAULT ''");
ensureColumn('order_items', 'catalog_bundle_id', 'INTEGER');
ensureColumn('instagram_reels', 'media_id', "TEXT NOT NULL DEFAULT ''");
ensureColumn('instagram_reels', 'media_type', "TEXT NOT NULL DEFAULT ''");
ensureColumn('instagram_reels', 'source', "TEXT NOT NULL DEFAULT 'manual'");
ensureColumn('instagram_reels', 'published_at', "TEXT NOT NULL DEFAULT ''");

function slugify(value) {
  return String(value || '').trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
}

function sanitizeRichHtml(value) {
  let html=String(value||'');
  html=html.replace(/<(script|style|iframe|object|embed|form)[^>]*>[\s\S]*?<\/\1>/gi,'');
  html=html.replace(/\son\w+\s*=\s*("[^"]*"|'[^']*'|[^\s>]+)/gi,'');
  html=html.replace(/javascript\s*:/gi,'');
  return html.replace(/<\/?(?!p\b|br\b|strong\b|b\b|em\b|i\b|u\b|ul\b|ol\b|li\b|h2\b|h3\b|a\b)[^>]+>/gi,'');
}

function seedProducts() {
  if (db.prepare('SELECT COUNT(*) AS count FROM products').get().count) return;
  const insert = db.prepare(`INSERT INTO products
    (slug,name,short_description,description,category,price,image,gallery_json,bundles_json,stock,section)
    VALUES (?,?,?,?,?,?,?,?,?,?,?)`);
  const products = [
    ['khalis-desi-panjeeri-mix','Khalis Desi Panjeeri Mix','Traditional Panjeeri made with desi ghee and premium nuts.','Handcrafted with pure desi ghee, premium nuts and a traditional Pakistani recipe.','Panjeeri',1200,'assets/pdp-main.png',JSON.stringify(['assets/pdp-main.png','assets/pdp-thumb-2.png','assets/pdp-thumb-3.png']),JSON.stringify([{pack:1,price:1200,label:'1 PACK'},{pack:2,price:2200,label:'2 PACKS'},{pack:3,price:3200,label:'3 PACKS'}]),100,'best'],
    ['sidr-beri-honey','Sidr (Beri) Honey','Freshly collected wild Sidr (Beri).','Pure Sidr honey presented in the existing Diran storefront.','Honey',1800,'assets/best-1.jpg',JSON.stringify(['assets/best-1.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BOTTLE'}]),50,'best'],
    ['sidr-honey-reserve','Sidr (Beri) Honey','Freshly collected wild Sidr (Beri).','Pure Sidr honey presented in the existing Diran storefront.','Honey',1800,'assets/best-2.jpg',JSON.stringify(['assets/best-2.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BOTTLE'}]),50,'best'],
    ['sidr-honey-classic','Sidr (Beri) Honey','Freshly collected wild Sidr (Beri).','Pure Sidr honey presented in the existing Diran storefront.','Honey',1800,'assets/best-3.jpg',JSON.stringify(['assets/best-3.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BOTTLE'}]),50,'best'],
    ['sidr-honey-premium','Sidr (Beri) Honey','Freshly collected wild Sidr (Beri).','Pure Sidr honey presented in the existing Diran storefront.','Honey',1800,'assets/best-4.jpg',JSON.stringify(['assets/best-4.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BOTTLE'}]),50,'best'],
    ['natural-bundle-one','Diran Natural Bundle','A selection from the Diran range.','Bundle shown in the existing Diran storefront.','Bundles',1800,'assets/bundle-1.jpg',JSON.stringify(['assets/bundle-1.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BUNDLE'}]),30,'bundle'],
    ['natural-bundle-two','Diran Natural Bundle','A selection from the Diran range.','Bundle shown in the existing Diran storefront.','Bundles',1800,'assets/bundle-2.jpg',JSON.stringify(['assets/bundle-2.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BUNDLE'}]),30,'bundle'],
    ['natural-bundle-three','Diran Natural Bundle','A selection from the Diran range.','Bundle shown in the existing Diran storefront.','Bundles',1800,'assets/bundle-3.jpg',JSON.stringify(['assets/bundle-3.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BUNDLE'}]),30,'bundle'],
    ['natural-bundle-four','Diran Natural Bundle','A selection from the Diran range.','Bundle shown in the existing Diran storefront.','Bundles',1800,'assets/bundle-4.jpg',JSON.stringify(['assets/bundle-4.jpg']),JSON.stringify([{pack:1,price:1800,label:'1 BUNDLE'}]),30,'bundle']
  ];
  db.exec('BEGIN');
  try { for (const product of products) insert.run(...product); db.exec('COMMIT'); }
  catch (error) { db.exec('ROLLBACK'); throw error; }
}

function migrateCatalog() {
  const categoryNames = db.prepare("SELECT DISTINCT category FROM products WHERE TRIM(category) != ''").all().map(row => row.category);
  const insertCategory = db.prepare('INSERT OR IGNORE INTO categories (name,slug,sort_order) VALUES (?,?,?)');
  categoryNames.forEach((name, index) => insertCategory.run(name, slugify(name), index));
  db.prepare(`UPDATE products SET category_id=(SELECT id FROM categories WHERE categories.name=products.category) WHERE category_id IS NULL`).run();

  const products = db.prepare('SELECT * FROM products ORDER BY id').all();
  const addVariant = db.prepare('INSERT INTO product_variants (product_id,name,sku,price,stock,sort_order) VALUES (?,?,?,?,?,?)');
  const addBundle = db.prepare('INSERT INTO product_bundles (product_id,name,quantity,price,badge,sort_order) VALUES (?,?,?,?,?,?)');
  for (const product of products) {
    if (!db.prepare('SELECT COUNT(*) AS count FROM product_variants WHERE product_id=?').get(product.id).count) {
      const names = product.slug === 'khalis-desi-panjeeri-mix' ? ['500gms', '1Kg'] : ['Standard'];
      names.forEach((name, index) => addVariant.run(product.id, name, `${product.slug}-${slugify(name)}`, product.price, product.stock, index));
    }
    if (!db.prepare('SELECT COUNT(*) AS count FROM product_bundles WHERE product_id=?').get(product.id).count) {
      let bundles = [];
      try { bundles = JSON.parse(product.bundles_json || '[]'); } catch {}
      if (!bundles.length) bundles = [{ pack: 1, price: product.price, label: '1 PACK' }];
      bundles.forEach((bundle, index) => addBundle.run(product.id, bundle.label || `${bundle.pack} PACK`, Number(bundle.pack) || 1, Number(bundle.price) || product.price, bundle.badge || '', index));
    }
  }

  if (!db.prepare('SELECT COUNT(*) AS count FROM hero_slides').get().count) {
    const addSlide = db.prepare('INSERT INTO hero_slides (title,subtitle,button_label,button_url,image,sort_order) VALUES (?,?,?,?,?,?)');
    addSlide.run('Healthy Food with Natural Ingredients','Packed with the power of nature that leaves you strong and invigorated','SHOP OUR PRODUCTS','#products','assets/hero-products.jpg',0);
    addSlide.run('Refer Friends & Save','Share the love for Diran Naturals and enjoy more of your favourites.','EXPLORE PRODUCTS','#products','assets/referral-products.jpg',1);
  }
  if (!db.prepare('SELECT COUNT(*) AS count FROM announcements').get().count) {
    const addAnnouncement = db.prepare('INSERT INTO announcements (text,sort_order) VALUES (?,?)');
    ['100% ORGANIC PRODUCTS','MEGA DISCOUNTS FOR SUMMER','SHARBATS COMING SOON'].forEach((text, index) => addAnnouncement.run(text,index));
  }
  if (!db.prepare('SELECT COUNT(*) AS count FROM articles').get().count) {
    const addArticle=db.prepare('INSERT INTO articles (title,slug,excerpt,content,image,category,tags,author,publish_date,seo_title,seo_description) VALUES (?,?,?,?,?,?,?,?,date(\'now\'),?,?)');
    addArticle.run('10 Best Desi Ghee Benefits for Women','desi-ghee-benefits-for-women','A practical guide to adding traditional desi ghee to a balanced routine.','<p>Discover traditional uses, serving ideas and thoughtful ways to enjoy desi ghee as part of a balanced diet.</p>','assets/article-ghee.jpg','Nutrition','desi ghee,women,nutrition','Diran Naturals','Desi Ghee Benefits for Women','Explore traditional desi ghee benefits and serving ideas.');
    addArticle.run('What You Need to Know About Honey for Immune Support','honey-for-immune-support','How honey can fit into a thoughtful everyday wellness routine.','<p>Learn how to use honey in warm drinks, breakfasts and everyday recipes while keeping portions sensible.</p>','assets/article-honey.jpg','Wellness','honey,wellness,immune support','Diran Naturals','Honey for Immune Support','Read practical ways to enjoy honey in an everyday wellness routine.');
  }
  if (!db.prepare('SELECT COUNT(*) AS count FROM promo_blocks').get().count) {
    const categories=db.prepare('SELECT id,name FROM categories WHERE active=1 ORDER BY sort_order,id LIMIT 3').all();
    const images=['assets/best-1.jpg','assets/bundle-1.jpg','assets/pdp-main.png'];
    const addPromo=db.prepare('INSERT INTO promo_blocks (category_id,title,image,sort_order) VALUES (?,?,?,?)');
    categories.forEach((category,index)=>addPromo.run(category.id,`Shop ${category.name}`,images[index]||images[0],index));
  }
  const defaults={store_name:'Diran Naturals',store_email:'',store_phone:'',store_address:'Pakistan',currency:'PKR',cod_enabled:'true',flat_shipping:'0',free_shipping_minimum:'0',low_stock_threshold:'5',facebook_url:'',tiktok_url:'',instagram_url:'',instagram_handle:'DiranNaturals',instagram_user_id:'',instagram_last_sync:'',whatsapp_number:'',email_mode:'preview',smtp_host:'',smtp_port:'587',smtp_secure:'false',smtp_user:'',smtp_from:'',hero_width:'965',hero_height:'850'};
  const addSetting=db.prepare('INSERT OR IGNORE INTO settings (key,value) VALUES (?,?)');Object.entries(defaults).forEach(([key,value])=>addSetting.run(key,value));
}

seedProducts();
migrateCatalog();

const variantsFor = db.prepare('SELECT * FROM product_variants WHERE product_id=? ORDER BY sort_order,id');
const bundlesFor = db.prepare('SELECT * FROM product_bundles WHERE product_id=? ORDER BY sort_order,id');

function cleanProduct(row) {
  const gallery = (() => { try { return JSON.parse(row.gallery_json || '[]'); } catch { return []; } })();
  return {
    id: row.id, slug: row.slug, name: row.name, short_description: row.short_description,
    description: row.description, category_id: row.category_id, category: row.category_name || row.category,
    price: row.price, sale_price:row.sale_price==null?null:row.sale_price, image: row.image, gallery, stock: row.stock, section: row.section,
    seo_title:row.seo_title||'',seo_description:row.seo_description||'',og_image:row.og_image||'',canonical_url:row.canonical_url||'',search_visible:Boolean(row.search_visible),
    active: Boolean(row.active), created_at: row.created_at, updated_at: row.updated_at,
    variants: variantsFor.all(row.id).map(item => ({ ...item, active: Boolean(item.active) })),
    bundles: bundlesFor.all(row.id).map(item => ({ ...item, active: Boolean(item.active), pack: item.quantity, label: item.name })),
    reviews: db.prepare("SELECT id,customer_name,rating,review_text,verified,created_at FROM reviews WHERE product_id=? AND status='approved' ORDER BY id DESC").all(row.id).map(item=>({...item,verified:Boolean(item.verified)}))
  };
}

function listProducts({ activeOnly = false, section = null } = {}) {
  let sql = `SELECT p.*,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id`;
  const where = []; const values = [];
  if (activeOnly) where.push('p.active=1');
  if (section) { where.push('p.section=?'); values.push(section); }
  if (where.length) sql += ` WHERE ${where.join(' AND ')}`;
  sql += ' ORDER BY p.id';
  return db.prepare(sql).all(...values).map(cleanProduct);
}

function getProductBySlug(slug) {
  const row = db.prepare('SELECT p.*,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.slug=?').get(slug);
  return row ? cleanProduct(row) : null;
}

function getProductById(id) {
  const row = db.prepare('SELECT p.*,c.name AS category_name FROM products p LEFT JOIN categories c ON c.id=p.category_id WHERE p.id=?').get(id);
  return row ? cleanProduct(row) : null;
}

function listCategories(activeOnly = false) {
  const sql = `SELECT c.*,parent.name AS parent_name,COUNT(DISTINCT p.id) AS product_count
    FROM categories c
    LEFT JOIN categories parent ON parent.id=c.parent_id
    LEFT JOIN products p ON p.category_id=c.id
    ${activeOnly ? 'WHERE c.active=1' : ''}
    GROUP BY c.id ORDER BY c.sort_order,c.id`;
  return db.prepare(sql).all().map(row => ({
    ...row,
    active: Boolean(row.active),
    nav_visible: Boolean(row.nav_visible),
    featured: Boolean(row.featured)
  }));
}

function listSlides(activeOnly = false) {
  return db.prepare(`SELECT * FROM hero_slides${activeOnly ? ' WHERE active=1' : ''} ORDER BY sort_order,id`).all().map(row => ({ ...row, active: Boolean(row.active) }));
}

function listAnnouncements(activeOnly = false) {
  return db.prepare(`SELECT * FROM announcements${activeOnly ? ' WHERE active=1' : ''} ORDER BY sort_order,id`).all().map(row => ({ ...row, active: Boolean(row.active) }));
}

function saveProduct(body, id = null) {
  const name = String(body.name || '').trim(); const slug = slugify(body.slug || name);
  const price = Number(body.price); const categoryId = Number(body.category_id);
  const category = db.prepare('SELECT * FROM categories WHERE id=?').get(categoryId);
  const salePrice=body.sale_price===''||body.sale_price==null?null:Number(body.sale_price);
  if (!name || !slug || !category || !Number.isInteger(price) || price < 0 || !String(body.image || '').trim()) throw new Error('Name, category, image and valid price are required.');
  if(salePrice!==null&&(!Number.isInteger(salePrice)||salePrice<0||salePrice>=price))throw new Error('Sale price must be lower than the base price.');
  const variants = Array.isArray(body.variants) ? body.variants.filter(item => String(item.name || '').trim()) : [];
  const bundles = Array.isArray(body.bundles) ? body.bundles.filter(item => String(item.name || '').trim()) : [];
  if (!variants.length) throw new Error('Add at least one product variation.');
  if (!bundles.length) throw new Error('Add at least one bundle option.');
  const stock = variants.reduce((sum, item) => sum + Math.max(0, Number(item.stock) || 0), 0);
  const values = [slug,name,String(body.short_description||'').trim(),sanitizeRichHtml(body.description),category.name,category.id,price,salePrice,String(body.image).trim(),JSON.stringify(Array.isArray(body.gallery)?body.gallery.filter(Boolean):[]),stock,['best','bundle'].includes(body.section)?body.section:'best',body.active===false?0:1,String(body.seo_title||'').trim(),String(body.seo_description||'').trim(),String(body.og_image||'').trim(),String(body.canonical_url||'').trim(),body.search_visible===false?0:1];
  db.exec('BEGIN');
  try {
    if (id) db.prepare(`UPDATE products SET slug=?,name=?,short_description=?,description=?,category=?,category_id=?,price=?,sale_price=?,image=?,gallery_json=?,stock=?,section=?,active=?,seo_title=?,seo_description=?,og_image=?,canonical_url=?,search_visible=?,updated_at=CURRENT_TIMESTAMP WHERE id=?`).run(...values,id);
    else id = Number(db.prepare(`INSERT INTO products (slug,name,short_description,description,category,category_id,price,sale_price,image,gallery_json,stock,section,active,seo_title,seo_description,og_image,canonical_url,search_visible) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)`).run(...values).lastInsertRowid);
    db.prepare('DELETE FROM product_variants WHERE product_id=?').run(id);
    db.prepare('DELETE FROM product_bundles WHERE product_id=?').run(id);
    const addVariant = db.prepare('INSERT INTO product_variants (product_id,name,sku,price,stock,active,sort_order) VALUES (?,?,?,?,?,?,?)');
    variants.forEach((item,index) => addVariant.run(id,String(item.name).trim(),String(item.sku||`${slug}-${index+1}`).trim(),Math.max(0,Number(item.price)||price),Math.max(0,Number(item.stock)||0),item.active===false?0:1,index));
    const addBundle = db.prepare('INSERT INTO product_bundles (product_id,name,quantity,price,badge,active,sort_order) VALUES (?,?,?,?,?,?,?)');
    bundles.forEach((item,index) => addBundle.run(id,String(item.name).trim(),Math.max(1,Number(item.quantity||item.pack)||1),Math.max(0,Number(item.price)||price),String(item.badge||'').trim(),item.active===false?0:1,index));
    db.exec('COMMIT');
    return getProductById(id);
  } catch (error) { db.exec('ROLLBACK'); if (String(error.message).includes('UNIQUE')) throw new Error('Product slug or variation SKU is already in use.'); throw error; }
}

function saveCategory(body, id = null) {
  const name=String(body.name||'').trim();
  const slug=slugify(body.slug||name);
  const parentId=body.parent_id ? Number(body.parent_id) : null;
  if(!name||!slug)throw new Error('Category name is required.');
  if(parentId && id && parentId===Number(id))throw new Error('A category cannot be its own parent.');
  if(parentId && !db.prepare('SELECT id FROM categories WHERE id=?').get(parentId))throw new Error('Select a valid parent category.');
  if(parentId && id){let cursor=parentId;const seen=new Set();while(cursor&&!seen.has(cursor)){if(cursor===Number(id))throw new Error('This parent selection would create a category loop.');seen.add(cursor);cursor=db.prepare('SELECT parent_id FROM categories WHERE id=?').get(cursor)?.parent_id||null;}}
  const values=[name,slug,parentId,String(body.description||'').trim(),String(body.image||'').trim(),String(body.seo_title||'').trim(),String(body.seo_description||'').trim(),body.nav_visible===false?0:1,body.featured===true?1:0,body.active===false?0:1,Number(body.sort_order)||0];
  if(id)db.prepare('UPDATE categories SET name=?,slug=?,parent_id=?,description=?,image=?,seo_title=?,seo_description=?,nav_visible=?,featured=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);
  else id=Number(db.prepare('INSERT INTO categories (name,slug,parent_id,description,image,seo_title,seo_description,nav_visible,featured,active,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)').run(...values).lastInsertRowid);
  return listCategories().find(item=>item.id===Number(id));
}

function saveSlide(body, id = null) {
  const title=String(body.title||'').trim();const image=String(body.image||'').trim();if(!title||!image)throw new Error('Slide title and image are required.');
  const values=[title,String(body.subtitle||'').trim(),String(body.button_label||'SHOP NOW').trim(),String(body.button_url||'#products').trim(),image,body.active===false?0:1,Number(body.sort_order)||0];
  if(id)db.prepare('UPDATE hero_slides SET title=?,subtitle=?,button_label=?,button_url=?,image=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);
  else id=Number(db.prepare('INSERT INTO hero_slides (title,subtitle,button_label,button_url,image,active,sort_order) VALUES (?,?,?,?,?,?,?)').run(...values).lastInsertRowid);
  return db.prepare('SELECT * FROM hero_slides WHERE id=?').get(id);
}

function saveAnnouncement(body, id = null) {
  const value=String(body.text||'').trim();if(!value)throw new Error('Announcement text is required.');
  if(id)db.prepare('UPDATE announcements SET text=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(value,body.active===false?0:1,Number(body.sort_order)||0,id);
  else id=Number(db.prepare('INSERT INTO announcements (text,active,sort_order) VALUES (?,?,?)').run(value,body.active===false?0:1,Number(body.sort_order)||0).lastInsertRowid);
  return db.prepare('SELECT * FROM announcements WHERE id=?').get(id);
}

function listBundles() {
  return db.prepare(`SELECT b.*,p.name AS product_name,p.image AS product_image FROM product_bundles b JOIN products p ON p.id=b.product_id ORDER BY b.id DESC`).all().map(row=>({...row,active:Boolean(row.active)}));
}

function saveBundle(body,id=null) {
  const productId=Number(body.product_id),product=db.prepare('SELECT id FROM products WHERE id=?').get(productId);const name=String(body.name||'').trim();const quantity=Math.max(1,Number(body.quantity)||1),price=Math.max(0,Number(body.price)||0);if(!product||!name)throw new Error('Product and bundle name are required.');
  const values=[productId,name,quantity,price,String(body.badge||'').trim(),body.active===false?0:1,Number(body.sort_order)||0];
  if(id)db.prepare('UPDATE product_bundles SET product_id=?,name=?,quantity=?,price=?,badge=?,active=?,sort_order=? WHERE id=?').run(...values,id);
  else id=Number(db.prepare('INSERT INTO product_bundles (product_id,name,quantity,price,badge,active,sort_order) VALUES (?,?,?,?,?,?,?)').run(...values).lastInsertRowid);
  return db.prepare(`SELECT b.*,p.name AS product_name FROM product_bundles b JOIN products p ON p.id=b.product_id WHERE b.id=?`).get(id);
}

function listCatalogBundles(activeOnly=false){
  const bundles=db.prepare(`SELECT * FROM catalog_bundles${activeOnly?' WHERE active=1':''} ORDER BY sort_order,id DESC`).all();
  const items=db.prepare(`SELECT bi.*,p.name AS product_name,p.image AS product_image,p.price,p.sale_price FROM catalog_bundle_items bi JOIN products p ON p.id=bi.product_id WHERE bi.bundle_id=? ORDER BY bi.id`);
  return bundles.map(bundle=>{const bundleItems=items.all(bundle.id);return {...bundle,active:Boolean(bundle.active),items:bundleItems,regular_total:bundleItems.reduce((sum,item)=>sum+(item.sale_price||item.price)*item.quantity,0)};});
}

function saveCatalogBundle(body,id=null){
  const name=String(body.name||'').trim(),slug=slugify(body.slug||name),price=Number(body.price),items=Array.isArray(body.items)?body.items.filter(item=>Number(item.product_id)&&Number(item.quantity)>0):[];
  if(!name||!slug||!String(body.image||'').trim()||!items.length)throw new Error('Bundle name, image and at least one product are required.');
  const unique=new Set();let regularTotal=0;
  for(const item of items){if(unique.has(Number(item.product_id)))throw new Error('Each product can only be selected once per bundle.');unique.add(Number(item.product_id));const product=getProductById(Number(item.product_id));if(!product)throw new Error('A selected product no longer exists.');regularTotal+=(product.sale_price||product.price)*Math.max(1,Number(item.quantity)||1);}
  if(!Number.isInteger(price)||price<0||price>regularTotal)throw new Error('Bundle price cannot be higher than the selected products total.');
  db.exec('BEGIN');try{const values=[name,slug,String(body.description||'').trim(),String(body.image).trim(),price,String(body.badge||'').trim(),body.active===false?0:1,Number(body.sort_order)||0];if(id)db.prepare('UPDATE catalog_bundles SET name=?,slug=?,description=?,image=?,price=?,badge=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);else id=Number(db.prepare('INSERT INTO catalog_bundles (name,slug,description,image,price,badge,active,sort_order) VALUES (?,?,?,?,?,?,?,?)').run(...values).lastInsertRowid);db.prepare('DELETE FROM catalog_bundle_items WHERE bundle_id=?').run(id);const add=db.prepare('INSERT INTO catalog_bundle_items (bundle_id,product_id,quantity) VALUES (?,?,?)');items.forEach(item=>add.run(id,Number(item.product_id),Math.max(1,Number(item.quantity)||1)));db.exec('COMMIT');return listCatalogBundles().find(item=>item.id===Number(id));}catch(error){db.exec('ROLLBACK');throw error;}
}

function listArticles(activeOnly=false){return db.prepare(`SELECT * FROM articles${activeOnly?" WHERE active=1 AND (publish_date='' OR publish_date<=date('now'))":''} ORDER BY publish_date DESC,id DESC`).all().map(item=>({...item,active:Boolean(item.active)}));}
function getArticleBySlug(slug){const item=db.prepare('SELECT * FROM articles WHERE slug=?').get(slug);return item?{...item,active:Boolean(item.active)}:null;}
function saveArticle(body,id=null){const title=String(body.title||'').trim(),slug=slugify(body.slug||title);if(!title||!slug||!String(body.image||'').trim())throw new Error('Article title and featured image are required.');const values=[title,slug,String(body.excerpt||'').trim(),sanitizeRichHtml(body.content),String(body.image).trim(),String(body.category||'Wellness').trim(),String(body.tags||'').trim(),String(body.author||'Diran Naturals').trim(),String(body.publish_date||'').trim(),String(body.seo_title||'').trim(),String(body.seo_description||'').trim(),body.active===false?0:1];if(id)db.prepare('UPDATE articles SET title=?,slug=?,excerpt=?,content=?,image=?,category=?,tags=?,author=?,publish_date=?,seo_title=?,seo_description=?,active=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);else id=Number(db.prepare('INSERT INTO articles (title,slug,excerpt,content,image,category,tags,author,publish_date,seo_title,seo_description,active) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)').run(...values).lastInsertRowid);return db.prepare('SELECT * FROM articles WHERE id=?').get(id);}

function listReels(activeOnly=false){return db.prepare(`SELECT * FROM instagram_reels${activeOnly?' WHERE active=1':''} ORDER BY sort_order,id DESC`).all().map(item=>({...item,active:Boolean(item.active)}));}
function saveReel(body,id=null){const url=String(body.reel_url||'').trim();if(!/^https:\/\/(www\.)?instagram\.com\/(reel|p)\//i.test(url))throw new Error('Enter a valid public Instagram reel URL.');const values=[url,String(body.caption||'').trim(),String(body.thumbnail||'').trim(),body.active===false?0:1,Number(body.sort_order)||0];if(id)db.prepare('UPDATE instagram_reels SET reel_url=?,caption=?,thumbnail=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);else id=Number(db.prepare('INSERT INTO instagram_reels (reel_url,caption,thumbnail,active,sort_order) VALUES (?,?,?,?,?)').run(...values).lastInsertRowid);return db.prepare('SELECT * FROM instagram_reels WHERE id=?').get(id);}

function listPromos(activeOnly=false){return db.prepare(`SELECT pb.*,c.name AS category_name,c.slug AS category_slug FROM promo_blocks pb JOIN categories c ON c.id=pb.category_id${activeOnly?' WHERE pb.active=1':''} ORDER BY pb.sort_order,pb.id`).all().map(item=>({...item,active:Boolean(item.active)}));}
function savePromo(body,id=null){const categoryId=Number(body.category_id),category=db.prepare('SELECT id FROM categories WHERE id=?').get(categoryId),title=String(body.title||'').trim(),image=String(body.image||'').trim();if(!category||!title||!image)throw new Error('Category, title and image are required.');if(body.active!==false){const count=db.prepare(`SELECT COUNT(*) AS count FROM promo_blocks WHERE active=1${id?' AND id!=?':''}`).get(...(id?[id]:[])).count;if(count>=3)throw new Error('Only three active category promotions are allowed.');}const values=[categoryId,title,image,body.active===false?0:1,Number(body.sort_order)||0];if(id)db.prepare('UPDATE promo_blocks SET category_id=?,title=?,image=?,active=?,sort_order=?,updated_at=CURRENT_TIMESTAMP WHERE id=?').run(...values,id);else id=Number(db.prepare('INSERT INTO promo_blocks (category_id,title,image,active,sort_order) VALUES (?,?,?,?,?)').run(...values).lastInsertRowid);return listPromos().find(item=>item.id===Number(id));}

module.exports = { db, slugify, sanitizeRichHtml, cleanProduct, listProducts, getProductBySlug, getProductById, listCategories, listSlides, listAnnouncements, listBundles, listCatalogBundles, listArticles, getArticleBySlug, listReels, listPromos, saveProduct, saveCategory, saveSlide, saveAnnouncement, saveBundle, saveCatalogBundle, saveArticle, saveReel, savePromo };

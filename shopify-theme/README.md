# Diran Naturals – Shopify theme

Online Store 2.0 theme that reproduces the current Next.js storefront (same CSS, same markup classes).
The original stylesheets are in `assets/` and are loaded per template, like the Next.js routes did.

## Preview / upload
```
npm i -g @shopify/cli
shopify theme dev  --store <your-store>.myshopify.com     # live preview
shopify theme push --store <your-store>.myshopify.com --unpublished
shopify theme check
```

## Store settings the theme expects
- **Currency PKR**, and *Settings > General > Store currency display* → `Rs {{amount_no_decimals}}` (HTML with/without currency) so prices read "Rs 1200".
- **Menus** (Content > Menus): `main-menu` (header; All products, Panjeeri, Honey, Articles, Our story, Contact) and `footer` (categories).
- **Blog** handle `news` (matches `redirects.csv`).
- **Home page**: in the theme editor pick a collection for "Shop Bestsellers" and "Shop Bundles", a blog for "Knowledge Center", and fill in reels / reviews / promo cards.
- **Product options**: an option named **Size** renders as buttons, an option named **Pack** (or **Bundle**) renders as the "Choose your bundle" cards. The export script already produces this.
- Payments: enable *Cash on Delivery* under Settings > Payments > Manual payment methods.

## Not in the theme (needs an app or checkout setting)
- Product reviews → install a reviews app and add its block to the "Product reviews" section.
- Real bundles (the old `catalog_bundles`) → Shopify Bundles app.
- Card / JazzCash / Easypaisa → a Pakistan payment gateway app.
- Checkout look & feel → Settings > Checkout and branding.

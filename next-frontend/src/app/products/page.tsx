import type { Metadata } from "next";
import "../styles/style.css";
import "../styles/dynamic-store.css";
import "../styles/frontend-dynamic.css";
import "../styles/psd-responsive.css";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";
import LegacyScripts from "@/components/legacy-scripts";

export const metadata: Metadata = {
  title: "All Products | Diran Naturals",
  description: "Shop natural food products from Diran Naturals.",
};

export default function ProductsPage() {
  return (
    <div className="psd-home category-page products-page" data-next-app>
      <SiteHeader active="products" />
      <main className="catalog section wrap" data-page="products">
        <section className="page-hero">
          <div>
            <p>DIRAN NATURALS CATALOG</p>
            <h1>Shop All Products</h1>
            <p>Browse our natural food range and choose something for your home.</p>
          </div>
        </section>
        <div className="catalog-tools">
          <div className="category-filters" data-products-categories />
          <label className="products-search">
            Search products
            <input type="search" data-product-search placeholder="Search by name or category" />
          </label>
          <p className="catalog-result" data-product-result>Loading products...</p>
        </div>
        <div className="product-grid" data-all-products><Skeleton count={8} /></div>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey="products" sources={["/cart-drawer.js", "/api-client.js", "/site-pages.js"]} />
    </div>
  );
}

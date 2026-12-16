import type { Metadata } from "next";
import "../../styles/style.css";
import "../../styles/cart-drawer.css";
import "../../styles/frontend-dynamic.css";
import "../../styles/psd-responsive.css";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";
import LegacyScripts from "@/components/legacy-scripts";

export const metadata: Metadata = {
  title: "Category | Diran Naturals",
  description: "Explore Diran Naturals products.",
};

type CategoryPageProps = {
  params: Promise<{ slug: string }>;
};

export const instant = false;

export default async function CategoryPage({ params }: CategoryPageProps) {
  const { slug } = await params;

  return (
    <div className="psd-home category-page" data-next-app>
      <SiteHeader active={`category/${slug}`} />
      <main className="catalog section wrap" data-page="category" data-category-slug={slug}>
        <section className="page-hero" data-category-hero><Skeleton kind="block" count={1} /></section>
        <div className="product-grid" data-page-products><Skeleton count={4} /></div>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey={`category/${slug}`} sources={["/cart-drawer.js", "/api-client.js", "/site-pages.js"]} />
    </div>
  );
}

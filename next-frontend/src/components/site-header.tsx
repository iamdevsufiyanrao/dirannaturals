import Link from "next/link";
import NavLinks from "@/components/nav-links";
import SiteChromeScript from "@/components/site-chrome-script";
import "../app/styles/cart-drawer.css";

type SiteHeaderProps = {
  /** "products", "articles", "account", "cart", "category/<slug>" or "" for no highlight */
  active?: string;
  /** On the home page the story/contact links stay on the same page */
  home?: boolean;
};

/** The one header used by every storefront page. */
export default function SiteHeader({ active = "", home = false }: SiteHeaderProps) {
  return (
    <>
      <div className="shipping site-shipping">FREE SHIPPING ALL OVER PAKISTAN</div>
      <header className="site-header diran-chrome">
        <div className="header-main">
          <form className="search" action="/products" role="search">
            <input type="search" name="q" placeholder="Search for panjeeri" aria-label="Search products" />
            <button type="submit" aria-label="Search">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="11" cy="11" r="7" />
                <path d="m20 20-4-4" />
              </svg>
            </button>
          </form>
          <Link className="brand" href="/" aria-label="Diran Naturals home">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img src="/assets/logo-transparent.png" alt="Diran Naturals" width={315} height={166} fetchPriority="high" />
          </Link>
          <div className="header-actions">
            <a href="/account" aria-label="Account" aria-current={active === "account" ? "page" : undefined}>
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <circle cx="12" cy="8" r="4" />
                <path d="M4 21a8 8 0 0 1 16 0" />
              </svg>
            </a>
            <button type="button" aria-label="Cart" data-open-cart aria-current={active === "cart" ? "page" : undefined}>
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M3 4h2l2.2 10.2a2 2 0 0 0 2 1.6h7.7a2 2 0 0 0 2-1.6L20 7H6" />
                <circle cx="10" cy="20" r="1" />
                <circle cx="18" cy="20" r="1" />
              </svg>
              <b data-cart-count>0</b>
            </button>
          </div>
        </div>
        <nav className="nav" aria-label="Primary navigation">
          <button className="menu-toggle" type="button" aria-expanded="false" data-chrome-menu>
            <span aria-hidden="true">☰</span> MENU
          </button>
          <div className="nav-links" data-category-nav>
            <NavLinks active={active} home={home} />
          </div>
        </nav>
      </header>
      <SiteChromeScript />
    </>
  );
}

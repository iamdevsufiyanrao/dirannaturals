import "./styles/style.css";
import "./styles/home-footer.css";
import "./styles/dynamic-store.css";
import "./styles/cart-drawer.css";
import "./styles/frontend-dynamic.css";
import "./styles/psd-responsive.css";
import Image from "next/image";
import LegacyScripts from "@/components/legacy-scripts";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";

export default function Home() {
  return (
    <div className="psd-home" data-next-app>
      <SiteHeader home />


      <main>
        <section className="hero hero-loading" data-hero>
          <div className="hero-copy">
            <div className="rating"><span>★★★★★</span> Join 4700+ satisfied customers</div>
            <h1><span>Healthy Food</span><span>with Natural</span><span>Ingredients</span></h1>
            <p>Packed with the power of nature that leave you<br />strong and invigorated</p>
            <a className="pill yellow" href="#products">SHOP OUR PRODUCTS</a>
          </div>
          <div className="hero-art" role="img" aria-label="Diran natural food products"></div>
          <div className="hero-controls">
            <button type="button" data-slide-prev aria-label="Previous slide">‹</button>
            <div className="hero-dots" data-slide-dots></div>
            <button type="button" data-slide-next aria-label="Next slide">›</button>
          </div>
        </section>

        <div className="ticker"><div className="ticker-track" data-marquee-track><span>100% ORGANIC PRODUCTS <b>+</b> MEGA DISCOUNTS FOR SUMMER <b>+</b> SHARBATS COMING SOON <b>+</b></span></div></div>

        <section className="catalog section wrap" id="products">
          <div className="section-title"><h2>Shop Bestsellers</h2><span></span></div>
          <div className="catalog-tools"><div className="category-filters" data-category-filters></div><p className="catalog-result" data-product-result></p></div>
          <div className="product-grid" data-products="best"><Skeleton count={4} /></div>
        </section>

        <section className="catalog section wrap bundles">
          <div className="section-title"><h2>Shop Bundles</h2><span></span></div>
          <div className="product-grid" data-bundle-products><Skeleton count={4} /></div>
        </section>

        <section className="impact">
          <div className="impact-inner wrap"><strong>10,000<sup>+</sup></strong><p>SATISFIED<br />CUSTOMERS<br />ACROSS<br />PAKISTAN</p></div>
        </section>

        <section className="referral" id="story">
          <div className="referral-image"><Image src="/assets/referral-products.jpg" alt="Diran honey, panjiri and pinni products" width={1200} height={908} unoptimized /></div>
          <div className="referral-copy"><h2>Refer Friends &amp; Save</h2><p>Share the love for Diran Naturals, and refer your friends. Give your friend a Rheal treat - 25% off their first 3 months. Get Rs 250 off your next order.</p><a className="pill green" href="#contact">REFER A FRIEND</a></div>
        </section>

        <section className="knowledge section wrap">
          <div className="section-title"><h2>Knowledge Center</h2><span></span></div>
          <div className="knowledge-grid" data-articles>
            <div className="knowledge-intro"><p>Guides, articles<br />and Scientific<br />research about<br />Natural Food</p><div><button>‹</button><button>›</button></div></div>
            <Skeleton kind="article" count={2} />
          </div>
        </section>

        <section className="social section wrap">
          <div className="section-title"><h2>Customer Loves Diran Naturals</h2><span></span></div>
          <p>Follow us at <strong data-instagram-handle>@DiranNaturals</strong></p>
          <div className="reels-grid" data-reels><Skeleton kind="reel" count={4} /></div>
        </section>

        <section className="reviews section wrap">
          <div className="section-title"><h2>Over 50+ Star Reviews</h2><span></span></div>
          <div className="review-row">
            <button className="review-arrow" data-direction="-1">‹</button>
            <div className="review-track"><Skeleton kind="article" count={3} /></div>
            <button className="review-arrow" data-direction="1">›</button>
          </div>
        </section>

        <section className="promos wrap"><div className="promo-grid" data-promos><Skeleton kind="article" count={3} /></div></section>
      </main>

      <SiteFooter />

      <LegacyScripts routeKey="home" sources={["/cart-drawer.js", "/api-client.js", "/script.js"]} />
    </div>
  );
}

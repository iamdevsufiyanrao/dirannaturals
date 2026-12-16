/* eslint-disable @next/next/no-img-element */
import type { Metadata } from "next";
import "../../styles/pdp.css";
import "../../styles/pdp-interactions.css";
import "../../styles/cart-drawer.css";
import "../../styles/home-footer.css";
import "../../styles/psd-responsive.css";
import LegacyScripts from "@/components/legacy-scripts";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";

export const instant = false;

export const metadata: Metadata = {
  title: "Product | Diran Naturals",
  description: "Explore natural food products from Diran Naturals.",
};

type ProductPageProps = {
  params: Promise<{ slug: string }>;
};

export default async function ProductPage({ params }: ProductPageProps) {
  const { slug } = await params;

  return (
    <div className="psd-pdp" data-next-app>
      <SiteHeader />


      <main data-loading>
        <section className="product-hero page-shell">
          <div className="gallery">
            <img className="main-product" src="/assets/pdp-main.png" alt="Diran Khalis Desi Panjeeri Mix 500g package" />
            <div className="thumb-row">
              <button type="button" data-gallery-prev aria-label="Previous image">‹</button>
              <img className="active" data-large="/assets/pdp-main.png" src="/assets/pdp-thumb-1.png" alt="Panjeeri package" />
              <img data-large="/assets/pdp-thumb-2.png" src="/assets/pdp-thumb-2.png" alt="Panjeeri lifestyle image" />
              <img data-large="/assets/pdp-thumb-3.png" src="/assets/pdp-thumb-3.png" alt="Panjeeri serving" />
              <button type="button" data-gallery-next aria-label="Next image">›</button>
            </div>
          </div>
          <div className="product-copy">
            <div className="product-rating"><span>★★★★★</span> (124 reviews)</div>
            <h1>Khalis Desi Panjeeri Mix<br /><small>(Nt Wt 500gms)</small></h1>
            <div className="size-choice"><strong>Choose an option:</strong><button className="selected">1Kg</button><button>500gms</button></div>
            <p>Handcrafted with pure desi ghee, premium nuts, our traditional Panjeeri is the ultimate blend of warmth, energy, and authentic taste.</p>
            <ul><li><strong>Nutrient-Dense Energy &amp; Immunity:</strong> Packed with pure desi ghee, premium dry fruits, and natural herbs.</li><li><strong>100% Pure &amp; Homemade Quality:</strong> Crafted using traditional Pakistani recipes.</li><li>Eat with milk, chai, or enjoy as a snack.</li></ul>
            <h2>Choose your bundle</h2>
            <div className="bundles">
              <button className="bundle active" type="button" data-pack="1" data-price="1200"><span>1 PACK</span><img src="/assets/pdp-main.png" alt="One pack" /><b>Rs 1200</b></button>
              <button className="bundle" type="button" data-pack="2" data-price="2200"><em>MOST POPULAR</em><span>2 PACKS</span><img src="/assets/pdp-main.png" alt="Two packs" /><b>Rs 2200</b><i>10% OFF</i></button>
              <button className="bundle" type="button" data-pack="3" data-price="3200"><em>BEST VALUE</em><span>3 PACKS</span><img src="/assets/pdp-main.png" alt="Three packs" /><b>Rs 3200</b><i>15% OFF</i></button>
            </div>
            <div className="cart-row"><div className="quantity"><button type="button" data-qty-minus>-</button><span data-quantity>1</span><button type="button" data-qty-plus>+</button></div><button className="cart" type="button" data-add-to-cart>ADD TO CART <span>•</span> <b data-cart-total>Rs 1200</b></button></div>
            <div className="guarantees">30 Day Money-Back Guarantee <span>|</span> 3–5 days delivery all over Pakistan</div>
          </div>
        </section>

        <section className="story page-shell"><p>Panjiri is one of those blends that have sentimental value for almost every Pakistani. Everything about it states culture and we are all for it. Nearly every household has a specific recipe that generations have handed down but due to excessive hassle people usually don’t have the time to make it at home. Apart from sentimental value, panjiri is also one of the healthiest snacks. All the ingredients in panjiri are healthy and have significant nutritional value and health benefits.</p><p>You might have seen many panjiris online, Love, Diran Panjeeri however is much more special because it is made by our beloved Amma’s hands. We make sure that you get complete health benefits with the highest quality ingredients and unmatchable taste.</p><p>Although today’s world has countless options for snacking, some of them are healthy and some are somewhat questionable but panjiri health benefits can surely surprise you.</p></section>

        <section className="faq page-shell"><div className="eyebrow">MORE INFORMATION</div><h2>Frequently asked questions</h2><div className="faq-list"><details><summary>What is the difference between “Vegan Muscle” and “Vegan Protein”?</summary><p>Both provide plant protein; the muscle blend includes additional performance-focused amino acids.</p></details><details><summary>What are BCAAs?</summary><p>Essential branched-chain amino acids that support muscle protein synthesis.</p></details><details><summary>What is creatine?</summary><p>A naturally occurring compound commonly used to support high-intensity performance.</p></details><details><summary>Is “Vegan Muscle” also suitable for recreational athletes?</summary><p>Yes, when used as part of a balanced diet and suitable routine.</p></details><details><summary>Are there safety instructions?</summary><p>Follow the pack directions and consult a qualified professional if you have dietary or medical concerns.</p></details></div></section>

        <section className="reviews"><div className="page-shell"><div className="review-summary"><div><h2>CUSTOMER REVIEWS</h2><strong>4.8 <span>★★★★★</span></strong><p>Based on 418 Reviews</p><button>WRITE A REVIEW</button></div><div className="bars"><div>5 <i><b style={{ width: "86%" }} /></i></div><div>4 <i><b style={{ width: "42%" }} /></i></div><div>3 <i><b style={{ width: "10%" }} /></i></div><div>2 <i><b style={{ width: "7%" }} /></i></div><div>1 <i><b style={{ width: "9%" }} /></i></div></div></div><div className="review-list" data-pdp-reviews><Skeleton kind="row" count={2} /></div><div className="pagination">‹ &nbsp; 1 2 3 4 5 6 7 8 &nbsp; ›</div></div></section>

        <section className="related page-shell"><div className="section-title"><h2>You may also like</h2><span /></div><div className="related-grid" data-related><Skeleton count={4} /></div></section>

        <section className="subscribe page-shell"><img src="/assets/pdp-subscribe.png" alt="Natural supplement packs" /><div><h2><em>Claim 15% discount</em> with any purchase<br />when you subscribe to our emails.</h2><form><input type="email" placeholder="Enter your email" aria-label="Email" /><button>SUBSCRIBE</button></form></div></section>
      </main>

      <SiteFooter />


      <dialog className="review-dialog" data-review-dialog><form data-review-form><h2>Write a review</h2><label>Your name<input name="name" required /></label><label>Rating<select name="rating"><option value="5">5 stars</option><option value="4">4 stars</option><option value="3">3 stars</option><option value="2">2 stars</option><option value="1">1 star</option></select></label><label>Review<textarea name="review" rows={5} minLength={10} required /></label><p data-review-message /><div><button type="button" data-close-review>Cancel</button><button type="submit">SUBMIT REVIEW</button></div></form></dialog>
      <style>{`.review-dialog{width:min(520px,calc(100% - 30px));border:0;padding:28px;box-shadow:0 20px 70px #0005}.review-dialog::backdrop{background:#0b2619aa}.review-dialog form{display:grid;gap:14px}.review-dialog h2{margin:0;color:#154123}.review-dialog label{display:grid;gap:6px;font:700 12px Montserrat,sans-serif}.review-dialog input,.review-dialog select,.review-dialog textarea{padding:11px;border:1px solid #aebcb2}.review-dialog div{display:flex;justify-content:flex-end;gap:8px}.review-dialog button{padding:11px 16px;border:1px solid #154123;background:#fff;color:#154123;font-weight:700}.review-dialog button[type=submit]{background:#154123;color:#fff}.review-empty{text-align:center;padding:35px;color:#647268}`}</style>
      <LegacyScripts routeKey={`product/${slug}`} sources={["/cart-drawer.js", "/api-client.js", "/pdp.js"]} />
    </div>
  );
}

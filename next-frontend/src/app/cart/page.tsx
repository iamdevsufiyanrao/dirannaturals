import type { Metadata } from "next";
import Link from "next/link";
import "../styles/style.css";
import "../styles/commerce.css";
import "../styles/psd-responsive.css";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";
import LegacyScripts from "@/components/legacy-scripts";

export const metadata: Metadata = {
  title: "Your Cart | Diran Naturals",
};

export default function CartPage() {
  return (
    <div className="psd-home commerce-page">
      <SiteHeader active="cart" />
      <main className="commerce">
        <div className="crumb"><Link href="/">Home</Link> / Shopping Cart</div>
        <h1>Your Cart</h1>
        <div className="cart-layout">
          <section data-cart-items><Skeleton kind="row" count={3} /></section>
          <aside className="summary">
            <h2>Order Summary</h2>
            <div><span>Subtotal</span><b data-subtotal>Rs 0</b></div>
            <div><span>Delivery</span><b>FREE</b></div>
            <div className="grand"><span>Total</span><b data-grand>Rs 0</b></div>
            <button data-checkout>PROCEED TO CHECKOUT</button>
            <Link href="/products">← Continue shopping</Link>
          </aside>
        </div>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey="cart" sources={["/cart-drawer.js", "/api-client.js", "/cart.js"]} />
    </div>
  );
}

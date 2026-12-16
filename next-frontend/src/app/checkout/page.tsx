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
  title: "Checkout | Diran Naturals",
};

export default function CheckoutPage() {
  return (
    <div className="psd-home commerce-page">
      <style>{`.checkout-error{color:#a32626;background:#fdeaea;border:1px solid #efc2c2;padding:10px 12px;font-size:13px;font-weight:600}.coupon-box{display:grid!important;grid-template-columns:1fr auto;gap:7px;border:0!important}.coupon-box input{min-width:0;padding:11px;border:1px solid #aaa}.coupon-box button{width:auto;height:auto;margin:0;padding:10px 13px}.coupon-message{grid-column:1/-1;margin:0;font-size:11px}.discount-row{color:#18743a}`}</style>
      <SiteHeader active="cart" />
      <main className="commerce">
        <div className="crumb"><Link href="/">Home</Link> / <Link href="/cart">Cart</Link> / Checkout</div>
        <h1>Checkout</h1>
        <div className="checkout-layout">
          <form data-checkout-form>
            <h2>Delivery details</h2>
            <div className="form-grid">
              <label>First name<input name="firstName" required /></label>
              <label>Last name<input name="lastName" required /></label>
              <label className="wide">Pakistan phone<input name="phone" type="tel" required pattern="(?:\+92|0)3[0-9]{9}" placeholder="03XXXXXXXXX or +923XXXXXXXXX" /></label>
              <label className="wide">Email<input name="email" type="email" required /></label>
              <label className="wide">Address<input name="address" required /></label>
              <label>City<input name="city" required /></label>
              <label>Postal code<input name="postal" /></label>
            </div>
            <h2>Payment</h2>
            <label className="payment"><input type="radio" defaultChecked disabled /> Cash on Delivery</label>
            <p className="checkout-error" data-checkout-error hidden />
            <button className="place" type="submit">PLACE ORDER</button>
          </form>
          <aside className="summary">
            <h2>Your order</h2>
            <div data-checkout-items><Skeleton kind="row" count={2} /></div>
            <div className="coupon-box">
              <input data-coupon-code placeholder="Coupon code" />
              <button type="button" data-apply-coupon>APPLY</button>
              <p className="coupon-message" data-coupon-message />
            </div>
            <div className="discount-row" data-discount-row hidden><span>Discount</span><b data-checkout-discount>Rs 0</b></div>
            <div className="grand"><span>Total</span><b data-checkout-total>Rs 0</b></div>
          </aside>
        </div>
        <section className="success" data-success hidden>
          <h2>Order received ✓</h2>
          <p>Thank you. Your order <strong data-order-number /> has been created successfully.</p>
          <p>Tracking number: <strong data-tracking-number /></p>
          <Link href="/account">VIEW ACCOUNT</Link>
          <Link href="/">RETURN HOME</Link>
        </section>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey="checkout" sources={["/cart-drawer.js", "/api-client.js", "/checkout.js"]} />
    </div>
  );
}

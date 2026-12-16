import type { Metadata } from "next";
import "../styles/style.css";
import "../styles/frontend-dynamic.css";
import "../styles/psd-responsive.css";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import LegacyScripts from "@/components/legacy-scripts";

export const metadata: Metadata = {
  title: "My Account | Diran Naturals",
  robots: { index: false, follow: false },
};

export default function AccountPage() {
  return (
    <div className="psd-home account-page" data-next-app>
      <SiteHeader active="account" />
      <main className="page-content" data-page="account">
        <div data-auth>
          <div className="account-grid">
            <section className="account-card">
              <h2>Sign in</h2>
              <form data-login>
                <label>Email<input name="email" type="email" required /></label>
                <label>Password<input name="password" type="password" required /></label>
                <button type="submit">SIGN IN</button>
                <button type="button" data-show-forgot>Forgot password</button>
                <p data-login-message />
              </form>
            </section>
            <section className="account-card">
              <h2>Create account</h2>
              <form data-register>
                <label>First name<input name="first_name" required /></label>
                <label>Last name<input name="last_name" /></label>
                <label>Email<input name="email" type="email" required /></label>
                <label>Pakistan phone<input name="phone" required pattern="(?:\+92|0)3[0-9]{9}" placeholder="03XXXXXXXXX" /></label>
                <label>Password<input name="password" type="password" minLength={8} required /></label>
                <button type="submit">REGISTER</button>
                <p data-register-message />
              </form>
            </section>
          </div>
          <section className="account-card" data-forgot hidden>
            <h2>Reset password</h2>
            <form data-forgot-form>
              <label>Email<input name="email" type="email" required /></label>
              <button type="submit">SEND RESET LINK</button>
              <p data-forgot-message />
            </form>
          </section>
          <section className="account-card" data-reset hidden>
            <h2>Choose a new password</h2>
            <form data-reset-form>
              <label>New password<input name="password" type="password" minLength={8} required /></label>
              <button type="submit">UPDATE PASSWORD</button>
              <p data-reset-message />
            </form>
          </section>
        </div>
        <section data-account hidden>
          <div className="page-hero">
            <div>
              <p>MY ACCOUNT</p>
              <h1 data-customer-name />
              <p data-customer-contact />
              <button data-logout>Sign out</button>
            </div>
          </div>
          <div className="account-grid">
            <section className="account-card"><h2>Saved details</h2><div data-profile /></section>
            <section className="account-card"><h2>Order history</h2><div data-account-orders /></section>
          </div>
        </section>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey="account" sources={["/cart-drawer.js", "/api-client.js", "/site-pages.js"]} />
    </div>
  );
}

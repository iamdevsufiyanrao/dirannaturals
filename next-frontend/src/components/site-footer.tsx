import Link from "next/link";
import { getStorefrontChrome } from "@/lib/api";

/** The one footer used by every storefront page; filled on the server so it never flashes empty. */
export default async function SiteFooter() {
  const { categories, settings, year } = await getStorefrontChrome();
  const handle = (settings.instagram_handle || "DiranNaturals").replace(/^@/, "");
  const contact = [
    { key: "phone", icon: "☎", value: settings.store_phone || "" },
    { key: "email", icon: "✉", value: settings.store_email || "" },
    { key: "address", icon: "●", value: settings.store_address || "Pakistan" },
  ];
  const storeName = (settings.store_name || "Diran Naturals").toUpperCase();

  return (
    <footer id="contact" className="site-footer diran-chrome-footer">
      <div className="footer-grid">
        <Link className="footer-brand" href="/">
          {/* eslint-disable-next-line @next/next/no-img-element */}
          <img src="/assets/logo-transparent.png" alt="Diran Naturals" width={315} height={166} loading="lazy" />
        </Link>
        <nav className="footer-column" aria-label="Footer categories">
          <h3>Categories</h3>
          <div data-footer-categories>
            {categories.map((category) => (
              <a key={category.slug} href={`/category/${encodeURIComponent(category.slug)}`}>{category.name}</a>
            ))}
          </div>
          <a href="/articles">Articles</a>
        </nav>
        <div className="footer-column footer-contact">
          <h3>Get In Touch</h3>
          {contact.map(({ key, icon, value }) => {
            const data = { [`data-footer-${key}`]: true };
            return (
              <p key={key} hidden={!value}>
                <span className="footer-icon" aria-hidden="true">{icon}</span>
                <span {...data}>{value}</span>
              </p>
            );
          })}
        </div>
        <div className="footer-socials" aria-label="Social links">
          <a data-footer-instagram href={settings.instagram_url || `https://www.instagram.com/${encodeURIComponent(handle)}/`} aria-label="Instagram" target="_blank" rel="noopener">◎</a>
          <a data-footer-tiktok href={settings.tiktok_url || "#"} aria-label="TikTok">♪</a>
          <a data-footer-facebook href={settings.facebook_url || "#"} aria-label="Facebook">f</a>
        </div>
        <nav className="footer-column footer-legal" aria-label="Legal">
          <a href="#">Privacy Policy</a>
          <a href="#">DMCA</a>
          <a href="#">Cookie</a>
          <a href="#">Terms of Use</a>
        </nav>
      </div>
      <div className="footer-copy">
        <span data-footer-support>{settings.store_email || "support@thebroglo.com"}</span>
        <br />
        <span data-footer-copyright>Copyright © {year} {storeName}, All Rights Reserved</span>
        <div className="payment-methods" aria-label="Accepted payment methods">
          <span>VISA</span><span>Mastercard</span><span>PayPal</span><span>COD</span>
        </div>
      </div>
    </footer>
  );
}

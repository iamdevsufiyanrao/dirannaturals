import { getStorefrontChrome } from "@/lib/api";

type NavLinksProps = {
  /** "products", "articles", "category/<slug>", or anything else for no highlight */
  active?: string;
  /** On the home page the story/contact links stay on the same page */
  home?: boolean;
};

export default async function NavLinks({ active = "", home = false }: NavLinksProps) {
  const { categories } = await getStorefrontChrome();
  const links = [
    { href: "/products", label: "ALL PRODUCTS", key: "products" },
    ...categories.map((category) => ({
      href: `/category/${encodeURIComponent(category.slug)}`,
      label: category.name.toUpperCase(),
      key: `category/${category.slug}`,
    })),
    { href: "/articles", label: "ARTICLES", key: "articles" },
    { href: home ? "#story" : "/#story", label: "OUR STORY", key: "story" },
    { href: home ? "#contact" : "/#contact", label: "CONTACT", key: "contact" },
  ];

  return (
    <>
      {links.map(({ href, label, key }) => (
        <a
          href={href}
          key={key}
          className={active === key ? "active" : undefined}
          aria-current={active === key ? "page" : undefined}
        >
          {label}
        </a>
      ))}
    </>
  );
}

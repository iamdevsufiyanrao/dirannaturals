import { cacheLife } from "next/cache";

export type NavCategory = { name: string; slug: string };

export type StoreSettings = {
  store_name?: string;
  store_phone?: string;
  store_email?: string;
  store_address?: string;
  instagram_handle?: string;
  instagram_url?: string;
  facebook_url?: string;
  tiktok_url?: string;
};

export type Article = {
  id: number | string;
  title: string;
  slug: string;
  excerpt: string;
  content: string;
  image: string;
  category: string;
  tags?: string;
  author: string;
  publish_date: string;
  seo_title?: string;
  seo_description?: string;
};

export const FALLBACK_CATEGORIES: NavCategory[] = [
  { name: "Panjeeri", slug: "panjeeri" },
  { name: "Honey", slug: "honey" },
  { name: "Bundles", slug: "bundles" },
];

export function apiOrigin() {
  return (
    process.env.LARAVEL_API_ORIGIN ||
    (process.env.NODE_ENV === "production" ? "https://dirannaturals.com" : "http://127.0.0.1:8000")
  ).replace(/\/+$/, "");
}

export function mediaUrl(path: string | undefined | null) {
  if (!path) return "/assets/article-honey.jpg";
  if (/^(https?:)?\/\//.test(path) || path.startsWith("/")) return path;
  return `/${path}`;
}

async function getJson<T>(path: string): Promise<T | null> {
  try {
    const response = await fetch(`${apiOrigin()}${path}`, {
      headers: { Accept: "application/json" },
      signal: AbortSignal.timeout(8000),
    });
    if (!response.ok) return null;
    return (await response.json()) as T;
  } catch {
    return null;
  }
}

type StorefrontChrome = {
  categories: NavCategory[];
  settings: StoreSettings;
  year: number;
};

/** Navigation categories and store settings shared by the header and footer of every page. */
export async function getStorefrontChrome(): Promise<StorefrontChrome> {
  "use cache";
  cacheLife("minutes");

  const data = await getJson<{
    categories?: { name: string; slug: string; nav_visible?: boolean }[];
    settings?: StoreSettings;
  }>("/api/storefront");
  const categories = (data?.categories || [])
    .filter((category) => category.nav_visible)
    .map(({ name, slug }) => ({ name, slug }));

  return {
    categories: categories.length ? categories : FALLBACK_CATEGORIES,
    settings: data?.settings || {},
    year: new Date().getFullYear(),
  };
}

export async function getArticle(slug: string): Promise<{ article: Article; related: Article[] } | null> {
  "use cache";
  cacheLife("minutes");

  const data = await getJson<{ article?: Article; related?: Article[] }>(
    `/api/articles/${encodeURIComponent(slug)}`,
  );
  if (!data?.article) return null;
  return { article: data.article, related: data.related || [] };
}

export async function getArticles(): Promise<Article[] | null> {
  "use cache";
  cacheLife("minutes");

  const data = await getJson<{ articles?: Article[] }>("/api/articles");
  return data?.articles ?? null;
}

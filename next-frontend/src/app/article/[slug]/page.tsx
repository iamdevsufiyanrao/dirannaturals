import type { Metadata } from "next";
import Link from "next/link";
import "../../styles/style.css";
import "../../styles/frontend-dynamic.css";
import "../../styles/psd-responsive.css";
import ArticleCard from "@/components/article-card";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";
import LegacyScripts from "@/components/legacy-scripts";
import { getArticle, mediaUrl } from "@/lib/api";
import { normalizeArticleHtml } from "@/lib/article-html";

type ArticlePageProps = {
  params: Promise<{ slug: string }>;
};

export const instant = false;

function cleanSlug(slug: string) {
  const decoded = decodeURIComponent(slug);
  return decoded.startsWith("slug-") ? decoded.slice(5) : decoded;
}

export async function generateMetadata({ params }: ArticlePageProps): Promise<Metadata> {
  const { slug } = await params;
  const data = await getArticle(cleanSlug(slug));
  if (!data) return { title: "Article | Diran Naturals", description: "Read articles from Diran Naturals." };
  const { article } = data;
  const description = article.seo_description || article.excerpt;
  return {
    title: article.seo_title || `${article.title} | Diran Naturals`,
    description,
    keywords: article.tags,
    openGraph: {
      title: article.seo_title || article.title,
      description,
      type: "article",
      images: article.image ? [mediaUrl(article.image)] : undefined,
    },
  };
}

export default async function ArticlePage({ params }: ArticlePageProps) {
  const { slug } = await params;
  const data = await getArticle(cleanSlug(slug));
  const article = data?.article;

  return (
    <div className="psd-home article-page" data-next-app>
      <SiteHeader active="articles" />
      {article ? (
        <main className="article-main">
          <p className="article-crumb"><Link href="/">Home</Link> / <Link href="/articles">Articles</Link> / {article.category}</p>
          <article className="article-body article-full">
            {/* eslint-disable-next-line @next/next/no-img-element */}
            <img className="article-hero-image" src={mediaUrl(article.image)} alt={article.title} width={1200} height={800} fetchPriority="high" />
            <div className="article-meta">
              <span>{article.category}</span>
              <span>{article.publish_date}</span>
              <span>By {article.author}</span>
            </div>
            <h1>{article.title}</h1>
            {article.excerpt ? <p className="article-excerpt">{article.excerpt}</p> : null}
            <div className="article-content" dangerouslySetInnerHTML={{ __html: normalizeArticleHtml(article.content) }} />
          </article>
          {data.related.length ? (
            <section className="article-related">
              <h2>Related articles</h2>
              <div className="article-grid">
                {data.related.map((item) => <ArticleCard key={item.slug} article={item} />)}
              </div>
            </section>
          ) : null}
        </main>
      ) : (
        // The server could not reach the API: the page script loads the article in the browser.
        <main className="page-content" data-page="article" data-article-slug={slug}>
          <article className="article-body" data-article>
            <Skeleton kind="block" count={1} />
            <Skeleton kind="article" count={1} />
          </article>
          <section style={{ marginTop: 50 }}>
            <h2>Related articles</h2>
            <div className="article-grid" data-related><Skeleton kind="article" count={3} /></div>
          </section>
        </main>
      )}
      <SiteFooter />
      <LegacyScripts routeKey={`article/${slug}`} sources={["/cart-drawer.js", "/api-client.js", "/site-pages.js"]} />
    </div>
  );
}

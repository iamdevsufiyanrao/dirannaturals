import Image from "next/image";
import type { Metadata } from "next";
import "../styles/style.css";
import "../styles/frontend-dynamic.css";
import "../styles/psd-responsive.css";
import ArticleCard from "@/components/article-card";
import SiteHeader from "@/components/site-header";
import SiteFooter from "@/components/site-footer";
import Skeleton from "@/components/skeleton";
import LegacyScripts from "@/components/legacy-scripts";
import { getArticles } from "@/lib/api";

export const metadata: Metadata = {
  title: "Articles | Diran Naturals",
  description: "Guides and articles from Diran Naturals.",
};

export default async function ArticlesPage() {
  const articles = await getArticles();

  return (
    <div className="psd-home articles-page" data-next-app>
      <SiteHeader active="articles" />
      {/* When the server could not load the list, the page script fills the grid in the browser. */}
      <main className="page-content" data-page={articles ? undefined : "articles"}>
        <section className="page-hero">
          <div>
            <p>DIRAN KNOWLEDGE CENTER</p>
            <h1>Natural food guides and thoughtful everyday ideas.</h1>
          </div>
          <Image src="/assets/article-honey.jpg" alt="Diran Naturals articles" width={1200} height={800} unoptimized />
        </section>
        <div className="article-grid" data-article-grid>
          {articles ? (
            articles.length ? articles.map((article) => <ArticleCard key={article.slug} article={article} />) : <p>No articles published yet.</p>
          ) : (
            <Skeleton kind="article" count={6} />
          )}
        </div>
      </main>
      <SiteFooter />
      <LegacyScripts routeKey="articles" sources={["/cart-drawer.js", "/api-client.js", "/site-pages.js"]} />
    </div>
  );
}

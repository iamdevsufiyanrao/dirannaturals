import { mediaUrl, type Article } from "@/lib/api";

export default function ArticleCard({ article }: { article: Article }) {
  return (
    <article className="article-card">
      <a href={`/article/${encodeURIComponent(article.slug)}`}>
        {/* eslint-disable-next-line @next/next/no-img-element */}
        <img src={mediaUrl(article.image)} alt={article.title} loading="lazy" width={600} height={400} />
        <div>
          <small>{article.category} · {article.publish_date}</small>
          <h2>{article.title}</h2>
          <p>{article.excerpt}</p>
        </div>
      </a>
    </article>
  );
}

import type { NextConfig } from "next";

const nextConfig: NextConfig = {
  output: "standalone",
  // Changes on every build so browsers fetch fresh copies of the legacy page scripts.
  env: { DIRAN_ASSET_VERSION: Date.now().toString(36) },
  cacheComponents: true,
  partialPrefetching: true,
  async rewrites() {
    const apiOrigin = process.env.LARAVEL_API_ORIGIN || "http://127.0.0.1:8000";

    return [
      {
        source: "/api/:path*",
        destination: `${apiOrigin}/api/:path*`,
      },
    ];
  },
  async redirects() {
    return [
      { source: "/index.html", destination: "/", permanent: false },
      { source: "/product.html", destination: "/product", permanent: false },
      { source: "/category.html", destination: "/category", permanent: false },
      { source: "/articles.html", destination: "/articles", permanent: false },
      { source: "/article.html", destination: "/article", permanent: false },
      { source: "/account.html", destination: "/account", permanent: false },
      { source: "/cart.html", destination: "/cart", permanent: false },
      { source: "/checkout.html", destination: "/checkout", permanent: false },
    ];
  },
};

export default nextConfig;

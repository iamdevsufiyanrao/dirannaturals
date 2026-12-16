import type { NextRequest } from "next/server";

// Old links (/article?slug=...) move to the clean URL /article/<slug>.
// Relative Location: behind the host's proxy request.url carries the internal address (0.0.0.0:port).
export function GET(request: NextRequest) {
  const slug = request.nextUrl.searchParams.get("slug");
  const destination = slug ? `/article/${encodeURIComponent(slug)}` : "/articles";

  return new Response(null, { status: 308, headers: { Location: destination } });
}

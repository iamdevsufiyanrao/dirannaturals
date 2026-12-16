import type { NextRequest } from "next/server";

// Relative Location: behind the host's proxy request.url carries the internal address (0.0.0.0:port).
export function GET(request: NextRequest) {
  const slug = request.nextUrl.searchParams.get("slug");
  const destination = slug ? `/category/${encodeURIComponent(slug)}` : "/products";

  return new Response(null, { status: 308, headers: { Location: destination } });
}

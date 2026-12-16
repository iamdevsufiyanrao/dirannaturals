import type { NextRequest } from "next/server";

// Relative Location: behind the host's proxy request.url carries the internal address (0.0.0.0:port).
export function GET(request: NextRequest) {
  const slug = request.nextUrl.searchParams.get("slug") || "khalis-desi-panjeeri-mix";

  return new Response(null, { status: 308, headers: { Location: `/products/${encodeURIComponent(slug)}` } });
}

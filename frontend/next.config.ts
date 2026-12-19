import type { NextConfig } from "next";

/*
 * `cacheComponents` (shipped on by create-next-app) refuses to prerender any
 * route that reads cookies() outside a <Suspense> boundary. The site header
 * reads the session on every page, and most routes here are per-user anyway,
 * so the feature would mean a Suspense dance on every page in exchange for a
 * static shell this app cannot use — and a header that flashes "signed out"
 * before hydrating.
 *
 * Turned off deliberately: pages are server-rendered per request, which is
 * what the frontend plan specified. `partialPrefetching` goes with it, since
 * it is part of the same cache-components model.
 */
const nextConfig: NextConfig = {
  turbopack: {
    rules: {
      "*.css": {
        loaders: ["@tailwindcss/turbopack"],
        as: "*.css",
      },
    },
  },
};

export default nextConfig;

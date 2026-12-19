import type { Metadata, Viewport } from "next";
import { SiteHeader } from "@/components/site-header";
import { getCurrentUser } from "@/lib/api";
import "./globals.css";

/*
 * No webfont. The scaffold shipped Geist from next/font/google, which was
 * downloaded but never actually applied — the body stack was Arial. A system
 * font stack costs nothing and renders on first paint.
 */

export const metadata: Metadata = {
  title: {
    default: "medFinder",
    template: "%s · medFinder",
  },
  description:
    "Find a medicine, ask a pharmacy whether it is in stock, and get an answer you can rely on.",
};

export const viewport: Viewport = {
  width: "device-width",
  initialScale: 1,
};

export default async function RootLayout({
  children,
}: Readonly<{ children: React.ReactNode }>) {
  // Read once here so every page gets a header that matches the viewer,
  // rather than each page fetching the user again.
  const user = await getCurrentUser();

  return (
    <html lang="en" className="h-full antialiased">
      <body className="flex min-h-full flex-col font-sans">
        <SiteHeader user={user} />

        <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 md:py-8 lg:px-8 lg:py-10">
          {children}
        </main>

        <footer className="border-t border-slate-800 px-4 py-6 sm:px-6 lg:px-8">
          <p className="mx-auto max-w-7xl text-xs text-slate-500">
            medFinder · TechTalks internship project. Catalogue stock is
            pharmacy-reported and never a guarantee — only a pharmacy&rsquo;s
            reply to an inquiry confirms availability.
          </p>
        </footer>
      </body>
    </html>
  );
}

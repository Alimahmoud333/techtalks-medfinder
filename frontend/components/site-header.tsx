import Link from "next/link";
import { logout } from "@/app/actions/auth";
import { MobileDrawer } from "@/components/mobile-drawer";
import { RoleBadge } from "@/components/ui";
import { navLinksFor } from "@/lib/nav";
import type { User } from "@/lib/types";

/**
 * Logout is a plain form posting to a server action, so it needs no client
 * JavaScript and works before hydration.
 */
function LogoutForm({ full = false }: { full?: boolean }) {
  return (
    <form action={logout}>
      <button
        type="submit"
        className={`flex min-h-11 items-center justify-center rounded-lg border border-slate-800 px-3 text-sm font-medium text-slate-300 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none ${
          full ? "w-full" : ""
        }`}
      >
        Sign out
      </button>
    </form>
  );
}

/**
 * The site header.
 *
 * Layout follows the responsive rule: the logo holds the left corner and the
 * drawer trigger the right, never adjacent. The drawer therefore opens from
 * the right, under the button that was pressed.
 */
export function SiteHeader({ user }: { user: User | null }) {
  const links = navLinksFor(user?.role ?? null);

  return (
    <header className="sticky top-0 z-40 border-b border-slate-800 bg-slate-950/95">
      <div className="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        <Link
          href="/"
          // focus-visible, not focus: a mouse click would otherwise leave the
          // logo ringed as though it were a selected tab.
          className="flex items-center gap-2.5 rounded-lg focus-visible:ring-2 focus-visible:ring-indigo-500/50 focus-visible:outline-none"
        >
          <span className="flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-sm font-bold text-white">
            mF
          </span>
          <span className="text-lg font-bold tracking-tight text-slate-100">
            medFinder
          </span>
        </Link>

        <nav className="hidden items-center gap-1 lg:flex">
          {links.map((link) => (
            <Link
              key={link.href}
              href={link.href}
              className="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-300 hover:bg-slate-900 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
            >
              {link.label}
            </Link>
          ))}
        </nav>

        <div className="flex items-center gap-3">
          <div className="hidden items-center gap-3 lg:flex">
            {user ? (
              <>
                <Link
                  href="/profile"
                  className="flex items-center gap-2 rounded-lg px-2 py-1 hover:bg-slate-900 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  <span className="text-sm font-medium text-slate-200">
                    {user.name}
                  </span>
                  <RoleBadge role={user.role} />
                </Link>
                <LogoutForm />
              </>
            ) : (
              <>
                <Link
                  href="/login"
                  className="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-slate-300 hover:bg-slate-900 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  Sign in
                </Link>
                <Link
                  href="/register"
                  className="flex min-h-11 items-center rounded-lg bg-indigo-600 px-4 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 active:bg-indigo-700 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  Create account
                </Link>
              </>
            )}
          </div>

          <MobileDrawer links={links}>
            {user ? (
              <div className="space-y-3">
                <Link
                  href="/profile"
                  className="flex min-h-11 items-center justify-between rounded-lg px-3 hover:bg-slate-800 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  <span className="text-sm font-medium text-slate-200">
                    {user.name}
                  </span>
                  <RoleBadge role={user.role} />
                </Link>
                <LogoutForm full />
              </div>
            ) : (
              <div className="space-y-2">
                <Link
                  href="/login"
                  className="flex min-h-11 w-full items-center justify-center rounded-lg border border-slate-800 px-3 text-sm font-medium text-slate-200 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  Sign in
                </Link>
                <Link
                  href="/register"
                  className="flex min-h-11 w-full items-center justify-center rounded-lg bg-indigo-600 px-3 text-sm font-semibold text-white hover:bg-indigo-500 active:bg-indigo-700 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  Create account
                </Link>
              </div>
            )}
          </MobileDrawer>
        </div>
      </div>
    </header>
  );
}

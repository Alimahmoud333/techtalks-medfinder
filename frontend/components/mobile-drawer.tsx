"use client";

import Link from "next/link";
import { useEffect, useState } from "react";
import type { NavLink } from "@/lib/nav";

/**
 * Mobile navigation: a side drawer that slides in over the content from the
 * right, under the trigger the thumb just pressed. Never a panel that expands
 * downward from the header.
 *
 * This is one of the few genuinely interactive leaves in the app, so it is
 * also one of the few client components.
 */
export function MobileDrawer({
  links,
  children,
}: {
  links: NavLink[];
  /** Account actions — rendered at the foot of the drawer below lg. */
  children?: React.ReactNode;
}) {
  const [open, setOpen] = useState(false);

  // Close on Escape, and stop the page behind the drawer from scrolling.
  useEffect(() => {
    if (!open) {
      return;
    }

    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        setOpen(false);
      }
    };

    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = "hidden";
    window.addEventListener("keydown", onKeyDown);

    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener("keydown", onKeyDown);
    };
  }, [open]);

  return (
    <>
      <button
        type="button"
        onClick={() => setOpen(true)}
        aria-label="Open navigation"
        aria-expanded={open}
        className="flex min-h-11 min-w-11 items-center justify-center rounded-lg border border-slate-800 bg-slate-900 text-slate-300 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none lg:hidden"
      >
        <svg
          aria-hidden="true"
          viewBox="0 0 24 24"
          fill="none"
          stroke="currentColor"
          strokeWidth="2"
          strokeLinecap="round"
          className="h-5 w-5"
        >
          <path d="M4 7h16M4 12h16M4 17h16" />
        </svg>
      </button>

      {open ? (
        <div className="fixed inset-0 z-50 lg:hidden">
          <button
            type="button"
            aria-label="Close navigation"
            onClick={() => setOpen(false)}
            className="drawer-overlay absolute inset-0 h-full w-full bg-slate-950/80"
          />

          <div className="drawer-panel absolute inset-y-0 right-0 flex w-[min(20rem,85vw)] flex-col border-l border-slate-800 bg-slate-900 shadow-2xl shadow-black/50">
            <div className="flex items-center justify-between border-b border-slate-800 px-4 py-4">
              <span className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                Menu
              </span>
              <button
                type="button"
                onClick={() => setOpen(false)}
                aria-label="Close navigation"
                className="flex min-h-11 min-w-11 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
              >
                <svg
                  aria-hidden="true"
                  viewBox="0 0 24 24"
                  fill="none"
                  stroke="currentColor"
                  strokeWidth="2"
                  strokeLinecap="round"
                  className="h-5 w-5"
                >
                  <path d="M6 6l12 12M18 6L6 18" />
                </svg>
              </button>
            </div>

            <nav className="flex-1 overflow-y-auto px-3 py-4">
              <ul className="space-y-1">
                {links.map((link) => (
                  <li key={link.href}>
                    <Link
                      href={link.href}
                      onClick={() => setOpen(false)}
                      className="flex min-h-11 items-center rounded-lg px-3 text-base font-medium text-slate-300 hover:bg-slate-800 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                    >
                      {link.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </nav>

            {children ? (
              <div className="border-t border-slate-800 px-3 py-4">
                {children}
              </div>
            ) : null}
          </div>
        </div>
      ) : null}
    </>
  );
}

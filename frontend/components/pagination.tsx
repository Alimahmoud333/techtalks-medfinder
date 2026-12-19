import Link from "next/link";
import type { Paginated } from "@/lib/types";

/**
 * Pagination as links, not buttons.
 *
 * Page state lives in the query string, so a filtered page is linkable,
 * shareable, and survives a reload — and the control needs no client
 * JavaScript at all.
 *
 * `scroll={false}` on both links is deliberate: Next scrolls to the top of
 * the document on navigation by default, which on a paged list reads as a
 * full page reload — the viewport jumps away from the control that was just
 * pressed. Holding the scroll position keeps the pager under the cursor with
 * the new rows rendered above it.
 */
export function Pagination<T>({
  page,
  basePath,
  params = {},
}: {
  page: Paginated<T>;
  basePath: string;
  /** Filters to carry across page changes. */
  params?: Record<string, string | undefined>;
}) {
  if (page.last_page <= 1) {
    return null;
  }

  const href = (target: number) => {
    const query = new URLSearchParams();

    for (const [key, value] of Object.entries(params)) {
      if (value) {
        query.set(key, value);
      }
    }

    query.set("page", String(target));

    return `${basePath}?${query.toString()}`;
  };

  const linkClasses =
    "flex min-h-11 items-center rounded-lg border border-slate-800 px-4 text-sm font-medium text-slate-200 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none";

  const disabledClasses =
    "flex min-h-11 items-center rounded-lg border border-slate-900 px-4 text-sm font-medium text-slate-600";

  return (
    <nav
      aria-label="Pagination"
      className="mt-6 flex items-center justify-between gap-4"
    >
      {page.current_page > 1 ? (
        <Link
          href={href(page.current_page - 1)}
          scroll={false}
          className={linkClasses}
        >
          Previous
        </Link>
      ) : (
        <span className={disabledClasses}>Previous</span>
      )}

      <p className="text-sm text-slate-400">
        Page {page.current_page} of {page.last_page}
        <span className="hidden sm:inline"> · {page.total} total</span>
      </p>

      {page.current_page < page.last_page ? (
        <Link
          href={href(page.current_page + 1)}
          scroll={false}
          className={linkClasses}
        >
          Next
        </Link>
      ) : (
        <span className={disabledClasses}>Next</span>
      )}
    </nav>
  );
}

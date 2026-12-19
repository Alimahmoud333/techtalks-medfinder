import { cookies } from "next/headers";

/**
 * The Sanctum token lives in an httpOnly cookie, never in localStorage.
 *
 * Two reasons, in order of importance:
 *   1. Page JavaScript cannot read an httpOnly cookie, so an injected script
 *      cannot steal a credential that is valid for seven days.
 *   2. Server components *can* read it, so authenticated pages stay
 *      server-rendered instead of collapsing into client components.
 *
 * The cookie is set by the route handler at app/api/session/route.ts, which
 * is the only place that ever sees the raw token.
 */
export const SESSION_COOKIE = "medfinder_token";

/**
 * Seven days, matching `config/sanctum.php` → 'expiration' => 60 * 24 * 7.
 * A longer cookie would leave the client believing it is logged in after the
 * API has already stopped accepting the token.
 */
export const SESSION_MAX_AGE = 60 * 60 * 24 * 7;

/** Read the token on the server. Returns null when signed out. */
export async function getToken(): Promise<string | null> {
  const store = await cookies();

  return store.get(SESSION_COOKIE)?.value ?? null;
}

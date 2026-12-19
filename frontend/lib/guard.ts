import { redirect } from "next/navigation";
import { getCurrentUser } from "@/lib/api";
import type { Role, User } from "@/lib/types";

/**
 * Page-level access helpers.
 *
 * These are a convenience, not a security boundary. Every endpoint behind
 * them is already enforced by Laravel's `role` middleware, so a hand-typed
 * URL fails at the API regardless of what happens here. Their job is to
 * redirect rather than render a page that would only fill with 403s.
 */

export async function requireUser(returnTo?: string): Promise<User> {
  const user = await getCurrentUser();

  if (!user) {
    redirect(
      returnTo ? `/login?next=${encodeURIComponent(returnTo)}` : "/login",
    );
  }

  return user;
}

export async function requireRole(...roles: Role[]): Promise<User> {
  const user = await requireUser();

  if (!roles.includes(user.role)) {
    // Send them where they do have something to see, rather than showing a
    // dead end.
    redirect("/dashboard");
  }

  return user;
}

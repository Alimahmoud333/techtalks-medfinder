import { getToken } from "@/lib/session";
import type { ApiResponse, User } from "@/lib/types";

/**
 * Server-side client for the Laravel API.
 *
 * Everything here runs on the server: the token is read from an httpOnly
 * cookie and sent as a Bearer header, so the browser never holds a
 * credential and no CORS preflight is involved.
 */

/** Base URL of the Laravel API, without a trailing slash. */
export const API_URL = (
  process.env.API_URL ??
  process.env.NEXT_PUBLIC_API_URL ??
  "http://localhost:8000"
).replace(/\/$/, "");

/** Thrown for any non-2xx response, carrying the status for the caller. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    message: string,
    readonly errors?: Record<string, string[]>,
  ) {
    super(message);
    this.name = "ApiError";
  }
}

type RequestOptions = {
  method?: string;
  body?: unknown;
  /** Send the current user's bearer token. Defaults to true. */
  auth?: boolean;
  /**
   * Cache behaviour. Reads of public catalogue data can be revalidated on a
   * timer; anything user-scoped must never be cached across requests.
   */
  revalidate?: number | false;
};

/**
 * Call the API and unwrap the `{ success, message, data }` envelope.
 *
 * Throws ApiError on a non-2xx response so that callers can branch on the
 * status: 401 means sign the user out, 403 means wrong role, 404 means the
 * record either does not exist or belongs to someone else (the API returns
 * 404 rather than 403 on purpose, so it does not confirm existence).
 */
export async function api<T>(
  path: string,
  options: RequestOptions = {},
): Promise<T> {
  const { method = "GET", body, auth = true, revalidate } = options;

  const headers: Record<string, string> = {
    Accept: "application/json",
  };

  if (body !== undefined) {
    headers["Content-Type"] = "application/json";
  }

  if (auth) {
    const token = await getToken();

    if (token) {
      headers.Authorization = `Bearer ${token}`;
    }
  }

  const response = await fetch(`${API_URL}/api${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
    // User-scoped data must not be shared between requests. Public reads opt
    // in to revalidation explicitly.
    cache: revalidate === undefined ? "no-store" : undefined,
    next: typeof revalidate === "number" ? { revalidate } : undefined,
  });

  const payload: unknown = await response.json().catch(() => null);

  if (!response.ok) {
    const shape = (payload ?? {}) as {
      message?: string;
      errors?: Record<string, string[]>;
    };

    throw new ApiError(
      response.status,
      shape.message ?? `Request failed with status ${response.status}`,
      shape.errors,
    );
  }

  return (payload as ApiResponse<T>).data;
}

/**
 * The signed-in user, or null.
 *
 * Swallows 401 only — an expired or missing token is a normal signed-out
 * state, while a 500 from the API is a real failure and must not be
 * disguised as "logged out".
 */
export async function getCurrentUser(): Promise<User | null> {
  const token = await getToken();

  if (!token) {
    return null;
  }

  try {
    return await api<User>("/profile");
  } catch (error) {
    if (error instanceof ApiError && error.status === 401) {
      return null;
    }

    throw error;
  }
}

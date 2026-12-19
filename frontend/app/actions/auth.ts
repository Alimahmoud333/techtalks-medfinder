"use server";

import { cookies } from "next/headers";
import { redirect } from "next/navigation";
import { API_URL } from "@/lib/api";
import { SESSION_COOKIE, SESSION_MAX_AGE, getToken } from "@/lib/session";
import type { AuthFormState } from "@/lib/form-state";
import type { LoginData } from "@/lib/types";

/**
 * Authentication actions.
 *
 * These run on the server and are the only code that ever touches the raw
 * Sanctum token. The browser receives an httpOnly cookie and never the token
 * itself, which is what keeps authenticated pages server-rendered while
 * keeping a seven-day credential out of reach of injected script.
 */

async function storeToken(token: string): Promise<void> {
  const store = await cookies();

  store.set(SESSION_COOKIE, token, {
    httpOnly: true,
    sameSite: "lax",
    secure: process.env.NODE_ENV === "production",
    path: "/",
    maxAge: SESSION_MAX_AGE,
  });
}

/**
 * Post credentials to the API and, on success, store the issued token.
 *
 * The API deliberately returns one generic message for both an unknown email
 * and a wrong password, so no account enumeration is possible. This action
 * passes that message through unchanged rather than trying to be helpful.
 */
export async function login(
  _previous: AuthFormState,
  formData: FormData,
): Promise<AuthFormState> {
  const response = await fetch(`${API_URL}/api/login`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    body: JSON.stringify({
      email: formData.get("email"),
      password: formData.get("password"),
    }),
    cache: "no-store",
  });

  const payload = (await response.json().catch(() => null)) as {
    message?: string;
    errors?: Record<string, string[]>;
    data?: LoginData;
  } | null;

  if (!response.ok || !payload?.data?.token) {
    // 429 is the login throttle (throttle:5,1). Say so plainly rather than
    // letting it read as a credentials problem.
    const message =
      response.status === 429
        ? "Too many attempts. Wait a minute and try again."
        : (payload?.message ?? "Unable to sign in. Please try again.");

    return { message, errors: payload?.errors ?? {} };
  }

  await storeToken(payload.data.token);

  redirect("/dashboard");
}

/** Register a new customer. The API always assigns the `customer` role. */
export async function register(
  _previous: AuthFormState,
  formData: FormData,
): Promise<AuthFormState> {
  const response = await fetch(`${API_URL}/api/register`, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
    },
    body: JSON.stringify({
      name: formData.get("name"),
      email: formData.get("email"),
      phone_number: formData.get("phone_number") || null,
      password: formData.get("password"),
      password_confirmation: formData.get("password_confirmation"),
    }),
    cache: "no-store",
  });

  const payload = (await response.json().catch(() => null)) as {
    message?: string;
    errors?: Record<string, string[]>;
    data?: { token?: string };
  } | null;

  if (!response.ok || !payload?.data?.token) {
    return {
      message: payload?.message ?? "Unable to create the account.",
      errors: payload?.errors ?? {},
    };
  }

  await storeToken(payload.data.token);

  redirect("/dashboard");
}

/**
 * Revoke the token server-side, then clear the cookie.
 *
 * The order matters: clearing the cookie alone would leave a valid token on
 * the API for up to seven days with no way to reach it.
 */
export async function logout(): Promise<void> {
  const token = await getToken();

  if (token) {
    await fetch(`${API_URL}/api/logout`, {
      method: "POST",
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      cache: "no-store",
    }).catch(() => {
      // A failed revoke must not trap the user in a signed-in state they
      // cannot leave. The cookie is cleared regardless.
    });
  }

  const store = await cookies();
  store.delete(SESSION_COOKIE);

  redirect("/login");
}

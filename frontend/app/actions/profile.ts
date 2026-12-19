"use server";

import { revalidatePath } from "next/cache";
import { ApiError, api } from "@/lib/api";
import type { FormState } from "@/lib/form-state";

/**
 * Update the signed-in user's own profile.
 *
 * Name and phone only. Avatar upload is deliberately left out: the API
 * stores avatars on the `public` disk, and `php artisan storage:link` has
 * never been run in this project, so an uploaded avatar would save without
 * error and then fail to load. Raised as a gap rather than shipped broken.
 */
export async function updateProfile(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const phone = String(formData.get("phone_number") ?? "").trim();

  try {
    await api("/profile", {
      method: "PUT",
      body: {
        name: formData.get("name"),
        phone_number: phone === "" ? null : phone,
      },
    });
  } catch (cause) {
    if (cause instanceof ApiError) {
      return { message: cause.message, errors: cause.errors ?? {} };
    }

    return { message: "Could not update your profile.", errors: {} };
  }

  revalidatePath("/profile");
  revalidatePath("/dashboard");

  return { message: "Profile updated.", errors: {} };
}

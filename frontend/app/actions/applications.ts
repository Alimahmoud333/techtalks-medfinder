"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { API_URL } from "@/lib/api";
import type { FormState } from "@/lib/form-state";
import { getToken } from "@/lib/session";

/**
 * Submit a pharmacy registration request, licence document included.
 *
 * This one bypasses the JSON api() helper because the licence is a file: the
 * body has to be multipart/form-data, and the Content-Type header must be
 * left unset so fetch can add its own boundary.
 *
 * The licence is stored by the API on a private disk and is never served to
 * the applicant — only an admin can download it, through a dedicated route.
 */
export async function submitApplication(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const token = await getToken();

  if (!token) {
    redirect("/login");
  }

  const body = new FormData();
  body.set("pharmacy_name", String(formData.get("pharmacy_name") ?? ""));
  body.set("address", String(formData.get("address") ?? ""));
  body.set("city", String(formData.get("city") ?? ""));
  body.set("area", String(formData.get("area") ?? ""));
  body.set("phone_number", String(formData.get("phone_number") ?? ""));

  const licence = formData.get("license_document");

  if (licence instanceof File && licence.size > 0) {
    body.set("license_document", licence);
  }

  const response = await fetch(
    `${API_URL}/api/pharmacy-registration-requests`,
    {
      method: "POST",
      headers: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
      body,
      cache: "no-store",
    },
  );

  if (!response.ok) {
    const payload = (await response.json().catch(() => null)) as {
      message?: string;
      errors?: Record<string, string[]>;
    } | null;

    return {
      message: payload?.message ?? "Could not submit the application.",
      errors: payload?.errors ?? {},
    };
  }

  revalidatePath("/apply");

  redirect("/apply?submitted=1");
}

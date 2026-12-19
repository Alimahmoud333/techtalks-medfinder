"use server";

import { revalidatePath } from "next/cache";
import { ApiError, api } from "@/lib/api";
import type { FormState } from "@/lib/form-state";

function toFormState(cause: unknown, fallback: string): FormState {
  if (cause instanceof ApiError) {
    return { message: cause.message, errors: cause.errors ?? {} };
  }

  return { message: fallback, errors: {} };
}

/**
 * Approve a pharmacy registration request.
 *
 * One call does three things on the API side, inside a transaction: the
 * pharmacy record is created, linked to the applicant via owner_id, and the
 * applicant's role is promoted from customer to pharmacy_owner. Re-approving
 * an already-approved request returns 409.
 */
export async function approveApplication(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("request_id"));

  try {
    await api(`/admin/pharmacy-registration-requests/${id}/approve`, {
      method: "POST",
    });
  } catch (cause) {
    return toFormState(cause, "Could not approve the application.");
  }

  revalidatePath("/admin/requests");

  return { message: null, errors: {} };
}

/** Reject an application. The API requires a reason and 422s without one. */
export async function rejectApplication(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("request_id"));

  try {
    await api(`/admin/pharmacy-registration-requests/${id}/reject`, {
      method: "POST",
      body: { rejection_reason: formData.get("rejection_reason") },
    });
  } catch (cause) {
    return toFormState(cause, "Could not reject the application.");
  }

  revalidatePath("/admin/requests");

  return { message: null, errors: {} };
}

function medicinePayload(formData: FormData) {
  const optional = (key: string) => {
    const value = String(formData.get(key) ?? "").trim();

    return value === "" ? null : value;
  };

  return {
    name: formData.get("name"),
    category: formData.get("category"),
    description: optional("description"),
    manufacturer: optional("manufacturer"),
    dosage: optional("dosage"),
  };
}

export async function createMedicine(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  try {
    await api("/admin/medicines", {
      method: "POST",
      body: medicinePayload(formData),
    });
  } catch (cause) {
    return toFormState(cause, "Could not create the medicine.");
  }

  revalidatePath("/admin/medicines");
  revalidatePath("/medicines");

  return { message: null, errors: {} };
}

export async function updateMedicine(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("medicine_id"));

  try {
    await api(`/admin/medicines/${id}`, {
      method: "PUT",
      body: medicinePayload(formData),
    });
  } catch (cause) {
    return toFormState(cause, "Could not update the medicine.");
  }

  revalidatePath("/admin/medicines");
  revalidatePath("/medicines");

  return { message: null, errors: {} };
}

/**
 * Delete a medicine.
 *
 * The API refuses when pharmacy inventory or stock inquiries still reference
 * it, rather than cascading the delete — so the error message here is the
 * API's explanation of what is still linked.
 */
export async function deleteMedicine(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("medicine_id"));

  try {
    await api(`/admin/medicines/${id}`, { method: "DELETE" });
  } catch (cause) {
    return toFormState(cause, "Could not delete the medicine.");
  }

  revalidatePath("/admin/medicines");
  revalidatePath("/medicines");

  return { message: null, errors: {} };
}

export async function createUser(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const phone = String(formData.get("phone_number") ?? "").trim();

  try {
    await api("/admin/users", {
      method: "POST",
      body: {
        name: formData.get("name"),
        email: formData.get("email"),
        phone_number: phone === "" ? null : phone,
        role: formData.get("role"),
        password: formData.get("password"),
        password_confirmation: formData.get("password_confirmation"),
      },
    });
  } catch (cause) {
    return toFormState(cause, "Could not create the user.");
  }

  revalidatePath("/admin/users");

  return { message: null, errors: {} };
}

export async function deleteUser(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("user_id"));

  try {
    await api(`/admin/users/${id}`, { method: "DELETE" });
  } catch (cause) {
    return toFormState(cause, "Could not delete the user.");
  }

  revalidatePath("/admin/users");

  return { message: null, errors: {} };
}

"use server";

import { revalidatePath } from "next/cache";
import { ApiError, api } from "@/lib/api";
import type { FormState } from "@/lib/form-state";

/** Turn an API failure into form state without losing the field errors. */
function toFormState(cause: unknown, fallback: string): FormState {
  if (cause instanceof ApiError) {
    return { message: cause.message, errors: cause.errors ?? {} };
  }

  return { message: fallback, errors: {} };
}

/**
 * Answer a stock inquiry.
 *
 * The API rejects a second answer with 409 and another pharmacy's inquiry
 * with 404 — both surface here as the API's own message rather than being
 * reworded, so the UI never contradicts the server.
 */
export async function respondToInquiry(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const id = Number(formData.get("inquiry_id"));
  const message = String(formData.get("response_message") ?? "").trim();

  try {
    await api(`/pharmacy/stock-inquiries/${id}/respond`, {
      method: "PATCH",
      body: {
        status: formData.get("status"),
        response_message: message === "" ? null : message,
      },
    });
  } catch (cause) {
    return toFormState(cause, "Could not send the response.");
  }

  revalidatePath("/pharmacy/inquiries");
  revalidatePath(`/pharmacy/inquiries/${id}`);

  return { message: null, errors: {} };
}

/** Add an existing medicine to one of the owner's pharmacies. */
export async function addInventoryItem(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const pharmacyId = Number(formData.get("pharmacy_id"));

  try {
    await api(`/pharmacies/${pharmacyId}/medicines`, {
      method: "POST",
      body: {
        medicine_id: Number(formData.get("medicine_id")),
        stock_quantity: Number(formData.get("stock_quantity")),
      },
    });
  } catch (cause) {
    return toFormState(cause, "Could not add the medicine.");
  }

  revalidatePath("/pharmacy/inventory");

  return { message: null, errors: {} };
}

/**
 * Update a stock quantity.
 *
 * The model refreshes `last_updated_at` on save, which is what clears the
 * Outdated flag — so this is also how a pharmacy says "this figure is
 * current" without changing the number.
 */
export async function updateStock(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  const pharmacyId = Number(formData.get("pharmacy_id"));
  const medicineId = Number(formData.get("medicine_id"));

  try {
    await api(`/pharmacies/${pharmacyId}/medicines/${medicineId}/stock`, {
      method: "PATCH",
      body: { stock_quantity: Number(formData.get("stock_quantity")) },
    });
  } catch (cause) {
    return toFormState(cause, "Could not update the stock.");
  }

  revalidatePath("/pharmacy/inventory");

  return { message: null, errors: {} };
}

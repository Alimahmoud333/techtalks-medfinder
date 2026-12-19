"use server";

import { revalidatePath } from "next/cache";
import { redirect } from "next/navigation";
import { ApiError, api } from "@/lib/api";
import type { FormState } from "@/lib/form-state";
import type { StockInquiry } from "@/lib/types";

/**
 * Submit a stock inquiry.
 *
 * The customer only picks a pharmacy and a medicine. Status is not fillable
 * on the model, so a `status` smuggled into the payload would be ignored by
 * the API — this action does not send one either way.
 */
export async function createInquiry(
  _previous: FormState,
  formData: FormData,
): Promise<FormState> {
  let created: StockInquiry;

  try {
    created = await api<StockInquiry>("/stock-inquiries", {
      method: "POST",
      body: {
        pharmacy_id: Number(formData.get("pharmacy_id")),
        medicine_id: Number(formData.get("medicine_id")),
      },
    });
  } catch (cause) {
    if (cause instanceof ApiError) {
      return { message: cause.message, errors: cause.errors ?? {} };
    }

    return {
      message: "Could not submit the inquiry. Please try again.",
      errors: {},
    };
  }

  revalidatePath("/inquiries");

  // Outside the try: redirect() signals by throwing, so catching it here
  // would swallow the navigation.
  redirect(`/inquiries/${created.id}`);
}

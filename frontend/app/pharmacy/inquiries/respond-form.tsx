"use client";

import { useActionState } from "react";
import { respondToInquiry } from "@/app/actions/pharmacy";
import { Field } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

/**
 * Answer one inquiry.
 *
 * The three statuses are exactly the ones the API accepts. "Unable to
 * confirm" exists so a pharmacist is never forced to assert something they
 * have not checked — it is a real answer, not a non-answer.
 */
export function RespondForm({ inquiryId }: { inquiryId: number }) {
  const [state, formAction] = useActionState(respondToInquiry, emptyFormState);

  return (
    <form action={formAction} className="space-y-4">
      <input type="hidden" name="inquiry_id" value={inquiryId} />

      {state.message ? <ErrorNotice message={state.message} /> : null}

      <div className="grid grid-cols-1 gap-4 md:grid-cols-2">
        <Field
          label="Answer"
          name={`status-${inquiryId}`}
          errors={state.errors.status}
        >
          <select
            id={`status-${inquiryId}`}
            name="status"
            required
            defaultValue=""
            className="min-h-11 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 text-base text-slate-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          >
            <option value="" disabled>
              Choose an answer…
            </option>
            <option value="confirmed_available">Confirmed available</option>
            <option value="out_of_stock">Out of stock</option>
            <option value="unable_to_confirm">Unable to confirm</option>
          </select>
        </Field>

        <Field
          label="Message"
          name={`response_message-${inquiryId}`}
          errors={state.errors.response_message}
          hint="Optional."
        >
          <textarea
            id={`response_message-${inquiryId}`}
            name="response_message"
            rows={2}
            maxLength={2000}
            placeholder="We have 3 boxes left, held until tomorrow."
            className="w-full resize-y rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-base leading-relaxed text-slate-100 placeholder:text-slate-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          />
        </Field>
      </div>

      <SubmitButton pendingLabel="Sending…">Send answer</SubmitButton>
    </form>
  );
}

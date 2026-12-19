"use client";

import { useActionState } from "react";
import { deleteMedicine } from "@/app/actions/admin";
import { dangerButtonClasses } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { emptyFormState } from "@/lib/form-state";

/**
 * Delete a medicine.
 *
 * The API refuses while pharmacy inventory or stock inquiries reference it,
 * and its explanation is shown verbatim — it knows what is still linked and
 * the UI does not.
 */
export function DeleteMedicineForm({
  medicineId,
  name,
}: {
  medicineId: number;
  name: string;
}) {
  const [state, formAction] = useActionState(deleteMedicine, emptyFormState);

  return (
    <div className="shrink-0">
      <form action={formAction}>
        <input type="hidden" name="medicine_id" value={medicineId} />
        <SubmitButton pendingLabel="Deleting…" className={dangerButtonClasses}>
          <span className="sr-only">Delete {name}</span>
          <span aria-hidden="true">Delete</span>
        </SubmitButton>
      </form>

      {state.message ? (
        <p className="mt-2 max-w-xs text-xs text-red-400">{state.message}</p>
      ) : null}
    </div>
  );
}

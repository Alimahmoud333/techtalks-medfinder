"use client";

import { useActionState } from "react";
import { updateStock } from "@/app/actions/pharmacy";
import { SubmitButton } from "@/components/submit-button";
import { secondaryButtonClasses } from "@/components/form";
import { emptyFormState } from "@/lib/form-state";

/**
 * Update one stock quantity.
 *
 * Saving the same number is a legitimate action: the API stamps
 * last_updated_at on every save, so re-saving is how a pharmacist says
 * "still accurate" and clears the Outdated label.
 */
export function StockForm({
  pharmacyId,
  medicineId,
  quantity,
}: {
  pharmacyId: number;
  medicineId: number;
  quantity: number;
}) {
  const [state, formAction] = useActionState(updateStock, emptyFormState);
  const fieldId = `stock-${pharmacyId}-${medicineId}`;

  return (
    <form action={formAction} className="flex items-end gap-3">
      <input type="hidden" name="pharmacy_id" value={pharmacyId} />
      <input type="hidden" name="medicine_id" value={medicineId} />

      <div>
        <label
          htmlFor={fieldId}
          className="mb-1.5 block text-xs font-medium text-slate-400"
        >
          Quantity
        </label>
        <input
          id={fieldId}
          name="stock_quantity"
          type="number"
          min={0}
          required
          defaultValue={quantity}
          className="min-h-11 w-24 rounded-lg border border-slate-700 bg-slate-950 px-3 text-base text-slate-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        />
        {state.errors.stock_quantity?.length ? (
          <p className="mt-1 text-xs text-red-400">
            {state.errors.stock_quantity[0]}
          </p>
        ) : null}
      </div>

      <SubmitButton pendingLabel="Saving…" className={secondaryButtonClasses}>
        Save
      </SubmitButton>
    </form>
  );
}

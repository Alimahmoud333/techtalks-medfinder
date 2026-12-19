"use client";

import { useActionState } from "react";
import { addInventoryItem } from "@/app/actions/pharmacy";
import { Field } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function AddInventoryForm({
  pharmacyId,
  medicines,
}: {
  pharmacyId: number;
  /** Already excludes everything this pharmacy stocks — duplicates are 409s. */
  medicines: Array<{ id: number; name: string }>;
}) {
  const [state, formAction] = useActionState(addInventoryItem, emptyFormState);

  if (medicines.length === 0) {
    return (
      <p className="text-sm text-slate-500">
        This pharmacy already lists every medicine in the catalogue.
      </p>
    );
  }

  return (
    <form
      action={formAction}
      className="grid grid-cols-1 gap-4 sm:grid-cols-[2fr_1fr_auto] sm:items-end"
    >
      <input type="hidden" name="pharmacy_id" value={pharmacyId} />

      {state.message ? (
        <div className="sm:col-span-3">
          <ErrorNotice message={state.message} />
        </div>
      ) : null}

      <Field
        label="Medicine"
        name={`add-medicine-${pharmacyId}`}
        errors={state.errors.medicine_id}
      >
        <select
          id={`add-medicine-${pharmacyId}`}
          name="medicine_id"
          required
          defaultValue=""
          className="min-h-11 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 text-base text-slate-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        >
          <option value="" disabled>
            Choose a medicine…
          </option>
          {medicines.map((medicine) => (
            <option key={medicine.id} value={medicine.id}>
              {medicine.name}
            </option>
          ))}
        </select>
      </Field>

      <Field
        label="Quantity"
        name={`add-quantity-${pharmacyId}`}
        errors={state.errors.stock_quantity}
      >
        <input
          id={`add-quantity-${pharmacyId}`}
          name="stock_quantity"
          type="number"
          min={0}
          required
          defaultValue={0}
          className="min-h-11 w-full rounded-lg border border-slate-700 bg-slate-950 px-3 text-base text-slate-100 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        />
      </Field>

      <SubmitButton pendingLabel="Adding…">Add</SubmitButton>
    </form>
  );
}

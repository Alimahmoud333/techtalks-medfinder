"use client";

import { useActionState } from "react";
import { createInquiry } from "@/app/actions/inquiries";
import { Field, Select } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function NewInquiryForm({
  medicines,
  pharmacies,
  defaultMedicineId,
  defaultPharmacyId,
}: {
  medicines: Array<{ id: number; name: string }>;
  pharmacies: Array<{ id: number; name: string; city: string }>;
  defaultMedicineId?: string;
  defaultPharmacyId?: string;
}) {
  const [state, formAction] = useActionState(createInquiry, emptyFormState);

  return (
    <form action={formAction} className="space-y-5">
      {state.message ? <ErrorNotice message={state.message} /> : null}

      <Field
        label="Medicine"
        name="medicine_id"
        errors={state.errors.medicine_id}
      >
        <Select name="medicine_id" defaultValue={defaultMedicineId} required>
          <option value="">Choose a medicine…</option>
          {medicines.map((medicine) => (
            <option key={medicine.id} value={medicine.id}>
              {medicine.name}
            </option>
          ))}
        </Select>
      </Field>

      <Field
        label="Pharmacy"
        name="pharmacy_id"
        errors={state.errors.pharmacy_id}
        hint="Only approved pharmacies can be asked."
      >
        <Select name="pharmacy_id" defaultValue={defaultPharmacyId} required>
          <option value="">Choose a pharmacy…</option>
          {pharmacies.map((pharmacy) => (
            <option key={pharmacy.id} value={pharmacy.id}>
              {pharmacy.name} — {pharmacy.city}
            </option>
          ))}
        </Select>
      </Field>

      <SubmitButton pendingLabel="Sending…" full>
        Send inquiry
      </SubmitButton>
    </form>
  );
}

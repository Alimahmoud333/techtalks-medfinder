"use client";

import { useActionState } from "react";
import { createMedicine } from "@/app/actions/admin";
import { Field, TextArea, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function CreateMedicineForm() {
  const [state, formAction] = useActionState(createMedicine, emptyFormState);

  return (
    <form action={formAction} className="space-y-5">
      {state.message ? <ErrorNotice message={state.message} /> : null}

      <Field label="Name" name="name" errors={state.errors.name}>
        <TextInput name="name" required placeholder="Paracetamol" />
      </Field>

      <Field label="Category" name="category" errors={state.errors.category}>
        <TextInput name="category" required placeholder="Pain relief" />
      </Field>

      <Field label="Dosage" name="dosage" errors={state.errors.dosage}>
        <TextInput name="dosage" placeholder="500 mg" />
      </Field>

      <Field
        label="Manufacturer"
        name="manufacturer"
        errors={state.errors.manufacturer}
      >
        <TextInput name="manufacturer" />
      </Field>

      <Field
        label="Description"
        name="description"
        errors={state.errors.description}
      >
        <TextArea name="description" rows={3} />
      </Field>

      <SubmitButton pendingLabel="Adding…" full>
        Add medicine
      </SubmitButton>
    </form>
  );
}

"use client";

import { useActionState } from "react";
import { submitApplication } from "@/app/actions/applications";
import { Field, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice, FieldErrors } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function ApplyForm() {
  const [state, formAction] = useActionState(submitApplication, emptyFormState);

  return (
    <form action={formAction} className="space-y-5">
      {state.message ? <ErrorNotice message={state.message} /> : null}

      <Field
        label="Pharmacy name"
        name="pharmacy_name"
        errors={state.errors.pharmacy_name}
      >
        <TextInput name="pharmacy_name" required />
      </Field>

      <Field label="Address" name="address" errors={state.errors.address}>
        <TextInput name="address" required />
      </Field>

      <div className="grid grid-cols-1 gap-5 sm:grid-cols-2">
        <Field label="City" name="city" errors={state.errors.city}>
          <TextInput name="city" required />
        </Field>

        <Field label="Area" name="area" errors={state.errors.area}>
          <TextInput name="area" required />
        </Field>
      </div>

      <Field
        label="Phone number"
        name="phone_number"
        errors={state.errors.phone_number}
      >
        <TextInput name="phone_number" type="tel" inputMode="tel" required />
      </Field>

      <div>
        <label
          htmlFor="license_document"
          className="mb-1.5 block text-sm font-medium text-slate-200"
        >
          Licence document
        </label>
        <input
          id="license_document"
          name="license_document"
          type="file"
          accept=".pdf,.jpg,.jpeg,.png"
          required
          className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-sm text-slate-300 file:mr-3 file:min-h-9 file:rounded-md file:border-0 file:bg-slate-800 file:px-3 file:text-sm file:font-medium file:text-slate-200 hover:file:bg-slate-700 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        />
        <p className="mt-1.5 text-xs text-slate-500">
          PDF, JPG or PNG, up to 4 MB. Stored privately — only a reviewing admin
          can open it.
        </p>
        <FieldErrors errors={state.errors.license_document} />
      </div>

      <SubmitButton pendingLabel="Submitting…" full>
        Submit application
      </SubmitButton>
    </form>
  );
}

"use client";

import { useActionState } from "react";
import { createUser } from "@/app/actions/admin";
import { Field, Select, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function CreateUserForm() {
  const [state, formAction] = useActionState(createUser, emptyFormState);

  return (
    <form action={formAction} className="space-y-5">
      {state.message ? <ErrorNotice message={state.message} /> : null}

      <Field label="Full name" name="name" errors={state.errors.name}>
        <TextInput name="name" required />
      </Field>

      <Field label="Email" name="email" errors={state.errors.email}>
        <TextInput name="email" type="email" inputMode="email" required />
      </Field>

      <Field
        label="Phone number"
        name="phone_number"
        errors={state.errors.phone_number}
      >
        <TextInput name="phone_number" type="tel" inputMode="tel" />
      </Field>

      <Field label="Role" name="role" errors={state.errors.role}>
        <Select name="role" defaultValue="customer" required>
          <option value="customer">Customer</option>
          <option value="pharmacy_owner">Pharmacy owner</option>
          <option value="admin">Admin</option>
        </Select>
      </Field>

      <Field
        label="Password"
        name="password"
        errors={state.errors.password}
        hint="At least 8 characters."
      >
        <TextInput name="password" type="password" required />
      </Field>

      <Field label="Confirm password" name="password_confirmation">
        <TextInput name="password_confirmation" type="password" required />
      </Field>

      <SubmitButton pendingLabel="Creating…" full>
        Create user
      </SubmitButton>
    </form>
  );
}

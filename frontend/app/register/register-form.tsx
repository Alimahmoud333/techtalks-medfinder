"use client";

import { useActionState } from "react";
import { register } from "@/app/actions/auth";
import { Field, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyAuthState } from "@/lib/form-state";

export function RegisterForm() {
  const [state, formAction] = useActionState(register, emptyAuthState);

  return (
    <form action={formAction} className="space-y-5" noValidate>
      {state.message ? <ErrorNotice message={state.message} /> : null}

      <Field label="Full name" name="name" errors={state.errors.name}>
        <TextInput name="name" autoComplete="name" required />
      </Field>

      <Field label="Email" name="email" errors={state.errors.email}>
        <TextInput
          name="email"
          type="email"
          inputMode="email"
          autoComplete="email"
          placeholder="you@example.com"
          required
        />
      </Field>

      <Field
        label="Phone number"
        name="phone_number"
        errors={state.errors.phone_number}
        hint="Optional."
      >
        <TextInput
          name="phone_number"
          type="tel"
          inputMode="tel"
          autoComplete="tel"
          placeholder="+961 7 000000"
        />
      </Field>

      <Field
        label="Password"
        name="password"
        errors={state.errors.password}
        hint="At least 8 characters."
      >
        <TextInput
          name="password"
          type="password"
          autoComplete="new-password"
          required
        />
      </Field>

      <Field
        label="Confirm password"
        name="password_confirmation"
        errors={state.errors.password_confirmation}
      >
        <TextInput
          name="password_confirmation"
          type="password"
          autoComplete="new-password"
          required
        />
      </Field>

      <SubmitButton pendingLabel="Creating account…" full>
        Create account
      </SubmitButton>
    </form>
  );
}

"use client";

import { useActionState } from "react";
import { login } from "@/app/actions/auth";
import { Field, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyAuthState } from "@/lib/form-state";

export function LoginForm() {
  const [state, formAction] = useActionState(login, emptyAuthState);

  return (
    <form action={formAction} className="space-y-5" noValidate>
      {state.message ? <ErrorNotice message={state.message} /> : null}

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

      <Field label="Password" name="password" errors={state.errors.password}>
        <TextInput
          name="password"
          type="password"
          autoComplete="current-password"
          required
        />
      </Field>

      <SubmitButton pendingLabel="Signing in…" full>
        Sign in
      </SubmitButton>
    </form>
  );
}

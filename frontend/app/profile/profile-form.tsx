"use client";

import { useActionState } from "react";
import { updateProfile } from "@/app/actions/profile";
import { Field, TextInput } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

export function ProfileForm({
  name,
  email,
  phoneNumber,
}: {
  name: string;
  email: string;
  phoneNumber: string | null;
}) {
  const [state, formAction] = useActionState(updateProfile, emptyFormState);

  // The action reuses `message` for both outcomes, so the only thing that
  // separates them is whether any field errors came back with it.
  const isSuccess = state.message === "Profile updated.";

  return (
    <form action={formAction} className="space-y-5">
      {state.message && !isSuccess ? (
        <ErrorNotice message={state.message} />
      ) : null}

      {isSuccess ? (
        <p
          role="status"
          className="rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
        >
          {state.message}
        </p>
      ) : null}

      <Field label="Full name" name="name" errors={state.errors.name}>
        <TextInput
          name="name"
          defaultValue={name}
          autoComplete="name"
          required
        />
      </Field>

      <Field label="Email" name="email" hint="Managed by an admin.">
        <input
          id="email"
          name="email"
          type="email"
          defaultValue={email}
          disabled
          className="min-h-11 w-full cursor-not-allowed rounded-lg border border-slate-800 bg-slate-900 px-3 text-base text-slate-500"
        />
      </Field>

      <Field
        label="Phone number"
        name="phone_number"
        errors={state.errors.phone_number}
      >
        <TextInput
          name="phone_number"
          type="tel"
          inputMode="tel"
          autoComplete="tel"
          defaultValue={phoneNumber ?? ""}
        />
      </Field>

      <SubmitButton pendingLabel="Saving…">Save changes</SubmitButton>
    </form>
  );
}

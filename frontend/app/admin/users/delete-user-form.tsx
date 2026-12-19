"use client";

import { useActionState } from "react";
import { deleteUser } from "@/app/actions/admin";
import { dangerButtonClasses } from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { emptyFormState } from "@/lib/form-state";

export function DeleteUserForm({
  userId,
  name,
}: {
  userId: number;
  name: string;
}) {
  const [state, formAction] = useActionState(deleteUser, emptyFormState);

  return (
    <div className="shrink-0">
      <form action={formAction}>
        <input type="hidden" name="user_id" value={userId} />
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

"use client";

import { useFormStatus } from "react-dom";
import { Spinner, primaryButtonClasses } from "@/components/form";

/**
 * A submit button that disables itself while its form is in flight.
 *
 * `useFormStatus` reads the status of the nearest enclosing form, so this is
 * the only part of a form that has to be a client component — the form itself
 * and its fields stay server-rendered.
 */
export function SubmitButton({
  children,
  pendingLabel,
  className = primaryButtonClasses,
  full = false,
}: {
  children: React.ReactNode;
  pendingLabel?: string;
  className?: string;
  full?: boolean;
}) {
  const { pending } = useFormStatus();

  return (
    <button
      type="submit"
      disabled={pending}
      className={`${className} ${full ? "w-full" : ""}`}
    >
      {pending ? (
        <>
          <Spinner />
          {pendingLabel ?? "Working…"}
        </>
      ) : (
        children
      )}
    </button>
  );
}

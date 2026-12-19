import type { ReactNode } from "react";
import { FieldErrors } from "@/components/ui";

/**
 * Form primitives.
 *
 * Inputs are `min-h-11` so every touch target clears 44px, and carry a focus
 * ring because keyboard users need to see where they are. State changes are
 * colour only — no transition.
 */

const inputClasses =
  "w-full min-h-11 rounded-lg border border-slate-700 bg-slate-950 px-3 text-base text-slate-100 placeholder:text-slate-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none disabled:opacity-50";

export function Field({
  label,
  name,
  errors,
  hint,
  children,
}: {
  label: string;
  name: string;
  errors?: string[];
  hint?: string;
  children: ReactNode;
}) {
  return (
    <div>
      <label
        htmlFor={name}
        className="mb-1.5 block text-sm font-medium text-slate-200"
      >
        {label}
      </label>
      {children}
      {hint ? <p className="mt-1.5 text-xs text-slate-500">{hint}</p> : null}
      <FieldErrors errors={errors} />
    </div>
  );
}

export function TextInput({
  name,
  type = "text",
  required,
  defaultValue,
  placeholder,
  autoComplete,
  inputMode,
}: {
  name: string;
  type?: string;
  required?: boolean;
  defaultValue?: string;
  placeholder?: string;
  autoComplete?: string;
  inputMode?: "text" | "email" | "tel" | "numeric";
}) {
  return (
    <input
      id={name}
      name={name}
      type={type}
      required={required}
      defaultValue={defaultValue}
      placeholder={placeholder}
      autoComplete={autoComplete}
      inputMode={inputMode}
      className={inputClasses}
    />
  );
}

export function TextArea({
  name,
  rows = 4,
  required,
  defaultValue,
  placeholder,
  maxLength,
}: {
  name: string;
  rows?: number;
  required?: boolean;
  defaultValue?: string;
  placeholder?: string;
  maxLength?: number;
}) {
  return (
    <textarea
      id={name}
      name={name}
      rows={rows}
      required={required}
      defaultValue={defaultValue}
      placeholder={placeholder}
      maxLength={maxLength}
      className={`${inputClasses} resize-y py-2.5 leading-relaxed`}
    />
  );
}

export function Select({
  name,
  required,
  defaultValue,
  children,
}: {
  name: string;
  required?: boolean;
  defaultValue?: string;
  children: ReactNode;
}) {
  return (
    <select
      id={name}
      name={name}
      required={required}
      defaultValue={defaultValue}
      className={inputClasses}
    >
      {children}
    </select>
  );
}

export const primaryButtonClasses =
  "flex min-h-11 items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 active:bg-indigo-700 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50";

export const secondaryButtonClasses =
  "flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-800 px-5 text-sm font-semibold text-slate-200 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50";

export const dangerButtonClasses =
  "flex min-h-11 items-center justify-center gap-2 rounded-lg border border-red-500/40 bg-red-500/10 px-5 text-sm font-semibold text-red-300 hover:border-red-500/60 hover:text-red-200 focus:ring-2 focus:ring-red-500/50 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50";

/** A spinner is machine state, so animation is allowed here. */
export function Spinner() {
  return (
    <svg
      aria-hidden="true"
      viewBox="0 0 24 24"
      fill="none"
      className="h-4 w-4 animate-spin"
    >
      <circle
        cx="12"
        cy="12"
        r="10"
        stroke="currentColor"
        strokeWidth="3"
        className="opacity-25"
      />
      <path
        d="M12 2a10 10 0 0 1 10 10"
        stroke="currentColor"
        strokeWidth="3"
        strokeLinecap="round"
      />
    </svg>
  );
}

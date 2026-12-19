/**
 * Shared state shape for every form in the app.
 *
 * Kept out of the "use server" action modules on purpose: those may only
 * export async functions, so a plain constant cannot live beside them.
 */

export type FormState = {
  message: string | null;
  /** Field-level errors from Laravel's 422 response, keyed by field name. */
  errors: Record<string, string[]>;
};

export const emptyFormState: FormState = { message: null, errors: {} };

/** Backwards-compatible alias used by the auth forms. */
export type AuthFormState = FormState;
export const emptyAuthState = emptyFormState;

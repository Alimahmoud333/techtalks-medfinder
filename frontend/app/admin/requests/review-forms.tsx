"use client";

import { useActionState, useState } from "react";
import { approveApplication, rejectApplication } from "@/app/actions/admin";
import {
  dangerButtonClasses,
  primaryButtonClasses,
  secondaryButtonClasses,
} from "@/components/form";
import { SubmitButton } from "@/components/submit-button";
import { ErrorNotice } from "@/components/ui";
import { emptyFormState } from "@/lib/form-state";

/**
 * Approve or reject one application.
 *
 * Rejection needs a reason, so it opens a field rather than firing on click.
 * That is the API's rule, not a UI preference — rejecting without one is a
 * 422, and a confirm() dialog could not collect the text anyway.
 */
export function ReviewForms({ requestId }: { requestId: number }) {
  const [rejecting, setRejecting] = useState(false);

  const [approveState, approveAction] = useActionState(
    approveApplication,
    emptyFormState,
  );
  const [rejectState, rejectAction] = useActionState(
    rejectApplication,
    emptyFormState,
  );

  if (rejecting) {
    return (
      <form action={rejectAction} className="space-y-4">
        <input type="hidden" name="request_id" value={requestId} />

        {rejectState.message ? (
          <ErrorNotice message={rejectState.message} />
        ) : null}

        <div>
          <label
            htmlFor={`reason-${requestId}`}
            className="mb-1.5 block text-sm font-medium text-slate-200"
          >
            Reason for rejection
          </label>
          <textarea
            id={`reason-${requestId}`}
            name="rejection_reason"
            rows={3}
            required
            maxLength={1000}
            placeholder="The licence document is expired."
            className="w-full resize-y rounded-lg border border-slate-700 bg-slate-950 px-3 py-2.5 text-base leading-relaxed text-slate-100 placeholder:text-slate-600 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          />
          <p className="mt-1.5 text-xs text-slate-500">
            Required, and shown to the applicant.
          </p>
          {rejectState.errors.rejection_reason?.length ? (
            <p className="mt-1 text-xs text-red-400">
              {rejectState.errors.rejection_reason[0]}
            </p>
          ) : null}
        </div>

        <div className="flex flex-col gap-3 sm:flex-row">
          <SubmitButton
            pendingLabel="Rejecting…"
            className={dangerButtonClasses}
          >
            Confirm rejection
          </SubmitButton>
          <button
            type="button"
            onClick={() => setRejecting(false)}
            className={secondaryButtonClasses}
          >
            Cancel
          </button>
        </div>
      </form>
    );
  }

  return (
    <div className="space-y-4">
      {approveState.message ? (
        <ErrorNotice message={approveState.message} />
      ) : null}

      <div className="flex flex-col gap-3 sm:flex-row">
        <form action={approveAction}>
          <input type="hidden" name="request_id" value={requestId} />
          <SubmitButton
            pendingLabel="Approving…"
            className={primaryButtonClasses}
          >
            Approve
          </SubmitButton>
        </form>

        <button
          type="button"
          onClick={() => setRejecting(true)}
          className={dangerButtonClasses}
        >
          Reject
        </button>
      </div>
    </div>
  );
}

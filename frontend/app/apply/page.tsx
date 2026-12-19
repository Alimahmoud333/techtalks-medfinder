import type { Metadata } from "next";
import { ApplyForm } from "@/app/apply/apply-form";
import {
  Card,
  PageHeading,
  RequestStatusBadge,
  formatDate,
} from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { PharmacyRegistrationRequest } from "@/lib/types";

export const metadata: Metadata = { title: "Register a pharmacy" };

type SearchParams = Promise<{ submitted?: string }>;

export default async function ApplyPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  await requireRole("customer");

  const { submitted } = await searchParams;

  // Scoped to the signed-in applicant by the API — one customer can never
  // see another's application. Returns a bare array, not a paginator.
  const applications = await api<PharmacyRegistrationRequest[]>(
    "/pharmacy-registration-requests",
  );
  const hasPending = applications.some((a) => a.status === "pending");

  return (
    <div className="mx-auto max-w-3xl">
      <PageHeading
        title="Register a pharmacy"
        description="Submit your pharmacy for review. An admin checks the licence and either approves or rejects it."
      />

      {submitted ? (
        <div
          role="status"
          className="mb-6 rounded-lg border border-emerald-500/30 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
        >
          Application submitted. It is now pending review.
        </div>
      ) : null}

      {applications.length > 0 ? (
        <Card className="mb-6">
          <h2 className="text-lg font-semibold text-slate-200">
            Your applications
          </h2>
          <ul className="mt-4 divide-y divide-slate-800">
            {applications.map((application) => (
              <li key={application.id} className="py-4 first:pt-0 last:pb-0">
                <div className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                  <div className="min-w-0">
                    <p className="font-medium text-slate-100">
                      {application.pharmacy_name}
                    </p>
                    <p className="mt-1 text-sm text-slate-400">
                      {[application.address, application.city, application.area]
                        .filter(Boolean)
                        .join(", ")}
                    </p>
                    <p className="mt-1 text-xs text-slate-500">
                      Submitted {formatDate(application.created_at)}
                    </p>
                  </div>

                  <RequestStatusBadge status={application.status} />
                </div>

                {application.status === "rejected" &&
                application.rejection_reason ? (
                  <p className="mt-3 rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">
                    <span className="font-semibold">Reason: </span>
                    {application.rejection_reason}
                  </p>
                ) : null}
              </li>
            ))}
          </ul>
        </Card>
      ) : null}

      {hasPending ? (
        <Card>
          <h2 className="text-lg font-semibold text-slate-200">
            One application at a time
          </h2>
          <p className="mt-2 text-sm leading-relaxed text-slate-400">
            You already have an application awaiting review. You can submit
            another once an admin has decided on this one.
          </p>
        </Card>
      ) : (
        <Card>
          <h2 className="mb-5 text-lg font-semibold text-slate-200">
            New application
          </h2>
          <ApplyForm />
        </Card>
      )}
    </div>
  );
}

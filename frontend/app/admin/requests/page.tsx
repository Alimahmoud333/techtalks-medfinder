import type { Metadata } from "next";
import { ReviewForms } from "@/app/admin/requests/review-forms";
import {
  Card,
  EmptyState,
  PageHeading,
  RequestStatusBadge,
  formatDate,
} from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { PharmacyRegistrationRequest } from "@/lib/types";

export const metadata: Metadata = { title: "Applications" };

export default async function AdminRequestsPage() {
  await requireRole("admin");

  // NOTE: this endpoint returns a bare array, not a paginator — unlike
  // /admin/medicines next door. The API is inconsistent here; see the
  // frontend plan's open questions.
  const applications = await api<PharmacyRegistrationRequest[]>(
    "/admin/pharmacy-registration-requests",
  );

  return (
    <div>
      <PageHeading
        title="Pharmacy applications"
        description="Approving creates the pharmacy, links it to the applicant, and promotes them to pharmacy owner. Rejecting requires a reason."
      />

      {applications.length === 0 ? (
        <EmptyState
          title="Queue is empty"
          description="No pharmacy applications are waiting for review."
        />
      ) : (
        <ul className="space-y-4 md:space-y-6">
          {applications.map((application) => (
            <li key={application.id}>
              <Card>
                <div className="flex flex-col gap-4 border-b border-slate-800 pb-4 sm:flex-row sm:items-start sm:justify-between">
                  <div className="min-w-0">
                    <h2 className="text-lg font-semibold text-slate-100">
                      {application.pharmacy_name}
                    </h2>
                    <p className="mt-1 text-sm text-slate-400">
                      {[application.address, application.city, application.area]
                        .filter(Boolean)
                        .join(", ")}
                    </p>
                    <p className="mt-1 font-mono text-xs text-slate-500">
                      {application.phone_number ?? "no phone"}
                    </p>
                  </div>

                  <RequestStatusBadge status={application.status} />
                </div>

                <dl className="grid grid-cols-1 gap-4 py-4 sm:grid-cols-3">
                  <div>
                    <dt className="text-xs text-slate-500">Applicant</dt>
                    <dd className="text-sm text-slate-200">
                      {application.applicant?.name ??
                        `User #${application.user_id}`}
                    </dd>
                  </div>
                  <div>
                    <dt className="text-xs text-slate-500">Submitted</dt>
                    <dd className="text-sm text-slate-200">
                      {formatDate(application.created_at)}
                    </dd>
                  </div>
                  <div>
                    <dt className="text-xs text-slate-500">Licence</dt>
                    <dd className="text-sm">
                      {application.license_document_url ? (
                        <a
                          href={application.license_document_url}
                          target="_blank"
                          rel="noreferrer"
                          className="font-medium text-indigo-400 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                        >
                          Download
                        </a>
                      ) : (
                        <span className="text-slate-500">Unavailable</span>
                      )}
                    </dd>
                  </div>
                </dl>

                {application.status === "pending" ? (
                  <div className="border-t border-slate-800 pt-4">
                    <ReviewForms requestId={application.id} />
                  </div>
                ) : application.status === "rejected" &&
                  application.rejection_reason ? (
                  <p className="rounded-lg border border-red-500/30 bg-red-500/10 px-3 py-2 text-sm text-red-300">
                    <span className="font-semibold">Reason: </span>
                    {application.rejection_reason}
                  </p>
                ) : null}
              </Card>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import {
  Card,
  InquiryStatusBadge,
  PageHeading,
  formatDate,
} from "@/components/ui";
import { ApiError, api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { StockInquiry } from "@/lib/types";

export const metadata: Metadata = { title: "Inquiry" };

type Params = Promise<{ id: string }>;

export default async function InquiryDetailPage({
  params,
}: {
  params: Params;
}) {
  await requireRole("customer");

  const { id } = await params;

  let inquiry: StockInquiry;

  try {
    inquiry = await api<StockInquiry>(`/stock-inquiries/${id}`);
  } catch (cause) {
    // Another customer's inquiry returns 404, not 403 — the API will not
    // confirm that someone else's record exists. Render the same not-found.
    if (cause instanceof ApiError && cause.status === 404) {
      notFound();
    }

    throw cause;
  }

  return (
    <div className="mx-auto max-w-3xl">
      <Link
        href="/inquiries"
        className="mb-4 inline-flex text-sm font-medium text-slate-400 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
      >
        ← My inquiries
      </Link>

      <PageHeading
        title={inquiry.medicine?.name ?? "Inquiry"}
        description={[inquiry.medicine?.category, inquiry.medicine?.dosage]
          .filter(Boolean)
          .join(" · ")}
        action={<InquiryStatusBadge status={inquiry.status} />}
      />

      <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
        <Card>
          <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
            Asked
          </h2>
          <dl className="mt-3 space-y-3 text-sm">
            <div>
              <dt className="text-slate-500">Pharmacy</dt>
              <dd className="text-slate-200">
                {inquiry.pharmacy ? (
                  <Link
                    href={`/pharmacies/${inquiry.pharmacy.id}`}
                    className="hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                  >
                    {inquiry.pharmacy.name}
                  </Link>
                ) : (
                  "—"
                )}
              </dd>
            </div>
            <div>
              <dt className="text-slate-500">Location</dt>
              <dd className="text-slate-200">
                {[inquiry.pharmacy?.city, inquiry.pharmacy?.area]
                  .filter(Boolean)
                  .join(", ") || "—"}
              </dd>
            </div>
            <div>
              <dt className="text-slate-500">Sent</dt>
              <dd className="text-slate-200">
                {formatDate(inquiry.created_at)}
              </dd>
            </div>
          </dl>
        </Card>

        <Card>
          <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
            Reply
          </h2>

          {inquiry.status === "pending" ? (
            <p className="mt-3 text-sm leading-relaxed text-slate-400">
              The pharmacy has not answered yet. You will see the reply here
              once it does.
            </p>
          ) : (
            <div className="mt-3 space-y-3 text-sm">
              <InquiryStatusBadge status={inquiry.status} />

              {inquiry.response_message ? (
                <p className="leading-relaxed text-slate-300">
                  “{inquiry.response_message}”
                </p>
              ) : (
                <p className="text-slate-500">
                  The pharmacy left no additional message.
                </p>
              )}

              <p className="text-xs text-slate-500">
                Answered {formatDate(inquiry.responded_at)}
              </p>
            </div>
          )}
        </Card>
      </div>
    </div>
  );
}

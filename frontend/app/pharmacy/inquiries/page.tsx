import type { Metadata } from "next";
import { RespondForm } from "@/app/pharmacy/inquiries/respond-form";
import { Pagination } from "@/components/pagination";
import { Card, EmptyState, PageHeading, formatDate } from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { Paginated, StockInquiry } from "@/lib/types";

export const metadata: Metadata = { title: "Inquiry inbox" };

type SearchParams = Promise<{ page?: string }>;

export default async function PharmacyInquiriesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  await requireRole("pharmacy_owner");

  const { page } = await searchParams;

  // Scoped by the API to pharmacies this user owns, and to pending inquiries.
  const result = await api<Paginated<StockInquiry>>(
    `/pharmacy/stock-inquiries${page ? `?page=${page}` : ""}`,
  );

  return (
    <div>
      <PageHeading
        title="Inquiry inbox"
        description="Customers waiting on your pharmacy. Answering is what actually confirms availability — your recorded stock does not."
      />

      {result.data.length === 0 ? (
        <EmptyState
          title="Nothing waiting"
          description="No customer is currently waiting on an answer from your pharmacy."
        />
      ) : (
        <>
          <ul className="space-y-4 md:space-y-6">
            {result.data.map((inquiry) => (
              <li key={inquiry.id}>
                <Card>
                  <div className="flex flex-col gap-1 border-b border-slate-800 pb-4">
                    <h2 className="text-lg font-semibold text-slate-100">
                      {inquiry.medicine?.name ?? "Medicine"}
                    </h2>
                    <p className="text-sm text-slate-400">
                      {[inquiry.medicine?.category, inquiry.medicine?.dosage]
                        .filter(Boolean)
                        .join(" · ") || "No category recorded"}
                    </p>
                    <p className="mt-1 text-xs text-slate-500">
                      {inquiry.pharmacy?.name} · asked{" "}
                      {formatDate(inquiry.created_at)}
                    </p>
                  </div>

                  <div className="pt-4">
                    <RespondForm inquiryId={inquiry.id} />
                  </div>
                </Card>
              </li>
            ))}
          </ul>

          <Pagination page={result} basePath="/pharmacy/inquiries" />
        </>
      )}
    </div>
  );
}

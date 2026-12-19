import type { Metadata } from "next";
import Link from "next/link";
import { primaryButtonClasses } from "@/components/form";
import { Pagination } from "@/components/pagination";
import {
  Card,
  EmptyState,
  InquiryStatusBadge,
  PageHeading,
  formatDate,
} from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { Paginated, StockInquiry } from "@/lib/types";

export const metadata: Metadata = { title: "My inquiries" };

type SearchParams = Promise<{ page?: string }>;

export default async function InquiriesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  await requireRole("customer");

  const { page } = await searchParams;

  // The API scopes this to the signed-in customer, so there is no filter to
  // pass and no way to widen it from here.
  const result = await api<Paginated<StockInquiry>>(
    `/stock-inquiries${page ? `?page=${page}` : ""}`,
  );

  return (
    <div>
      <PageHeading
        title="My inquiries"
        description="Only you can see these. A pharmacy sees an inquiry sent to it, and nothing else."
        action={
          <Link href="/medicines" className={primaryButtonClasses}>
            Ask about a medicine
          </Link>
        }
      />

      {result.data.length === 0 ? (
        <EmptyState
          title="No inquiries yet"
          description="Find a medicine, pick a pharmacy that lists it, and ask whether it is actually in stock."
          action={
            <Link href="/medicines" className={primaryButtonClasses}>
              Browse medicines
            </Link>
          }
        />
      ) : (
        <>
          <ul className="space-y-4">
            {result.data.map((inquiry) => (
              <li key={inquiry.id}>
                <Card>
                  <div className="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div className="min-w-0">
                      <h2 className="text-lg font-semibold text-slate-100">
                        <Link
                          href={`/inquiries/${inquiry.id}`}
                          className="hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                        >
                          {inquiry.medicine?.name ?? "Medicine"}
                        </Link>
                      </h2>
                      <p className="mt-1 text-sm text-slate-400">
                        {inquiry.pharmacy?.name ?? "Pharmacy"}
                        {inquiry.pharmacy?.city
                          ? ` · ${inquiry.pharmacy.city}`
                          : ""}
                      </p>
                      <p className="mt-2 text-xs text-slate-500">
                        Sent {formatDate(inquiry.created_at)}
                      </p>
                    </div>

                    <InquiryStatusBadge status={inquiry.status} />
                  </div>

                  {inquiry.response_message ? (
                    <p className="mt-4 border-t border-slate-800 pt-4 text-sm leading-relaxed text-slate-300">
                      “{inquiry.response_message}”
                    </p>
                  ) : null}
                </Card>
              </li>
            ))}
          </ul>

          <Pagination page={result} basePath="/inquiries" />
        </>
      )}
    </div>
  );
}

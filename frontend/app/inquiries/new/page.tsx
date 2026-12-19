import type { Metadata } from "next";
import Link from "next/link";
import { NewInquiryForm } from "@/app/inquiries/new/new-inquiry-form";
import { Card, PageHeading } from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { Medicine, Paginated, Pharmacy } from "@/lib/types";

export const metadata: Metadata = { title: "New inquiry" };

type SearchParams = Promise<{ medicine_id?: string; pharmacy_id?: string }>;

export default async function NewInquiryPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  await requireRole("customer");

  const { medicine_id, pharmacy_id } = await searchParams;

  // 100 is the API's per_page ceiling. At demo scale this is the whole
  // catalogue; a real deployment would want a search-as-you-type endpoint
  // rather than two full lists.
  const [medicines, pharmacies] = await Promise.all([
    api<Paginated<Medicine>>("/medicines?per_page=100", {
      auth: false,
      revalidate: 30,
    }),
    api<Paginated<Pharmacy>>("/pharmacies?per_page=100", {
      auth: false,
      revalidate: 30,
    }),
  ]);

  return (
    <div className="mx-auto max-w-2xl">
      <Link
        href="/inquiries"
        className="mb-4 inline-flex text-sm font-medium text-slate-400 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
      >
        ← My inquiries
      </Link>

      <PageHeading
        title="Ask about a medicine"
        description="Pick a pharmacy and a medicine. The pharmacy answers, and only you can see the reply."
      />

      <Card>
        <NewInquiryForm
          medicines={medicines.data.map((m) => ({
            id: m.id,
            name: m.name,
          }))}
          pharmacies={pharmacies.data.map((p) => ({
            id: p.id,
            name: p.name,
            city: p.city,
          }))}
          defaultMedicineId={medicine_id}
          defaultPharmacyId={pharmacy_id}
        />
      </Card>

      <p className="mt-4 text-xs leading-relaxed text-slate-500">
        You can have one open inquiry per pharmacy and medicine at a time. If
        one is already awaiting a reply, the form will say so.
      </p>
    </div>
  );
}

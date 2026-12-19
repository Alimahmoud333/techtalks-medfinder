import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { primaryButtonClasses } from "@/components/form";
import { Card, PageHeading, StockIndicator } from "@/components/ui";
import { ApiError, api, getCurrentUser } from "@/lib/api";
import type { Medicine, Paginated, Pharmacy } from "@/lib/types";

type Params = Promise<{ id: string }>;

/**
 * The show endpoint selects only the pharmacy's own columns — no status, no
 * owner, no inventory — so the response is narrower than a full Pharmacy.
 */
type PharmacyDetail = Pick<
  Pharmacy,
  "id" | "name" | "address" | "city" | "area" | "phone_number"
>;

async function loadPharmacy(id: string): Promise<PharmacyDetail> {
  try {
    return await api<PharmacyDetail>(`/pharmacies/${id}`, {
      auth: false,
      revalidate: 30,
    });
  } catch (cause) {
    if (cause instanceof ApiError && cause.status === 404) {
      notFound();
    }

    throw cause;
  }
}

/**
 * What this pharmacy stocks.
 *
 * There is no `GET /api/pharmacies/{id}/medicines` endpoint, so this is
 * derived by filtering the medicine catalogue — every medicine already
 * carries the approved pharmacies that list it. Fine at demo scale (the
 * seeder creates 30 medicines, and 100 is the API's per_page ceiling), but it
 * is a workaround for a missing endpoint, not a design. Raised as a gap in
 * the frontend plan.
 */
async function loadStock(pharmacyId: number) {
  const catalogue = await api<Paginated<Medicine>>("/medicines?per_page=100", {
    auth: false,
    revalidate: 30,
  });

  return catalogue.data.flatMap((medicine) => {
    const entry = medicine.pharmacies?.find((p) => p.id === pharmacyId);

    return entry ? [{ medicine, pivot: entry.pivot }] : [];
  });
}

export async function generateMetadata({
  params,
}: {
  params: Params;
}): Promise<Metadata> {
  const { id } = await params;

  try {
    const pharmacy = await loadPharmacy(id);

    return { title: pharmacy.name };
  } catch {
    return { title: "Pharmacy" };
  }
}

export default async function PharmacyDetailPage({
  params,
}: {
  params: Params;
}) {
  const { id } = await params;
  const pharmacy = await loadPharmacy(id);

  const [stock, user] = await Promise.all([
    loadStock(pharmacy.id),
    getCurrentUser(),
  ]);

  const canAsk = user?.role === "customer";

  return (
    <div>
      <Link
        href="/pharmacies"
        className="mb-4 inline-flex text-sm font-medium text-slate-400 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
      >
        ← All pharmacies
      </Link>

      <PageHeading
        title={pharmacy.name}
        description={[pharmacy.address, pharmacy.city, pharmacy.area]
          .filter(Boolean)
          .join(", ")}
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-1">
          <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
            Contact
          </h2>
          <dl className="mt-3 space-y-3 text-sm">
            <div>
              <dt className="text-slate-500">Address</dt>
              <dd className="text-slate-200">{pharmacy.address}</dd>
            </div>
            <div>
              <dt className="text-slate-500">City</dt>
              <dd className="text-slate-200">
                {[pharmacy.city, pharmacy.area].filter(Boolean).join(", ")}
              </dd>
            </div>
            <div>
              <dt className="text-slate-500">Phone</dt>
              <dd className="font-mono text-slate-200">
                {pharmacy.phone_number ?? "—"}
              </dd>
            </div>
          </dl>
        </Card>

        <div className="lg:col-span-2">
          <Card>
            <h2 className="text-lg font-semibold text-slate-200">
              Catalogue ({stock.length})
            </h2>
            <p className="mt-1 text-sm text-slate-400">
              Quantities are what this pharmacy last recorded, not a live feed.
            </p>

            {stock.length === 0 ? (
              <p className="mt-5 text-sm text-slate-400">
                This pharmacy has not listed any medicines yet.
              </p>
            ) : (
              <ul className="mt-5 divide-y divide-slate-800">
                {stock.map(({ medicine, pivot }) => (
                  <li
                    key={medicine.id}
                    className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                  >
                    <div className="min-w-0">
                      <Link
                        href={`/medicines/${medicine.id}`}
                        className="text-sm font-medium text-slate-100 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                      >
                        {medicine.name}
                      </Link>
                      <p className="text-xs text-slate-500">
                        {medicine.category ?? "No category"}
                      </p>
                    </div>

                    <div className="flex items-center gap-4">
                      <StockIndicator
                        quantity={pivot.stock_quantity}
                        isOutdated={pivot.is_outdated}
                        lastUpdatedAt={pivot.last_updated_at}
                      />

                      {canAsk ? (
                        <Link
                          href={`/inquiries/new?medicine_id=${medicine.id}&pharmacy_id=${pharmacy.id}`}
                          className={primaryButtonClasses}
                        >
                          Ask
                        </Link>
                      ) : null}
                    </div>
                  </li>
                ))}
              </ul>
            )}
          </Card>
        </div>
      </div>
    </div>
  );
}

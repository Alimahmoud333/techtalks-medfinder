import type { Metadata } from "next";
import Link from "next/link";
import { notFound } from "next/navigation";
import { primaryButtonClasses } from "@/components/form";
import { Card, PageHeading, StockIndicator } from "@/components/ui";
import { ApiError, api, getCurrentUser } from "@/lib/api";
import type { Medicine } from "@/lib/types";

type Params = Promise<{ id: string }>;

async function loadMedicine(id: string): Promise<Medicine> {
  try {
    return await api<Medicine>(`/medicines/${id}`, {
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

export async function generateMetadata({
  params,
}: {
  params: Params;
}): Promise<Metadata> {
  const { id } = await params;

  try {
    const medicine = await loadMedicine(id);

    return { title: medicine.name };
  } catch {
    return { title: "Medicine" };
  }
}

export default async function MedicineDetailPage({
  params,
}: {
  params: Params;
}) {
  const { id } = await params;

  const [medicine, user] = await Promise.all([
    loadMedicine(id),
    getCurrentUser(),
  ]);

  const stockists = medicine.pharmacies ?? [];
  const canAsk = user?.role === "customer";

  return (
    <div>
      <Link
        href="/medicines"
        className="mb-4 inline-flex text-sm font-medium text-slate-400 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
      >
        ← All medicines
      </Link>

      <PageHeading
        title={medicine.name}
        description={medicine.description ?? undefined}
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-1">
          <h2 className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
            Details
          </h2>
          <dl className="mt-3 space-y-3 text-sm">
            {[
              ["Category", medicine.category],
              ["Dosage", medicine.dosage],
              ["Manufacturer", medicine.manufacturer],
            ].map(([label, value]) => (
              <div key={label}>
                <dt className="text-slate-500">{label}</dt>
                <dd className="text-slate-200">{value || "—"}</dd>
              </div>
            ))}
          </dl>
        </Card>

        <div className="lg:col-span-2">
          <Card>
            <h2 className="text-lg font-semibold text-slate-200">
              Where it is listed
            </h2>
            <p className="mt-1 text-sm text-slate-400">
              These figures are what each pharmacy last recorded. They are not a
              confirmation — send an inquiry to get one.
            </p>

            {stockists.length === 0 ? (
              <p className="mt-5 text-sm text-slate-400">
                No approved pharmacy lists this medicine yet.
              </p>
            ) : (
              <ul className="mt-5 divide-y divide-slate-800">
                {stockists.map((pharmacy) => (
                  <li
                    key={pharmacy.id}
                    className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                  >
                    <div className="min-w-0">
                      <Link
                        href={`/pharmacies/${pharmacy.id}`}
                        className="text-sm font-medium text-slate-100 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                      >
                        {pharmacy.name}
                      </Link>
                      <p className="text-xs text-slate-500">
                        {[pharmacy.city, pharmacy.area]
                          .filter(Boolean)
                          .join(", ")}
                      </p>
                    </div>

                    <div className="flex items-center gap-4">
                      <StockIndicator
                        quantity={pharmacy.pivot.stock_quantity}
                        isOutdated={pharmacy.pivot.is_outdated}
                        lastUpdatedAt={pharmacy.pivot.last_updated_at}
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

            {!user ? (
              <p className="mt-5 border-t border-slate-800 pt-4 text-sm text-slate-400">
                <Link
                  href="/login"
                  className="font-medium text-indigo-400 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                >
                  Sign in
                </Link>{" "}
                to ask a pharmacy about this medicine.
              </p>
            ) : null}
          </Card>
        </div>
      </div>
    </div>
  );
}

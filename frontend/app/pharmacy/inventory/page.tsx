import type { Metadata } from "next";
import { AddInventoryForm } from "@/app/pharmacy/inventory/add-inventory-form";
import { StockForm } from "@/app/pharmacy/inventory/stock-form";
import { Card, EmptyState, PageHeading, StockIndicator } from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { InventoryRow, Medicine, Paginated } from "@/lib/types";

export const metadata: Metadata = { title: "Inventory" };

export default async function InventoryPage() {
  await requireRole("pharmacy_owner");

  const [inventory, catalogue] = await Promise.all([
    api<InventoryRow[]>("/pharmacy/inventory"),
    api<Paginated<Medicine>>("/medicines?per_page=100", {
      auth: false,
      revalidate: 30,
    }),
  ]);

  // Group by pharmacy: an owner can hold more than one.
  const byPharmacy = new Map<number, { name: string; rows: InventoryRow[] }>();

  for (const row of inventory) {
    const existing = byPharmacy.get(row.pharmacy_id);

    if (existing) {
      existing.rows.push(row);
    } else {
      byPharmacy.set(row.pharmacy_id, {
        name: row.pharmacy_name,
        rows: [row],
      });
    }
  }

  const outdatedCount = inventory.filter((row) => row.is_outdated).length;

  return (
    <div>
      <PageHeading
        title="Inventory"
        description="What your pharmacy has recorded. Saving a quantity also stamps it as current, which is what clears an Outdated label."
      />

      {outdatedCount > 0 ? (
        <div
          role="status"
          className="mb-6 rounded-lg border border-amber-500/30 bg-amber-500/10 px-4 py-3 text-sm text-amber-300"
        >
          {outdatedCount} {outdatedCount === 1 ? "record is" : "records are"}{" "}
          past the freshness window and shown to customers as Outdated. Re-save
          a quantity to mark it current.
        </div>
      ) : null}

      {byPharmacy.size === 0 ? (
        <EmptyState
          title="No pharmacy yet"
          description="Once an admin approves your pharmacy application, your pharmacy and its inventory appear here."
        />
      ) : (
        <div className="space-y-6 md:space-y-8">
          {[...byPharmacy.entries()].map(([pharmacyId, pharmacy]) => (
            <Card key={pharmacyId}>
              <div className="flex flex-col gap-4 border-b border-slate-800 pb-4 md:flex-row md:items-center md:justify-between">
                <h2 className="text-lg font-semibold text-slate-100">
                  {pharmacy.name}
                </h2>
                <p className="text-sm text-slate-400">
                  {pharmacy.rows.length}{" "}
                  {pharmacy.rows.length === 1 ? "medicine" : "medicines"}
                </p>
              </div>

              <ul className="divide-y divide-slate-800">
                {pharmacy.rows.map((row) => (
                  <li
                    key={`${row.pharmacy_id}-${row.medicine_id}`}
                    className="flex flex-col gap-4 py-4 lg:flex-row lg:items-center lg:justify-between"
                  >
                    <div className="min-w-0 lg:w-1/3">
                      <p className="font-medium text-slate-100">
                        {row.medicine.name}
                      </p>
                      <p className="text-sm text-slate-500">
                        {row.medicine.category ?? "No category"}
                      </p>
                    </div>

                    <StockIndicator
                      quantity={row.stock_quantity}
                      isOutdated={row.is_outdated}
                      lastUpdatedAt={row.last_updated_at}
                    />

                    <StockForm
                      pharmacyId={row.pharmacy_id}
                      medicineId={row.medicine_id}
                      quantity={row.stock_quantity}
                    />
                  </li>
                ))}
              </ul>

              <div className="border-t border-slate-800 pt-5">
                <h3 className="mb-4 text-sm font-semibold text-slate-200">
                  Add a medicine
                </h3>
                <AddInventoryForm
                  pharmacyId={pharmacyId}
                  medicines={catalogue.data
                    .filter(
                      (medicine) =>
                        !pharmacy.rows.some(
                          (row) => row.medicine_id === medicine.id,
                        ),
                    )
                    .map((medicine) => ({
                      id: medicine.id,
                      name: medicine.name,
                    }))}
                />
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  );
}

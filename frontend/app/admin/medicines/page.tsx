import type { Metadata } from "next";
import { CreateMedicineForm } from "@/app/admin/medicines/create-medicine-form";
import { DeleteMedicineForm } from "@/app/admin/medicines/delete-medicine-form";
import { Field, TextInput, primaryButtonClasses } from "@/components/form";
import { Pagination } from "@/components/pagination";
import { Card, EmptyState, PageHeading } from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { Medicine, Paginated } from "@/lib/types";

export const metadata: Metadata = { title: "Manage medicines" };

type SearchParams = Promise<{ search?: string; page?: string }>;

export default async function AdminMedicinesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  await requireRole("admin");

  const { search, page } = await searchParams;

  const query = new URLSearchParams();
  if (search) query.set("search", search);
  if (page) query.set("page", page);

  const result = await api<Paginated<Medicine>>(
    `/admin/medicines?${query.toString()}`,
  );

  return (
    <div>
      <PageHeading
        title="Medicines"
        description="The catalogue every pharmacy stocks from. Deleting is refused while inventory or inquiries still reference a medicine."
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="lg:col-span-1">
          <Card>
            <h2 className="mb-5 text-lg font-semibold text-slate-200">
              Add a medicine
            </h2>
            <CreateMedicineForm />
          </Card>
        </div>

        <div className="lg:col-span-2">
          <Card className="mb-6">
            <form
              method="GET"
              className="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_auto] sm:items-end"
            >
              <Field label="Search" name="search">
                <TextInput
                  name="search"
                  defaultValue={search}
                  placeholder="Name or description"
                />
              </Field>
              <button type="submit" className={primaryButtonClasses}>
                Search
              </button>
            </form>
          </Card>

          {result.data.length === 0 ? (
            <EmptyState
              title="No medicines found"
              description="Nothing matches that search. Clear it to see the whole catalogue."
            />
          ) : (
            <>
              <Card>
                <ul className="divide-y divide-slate-800">
                  {result.data.map((medicine) => (
                    <li
                      key={medicine.id}
                      className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                    >
                      <div className="min-w-0">
                        <p className="font-medium text-slate-100">
                          {medicine.name}
                        </p>
                        <p className="text-sm text-slate-400">
                          {[medicine.category, medicine.dosage]
                            .filter(Boolean)
                            .join(" · ") || "No category"}
                        </p>
                        {medicine.manufacturer ? (
                          <p className="text-xs text-slate-500">
                            {medicine.manufacturer}
                          </p>
                        ) : null}
                      </div>

                      <DeleteMedicineForm
                        medicineId={medicine.id}
                        name={medicine.name}
                      />
                    </li>
                  ))}
                </ul>
              </Card>

              <Pagination
                page={result}
                basePath="/admin/medicines"
                params={{ search }}
              />
            </>
          )}
        </div>
      </div>
    </div>
  );
}

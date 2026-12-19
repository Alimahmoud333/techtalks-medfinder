import type { Metadata } from "next";
import Link from "next/link";
import { Pagination } from "@/components/pagination";
import { Field, TextInput, primaryButtonClasses } from "@/components/form";
import {
  Card,
  EmptyState,
  ErrorNotice,
  PageHeading,
  StockIndicator,
} from "@/components/ui";
import { ApiError, api } from "@/lib/api";
import type { Medicine, Paginated } from "@/lib/types";

export const metadata: Metadata = { title: "Medicines" };

type SearchParams = Promise<{
  name?: string;
  category?: string;
  page?: string;
}>;

export default async function MedicinesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  const { name, category, page } = await searchParams;

  const query = new URLSearchParams();
  if (name) query.set("name", name);
  if (category) query.set("category", category);
  if (page) query.set("page", page);

  let result: Paginated<Medicine> | null = null;
  let error: string | null = null;

  try {
    // Public data, no token needed — and safe to revalidate on a short timer
    // rather than refetching for every visitor.
    result = await api<Paginated<Medicine>>(`/medicines?${query.toString()}`, {
      auth: false,
      revalidate: 30,
    });
  } catch (cause) {
    error =
      cause instanceof ApiError
        ? cause.message
        : "The medicine catalogue is unavailable right now.";
  }

  return (
    <div>
      <PageHeading
        title="Medicines"
        description="Search the catalogue, then ask a pharmacy to confirm whether the medicine is actually in stock."
      />

      {/* A plain GET form: the browser builds the query string, no JS runs. */}
      <Card className="mb-6">
        <form
          method="GET"
          className="grid grid-cols-1 gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end"
        >
          <Field label="Name" name="name">
            <TextInput
              name="name"
              defaultValue={name}
              placeholder="Paracetamol"
            />
          </Field>

          {/* No `hint` here: a hint under one field only would push its input
              out of line with the others under md:items-end. */}
          <Field label="Category" name="category">
            <TextInput
              name="category"
              defaultValue={category}
              placeholder="Pain relief (exact match)"
            />
          </Field>

          <button type="submit" className={primaryButtonClasses}>
            Search
          </button>
        </form>
      </Card>

      {error ? <ErrorNotice message={error} /> : null}

      {result && result.data.length === 0 ? (
        <EmptyState
          title="No medicines matched"
          description="Try a shorter name, or clear the category — it has to match exactly."
          action={
            <Link href="/medicines" className={primaryButtonClasses}>
              Clear filters
            </Link>
          }
        />
      ) : null}

      {result && result.data.length > 0 ? (
        <>
          <ul className="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6">
            {result.data.map((medicine) => (
              <li key={medicine.id}>
                <MedicineCard medicine={medicine} />
              </li>
            ))}
          </ul>

          <Pagination
            page={result}
            basePath="/medicines"
            params={{ name, category }}
          />
        </>
      ) : null}
    </div>
  );
}

function MedicineCard({ medicine }: { medicine: Medicine }) {
  const stockists = medicine.pharmacies ?? [];

  return (
    <Card className="h-full">
      <div className="flex items-start justify-between gap-4">
        <div>
          <h2 className="text-lg font-semibold text-slate-100">
            <Link
              href={`/medicines/${medicine.id}`}
              className="hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
            >
              {medicine.name}
            </Link>
          </h2>
          <p className="mt-1 text-sm text-slate-400">
            {[medicine.category, medicine.dosage].filter(Boolean).join(" · ") ||
              "No category recorded"}
          </p>
        </div>
      </div>

      <div className="mt-4 border-t border-slate-800 pt-4">
        <p className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
          {stockists.length === 0
            ? "No pharmacy lists this yet"
            : `Listed by ${stockists.length} ${stockists.length === 1 ? "pharmacy" : "pharmacies"}`}
        </p>

        {stockists.length > 0 ? (
          <ul className="mt-3 space-y-3">
            {stockists.slice(0, 3).map((pharmacy) => (
              <li
                key={pharmacy.id}
                className="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-3"
              >
                <div className="min-w-0">
                  <p className="truncate text-sm font-medium text-slate-200">
                    {pharmacy.name}
                  </p>
                  <p className="truncate text-xs text-slate-500">
                    {[pharmacy.city, pharmacy.area].filter(Boolean).join(", ")}
                  </p>
                </div>
                <StockIndicator
                  quantity={pharmacy.pivot.stock_quantity}
                  isOutdated={pharmacy.pivot.is_outdated}
                  lastUpdatedAt={pharmacy.pivot.last_updated_at}
                />
              </li>
            ))}
          </ul>
        ) : null}

        {stockists.length > 3 ? (
          <Link
            href={`/medicines/${medicine.id}`}
            className="mt-3 inline-flex text-sm font-medium text-indigo-400 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          >
            See all {stockists.length} pharmacies
          </Link>
        ) : null}
      </div>
    </Card>
  );
}

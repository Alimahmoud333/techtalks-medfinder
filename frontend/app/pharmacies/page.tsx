import type { Metadata } from "next";
import Link from "next/link";
import { Pagination } from "@/components/pagination";
import { Field, TextInput, primaryButtonClasses } from "@/components/form";
import { Card, EmptyState, ErrorNotice, PageHeading } from "@/components/ui";
import { ApiError, api } from "@/lib/api";
import type { Paginated, Pharmacy } from "@/lib/types";

export const metadata: Metadata = { title: "Pharmacies" };

type SearchParams = Promise<{
  search?: string;
  city?: string;
  page?: string;
}>;

export default async function PharmaciesPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  const { search, city, page } = await searchParams;

  const query = new URLSearchParams();
  if (search) query.set("search", search);
  if (city) query.set("city", city);
  if (page) query.set("page", page);

  let result: Paginated<Pharmacy> | null = null;
  let error: string | null = null;

  try {
    result = await api<Paginated<Pharmacy>>(`/pharmacies?${query.toString()}`, {
      auth: false,
      revalidate: 30,
    });
  } catch (cause) {
    error =
      cause instanceof ApiError
        ? cause.message
        : "The pharmacy directory is unavailable right now.";
  }

  return (
    <div>
      <PageHeading
        title="Pharmacies"
        description="Approved pharmacies on medFinder. Open one to see what it stocks."
      />

      <Card className="mb-6">
        <form
          method="GET"
          className="grid grid-cols-1 gap-4 md:grid-cols-[1fr_1fr_auto] md:items-end"
        >
          <Field label="Name" name="search">
            <TextInput
              name="search"
              defaultValue={search}
              placeholder="Health Pharmacy"
            />
          </Field>

          <Field label="City" name="city">
            <TextInput name="city" defaultValue={city} placeholder="Beirut" />
          </Field>

          <button type="submit" className={primaryButtonClasses}>
            Search
          </button>
        </form>
      </Card>

      {error ? <ErrorNotice message={error} /> : null}

      {result && result.data.length === 0 ? (
        <EmptyState
          title="No pharmacies matched"
          description="Try a different name or city."
          action={
            <Link href="/pharmacies" className={primaryButtonClasses}>
              Clear filters
            </Link>
          }
        />
      ) : null}

      {result && result.data.length > 0 ? (
        <>
          <ul className="grid grid-cols-1 gap-4 md:grid-cols-2 md:gap-6 lg:grid-cols-3">
            {result.data.map((pharmacy) => (
              <li key={pharmacy.id}>
                <Card className="h-full">
                  <h2 className="text-lg font-semibold text-slate-100">
                    <Link
                      href={`/pharmacies/${pharmacy.id}`}
                      className="hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
                    >
                      {pharmacy.name}
                    </Link>
                  </h2>
                  <p className="mt-2 text-sm text-slate-300">
                    {pharmacy.address}
                  </p>
                  <p className="mt-1 text-sm text-slate-500">
                    {[pharmacy.city, pharmacy.area].filter(Boolean).join(", ")}
                  </p>
                  {pharmacy.phone_number ? (
                    <p className="mt-3 font-mono text-xs text-slate-400">
                      {pharmacy.phone_number}
                    </p>
                  ) : null}
                </Card>
              </li>
            ))}
          </ul>

          <Pagination
            page={result}
            basePath="/pharmacies"
            params={{ search, city }}
          />
        </>
      ) : null}
    </div>
  );
}

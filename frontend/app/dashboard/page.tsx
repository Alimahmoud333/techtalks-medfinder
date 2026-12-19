import type { Metadata } from "next";
import Link from "next/link";
import { Card, PageHeading, RoleBadge } from "@/components/ui";
import { api } from "@/lib/api";
import { requireUser } from "@/lib/guard";
import { navLinksFor } from "@/lib/nav";
import type { DashboardData } from "@/lib/types";

export const metadata: Metadata = { title: "Dashboard" };

export default async function DashboardPage() {
  const user = await requireUser("/dashboard");
  const dashboard = await api<DashboardData>("/dashboard");

  // The public links are already in the header; the dashboard shows only the
  // places this role can actually act.
  const actions = navLinksFor(user.role).filter(
    (link) => !["/medicines", "/pharmacies", "/dashboard"].includes(link.href),
  );

  return (
    <div>
      <PageHeading
        title={`Hello, ${user.name}`}
        description="Everything you can do on medFinder, in one place."
        action={<RoleBadge role={user.role} />}
      />

      {dashboard.statistics ? (
        <div className="mb-6 grid grid-cols-2 gap-4 md:mb-8 md:grid-cols-4 md:gap-6">
          {[
            ["Total users", dashboard.statistics.total_users],
            ["Customers", dashboard.statistics.customers],
            ["Pharmacy owners", dashboard.statistics.pharmacy_owners],
            ["Admins", dashboard.statistics.admins],
          ].map(([label, value]) => (
            <Card key={String(label)}>
              <p className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                {label}
              </p>
              <p className="mt-2 text-2xl font-bold text-slate-100 md:text-3xl">
                {value}
              </p>
            </Card>
          ))}
        </div>
      ) : null}

      <div className="grid grid-cols-1 gap-4 md:grid-cols-3 md:gap-6">
        {actions.map((link) => (
          <Link
            key={link.href}
            href={link.href}
            className="rounded-xl border border-slate-800 bg-slate-900 p-4 shadow-xl shadow-black/20 hover:border-slate-700 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none md:p-6"
          >
            <p className="text-lg font-semibold text-slate-100">{link.label}</p>
            <p className="mt-1 text-sm text-slate-400">
              {descriptionFor(link.href)}
            </p>
          </Link>
        ))}
      </div>
    </div>
  );
}

function descriptionFor(href: string): string {
  const copy: Record<string, string> = {
    "/inquiries":
      "Track the stock inquiries you have sent and read the replies.",
    "/apply": "Apply to run a pharmacy on medFinder.",
    "/pharmacy/inquiries": "Answer customers waiting on your pharmacy.",
    "/pharmacy/inventory": "Keep your recorded stock current.",
    "/admin/requests":
      "Review pharmacy applications and approve or reject them.",
    "/admin/medicines": "Add, edit and remove catalogue medicines.",
    "/admin/users": "Create and manage user accounts.",
  };

  return copy[href] ?? "";
}

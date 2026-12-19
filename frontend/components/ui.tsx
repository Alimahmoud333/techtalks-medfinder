import type { ReactNode } from "react";
import type {
  InquiryStatus,
  RegistrationRequestStatus,
  Role,
} from "@/lib/types";

/**
 * Shared presentational primitives.
 *
 * All server components — none of this needs interactivity. Interaction
 * feedback is an instant colour change throughout: no transition, no scale,
 * no shadow glow on hover (pro-design § 6).
 */

export function Card({
  children,
  className = "",
}: {
  children: ReactNode;
  className?: string;
}) {
  // Depth 1. No backdrop-blur: the page behind this is flat, so a blur would
  // cost a re-raster every scroll frame for pixel-identical output.
  return (
    <div
      className={`rounded-xl border border-slate-800 bg-slate-900 p-4 shadow-xl shadow-black/20 md:p-6 ${className}`}
    >
      {children}
    </div>
  );
}

export function PageHeading({
  title,
  description,
  action,
}: {
  title: string;
  description?: string;
  action?: ReactNode;
}) {
  return (
    <div className="mb-6 flex flex-col gap-4 md:mb-8 md:flex-row md:items-end md:justify-between">
      <div>
        <h1 className="text-2xl font-bold tracking-tight text-slate-100 md:text-3xl lg:text-4xl">
          {title}
        </h1>
        {description ? (
          <p className="mt-2 max-w-2xl text-base leading-relaxed text-slate-400">
            {description}
          </p>
        ) : null}
      </div>
      {action ? <div className="shrink-0">{action}</div> : null}
    </div>
  );
}

export function EmptyState({
  title,
  description,
  action,
}: {
  title: string;
  description: string;
  action?: ReactNode;
}) {
  return (
    <Card className="text-center">
      <p className="text-lg font-semibold text-slate-200">{title}</p>
      <p className="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-400">
        {description}
      </p>
      {action ? <div className="mt-5 flex justify-center">{action}</div> : null}
    </Card>
  );
}

export function ErrorNotice({ message }: { message: string }) {
  return (
    <div
      role="alert"
      className="rounded-lg border border-red-500/30 bg-red-500/10 px-4 py-3 text-sm text-red-300"
    >
      {message}
    </div>
  );
}

export function FieldErrors({ errors }: { errors?: string[] }) {
  if (!errors?.length) {
    return null;
  }

  return (
    <ul className="mt-1.5 space-y-1 text-xs text-red-400">
      {errors.map((error) => (
        <li key={error}>{error}</li>
      ))}
    </ul>
  );
}

const badgeBase =
  "inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold";

export function Badge({
  children,
  tone = "neutral",
}: {
  children: ReactNode;
  tone?: "neutral" | "accent" | "success" | "warning" | "danger";
}) {
  const tones = {
    neutral: "border-slate-700 bg-slate-800 text-slate-300",
    accent: "border-indigo-500/30 bg-indigo-500/10 text-indigo-300",
    success: "border-emerald-500/30 bg-emerald-500/10 text-emerald-300",
    warning: "border-amber-500/30 bg-amber-500/10 text-amber-300",
    danger: "border-red-500/30 bg-red-500/10 text-red-300",
  } as const;

  return <span className={`${badgeBase} ${tones[tone]}`}>{children}</span>;
}

const INQUIRY_LABELS: Record<InquiryStatus, string> = {
  pending: "Awaiting reply",
  confirmed_available: "Confirmed available",
  out_of_stock: "Out of stock",
  unable_to_confirm: "Unable to confirm",
};

/**
 * An inquiry's status badge.
 *
 * `confirmed_available` is the only state that earns emerald, because it is
 * the only state in the product where a pharmacy has actually vouched for
 * availability.
 */
export function InquiryStatusBadge({ status }: { status: InquiryStatus }) {
  const tone = {
    pending: "warning",
    confirmed_available: "success",
    out_of_stock: "danger",
    unable_to_confirm: "neutral",
  } as const;

  return <Badge tone={tone[status]}>{INQUIRY_LABELS[status]}</Badge>;
}

export function RequestStatusBadge({
  status,
}: {
  status: RegistrationRequestStatus;
}) {
  const tone = {
    pending: "warning",
    approved: "success",
    rejected: "danger",
  } as const;

  const label = {
    pending: "Pending review",
    approved: "Approved",
    rejected: "Rejected",
  } as const;

  return <Badge tone={tone[status]}>{label[status]}</Badge>;
}

export function RoleBadge({ role }: { role: Role }) {
  const label = {
    customer: "Customer",
    pharmacy_owner: "Pharmacy owner",
    admin: "Admin",
  } as const;

  return (
    <Badge tone={role === "admin" ? "accent" : "neutral"}>{label[role]}</Badge>
  );
}

/**
 * Catalogue stock, rendered under the product's central rule.
 *
 * Recorded stock is pharmacy-reported data, not a promise. It never gets the
 * emerald "confirmed" treatment no matter how high the quantity, and a record
 * past the freshness threshold is labelled Outdated. The `is_outdated` flag is
 * computed by the API against STOCK_FRESHNESS_HOURS — never recalculated here,
 * or the two would disagree the moment the threshold changed.
 */
export function StockIndicator({
  quantity,
  isOutdated,
  lastUpdatedAt,
}: {
  quantity: number;
  isOutdated: boolean;
  lastUpdatedAt: string | null;
}) {
  if (isOutdated) {
    return (
      <div className="flex flex-col gap-1">
        <Badge tone="warning">Outdated</Badge>
        <span className="text-xs text-slate-500">
          Last reported {formatRelative(lastUpdatedAt)}
        </span>
      </div>
    );
  }

  if (quantity <= 0) {
    return (
      <div className="flex flex-col gap-1">
        <Badge tone="danger">Reported out of stock</Badge>
        <span className="text-xs text-slate-500">
          Updated {formatRelative(lastUpdatedAt)}
        </span>
      </div>
    );
  }

  return (
    <div className="flex flex-col gap-1">
      {/* Neutral, not emerald: reported is not confirmed. */}
      <Badge tone="neutral">Reported in stock · {quantity}</Badge>
      <span className="text-xs text-slate-500">
        Updated {formatRelative(lastUpdatedAt)}
      </span>
    </div>
  );
}

/** Dates arrive as ISO strings from Laravel; render them plainly and in UTC. */
export function formatDate(value: string | null): string {
  if (!value) {
    return "—";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "—";
  }

  return new Intl.DateTimeFormat("en-GB", {
    day: "numeric",
    month: "short",
    year: "numeric",
    hour: "2-digit",
    minute: "2-digit",
    timeZone: "UTC",
  }).format(date);
}

/**
 * A coarse relative time. Deliberately coarse: the exact minute does not
 * matter, and anything finer would disagree with itself between the server
 * render and the moment the page is read.
 */
export function formatRelative(value: string | null): string {
  if (!value) {
    return "never";
  }

  const date = new Date(value);

  if (Number.isNaN(date.getTime())) {
    return "never";
  }

  const hours = Math.floor((Date.now() - date.getTime()) / 3_600_000);

  if (hours < 1) {
    return "under an hour ago";
  }

  if (hours < 24) {
    return `${hours} hour${hours === 1 ? "" : "s"} ago`;
  }

  const days = Math.floor(hours / 24);

  return `${days} day${days === 1 ? "" : "s"} ago`;
}

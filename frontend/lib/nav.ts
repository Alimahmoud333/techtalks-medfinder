import type { Role } from "@/lib/types";

export type NavLink = { href: string; label: string };

/** Links every visitor gets, signed in or not. */
const PUBLIC_LINKS: NavLink[] = [
  { href: "/medicines", label: "Medicines" },
  { href: "/pharmacies", label: "Pharmacies" },
];

const ROLE_LINKS: Record<Role, NavLink[]> = {
  customer: [
    { href: "/dashboard", label: "Dashboard" },
    { href: "/inquiries", label: "My inquiries" },
    { href: "/apply", label: "Register a pharmacy" },
  ],
  pharmacy_owner: [
    { href: "/dashboard", label: "Dashboard" },
    { href: "/pharmacy/inquiries", label: "Inbox" },
    { href: "/pharmacy/inventory", label: "Inventory" },
  ],
  admin: [
    { href: "/dashboard", label: "Dashboard" },
    { href: "/admin/requests", label: "Applications" },
    // "Manage medicines", not "Medicines": the public catalogue link is
    // already in the nav, and two identical labels pointing at different
    // pages is a maze.
    { href: "/admin/medicines", label: "Manage medicines" },
    { href: "/admin/users", label: "Users" },
  ],
};

/**
 * The navigation for a given viewer.
 *
 * This shapes the menu only. Authorization is the API's job — every route
 * here is enforced server-side by the `role` middleware, so a hand-typed URL
 * gets a 403 from Laravel regardless of what this function returns.
 */
export function navLinksFor(role: Role | null): NavLink[] {
  if (!role) {
    return PUBLIC_LINKS;
  }

  return [...PUBLIC_LINKS, ...ROLE_LINKS[role]];
}

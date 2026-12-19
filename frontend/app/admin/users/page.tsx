import type { Metadata } from "next";
import { CreateUserForm } from "@/app/admin/users/create-user-form";
import { DeleteUserForm } from "@/app/admin/users/delete-user-form";
import {
  Field,
  Select,
  TextInput,
  primaryButtonClasses,
} from "@/components/form";
import { Card, EmptyState, PageHeading, RoleBadge } from "@/components/ui";
import { api } from "@/lib/api";
import { requireRole } from "@/lib/guard";
import type { User } from "@/lib/types";

export const metadata: Metadata = { title: "Manage users" };

type SearchParams = Promise<{ search?: string; role?: string }>;

export default async function AdminUsersPage({
  searchParams,
}: {
  searchParams: SearchParams;
}) {
  const admin = await requireRole("admin");

  const { search, role } = await searchParams;

  const query = new URLSearchParams();
  if (search) query.set("search", search);
  if (role) query.set("role", role);

  // Returns a bare array, not a paginator — see the note in admin/requests.
  const users = await api<User[]>(`/admin/users?${query.toString()}`);

  return (
    <div>
      <PageHeading
        title="Users"
        description="Every account on medFinder. Creating a user here is the only way to make another admin."
      />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div className="lg:col-span-1">
          <Card>
            <h2 className="mb-5 text-lg font-semibold text-slate-200">
              Create a user
            </h2>
            <CreateUserForm />
          </Card>
        </div>

        <div className="lg:col-span-2">
          <Card className="mb-6">
            <form
              method="GET"
              className="grid grid-cols-1 gap-4 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
            >
              <Field label="Search" name="search">
                <TextInput
                  name="search"
                  defaultValue={search}
                  placeholder="Name or email"
                />
              </Field>

              <Field label="Role" name="role">
                <Select name="role" defaultValue={role ?? ""}>
                  <option value="">Any role</option>
                  <option value="customer">Customer</option>
                  <option value="pharmacy_owner">Pharmacy owner</option>
                  <option value="admin">Admin</option>
                </Select>
              </Field>

              <button type="submit" className={primaryButtonClasses}>
                Filter
              </button>
            </form>
          </Card>

          {users.length === 0 ? (
            <EmptyState
              title="No users found"
              description="Nothing matches those filters."
            />
          ) : (
            <Card>
              <ul className="divide-y divide-slate-800">
                {users.map((user) => (
                  <li
                    key={user.id}
                    className="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                  >
                    <div className="min-w-0">
                      <div className="flex flex-wrap items-center gap-2">
                        <p className="font-medium text-slate-100">
                          {user.name}
                        </p>
                        <RoleBadge role={user.role} />
                      </div>
                      <p className="mt-1 truncate text-sm text-slate-400">
                        {user.email}
                      </p>
                      {user.phone_number ? (
                        <p className="font-mono text-xs text-slate-500">
                          {user.phone_number}
                        </p>
                      ) : null}
                    </div>

                    {/* No self-delete: locking yourself out of the only
                          admin account would leave the queue unreviewable. */}
                    {user.id === admin.id ? (
                      <span className="shrink-0 text-xs text-slate-500">
                        That&rsquo;s you
                      </span>
                    ) : (
                      <DeleteUserForm userId={user.id} name={user.name} />
                    )}
                  </li>
                ))}
              </ul>
            </Card>
          )}
        </div>
      </div>
    </div>
  );
}

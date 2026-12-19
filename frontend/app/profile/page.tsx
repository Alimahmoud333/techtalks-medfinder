import type { Metadata } from "next";
import { ProfileForm } from "@/app/profile/profile-form";
import { Card, PageHeading, RoleBadge } from "@/components/ui";
import { requireUser } from "@/lib/guard";

export const metadata: Metadata = { title: "Profile" };

export default async function ProfilePage() {
  const user = await requireUser("/profile");

  return (
    <div className="mx-auto max-w-2xl">
      <PageHeading
        title="Your profile"
        action={<RoleBadge role={user.role} />}
      />

      <Card>
        <ProfileForm
          name={user.name}
          email={user.email}
          phoneNumber={user.phone_number}
        />
      </Card>

      <p className="mt-4 text-xs leading-relaxed text-slate-500">
        Your email and role cannot be changed here. An admin manages roles; a
        role changes on its own only when a pharmacy application is approved.
      </p>
    </div>
  );
}

import type { Metadata } from "next";
import Link from "next/link";
import { redirect } from "next/navigation";
import { RegisterForm } from "@/app/register/register-form";
import { Card } from "@/components/ui";
import { getCurrentUser } from "@/lib/api";

export const metadata: Metadata = { title: "Create an account" };

export default async function RegisterPage() {
  if (await getCurrentUser()) {
    redirect("/dashboard");
  }

  return (
    <div className="mx-auto w-full max-w-md">
      <h1 className="text-2xl font-bold tracking-tight text-slate-100 md:text-3xl">
        Create an account
      </h1>
      <p className="mt-2 text-sm text-slate-400">
        Already registered?{" "}
        <Link
          href="/login"
          className="font-medium text-indigo-400 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        >
          Sign in
        </Link>
      </p>

      <Card className="mt-6">
        <RegisterForm />
      </Card>

      <p className="mt-4 text-xs leading-relaxed text-slate-500">
        New accounts are customers. To run a pharmacy on medFinder, create an
        account first and then submit a pharmacy registration request for an
        admin to review.
      </p>
    </div>
  );
}

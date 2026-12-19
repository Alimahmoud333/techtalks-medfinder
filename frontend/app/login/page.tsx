import type { Metadata } from "next";
import Link from "next/link";
import { redirect } from "next/navigation";
import { LoginForm } from "@/app/login/login-form";
import { Card } from "@/components/ui";
import { getCurrentUser } from "@/lib/api";

export const metadata: Metadata = { title: "Sign in" };

export default async function LoginPage() {
  // Already signed in? There is nothing to do here.
  if (await getCurrentUser()) {
    redirect("/dashboard");
  }

  return (
    <div className="mx-auto w-full max-w-md">
      <h1 className="text-2xl font-bold tracking-tight text-slate-100 md:text-3xl">
        Sign in
      </h1>
      <p className="mt-2 text-sm text-slate-400">
        Don&rsquo;t have an account?{" "}
        <Link
          href="/register"
          className="font-medium text-indigo-400 hover:text-indigo-300 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
        >
          Create one
        </Link>
      </p>

      <Card className="mt-6">
        <LoginForm />
      </Card>
    </div>
  );
}

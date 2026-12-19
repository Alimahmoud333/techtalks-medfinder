import Link from "next/link";
import { primaryButtonClasses } from "@/components/form";

export default function NotFound() {
  return (
    <div className="mx-auto max-w-lg py-10 text-center md:py-16">
      <p className="text-xs font-semibold tracking-wider text-indigo-400 uppercase">
        404
      </p>
      <h1 className="mt-3 text-2xl font-bold tracking-tight text-slate-100 md:text-3xl">
        Not found
      </h1>
      <p className="mt-3 text-base leading-relaxed text-slate-400">
        This page doesn&rsquo;t exist — or it belongs to someone else. Records
        you don&rsquo;t own are hidden rather than refused, so another
        customer&rsquo;s inquiry looks exactly like this.
      </p>
      <div className="mt-7 flex justify-center">
        <Link href="/" className={primaryButtonClasses}>
          Back to medFinder
        </Link>
      </div>
    </div>
  );
}

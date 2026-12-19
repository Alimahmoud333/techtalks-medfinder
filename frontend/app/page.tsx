import Link from "next/link";
import { Card } from "@/components/ui";

export default function HomePage() {
  return (
    <div className="space-y-10 md:space-y-14">
      <section className="max-w-3xl">
        <p className="text-xs font-semibold tracking-wider text-indigo-400 uppercase">
          Pharmacy stock, answered by people
        </p>
        <h1 className="mt-3 text-2xl font-bold tracking-tight text-slate-100 md:text-3xl lg:text-4xl">
          Stop calling five pharmacies to find one medicine
        </h1>
        <p className="mt-4 text-base leading-relaxed text-slate-400 lg:text-lg">
          Search the catalogue, pick a pharmacy, and ask whether a medicine is
          actually in stock. A pharmacist answers — so the reply is a real
          answer, not a guess from a database row.
        </p>

        <div className="mt-7 flex flex-col gap-3 sm:flex-row">
          <Link
            href="/medicines"
            className="flex min-h-11 items-center justify-center rounded-lg bg-indigo-600 px-5 text-sm font-semibold text-white shadow-lg shadow-indigo-600/30 hover:bg-indigo-500 active:bg-indigo-700 focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          >
            Browse medicines
          </Link>
          <Link
            href="/pharmacies"
            className="flex min-h-11 items-center justify-center rounded-lg border border-slate-800 px-5 text-sm font-semibold text-slate-200 hover:border-slate-700 hover:text-white focus:ring-2 focus:ring-indigo-500/50 focus:outline-none"
          >
            Find a pharmacy
          </Link>
        </div>
      </section>

      <section>
        <h2 className="text-xl font-semibold text-slate-200 md:text-2xl">
          How it works
        </h2>
        <div className="mt-5 grid grid-cols-1 gap-4 md:grid-cols-3 md:gap-6">
          {[
            {
              step: "01",
              title: "Search",
              body: "Find a medicine by name or category and see which pharmacies list it, with the time each last updated its stock.",
            },
            {
              step: "02",
              title: "Ask",
              body: "Send a stock inquiry to an approved pharmacy. It starts as pending and stays visible only to you.",
            },
            {
              step: "03",
              title: "Get an answer",
              body: "The pharmacy replies: confirmed available, out of stock, or unable to confirm — with the time it answered.",
            },
          ].map((item) => (
            <Card key={item.step}>
              <span className="text-xs font-semibold tracking-wider text-slate-500 uppercase">
                {item.step}
              </span>
              <h3 className="mt-2 text-lg font-semibold text-slate-200">
                {item.title}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-slate-400">
                {item.body}
              </p>
            </Card>
          ))}
        </div>
      </section>

      <section>
        <Card className="border-amber-500/20 bg-amber-500/5">
          <h2 className="text-lg font-semibold text-amber-200">
            Why we never say &ldquo;in stock&rdquo;
          </h2>
          <p className="mt-2 max-w-3xl text-sm leading-relaxed text-slate-300">
            A pharmacy&rsquo;s catalogue is a record, not a live feed. medFinder
            shows the quantity a pharmacy reported and when it reported it, and
            marks anything stale as{" "}
            <strong className="font-semibold">Outdated</strong>. The only thing
            that confirms availability is a pharmacist answering your inquiry.
          </p>
        </Card>
      </section>
    </div>
  );
}

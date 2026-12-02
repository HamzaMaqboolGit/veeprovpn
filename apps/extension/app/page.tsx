import Link from "next/link";
import { ArrowRight, Check, Globe2, ShieldCheck, Zap } from "lucide-react";

const features = [
  [ShieldCheck, "Private by design", "Protect your browsing with a simple, focused proxy experience."],
  [Globe2, "Choose your location", "Connect through configured locations from one clean dashboard."],
  [Zap, "One-click control", "Manage connection status, usage, plans, and account settings quickly."],
] as const;

export default function LandingPage() {
  return (
    <main className="min-h-screen overflow-hidden bg-slate-950 text-white">
      <nav className="mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-6 lg:px-10">
        <div className="flex items-center gap-3"><div className="grid h-11 w-11 place-items-center rounded-2xl bg-cyan-400 font-black text-slate-950">V</div><div><div className="text-lg font-black tracking-wide">VEEPRO</div><div className="text-xs text-slate-400">Secure Browser Proxy</div></div></div>
        <div className="flex items-center gap-3"><Link href="/admin" className="rounded-full border border-slate-700 px-5 py-2.5 text-sm font-semibold text-slate-200 transition hover:border-cyan-400 hover:text-cyan-300">Admin</Link><a href="#features" className="hidden rounded-full bg-cyan-400 px-5 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-cyan-300 sm:inline-flex">Explore</a></div>
      </nav>
      <section className="relative mx-auto grid w-full max-w-7xl items-center gap-14 px-6 pb-24 pt-16 lg:grid-cols-[1.05fr_.95fr] lg:px-10 lg:pb-32 lg:pt-24">
        <div className="absolute -left-32 top-20 h-80 w-80 rounded-full bg-cyan-500/20 blur-3xl" />
        <div className="relative"><div className="mb-6 inline-flex rounded-full border border-cyan-400/30 bg-cyan-400/10 px-4 py-2 text-sm font-semibold text-cyan-300">Fast, simple, private browsing</div><h1 className="max-w-3xl text-5xl font-black leading-tight tracking-tight sm:text-6xl lg:text-7xl">Browse with more control.</h1><p className="mt-7 max-w-2xl text-lg leading-8 text-slate-300">VEEPRO gives you a clear, reliable way to manage browser proxy connections, locations, usage, and your plan from one focused experience.</p><div className="mt-9 flex flex-wrap gap-4"><Link href="/admin" className="inline-flex items-center gap-2 rounded-full bg-cyan-400 px-6 py-3.5 font-bold text-slate-950 transition hover:bg-cyan-300">Open dashboard <ArrowRight size={18} /></Link><a href="#features" className="inline-flex items-center gap-2 rounded-full border border-slate-700 px-6 py-3.5 font-bold text-slate-200 transition hover:border-slate-500">Explore features</a></div></div>
        <div className="relative mx-auto w-full max-w-md rounded-[2rem] border border-slate-700 bg-slate-900/90 p-5 shadow-2xl shadow-cyan-950/40"><div className="rounded-[1.5rem] border border-slate-800 bg-slate-950 p-5"><div className="flex items-center justify-between"><span className="font-bold">VEEPRO VPN</span><span className="rounded-full bg-emerald-400/15 px-3 py-1 text-xs font-bold text-emerald-300">Free Plan</span></div><div className="my-10 grid place-items-center"><div className="grid h-52 w-52 place-items-center rounded-full border-[18px] border-cyan-400/10 shadow-[0_0_0_16px_rgba(34,211,238,.06)]"><div className="grid h-36 w-36 place-items-center rounded-full bg-slate-800 text-center"><span className="text-2xl font-black">Connect</span></div></div></div><div className="flex justify-center gap-6 text-sm text-slate-400"><span className="flex items-center gap-2"><i className="h-2.5 w-2.5 rounded-full bg-amber-400" />Not connected</span><span>Setup ready</span></div></div></div>
      </section>
      <section id="features" className="mx-auto grid w-full max-w-7xl gap-5 px-6 pb-24 sm:grid-cols-3 lg:px-10">{features.map(([Icon, title, text]) => <article key={title} className="rounded-3xl border border-slate-800 bg-slate-900/70 p-7"><Icon className="text-cyan-300" size={28} /><h2 className="mt-5 text-xl font-bold">{title}</h2><p className="mt-3 leading-7 text-slate-400">{text}</p><div className="mt-5 flex items-center gap-2 text-sm text-emerald-300"><Check size={16} />Included in VEEPRO</div></article>)}</section>
      <footer className="border-t border-slate-800 px-6 py-8 text-center text-sm text-slate-500">© {new Date().getFullYear()} VEEPRO. Secure browsing, made simple.</footer>
    </main>
  );
}

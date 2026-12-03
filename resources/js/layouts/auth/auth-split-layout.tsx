import { Link } from '@inertiajs/react';
import { LockKeyhole, RadioTower, ShieldCheck, Wifi } from 'lucide-react';
import { home } from '@/routes';
import type { AuthLayoutProps } from '@/types';

export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const brandBackground =
        'radial-gradient(ellipse at 75% 37%, rgba(32, 129, 231, .28), transparent 38%), radial-gradient(ellipse at 21% 82%, rgba(13, 148, 136, .19), transparent 35%), linear-gradient(145deg, #07182e 0%, #0b2441 52%, #0c3150 100%)';

    return (
        <main className="min-h-svh bg-slate-50 text-slate-950 lg:grid lg:grid-cols-[1.05fr_0.95fr]">
            <section
                className="relative flex min-h-[7rem] flex-col overflow-hidden px-6 py-4 text-white lg:hidden"
                style={{ backgroundImage: brandBackground }}
            >
                <div
                    className="pointer-events-none absolute -top-20 -right-24 size-72 rounded-full border border-white/[0.07]"
                    aria-hidden="true"
                />
                <div
                    className="pointer-events-none absolute top-[-4.5rem] right-[-4rem] size-56 rounded-full border border-white/[0.08]"
                    aria-hidden="true"
                />
                <div
                    className="pointer-events-none absolute top-[5%] right-[-8%] h-[90%] w-[66%] overflow-hidden opacity-25 mix-blend-screen"
                    aria-hidden="true"
                >
                    <img
                        src="/images/ete-logo-luces.jpg"
                        alt=""
                        className="absolute top-0 right-0 w-full max-w-none select-none"
                    />
                </div>
                <Link
                    href={home()}
                    className="relative z-10 inline-flex w-fit items-center gap-3"
                >
                    <span className="flex size-10 items-center justify-center rounded-xl border border-white/15 bg-white/10 shadow-lg shadow-slate-950/15 backdrop-blur">
                        <Wifi
                            className="size-5 text-white"
                            aria-hidden="true"
                        />
                    </span>
                    <span className="grid gap-0.5">
                        <span className="text-lg leading-none font-bold tracking-[0.12em]">
                            ETE
                        </span>
                        <span className="text-[0.6rem] font-medium tracking-[0.1em] text-slate-300 uppercase">
                            Empresa Tecnológica del Este
                        </span>
                    </span>
                </Link>
            </section>

            <section
                className="relative hidden min-h-svh overflow-hidden px-12 py-10 text-white lg:flex lg:flex-col lg:justify-between xl:px-16"
                style={{ backgroundImage: brandBackground }}
            >
                <div
                    className="pointer-events-none absolute -top-32 -right-36 size-[32rem] rounded-full border border-white/[0.07]"
                    aria-hidden="true"
                />
                <div
                    className="pointer-events-none absolute -top-16 -right-20 size-[24rem] rounded-full border border-white/[0.08]"
                    aria-hidden="true"
                />
                <div
                    className="pointer-events-none absolute top-12 -right-8 size-[16rem] rounded-full border border-white/[0.09]"
                    aria-hidden="true"
                />
                <div
                    className="pointer-events-none absolute top-[18%] right-[-6%] z-0 h-[34%] w-[55%] overflow-hidden opacity-20 mix-blend-screen"
                    aria-hidden="true"
                >
                    <img
                        src="/images/ete-logo-luces.jpg"
                        alt=""
                        className="absolute top-0 right-0 w-full max-w-none select-none"
                    />
                </div>
                <div
                    className="pointer-events-none absolute right-[-8%] bottom-[21%] left-[14%] h-px bg-gradient-to-r from-transparent via-cyan-300/35 to-transparent"
                    aria-hidden="true"
                />
                <Link
                    href={home()}
                    className="relative z-10 inline-flex w-fit items-center gap-3"
                >
                    <span className="flex size-12 items-center justify-center rounded-2xl border border-white/15 bg-white/10 shadow-lg shadow-slate-950/15 backdrop-blur">
                        <Wifi
                            className="size-6 text-white"
                            aria-hidden="true"
                        />
                    </span>
                    <span className="grid gap-0.5">
                        <span className="text-xl leading-none font-bold tracking-[0.12em]">
                            ETE
                        </span>
                        <span className="text-[0.65rem] font-medium tracking-[0.13em] text-slate-300 uppercase">
                            Empresa Tecnológica del Este
                        </span>
                    </span>
                </Link>

                <div className="relative z-10 max-w-xl pb-7">
                    <div className="mb-7 inline-flex items-center gap-2 rounded-full border border-cyan-200/20 bg-cyan-100/[0.08] px-3.5 py-2 text-sm text-cyan-100">
                        <RadioTower className="size-4" aria-hidden="true" />
                        <span>Conectividad para hogares y negocios</span>
                    </div>
                    <h1 className="max-w-lg text-5xl leading-[1.12] font-semibold tracking-tight xl:text-6xl">
                        Una red que te mantiene{' '}
                        <span className="text-cyan-300">conectado.</span>
                    </h1>
                    <p className="mt-6 max-w-md text-base leading-7 text-slate-300">
                        Administra clientes, facturación y servicios de internet
                        desde un mismo lugar.
                    </p>

                    <div className="mt-10 flex flex-wrap gap-3">
                        <span className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.07] px-4 py-2.5 text-sm text-slate-100">
                            <Wifi
                                className="size-4 text-cyan-300"
                                aria-hidden="true"
                            />
                            Clientes y servicios
                        </span>
                        <span className="inline-flex items-center gap-2 rounded-full border border-white/10 bg-white/[0.07] px-4 py-2.5 text-sm text-slate-100">
                            <ShieldCheck
                                className="size-4 text-emerald-300"
                                aria-hidden="true"
                            />
                            Gestión segura
                        </span>
                    </div>
                </div>

                <div className="relative z-10 flex items-center gap-2 text-sm text-slate-400">
                    <LockKeyhole className="size-4" aria-hidden="true" />
                    Acceso privado para el equipo de ETE
                </div>
            </section>

            <section className="relative z-10 -mt-5 flex min-h-[calc(100svh-5.75rem)] flex-col items-center justify-center overflow-hidden rounded-t-[1.75rem] bg-slate-50 px-6 pt-8 pb-10 sm:px-10 lg:mt-0 lg:min-h-svh lg:rounded-none lg:bg-transparent lg:px-12 lg:py-10">
                <div className="pointer-events-none absolute -top-32 -right-36 size-80 rounded-full bg-blue-100/70 blur-3xl lg:hidden" />
                <div className="relative z-10 w-full max-w-[26rem] rounded-[1.75rem] border border-slate-200/80 bg-white p-7 shadow-[0_24px_70px_-30px_rgba(15,35,65,0.22)] sm:p-10">
                    <div className="mb-8">
                        <div className="mb-5 hidden size-11 items-center justify-center rounded-xl bg-blue-50 text-blue-700 lg:flex">
                            <Wifi className="size-5" aria-hidden="true" />
                        </div>
                        <p className="text-xs font-semibold tracking-[0.16em] text-blue-700 uppercase">
                            Portal interno ETE
                        </p>
                        <h2 className="mt-3 text-3xl font-semibold tracking-tight text-slate-900">
                            {title}
                        </h2>
                        <p className="mt-2 text-sm leading-6 text-slate-500">
                            {description}
                        </p>
                    </div>
                    {children}
                </div>

                <p className="relative z-10 mt-7 text-center text-xs text-slate-400">
                    Empresa Tecnológica del Este · ETE
                </p>
            </section>
        </main>
    );
}

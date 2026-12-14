import { Head, Link } from '@inertiajs/react';
import { useState } from 'react';

const formations = [
    {
        level: 'BAC +2',
        title: 'BTS',
        description: 'Des formations professionnelles accessibles après le baccalauréat.',
        accent: 'bg-sky-50 text-sky-700',
    },
    {
        level: 'BAC +3',
        title: 'Licence professionnelle',
        description: 'Des parcours professionnalisants pour maîtriser les métiers de demain.',
        accent: 'bg-amber-50 text-amber-700',
    },
    {
        level: 'BAC +5',
        title: 'Master professionnel',
        description: 'Une expertise avancée, portée par l’innovation et l’ouverture internationale.',
        accent: 'bg-emerald-50 text-emerald-700',
    },
];

function ArrowIcon() {
    return (
        <svg className="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
            <path d="M4 10h12m-4-4 4 4-4 4" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round" />
        </svg>
    );
}

export default function Welcome({ auth }) {
    const [menuOpen, setMenuOpen] = useState(false);

    return (
        <>
            <Head title="Accueil" />
            <div className="min-h-screen bg-[#f7f8f5] text-[#17211b]">
                <header className="relative z-40 border-b border-white/10 bg-[#123b2a] text-white">
                    <div className="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8 lg:px-10">
                        <Link href="/" className="flex items-center gap-3" aria-label="Accueil ESAG-NDE">
                            <div className="flex h-11 w-11 items-center justify-center rounded-full border border-white/30 bg-white/10">
                                <svg className="h-7 w-7" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                                    <path d="M32 6 10 18v28l22 12 22-12V18L32 6Z" stroke="currentColor" strokeWidth="3" />
                                    <path d="M32 18v27M20 25l12 7 12-7M20 36l12 7 12-7" stroke="currentColor" strokeWidth="3" strokeLinecap="round" />
                                </svg>
                            </div>
                            <div>
                                <p className="text-lg font-bold leading-none">ESAG-NDE</p>
                                <p className="mt-1 text-[10px] font-medium uppercase tracking-[0.22em] text-white/65">Excellence & Innovation</p>
                            </div>
                        </Link>

                        <nav className="hidden items-center gap-8 lg:flex" aria-label="Navigation principale">
                            <a href="#ecole" className="text-sm font-medium text-white/80 hover:text-white">L’école</a>
                            <a href="#formations" className="text-sm font-medium text-white/80 hover:text-white">Formations</a>
                            <Link href={route('admissions.track.show')} className="text-sm font-medium text-white/80 hover:text-white">Suivre mon dossier</Link>
                        </nav>

                        <div className="hidden items-center gap-3 lg:flex">
                            {auth?.user ? (
                                <Link href={route('dashboard')} className="rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-[#123b2a] hover:bg-[#edf4ef]">
                                    Mon espace
                                </Link>
                            ) : (
                                <>
                                    <Link href={route('login')} className="px-3 py-2 text-sm font-semibold text-white hover:text-[#c9e6d3]">
                                        Connexion
                                    </Link>
                                    <Link href={route('admissions.create')} className="rounded-full bg-[#e8bd56] px-5 py-2.5 text-sm font-bold text-[#183729] shadow-lg shadow-black/10 hover:bg-[#f1cb70]">
                                        Se préinscrire
                                    </Link>
                                </>
                            )}
                        </div>

                        <button
                            type="button"
                            className="rounded-md p-2 text-white lg:hidden"
                            onClick={() => setMenuOpen((open) => !open)}
                            aria-expanded={menuOpen}
                            aria-label="Ouvrir le menu"
                        >
                            <svg className="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2">
                                {menuOpen
                                    ? <path strokeLinecap="round" d="M6 18 18 6M6 6l12 12" />
                                    : <path strokeLinecap="round" d="M4 7h16M4 12h16M4 17h16" />}
                            </svg>
                        </button>
                    </div>

                    {menuOpen && (
                        <nav className="border-t border-white/10 px-5 py-5 lg:hidden" aria-label="Navigation mobile">
                            <div className="mx-auto flex max-w-7xl flex-col gap-4">
                                <a href="#ecole" onClick={() => setMenuOpen(false)} className="font-medium">L’école</a>
                                <a href="#formations" onClick={() => setMenuOpen(false)} className="font-medium">Formations</a>
                                <Link href={route('admissions.track.show')} className="font-medium">Suivre mon dossier</Link>
                                {auth?.user ? (
                                    <Link href={route('dashboard')} className="mt-2 rounded-md bg-white px-4 py-3 text-center font-bold text-[#123b2a]">Mon espace</Link>
                                ) : (
                                    <div className="mt-2 grid grid-cols-2 gap-3">
                                        <Link href={route('login')} className="rounded-md border border-white/25 px-4 py-3 text-center font-semibold">Connexion</Link>
                                        <Link href={route('admissions.create')} className="rounded-md bg-[#e8bd56] px-4 py-3 text-center font-bold text-[#183729]">Se préinscrire</Link>
                                    </div>
                                )}
                            </div>
                        </nav>
                    )}
                </header>

                <main>
                    <section className="relative isolate overflow-hidden bg-[#123b2a]">
                        <div className="absolute inset-0 opacity-20" aria-hidden="true">
                            <div className="absolute -right-32 -top-32 h-[460px] w-[460px] rounded-full border-[90px] border-[#e8bd56]/30" />
                            <div className="absolute bottom-[-180px] left-[-120px] h-[390px] w-[390px] rounded-full border-[75px] border-white/10" />
                        </div>
                        <div className="relative mx-auto grid max-w-7xl gap-12 px-5 py-16 sm:px-8 sm:py-20 lg:grid-cols-[1.15fr_.85fr] lg:px-10 lg:py-24">
                            <div className="max-w-3xl">
                                <p className="mb-5 inline-flex rounded-full border border-white/15 bg-white/10 px-4 py-2 text-xs font-bold uppercase tracking-[0.18em] text-[#f1d58a]">
                                    Inscriptions & réinscriptions
                                </p>
                                <h1 className="text-4xl font-bold leading-[1.08] text-white sm:text-6xl lg:text-7xl">
                                    L’excellence pour
                                    <span className="block text-[#e8bd56]">former demain.</span>
                                </h1>
                                <p className="mt-7 max-w-2xl text-base leading-7 text-white/75 sm:text-lg">
                                    L’ESAG-NDE forme des professionnels responsables et compétents grâce à l’acquisition des savoirs,
                                    des savoir-faire et du savoir-être.
                                </p>
                                <div className="mt-9 flex flex-col gap-3 sm:flex-row">
                                    <Link href={route('admissions.create')} className="inline-flex items-center justify-center gap-2 rounded-full bg-[#e8bd56] px-7 py-4 text-sm font-bold text-[#183729] shadow-xl shadow-black/10 hover:bg-[#f1cb70]">
                                        Déposer une préinscription
                                        <ArrowIcon />
                                    </Link>
                                    <Link href={route('login')} className="inline-flex items-center justify-center rounded-full border border-white/25 px-7 py-4 text-sm font-bold text-white hover:bg-white/10">
                                        Accéder à mon espace
                                    </Link>
                                </div>
                            </div>

                            <div className="grid content-end gap-4 sm:grid-cols-2 lg:grid-cols-1">
                                <div className="rounded-[28px] border border-white/10 bg-white/10 p-6 backdrop-blur-sm">
                                    <p className="text-sm font-semibold text-[#f1d58a]">Votre parcours commence ici</p>
                                    <p className="mt-3 text-2xl font-bold text-white">Préparez votre avenir académique</p>
                                </div>
                                <div className="grid grid-cols-2 gap-4">
                                    <div className="rounded-[22px] bg-white p-5 text-[#123b2a]">
                                        <p className="text-3xl font-bold">BAC+2</p>
                                        <p className="mt-1 text-sm text-gray-500">à BAC+5</p>
                                    </div>
                                    <div className="rounded-[22px] bg-[#e8bd56] p-5 text-[#183729]">
                                        <p className="text-3xl font-bold">100%</p>
                                        <p className="mt-1 text-sm">professionnel</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="ecole" className="mx-auto grid max-w-7xl gap-10 px-5 py-16 sm:px-8 lg:grid-cols-[.85fr_1.15fr] lg:px-10 lg:py-24">
                        <div>
                            <p className="text-xs font-bold uppercase tracking-[0.22em] text-[#b48a35]">Bienvenue à l’ESAG-NDE</p>
                            <h2 className="mt-4 text-3xl font-bold leading-tight text-[#153428] sm:text-5xl">
                                Une formation humaine, ambitieuse et tournée vers l’emploi.
                            </h2>
                        </div>
                        <div className="grid gap-6 sm:grid-cols-2">
                            <div className="rounded-[24px] border border-[#dfe5df] bg-white p-7">
                                <p className="text-4xl font-bold text-[#b48a35]">01</p>
                                <h3 className="mt-5 text-xl font-bold">Savoir</h3>
                                <p className="mt-3 leading-7 text-gray-600">Une exigence académique solide au service des métiers d’aujourd’hui et de demain.</p>
                            </div>
                            <div className="rounded-[24px] border border-[#dfe5df] bg-white p-7">
                                <p className="text-4xl font-bold text-[#b48a35]">02</p>
                                <h3 className="mt-5 text-xl font-bold">Savoir-faire & savoir-être</h3>
                                <p className="mt-3 leading-7 text-gray-600">Des compétences professionnelles, humaines et responsables pour agir efficacement.</p>
                            </div>
                        </div>
                    </section>

                    <section id="formations" className="bg-[#edf2ed]">
                        <div className="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:px-10 lg:py-20">
                            <div className="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <p className="text-xs font-bold uppercase tracking-[0.22em] text-[#b48a35]">Nos formations</p>
                                    <h2 className="mt-3 text-3xl font-bold text-[#153428] sm:text-4xl">Construisez votre parcours</h2>
                                </div>
                                <Link href={route('admissions.create')} className="inline-flex items-center gap-2 text-sm font-bold text-[#1f5b43]">
                                    Faire une demande d’admission
                                    <ArrowIcon />
                                </Link>
                            </div>

                            <div className="mt-10 grid gap-5 lg:grid-cols-3">
                                {formations.map((formation) => (
                                    <article key={formation.title} className="group rounded-[26px] border border-white bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                                        <span className={`inline-flex rounded-full px-3 py-1 text-xs font-bold ${formation.accent}`}>{formation.level}</span>
                                        <h3 className="mt-6 text-2xl font-bold text-[#183729]">{formation.title}</h3>
                                        <p className="mt-3 min-h-20 leading-7 text-gray-600">{formation.description}</p>
                                        <Link href={route('admissions.create')} className="mt-5 inline-flex items-center gap-2 text-sm font-bold text-[#1f5b43]">
                                            Préparer ma candidature
                                            <ArrowIcon />
                                        </Link>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="mx-auto max-w-7xl px-5 py-16 sm:px-8 lg:px-10 lg:py-20">
                        <div className="grid overflow-hidden rounded-[32px] bg-[#153428] lg:grid-cols-[1fr_.8fr]">
                            <div className="p-8 text-white sm:p-12 lg:p-14">
                                <p className="text-xs font-bold uppercase tracking-[0.22em] text-[#e8bd56]">Espace candidat</p>
                                <h2 className="mt-4 max-w-xl text-3xl font-bold sm:text-5xl">Déposez votre dossier en ligne.</h2>
                                <p className="mt-5 max-w-xl leading-7 text-white/70">
                                    Préinscrivez-vous, confirmez votre adresse e-mail et suivez l’avancement de votre dossier depuis votre espace candidat.
                                </p>
                                <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                    <Link href={route('admissions.create')} className="rounded-full bg-[#e8bd56] px-6 py-3.5 text-center text-sm font-bold text-[#183729]">
                                        Nouvelle préinscription
                                    </Link>
                                    <Link href={route('admissions.track.show')} className="rounded-full border border-white/20 px-6 py-3.5 text-center text-sm font-bold text-white">
                                        Suivre un dossier
                                    </Link>
                                </div>
                            </div>
                            <div className="relative min-h-64 bg-[#e8bd56]">
                                <div className="absolute inset-8 rounded-[24px] border border-[#183729]/20" />
                                <div className="absolute bottom-0 right-0 h-40 w-40 rounded-tl-full bg-white/20" />
                                <div className="absolute left-12 top-12 h-24 w-24 rounded-full border-[18px] border-[#183729]/15" />
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-[#dfe5df] bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col gap-5 px-5 py-8 text-sm text-gray-500 sm:px-8 md:flex-row md:items-center md:justify-between lg:px-10">
                        <p>© {new Date().getFullYear()} ESAG-NDE. Tous droits réservés.</p>
                        <div className="flex gap-5">
                            <Link href={route('admissions.track.show')} className="hover:text-[#1f5b43]">Suivi des admissions</Link>
                            <Link href={route('login')} className="hover:text-[#1f5b43]">Connexion</Link>
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}

import ApplicationLogo from '@/Components/ApplicationLogo';
import { Link } from '@inertiajs/react';

export default function GuestLayout({ children, wide = false }) {
    return (
        <div className="min-h-screen bg-[#f3f6f2]">
            <div className="border-b border-white/10 bg-[#123b2a]">
                <div className="mx-auto flex max-w-7xl items-center justify-between px-5 py-4 sm:px-8">
                    <Link href="/" className="flex items-center gap-3 text-white">
                        <ApplicationLogo className="h-11 w-11 rounded-full border border-white/20 bg-white/10 p-1.5 text-white" />
                        <div>
                            <p className="font-bold">ESAG-NDE</p>
                            <p className="text-[10px] uppercase tracking-[0.18em] text-white/60">Espace numérique</p>
                        </div>
                    </Link>
                    <Link href="/" className="text-sm font-semibold text-white/75 hover:text-white">
                        Retour à l’accueil
                    </Link>
                </div>
            </div>
            <div className="mx-auto flex min-h-[calc(100vh-77px)] items-center justify-center px-4 py-10 sm:px-6">
                <div className={`w-full overflow-hidden rounded-[28px] border border-[#dde5dd] bg-white px-5 py-7 shadow-xl shadow-[#123b2a]/5 sm:px-8 ${wide ? 'max-w-3xl' : 'max-w-md'}`}>
                    {children}
                </div>
            </div>
        </div>
    );
}

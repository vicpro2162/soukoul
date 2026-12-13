import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function SecretariatDashboard() {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Tableau de bord — Secrétariat
                </h2>
            }
        >
            <Head title="Tableau de bord du secrétariat" />
            <div className="py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <p className="text-gray-900">
                            Gérez les préinscriptions, les décisions et les inscriptions.
                        </p>
                        <Link
                            href={route('secretariat.admissions.index')}
                            className="mt-4 inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700"
                        >
                            Ouvrir les dossiers de préinscription
                        </Link>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

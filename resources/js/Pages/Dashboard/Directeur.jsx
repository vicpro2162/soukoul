import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function DirecteurDashboard() {
    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Tableau de bord — Directeur académique</h2>}
        >
            <Head title="Dashboard Directeur" />
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6">
                        <p className="text-gray-900">Bienvenue, Directeur académique.</p>
                        <Link
                            href={route('academic-structure.index')}
                            className="mt-4 inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            Gérer la structure pédagogique
                        </Link>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
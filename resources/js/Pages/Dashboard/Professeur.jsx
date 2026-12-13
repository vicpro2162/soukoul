import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function ProfesseurDashboard() {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Tableau de bord — Professeur
                </h2>
            }
        >
            <Head title="Espace professeur" />

            <div className="py-10">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section className="rounded-lg bg-white p-6 shadow-sm">
                        <h1 className="text-lg font-semibold text-gray-900">
                            Emploi du temps
                        </h1>
                        <p className="mt-2 text-sm text-gray-600">
                            Consultez les séances planifiées pour vos matières affectées.
                        </p>
                        <Link
                            href={route('professeur.timetable.index')}
                            className="mt-4 inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                        >
                            Consulter mon emploi du temps
                        </Link>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

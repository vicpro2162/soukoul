import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head } from '@inertiajs/react';

export default function CommunicationDashboard() {
    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Tableau de bord — Communication
                </h2>
            }
        >
            <Head title="Communication" />
            <div className="py-12">
                <div className="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div className="rounded-lg bg-white p-6 shadow-sm">
                        <p className="text-gray-900">Bienvenue dans l’espace Communication.</p>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

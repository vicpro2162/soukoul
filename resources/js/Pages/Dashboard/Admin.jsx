import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function AdminDashboard() {
    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Tableau de bord — Super Administrateur</h2>}
        >
            <Head title="Dashboard Admin" />
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                        <p className="text-gray-900">Bienvenue, Super Administrateur.</p>
                        <div className="flex flex-wrap gap-3">
                            <Link
                                href={route('admin.users.index')}
                                className="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Gérer les utilisateurs
                            </Link>
                            <Link
                                href={route('admin.groups.index')}
                                className="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Gérer les groupes
                            </Link>
                            <Link
                                href={route('admin.roles.index')}
                                className="inline-flex rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700"
                            >
                                Gérer les rôles et les permissions
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
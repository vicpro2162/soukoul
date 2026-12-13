import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function AdmissionApplicationsIndex({ applications, status }) {
    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Dossiers de préinscription
                    </h2>
                    <Link
                        href={route('secretariat.dashboard')}
                        className="text-sm text-indigo-700 underline"
                    >
                        Tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title="Admissions" />
            <div className="py-8">
                <div className="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                    {status && (
                        <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {status}
                        </div>
                    )}

                    <div className="overflow-hidden rounded-lg bg-white shadow-sm">
                        <div className="overflow-x-auto">
                            <table className="min-w-full divide-y divide-gray-200">
                                <thead className="bg-gray-50">
                                    <tr>
                                        {['Candidat', 'Année', 'Formation / niveau', 'Statut', 'Matricule'].map((heading) => (
                                            <th
                                                key={heading}
                                                className="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500"
                                            >
                                                {heading}
                                            </th>
                                        ))}
                                    </tr>
                                </thead>
                                <tbody className="divide-y divide-gray-200 bg-white">
                                    {applications.data.map((application) => (
                                        <tr key={application.id}>
                                            <td className="px-4 py-4 text-sm">
                                                <Link
                                                    href={route(
                                                        'secretariat.admissions.show',
                                                        application.id,
                                                    )}
                                                    className="font-medium text-indigo-700 underline"
                                                >
                                                    {application.firstName} {application.lastName}
                                                </Link>
                                                <p className="text-gray-500">
                                                    {application.email}
                                                </p>
                                            </td>
                                            <td className="px-4 py-4 text-sm text-gray-700">
                                                {application.academicYear}
                                            </td>
                                            <td className="px-4 py-4 text-sm text-gray-700">
                                                {application.schoolClass}
                                            </td>
                                            <td className="px-4 py-4 text-sm text-gray-700">
                                                {application.status}
                                            </td>
                                            <td className="px-4 py-4 text-sm text-gray-700">
                                                {application.studentNumber ?? '—'}
                                            </td>
                                        </tr>
                                    ))}
                                    {applications.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan="5"
                                                className="px-4 py-8 text-center text-sm text-gray-500"
                                            >
                                                Aucun dossier vérifié pour le moment.
                                            </td>
                                        </tr>
                                    )}
                                </tbody>
                            </table>
                        </div>
                        <div className="flex flex-wrap gap-2 border-t border-gray-200 p-4">
                            {applications.links.map((link, index) => (
                                <Link
                                    key={`${link.label}-${index}`}
                                    href={link.url ?? '#'}
                                    preserveScroll
                                    className={`rounded px-3 py-1 text-sm ${
                                        link.active
                                            ? 'bg-indigo-600 text-white'
                                            : 'bg-gray-100 text-gray-700'
                                    } ${!link.url ? 'pointer-events-none opacity-50' : ''}`}
                                >
                                    {link.label
                                        .replace(/<[^>]*>/g, '')
                                        .replace(/&laquo;/g, '«')
                                        .replace(/&raquo;/g, '»')}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

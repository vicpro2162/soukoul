import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link } from '@inertiajs/react';

export default function EtudiantDashboard({ student }) {
    const enrollments = student ? student.enrollments : [];

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Tableau de bord — Étudiant
                </h2>
            }
        >
            <Head title="Espace étudiant" />
            <div className="py-8 sm:py-12">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section>
                        <h1 className="text-2xl font-semibold text-gray-900">
                            Bienvenue, {student?.name ?? 'Étudiant'}
                        </h1>
                        <p className="mt-2 text-sm text-gray-600">
                            Retrouvez ici les informations de votre compte et vos inscriptions.
                        </p>
                        {student && (
                            <Link
                                href={route('etudiant.timetable.index')}
                                className="mt-4 inline-flex rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                            >
                                Consulter mon emploi du temps
                            </Link>
                        )}
                    </section>

                    {student ? (
                        <>
                            <dl className="grid gap-4 sm:grid-cols-2">
                                <div className="rounded-lg bg-white p-5 shadow-sm">
                                    <dt className="text-sm font-medium text-gray-500">
                                        Matricule
                                    </dt>
                                    <dd className="mt-2 text-lg font-semibold text-gray-900">
                                        {student.studentNumber}
                                    </dd>
                                </div>
                                <div className="rounded-lg bg-white p-5 shadow-sm">
                                    <dt className="text-sm font-medium text-gray-500">
                                        Adresse e-mail
                                    </dt>
                                    <dd className="mt-2 break-all text-lg font-semibold text-gray-900">
                                        {student.email}
                                    </dd>
                                </div>
                            </dl>

                            <section className="overflow-hidden rounded-lg bg-white shadow-sm">
                                <div className="border-b border-gray-200 px-5 py-4">
                                    <h2 className="text-lg font-semibold text-gray-900">
                                        Mes inscriptions
                                    </h2>
                                </div>

                                {enrollments.length > 0 ? (
                                    <div className="divide-y divide-gray-200">
                                        {enrollments.map((enrollment) => (
                                            <article
                                                key={enrollment.id}
                                                className="px-5 py-5"
                                            >
                                                <h3 className="font-medium text-gray-900">
                                                    {enrollment.formation} — {enrollment.level}
                                                </h3>
                                                <dl className="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                                                    <div>
                                                        <dt className="text-gray-500">
                                                            Année académique
                                                        </dt>
                                                        <dd className="mt-1 text-gray-900">
                                                            {enrollment.academicYear}
                                                        </dd>
                                                    </div>
                                                    <div>
                                                        <dt className="text-gray-500">
                                                            Date d’inscription
                                                        </dt>
                                                        <dd className="mt-1 text-gray-900">
                                                            {enrollment.enrolledAt}
                                                        </dd>
                                                    </div>
                                                </dl>
                                            </article>
                                        ))}
                                    </div>
                                ) : (
                                    <p className="px-5 py-6 text-sm text-gray-600">
                                        Aucune inscription n’est encore enregistrée pour ce compte.
                                    </p>
                                )}
                            </section>
                        </>
                    ) : (
                        <div
                            role="status"
                            className="rounded-lg border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900"
                        >
                            Aucune fiche étudiant n’est associée à ce compte. Contactez le secrétariat
                            pour vérifier votre inscription.
                        </div>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
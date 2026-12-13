import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router } from '@inertiajs/react';

function MetricCard({ label, value, detail }) {
    return (
        <div className="rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
            <p className="text-sm font-medium text-gray-600">{label}</p>
            <p className="mt-2 text-3xl font-semibold text-gray-900">{value}</p>
            {detail && <p className="mt-1 text-sm text-gray-500">{detail}</p>}
        </div>
    );
}

export default function DirecteurDashboard({
    academicYears,
    selectedAcademicYearId,
    metrics,
    classDistribution,
}) {
    function selectAcademicYear(event) {
        const academicYearId = event.target.value;

        router.get(
            route('directeur.dashboard'),
            academicYearId ? { academic_year_id: academicYearId } : {},
            { preserveScroll: true, replace: true },
        );
    }

    return (
        <AuthenticatedLayout
            header={<h2 className="font-semibold text-xl text-gray-800 leading-tight">Tableau de bord — Directeur académique</h2>}
        >
            <Head title="Dashboard Directeur" />
            <div className="py-12">
                <div className="max-w-7xl mx-auto sm:px-6 lg:px-8">
                    <div className="space-y-6">
                        <section className="rounded-lg bg-white p-6 shadow-sm">
                            <div className="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div>
                                    <h1 className="text-lg font-semibold text-gray-900">
                                        Vue d’ensemble académique
                                    </h1>
                                    <p className="mt-1 text-sm text-gray-600">
                                        Consultez les effectifs par année et l’état de la structure pédagogique.
                                    </p>
                                </div>
                                <div className="w-full sm:max-w-xs">
                                    <label
                                        htmlFor="academic-year"
                                        className="block text-sm font-medium text-gray-700"
                                    >
                                        Année académique
                                    </label>
                                    <select
                                        id="academic-year"
                                        value={selectedAcademicYearId ?? ''}
                                        onChange={selectAcademicYear}
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                    >
                                        <option value="">Sélectionnez une année</option>
                                        {academicYears.map((academicYear) => (
                                            <option key={academicYear.id} value={academicYear.id}>
                                                {academicYear.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                        </section>

                        <section aria-label="Indicateurs académiques" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            <MetricCard
                                label="Étudiants inscrits"
                                value={metrics.enrolledStudents ?? '—'}
                                detail={metrics.enrolledStudents === null
                                    ? 'Choisissez une année pour afficher les effectifs.'
                                    : 'Pour l’année sélectionnée'}
                            />
                            <MetricCard label="Formations" value={metrics.formationCount} />
                            <MetricCard label="Classes" value={metrics.classCount} />
                            <MetricCard label="Professeurs actifs" value={metrics.activeProfessorCount} />
                            <MetricCard
                                label="Matières affectées"
                                value={`${metrics.assignedSubjectCount} / ${metrics.subjectCount}`}
                                detail={`${metrics.unassignedSubjectCount} sans professeur`}
                            />
                            <div className="flex items-center rounded-lg border border-gray-200 bg-white p-5 shadow-sm">
                                <div className="flex flex-col items-start gap-3">
                                    <Link
                                        href={route('academic-structure.index')}
                                        className="text-sm font-medium text-indigo-700 underline hover:text-indigo-900"
                                    >
                                        Gérer la structure pédagogique
                                    </Link>
                                    <Link
                                        href={route('timetable.index')}
                                        className="text-sm font-medium text-indigo-700 underline hover:text-indigo-900"
                                    >
                                        Planifier l’emploi du temps
                                    </Link>
                                </div>
                            </div>
                        </section>

                        <section className="overflow-hidden rounded-lg bg-white shadow-sm">
                            <div className="border-b border-gray-200 px-6 py-4">
                                <h2 className="text-base font-semibold text-gray-900">
                                    Répartition des étudiants par classe
                                </h2>
                            </div>
                            {selectedAcademicYearId === null ? (
                                <p className="px-6 py-8 text-sm text-gray-600">
                                    Sélectionnez une année académique pour consulter les effectifs par classe.
                                </p>
                            ) : classDistribution.length === 0 ? (
                                <p className="px-6 py-8 text-sm text-gray-600">
                                    Aucune classe n’est encore enregistrée.
                                </p>
                            ) : (
                                <div className="overflow-x-auto">
                                    <table className="min-w-full divide-y divide-gray-200">
                                        <thead className="bg-gray-50">
                                            <tr>
                                                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                                    Formation
                                                </th>
                                                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500">
                                                    Classe / niveau
                                                </th>
                                                <th className="px-6 py-3 text-right text-xs font-medium uppercase tracking-wide text-gray-500">
                                                    Étudiants inscrits
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody className="divide-y divide-gray-200">
                                            {classDistribution.map((schoolClass) => (
                                                <tr key={schoolClass.id}>
                                                    <td className="px-6 py-4 text-sm text-gray-900">
                                                        {schoolClass.formationName}
                                                    </td>
                                                    <td className="px-6 py-4 text-sm text-gray-600">
                                                        {schoolClass.level}
                                                    </td>
                                                    <td className="px-6 py-4 text-right text-sm font-medium text-gray-900">
                                                        {schoolClass.enrolledStudents}
                                                    </td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            )}
                        </section>
                    </div>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}
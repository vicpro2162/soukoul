import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import WeeklyTimetable from '@/Components/WeeklyTimetable';
import { Head, Link, router } from '@inertiajs/react';

export default function ReadOnlyWeeklyTimetable({
    title,
    backRoute,
    timetableRoute,
    semesters,
    selectedSemesterId,
    sessions,
}) {
    function selectSemester(event) {
        const semesterId = event.target.value;

        router.get(
            route(timetableRoute),
            semesterId ? { semester_id: semesterId } : {},
            { preserveScroll: true, replace: true },
        );
    }

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">{title}</h2>
                    <Link
                        href={route(backRoute)}
                        className="text-sm font-medium text-indigo-700 underline hover:text-indigo-900"
                    >
                        Retour au tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title={title} />

            <div className="py-10">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    <section className="rounded-lg bg-white p-6 shadow-sm">
                        <label
                            htmlFor="semester-filter"
                            className="block text-sm font-medium text-gray-700"
                        >
                            Semestre académique
                        </label>
                        <select
                            id="semester-filter"
                            value={selectedSemesterId ?? ''}
                            onChange={selectSemester}
                            className="mt-1 block w-full max-w-md rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        >
                            <option value="">Sélectionnez un semestre</option>
                            {semesters.map((semester) => (
                                <option key={semester.id} value={semester.id}>
                                    {semester.label}
                                </option>
                            ))}
                        </select>
                        {semesters.length === 0 && (
                            <p className="mt-3 text-sm text-gray-600">
                                Aucun semestre n’est associé à votre inscription ou à vos séances planifiées.
                            </p>
                        )}
                    </section>

                    {selectedSemesterId ? (
                        <WeeklyTimetable
                            sessions={sessions}
                            emptyMessage="Aucune séance n’est planifiée pour ce semestre."
                        />
                    ) : semesters.length > 0 ? (
                        <p className="rounded-lg bg-white p-6 text-sm text-gray-600 shadow-sm">
                            Choisissez un semestre pour consulter la grille hebdomadaire.
                        </p>
                    ) : null}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

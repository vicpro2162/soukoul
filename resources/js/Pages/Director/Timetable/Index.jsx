import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';

const weekdays = [
    { value: 1, label: 'Lundi' },
    { value: 2, label: 'Mardi' },
    { value: 3, label: 'Mercredi' },
    { value: 4, label: 'Jeudi' },
    { value: 5, label: 'Vendredi' },
    { value: 6, label: 'Samedi' },
];

const sessionTypes = [
    { value: 'cours', label: 'Cours' },
    { value: 'td', label: 'TD' },
    { value: 'tp', label: 'TP' },
];

function FieldError({ message }) {
    return message ? <p className="mt-1 text-sm text-red-600">{message}</p> : null;
}

export default function TimetableIndex({
    semesters,
    selectedSemesterId,
    classes,
    teachingAssignments,
    rooms,
    sessions,
    success,
}) {
    const form = useForm({
        semester_id: selectedSemesterId ?? '',
        school_class_id: '',
        teaching_assignment_id: '',
        room_id: '',
        session_type: 'cours',
        day_of_week: '1',
        start_time: '08:00',
        end_time: '09:00',
    });

    const selectedClass = classes.find(
        (schoolClass) => String(schoolClass.id) === String(form.data.school_class_id),
    );
    const availableAssignments = teachingAssignments.filter(
        (assignment) => String(assignment.schoolClassId) === String(form.data.school_class_id),
    );

    function selectSemester(event) {
        const semesterId = event.target.value;

        form.setData({
            ...form.data,
            semester_id: semesterId,
            school_class_id: '',
            teaching_assignment_id: '',
            room_id: '',
        });
        router.get(
            route('timetable.index'),
            semesterId ? { semester_id: semesterId } : {},
            { replace: true },
        );
    }

    function updateSchoolClass(event) {
        const schoolClassId = event.target.value;
        const schoolClass = classes.find((item) => String(item.id) === schoolClassId);

        form.setData({
            ...form.data,
            school_class_id: schoolClassId,
            teaching_assignment_id: '',
            room_id: schoolClass?.defaultRoomId ? String(schoolClass.defaultRoomId) : '',
        });
    }

    function submit(event) {
        event.preventDefault();

        form.post(route('timetable.sessions.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset('teaching_assignment_id', 'start_time', 'end_time'),
        });
    }

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Planning de l’emploi du temps
                    </h2>
                    <Link
                        href={route('directeur.dashboard')}
                        className="text-sm font-medium text-indigo-700 underline hover:text-indigo-900"
                    >
                        Retour au tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title="Planning de l’emploi du temps" />

            <div className="py-10">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    {success && (
                        <div role="status" className="rounded-md bg-green-50 p-4 text-sm text-green-800">
                            {success}
                        </div>
                    )}

                    <section className="rounded-lg bg-white p-6 shadow-sm">
                        <label htmlFor="semester-filter" className="block text-sm font-medium text-gray-700">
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
                        <FieldError message={form.errors.semester_id} />
                        {semesters.length === 0 && (
                            <p className="mt-3 text-sm text-gray-600">
                                Créez une année et un semestre avant de planifier les séances.
                            </p>
                        )}
                    </section>

                    {selectedSemesterId ? (
                        <>
                            <section className="rounded-lg bg-white p-6 shadow-sm">
                                <h1 className="text-lg font-semibold text-gray-900">Planifier une séance récurrente</h1>
                                <p className="mt-1 text-sm text-gray-600">
                                    Les séances se répètent chaque semaine, du lundi au samedi, pendant le semestre choisi.
                                </p>

                                <form onSubmit={submit} className="mt-6 grid gap-5 md:grid-cols-2">
                                    <input type="hidden" name="semester_id" value={form.data.semester_id} />

                                    <div>
                                        <label htmlFor="school-class" className="block text-sm font-medium text-gray-700">
                                            Classe
                                        </label>
                                        <select
                                            id="school-class"
                                            value={form.data.school_class_id}
                                            onChange={updateSchoolClass}
                                            aria-invalid={Boolean(form.errors.school_class_id)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Sélectionnez une classe</option>
                                            {classes.map((schoolClass) => (
                                                <option key={schoolClass.id} value={schoolClass.id}>
                                                    {schoolClass.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.school_class_id} />
                                    </div>

                                    <div>
                                        <label htmlFor="teaching-assignment" className="block text-sm font-medium text-gray-700">
                                            Matière et professeur affecté
                                        </label>
                                        <select
                                            id="teaching-assignment"
                                            value={form.data.teaching_assignment_id}
                                            onChange={(event) => form.setData('teaching_assignment_id', event.target.value)}
                                            disabled={!selectedClass}
                                            aria-invalid={Boolean(form.errors.teaching_assignment_id)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-100"
                                        >
                                            <option value="">Sélectionnez une matière</option>
                                            {availableAssignments.map((assignment) => (
                                                <option key={assignment.id} value={assignment.id}>
                                                    {assignment.subjectName} — {assignment.professorName}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.teaching_assignment_id} />
                                    </div>

                                    <div>
                                        <label htmlFor="session-type" className="block text-sm font-medium text-gray-700">
                                            Type de séance
                                        </label>
                                        <select
                                            id="session-type"
                                            value={form.data.session_type}
                                            onChange={(event) => form.setData('session_type', event.target.value)}
                                            aria-invalid={Boolean(form.errors.session_type)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            {sessionTypes.map((sessionType) => (
                                                <option key={sessionType.value} value={sessionType.value}>
                                                    {sessionType.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.session_type} />
                                    </div>

                                    <div>
                                        <label htmlFor="day-of-week" className="block text-sm font-medium text-gray-700">
                                            Jour
                                        </label>
                                        <select
                                            id="day-of-week"
                                            value={form.data.day_of_week}
                                            onChange={(event) => form.setData('day_of_week', event.target.value)}
                                            aria-invalid={Boolean(form.errors.day_of_week)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            {weekdays.map((weekday) => (
                                                <option key={weekday.value} value={weekday.value}>
                                                    {weekday.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.day_of_week} />
                                    </div>

                                    <div>
                                        <label htmlFor="start-time" className="block text-sm font-medium text-gray-700">
                                            Heure de début
                                        </label>
                                        <input
                                            id="start-time"
                                            type="time"
                                            value={form.data.start_time}
                                            onChange={(event) => form.setData('start_time', event.target.value)}
                                            aria-invalid={Boolean(form.errors.start_time)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                        <FieldError message={form.errors.start_time} />
                                    </div>

                                    <div>
                                        <label htmlFor="end-time" className="block text-sm font-medium text-gray-700">
                                            Heure de fin
                                        </label>
                                        <input
                                            id="end-time"
                                            type="time"
                                            value={form.data.end_time}
                                            onChange={(event) => form.setData('end_time', event.target.value)}
                                            aria-invalid={Boolean(form.errors.end_time)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        />
                                        <FieldError message={form.errors.end_time} />
                                    </div>

                                    <div>
                                        <label htmlFor="room" className="block text-sm font-medium text-gray-700">
                                            Salle
                                        </label>
                                        <select
                                            id="room"
                                            value={form.data.room_id}
                                            onChange={(event) => form.setData('room_id', event.target.value)}
                                            aria-invalid={Boolean(form.errors.room_id)}
                                            className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                        >
                                            <option value="">Choisir la salle par défaut</option>
                                            {rooms.map((room) => (
                                                <option key={room.id} value={room.id}>
                                                    {room.label}
                                                </option>
                                            ))}
                                        </select>
                                        <FieldError message={form.errors.room_id} />
                                        {selectedClass?.defaultRoomId && (
                                            <p className="mt-1 text-xs text-gray-500">
                                                La salle par défaut de cette classe est présélectionnée.
                                            </p>
                                        )}
                                    </div>

                                    <div className="flex items-end">
                                        <button
                                            type="submit"
                                            disabled={form.processing || classes.length === 0 || availableAssignments.length === 0}
                                            className="inline-flex w-full justify-center rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 md:w-auto"
                                        >
                                            {form.processing ? 'Enregistrement…' : 'Planifier la séance'}
                                        </button>
                                    </div>
                                </form>

                                {classes.length === 0 && (
                                    <p className="mt-4 text-sm text-gray-600">
                                        Créez d’abord une classe dans la structure pédagogique.
                                    </p>
                                )}
                                {selectedClass && availableAssignments.length === 0 && (
                                    <p className="mt-4 text-sm text-gray-600">
                                        Aucune matière de cette classe n’a de professeur actif affecté.
                                    </p>
                                )}
                                <Link
                                    href={route('academic-structure.index')}
                                    className="mt-4 inline-flex text-sm font-medium text-indigo-700 underline hover:text-indigo-900"
                                >
                                    Gérer la structure pédagogique
                                </Link>
                            </section>

                            <section className="overflow-hidden rounded-lg bg-white shadow-sm">
                                <div className="border-b border-gray-200 px-6 py-4">
                                    <h2 className="text-base font-semibold text-gray-900">
                                        Séances planifiées — {sessions.length}
                                    </h2>
                                </div>
                                {sessions.length === 0 ? (
                                    <p className="px-6 py-8 text-sm text-gray-600">
                                        Aucune séance n’est planifiée pour ce semestre.
                                    </p>
                                ) : (
                                    <div className="overflow-x-auto">
                                        <table className="min-w-full divide-y divide-gray-200">
                                            <thead className="bg-gray-50">
                                                <tr>
                                                    {['Jour', 'Horaire', 'Classe', 'Matière / professeur', 'Type', 'Salle'].map((heading) => (
                                                        <th
                                                            key={heading}
                                                            scope="col"
                                                            className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wide text-gray-500"
                                                        >
                                                            {heading}
                                                        </th>
                                                    ))}
                                                </tr>
                                            </thead>
                                            <tbody className="divide-y divide-gray-200">
                                                {sessions.map((session) => (
                                                    <tr key={session.id}>
                                                        <td className="whitespace-nowrap px-4 py-4 text-sm text-gray-900">
                                                            {session.dayLabel}
                                                        </td>
                                                        <td className="whitespace-nowrap px-4 py-4 text-sm text-gray-600">
                                                            {session.startTime}–{session.endTime}
                                                        </td>
                                                        <td className="px-4 py-4 text-sm text-gray-600">{session.classLabel}</td>
                                                        <td className="px-4 py-4 text-sm text-gray-600">
                                                            {session.subjectName} — {session.professorName}
                                                        </td>
                                                        <td className="px-4 py-4 text-sm uppercase text-gray-600">
                                                            {session.sessionType}
                                                        </td>
                                                        <td className="px-4 py-4 text-sm text-gray-600">{session.roomLabel}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </section>
                        </>
                    ) : (
                        <section className="rounded-lg bg-white p-6 text-sm text-gray-600 shadow-sm">
                            Choisissez un semestre pour consulter ou planifier ses séances.
                        </section>
                    )}
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

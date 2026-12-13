const weekdays = [
    { value: 1, label: 'Lundi' },
    { value: 2, label: 'Mardi' },
    { value: 3, label: 'Mercredi' },
    { value: 4, label: 'Jeudi' },
    { value: 5, label: 'Vendredi' },
    { value: 6, label: 'Samedi' },
];

const sessionTypeLabels = {
    cours: 'Cours',
    td: 'TD',
    tp: 'TP',
};

export default function WeeklyTimetable({ sessions, emptyMessage }) {
    if (sessions.length === 0) {
        return (
            <p className="rounded-lg bg-white px-6 py-8 text-sm text-gray-600 shadow-sm">
                {emptyMessage}
            </p>
        );
    }

    return (
        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
            {weekdays.map((weekday) => {
                const daySessions = sessions.filter(
                    (session) => session.dayOfWeek === weekday.value,
                );

                return (
                    <section
                        key={weekday.value}
                        aria-label={weekday.label}
                        className="min-h-40 rounded-lg border border-gray-200 bg-white p-4 shadow-sm"
                    >
                        <h3 className="border-b border-gray-200 pb-3 font-semibold text-gray-900">
                            {weekday.label}
                        </h3>
                        {daySessions.length === 0 ? (
                            <p className="mt-4 text-sm text-gray-500">Aucune séance</p>
                        ) : (
                            <div className="mt-3 space-y-3">
                                {daySessions.map((session) => (
                                    <article
                                        key={session.id}
                                        className="rounded-md border border-indigo-100 bg-indigo-50 p-3"
                                    >
                                        <p className="text-sm font-semibold text-indigo-900">
                                            {session.startTime}–{session.endTime}
                                        </p>
                                        <p className="mt-1 text-sm font-medium text-gray-900">
                                            {session.subjectName}
                                        </p>
                                        <dl className="mt-2 space-y-1 text-xs text-gray-600">
                                            <div>
                                                <dt className="inline font-medium">Classe : </dt>
                                                <dd className="inline">{session.classLabel}</dd>
                                            </div>
                                            <div>
                                                <dt className="inline font-medium">Professeur : </dt>
                                                <dd className="inline">{session.professorName}</dd>
                                            </div>
                                            <div>
                                                <dt className="inline font-medium">Type : </dt>
                                                <dd className="inline">
                                                    {sessionTypeLabels[session.sessionType] ?? session.sessionType}
                                                </dd>
                                            </div>
                                            <div>
                                                <dt className="inline font-medium">Salle : </dt>
                                                <dd className="inline">{session.roomLabel}</dd>
                                            </div>
                                        </dl>
                                    </article>
                                ))}
                            </div>
                        )}
                    </section>
                );
            })}
        </div>
    );
}

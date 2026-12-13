import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, useForm } from '@inertiajs/react';

export default function AdmissionApplicationShow({
    application,
    transitions,
    canConvert,
    canResendCredentials,
    statusMessage,
}) {
    const reviewForm = useForm({
        status: transitions[0]?.value ?? '',
        public_message: '',
    });
    const conversionForm = useForm({});
    const credentialsForm = useForm({});

    const updateStatus = (event) => {
        event.preventDefault();
        reviewForm.put(
            route('secretariat.admissions.status.update', application.id),
        );
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex items-center justify-between gap-4">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Dossier de {application.firstName} {application.lastName}
                    </h2>
                    <Link
                        href={route('secretariat.admissions.index')}
                        className="text-sm text-indigo-700 underline"
                    >
                        Retour aux dossiers
                    </Link>
                </div>
            }
        >
            <Head title="Détail du dossier" />
            <div className="py-8">
                <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:px-8 lg:grid-cols-3">
                    <section className="space-y-5 rounded-lg bg-white p-6 shadow-sm lg:col-span-2">
                        {statusMessage && (
                            <div className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                                {statusMessage}
                            </div>
                        )}
                        <dl className="grid gap-4 sm:grid-cols-2">
                            <div>
                                <dt className="text-sm text-gray-500">Nom</dt>
                                <dd className="font-medium text-gray-900">
                                    {application.firstName} {application.lastName}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">E-mail vérifié</dt>
                                <dd className="font-medium text-gray-900">
                                    {application.email}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Année académique</dt>
                                <dd className="font-medium text-gray-900">
                                    {application.academicYear}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Formation / niveau</dt>
                                <dd className="font-medium text-gray-900">
                                    {application.schoolClass}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Statut</dt>
                                <dd className="font-semibold text-indigo-700">
                                    {application.statusLabel}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-sm text-gray-500">Dépôt</dt>
                                <dd className="font-medium text-gray-900">
                                    {application.submittedAt ?? '—'}
                                </dd>
                            </div>
                        </dl>

                        <div>
                            <h3 className="font-semibold text-gray-900">
                                Pièces jointes
                            </h3>
                            {application.attachments.length ? (
                                <ul className="mt-3 divide-y divide-gray-200">
                                    {application.attachments.map((attachment) => (
                                        <li
                                            key={attachment.id}
                                            className="flex items-center justify-between gap-3 py-3 text-sm"
                                        >
                                            <span>
                                                {attachment.type} — {attachment.name}
                                            </span>
                                            <a
                                                href={attachment.downloadUrl}
                                                className="text-indigo-700 underline"
                                            >
                                                Télécharger
                                            </a>
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="mt-2 text-sm text-gray-500">
                                    Aucune pièce déposée.
                                </p>
                            )}
                        </div>

                        <div>
                            <h3 className="font-semibold text-gray-900">
                                Historique
                            </h3>
                            <ol className="mt-3 space-y-3">
                                {application.history.map((entry, index) => (
                                    <li
                                        key={`${entry.createdAt}-${index}`}
                                        className="border-s-2 border-indigo-200 ps-3 text-sm"
                                    >
                                        <p className="font-medium text-gray-800">
                                            {entry.fromStatus
                                                ? `${entry.fromStatus} → ${entry.toStatus}`
                                                : entry.toStatus}
                                        </p>
                                        <p className="text-xs text-gray-500">
                                            {entry.createdAt}
                                            {entry.changedBy
                                                ? ` — ${entry.changedBy}`
                                                : ''}
                                        </p>
                                        {entry.message && (
                                            <p className="mt-1 text-gray-700">
                                                {entry.message}
                                            </p>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </div>
                    </section>

                    <aside className="space-y-5">
                        {transitions.length > 0 && (
                            <form
                                onSubmit={updateStatus}
                                className="space-y-4 rounded-lg bg-white p-6 shadow-sm"
                            >
                                <h3 className="font-semibold text-gray-900">
                                    Examiner le dossier
                                </h3>
                                <div>
                                    <InputLabel htmlFor="status" value="Prochain statut" />
                                    <select
                                        id="status"
                                        value={reviewForm.data.status}
                                        onChange={(event) =>
                                            reviewForm.setData(
                                                'status',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        required
                                    >
                                        {transitions.map((transition) => (
                                            <option
                                                key={transition.value}
                                                value={transition.value}
                                            >
                                                {transition.label}
                                            </option>
                                        ))}
                                    </select>
                                    <InputError
                                        message={reviewForm.errors.status}
                                        className="mt-2"
                                    />
                                </div>
                                <div>
                                    <InputLabel
                                        htmlFor="public_message"
                                        value="Message au candidat"
                                    />
                                    <textarea
                                        id="public_message"
                                        value={reviewForm.data.public_message}
                                        onChange={(event) =>
                                            reviewForm.setData(
                                                'public_message',
                                                event.target.value,
                                            )
                                        }
                                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm"
                                        rows="4"
                                        maxLength="2000"
                                    />
                                    <InputError
                                        message={reviewForm.errors.public_message}
                                        className="mt-2"
                                    />
                                </div>
                                <PrimaryButton disabled={reviewForm.processing}>
                                    Enregistrer le statut
                                </PrimaryButton>
                            </form>
                        )}

                        {canConvert && (
                            <div className="rounded-lg bg-white p-6 shadow-sm">
                                <h3 className="font-semibold text-gray-900">
                                    Inscrire l’étudiant
                                </h3>
                                <p className="mt-2 text-sm text-gray-600">
                                    Une transaction crée le compte, le matricule et
                                    l’inscription à la classe choisie.
                                </p>
                                <PrimaryButton
                                    className="mt-4"
                                    disabled={conversionForm.processing}
                                    onClick={() =>
                                        conversionForm.post(
                                            route('secretariat.admissions.enrollment.store', application.id),
                                        )
                                    }
                                >
                                    Convertir en étudiant
                                </PrimaryButton>
                                <InputError
                                    message={conversionForm.errors.application}
                                    className="mt-2"
                                />
                            </div>
                        )}

                        {application.student && (
                            <div className="rounded-lg bg-white p-6 shadow-sm">
                                <h3 className="font-semibold text-gray-900">
                                    Inscription créée
                                </h3>
                                <p className="mt-2 text-sm text-gray-700">
                                    Matricule : {application.student.studentNumber}
                                </p>
                                <p className="mt-1 text-sm text-gray-600">
                                    Identifiants envoyés :{' '}
                                    {application.student.credentialsSentAt ?? 'pas encore envoyés'}
                                </p>
                                {canResendCredentials && (
                                    <>
                                        <PrimaryButton
                                            className="mt-4"
                                            disabled={credentialsForm.processing}
                                            onClick={() =>
                                                credentialsForm.post(
                                                    route('secretariat.admissions.credentials.resend', application.id),
                                                )
                                            }
                                        >
                                            Envoyer les identifiants
                                        </PrimaryButton>
                                        <InputError
                                            message={credentialsForm.errors.student}
                                            className="mt-2"
                                        />
                                    </>
                                )}
                            </div>
                        )}
                    </aside>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

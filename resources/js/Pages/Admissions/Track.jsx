import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, Link, useForm } from '@inertiajs/react';

const documentTypes = [
    ['identity', "Pièce d'identité"],
    ['diploma', 'Diplôme'],
    ['transcript', 'Relevé de notes'],
    ['other', 'Autre document'],
];

export default function Track({
    application,
    status,
    trackingExpired,
    uploadStatus,
}) {
    const trackingForm = useForm({ code: '' });
    const uploadForm = useForm({ attachments: [] });

    const setAttachment = (type, file) => {
        const attachments = uploadForm.data.attachments.filter(
            (attachment) => attachment.type !== type,
        );

        if (file) {
            attachments.push({ type, file });
        }

        uploadForm.setData('attachments', attachments);
    };

    const checkCode = (event) => {
        event.preventDefault();
        trackingForm.post(route('admissions.track.check'));
    };

    const uploadDocuments = (event) => {
        event.preventDefault();
        uploadForm.post(route('admissions.track.attachments.store'));
    };

    return (
        <GuestLayout>
            <Head title="Suivi de préinscription" />

            <h1 className="text-xl font-semibold text-gray-900">
                Suivi de préinscription
            </h1>
            <p className="mt-2 text-sm text-gray-600">
                Saisissez le code reçu par e-mail. Pour protéger vos données,
                le code ne figure pas dans l’adresse de la page.
            </p>

            {status && (
                <div className="mt-4 rounded-md bg-green-50 p-3 text-sm text-green-800">
                    {status}
                </div>
            )}
            {trackingExpired && (
                <div className="mt-4 rounded-md bg-amber-50 p-3 text-sm text-amber-800">
                    Le code est invalide ou sa période de suivi est terminée.
                </div>
            )}

            {application && (
                <section className="mt-6 rounded-lg border border-gray-200 p-4">
                    <h2 className="font-semibold text-gray-900">
                        Dossier de {application.firstName} {application.lastName}
                    </h2>
                    <dl className="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt className="text-gray-500">Année académique</dt>
                            <dd className="font-medium text-gray-900">
                                {application.academicYear}
                            </dd>
                        </div>
                        <div>
                            <dt className="text-gray-500">Formation et niveau</dt>
                            <dd className="font-medium text-gray-900">
                                {application.schoolClass}
                            </dd>
                        </div>
                        <div className="sm:col-span-2">
                            <dt className="text-gray-500">Statut actuel</dt>
                            <dd className="mt-1 font-semibold text-indigo-700">
                                {application.status}
                            </dd>
                        </div>
                    </dl>

                    {application.publicMessage && (
                        <p className="mt-4 rounded bg-gray-50 p-3 text-sm text-gray-700">
                            {application.publicMessage}
                        </p>
                    )}

                    <h3 className="mt-6 font-medium text-gray-900">
                        Historique du dossier
                    </h3>
                    <ol className="mt-3 space-y-3 border-s border-gray-200 ps-4">
                        {application.history.map((entry, index) => (
                            <li key={`${entry.createdAt}-${index}`} className="text-sm">
                                <p className="font-medium text-gray-800">
                                    {entry.status}
                                </p>
                                <p className="text-xs text-gray-500">
                                    {entry.createdAt}
                                </p>
                                {entry.message && (
                                    <p className="mt-1 text-gray-600">
                                        {entry.message}
                                    </p>
                                )}
                            </li>
                        ))}
                    </ol>

                    {application.canUploadDocuments && (
                        <form onSubmit={uploadDocuments} className="mt-6 space-y-3">
                            <h3 className="font-medium text-gray-900">
                                Déposer les pièces demandées
                            </h3>
                            {uploadStatus && (
                                <p className="text-sm text-green-700">{uploadStatus}</p>
                            )}
                            {documentTypes.map(([type, label]) => (
                                <div key={type}>
                                    <InputLabel
                                        htmlFor={`response-${type}`}
                                        value={label}
                                    />
                                    <input
                                        id={`response-${type}`}
                                        type="file"
                                        accept=".pdf,.jpg,.jpeg,.png"
                                        className="mt-1 block w-full text-sm text-gray-700"
                                        onChange={(event) =>
                                            setAttachment(
                                                type,
                                                event.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={
                                            uploadForm.errors.attachments ||
                                            uploadForm.errors[
                                                `attachments.${uploadForm.data.attachments.findIndex((item) => item.type === type)}.file`
                                            ]
                                        }
                                        className="mt-1"
                                    />
                                </div>
                            ))}
                            <PrimaryButton disabled={uploadForm.processing}>
                                Déposer les pièces
                            </PrimaryButton>
                        </form>
                    )}
                </section>
            )}

            <form onSubmit={checkCode} className="mt-6 space-y-3">
                <div>
                    <InputLabel htmlFor="code" value="Code de suivi" />
                    <TextInput
                        id="code"
                        value={trackingForm.data.code}
                        className="mt-1 block w-full uppercase"
                        autoComplete="one-time-code"
                        maxLength={8}
                        onChange={(event) =>
                            trackingForm.setData(
                                'code',
                                event.target.value.toUpperCase(),
                            )
                        }
                        required
                    />
                    <InputError message={trackingForm.errors.code} className="mt-2" />
                </div>
                <div className="flex items-center justify-between">
                    <Link
                        href={route('admissions.create')}
                        className="text-sm text-gray-600 underline hover:text-gray-900"
                    >
                        Nouvelle préinscription
                    </Link>
                    <PrimaryButton disabled={trackingForm.processing}>
                        Consulter le dossier
                    </PrimaryButton>
                </div>
            </form>
        </GuestLayout>
    );
}

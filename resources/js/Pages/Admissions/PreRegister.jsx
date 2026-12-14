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

export default function PreRegister({ academicYears, schoolClasses, status }) {
    const form = useForm({
        first_name: '',
        last_name: '',
        email: '',
        academic_year_id: '',
        school_class_id: '',
        attachments: [],
    });
    const resendForm = useForm({
        email: '',
        academic_year_id: '',
    });

    const setAttachment = (type, file) => {
        const attachments = form.data.attachments.filter(
            (attachment) => attachment.type !== type,
        );

        if (file) {
            attachments.push({ type, file });
        }

        form.setData('attachments', attachments);
    };

    const submit = (event) => {
        event.preventDefault();
        form.post(route('admissions.store'));
    };

    const resendVerification = (event) => {
        event.preventDefault();
        resendForm.post(route('admissions.verification.resend'));
    };

    return (
        <GuestLayout wide>
            <Head title="Préinscription" />

            <div className="mb-6">
                <h1 className="text-xl font-semibold text-gray-900">
                    Préinscription ESAG-NDE
                </h1>
                <p className="mt-2 text-sm text-gray-600">
                    Aucun compte candidat n’est nécessaire. Après le dépôt,
                    confirmez votre adresse e-mail pour activer le suivi.
                </p>
            </div>

            {status && (
                <div className="mb-4 rounded-md bg-green-50 p-3 text-sm text-green-800">
                    {status}
                </div>
            )}

            <form onSubmit={submit} className="space-y-4">
                <div>
                    <InputLabel htmlFor="first_name" value="Prénom" />
                    <TextInput
                        id="first_name"
                        value={form.data.first_name}
                        className="mt-1 block w-full"
                        autoComplete="given-name"
                        onChange={(event) =>
                            form.setData('first_name', event.target.value)
                        }
                        required
                    />
                    <InputError message={form.errors.first_name} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="last_name" value="Nom" />
                    <TextInput
                        id="last_name"
                        value={form.data.last_name}
                        className="mt-1 block w-full"
                        autoComplete="family-name"
                        onChange={(event) =>
                            form.setData('last_name', event.target.value)
                        }
                        required
                    />
                    <InputError message={form.errors.last_name} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Adresse e-mail" />
                    <TextInput
                        id="email"
                        type="email"
                        value={form.data.email}
                        className="mt-1 block w-full"
                        autoComplete="email"
                        onChange={(event) => {
                            form.setData('email', event.target.value);
                            resendForm.setData('email', event.target.value);
                        }}
                        required
                    />
                    <InputError message={form.errors.email} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="academic_year_id" value="Année académique" />
                    <select
                        id="academic_year_id"
                        value={form.data.academic_year_id}
                        onChange={(event) => {
                            form.setData('academic_year_id', event.target.value);
                            resendForm.setData('academic_year_id', event.target.value);
                        }}
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >
                        <option value="">Choisir une année</option>
                        {academicYears.map((year) => (
                            <option key={year.id} value={year.id}>
                                {year.label}
                            </option>
                        ))}
                    </select>
                    <InputError
                        message={form.errors.academic_year_id}
                        className="mt-2"
                    />
                </div>

                <div>
                    <InputLabel htmlFor="school_class_id" value="Formation et niveau" />
                    <select
                        id="school_class_id"
                        value={form.data.school_class_id}
                        onChange={(event) =>
                            form.setData('school_class_id', event.target.value)
                        }
                        className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                        required
                    >
                        <option value="">Choisir une formation et un niveau</option>
                        {schoolClasses.map((schoolClass) => (
                            <option key={schoolClass.id} value={schoolClass.id}>
                                {schoolClass.label}
                            </option>
                        ))}
                    </select>
                    <InputError
                        message={form.errors.school_class_id}
                        className="mt-2"
                    />
                </div>

                <fieldset className="space-y-3">
                    <legend className="text-sm font-medium text-gray-700">
                        Pièces justificatives facultatives
                    </legend>
                    <p className="text-xs text-gray-500">
                        PDF ou image, 10 Mo maximum par fichier.
                    </p>
                    {documentTypes.map(([type, label]) => (
                        <div key={type}>
                            <InputLabel htmlFor={`attachment-${type}`} value={label} />
                            <input
                                id={`attachment-${type}`}
                                type="file"
                                accept=".pdf,.jpg,.jpeg,.png"
                                className="mt-1 block w-full text-sm text-gray-700"
                                onChange={(event) =>
                                    setAttachment(type, event.target.files?.[0] ?? null)
                                }
                            />
                            <InputError
                                message={form.errors[`attachments.${form.data.attachments.findIndex((item) => item.type === type)}.file`]}
                                className="mt-2"
                            />
                        </div>
                    ))}
                </fieldset>

                <div className="flex items-center justify-between gap-4">
                    <Link
                        href={route('admissions.track.show')}
                        className="text-sm text-gray-600 underline hover:text-gray-900"
                    >
                        Suivre un dossier
                    </Link>
                    <PrimaryButton disabled={form.processing}>
                        Envoyer la préinscription
                    </PrimaryButton>
                </div>
            </form>

            <details className="mt-8 border-t border-gray-200 pt-4">
                <summary className="cursor-pointer text-sm font-medium text-gray-700">
                    Renvoyer le message de confirmation
                </summary>
                <form onSubmit={resendVerification} className="mt-4 space-y-3">
                    <div>
                        <InputLabel htmlFor="resend-email" value="Adresse e-mail" />
                        <TextInput
                            id="resend-email"
                            type="email"
                            value={resendForm.data.email}
                            className="mt-1 block w-full"
                            onChange={(event) =>
                                resendForm.setData('email', event.target.value)
                            }
                            required
                        />
                        <InputError message={resendForm.errors.email} className="mt-2" />
                    </div>
                    <input
                        type="hidden"
                        name="academic_year_id"
                        value={resendForm.data.academic_year_id}
                    />
                    <InputError
                        message={resendForm.errors.academic_year_id}
                        className="mt-2"
                    />
                    <PrimaryButton disabled={resendForm.processing}>
                        Renvoyer
                    </PrimaryButton>
                </form>
            </details>
        </GuestLayout>
    );
}

import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import GuestLayout from '@/Layouts/GuestLayout';
import { Head, useForm } from '@inertiajs/react';

export default function FirstLogin({ email }) {
    const { data, setData, put, processing, errors, reset } = useForm({
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        put(route('student.first-login.update'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <GuestLayout>
            <Head title="Première connexion étudiant" />
            <h1 className="text-xl font-semibold text-gray-900">
                Sécurisez votre première connexion
            </h1>
            <p className="mt-2 text-sm text-gray-600">
                Votre matricule restera votre identifiant étudiant. Confirmez
                l’adresse vérifiée qui remplacera le matricule pour la connexion
                et choisissez un mot de passe personnel.
            </p>
            <p className="mt-3 rounded bg-gray-50 p-3 text-sm text-gray-700">
                Adresse vérifiée : <strong>{email}</strong>
            </p>

            <form onSubmit={submit} className="mt-5 space-y-4">
                <div>
                    <InputLabel htmlFor="email" value="Confirmer l’e-mail de connexion" />
                    <TextInput
                        id="email"
                        type="email"
                        value={data.email}
                        className="mt-1 block w-full"
                        autoComplete="email"
                        onChange={(event) => setData('email', event.target.value)}
                        required
                    />
                    <InputError message={errors.email} className="mt-2" />
                </div>

                <div>
                    <InputLabel htmlFor="password" value="Nouveau mot de passe" />
                    <TextInput
                        id="password"
                        type="password"
                        value={data.password}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(event) => setData('password', event.target.value)}
                        required
                    />
                    <InputError message={errors.password} className="mt-2" />
                </div>

                <div>
                    <InputLabel
                        htmlFor="password_confirmation"
                        value="Confirmer le mot de passe"
                    />
                    <TextInput
                        id="password_confirmation"
                        type="password"
                        value={data.password_confirmation}
                        className="mt-1 block w-full"
                        autoComplete="new-password"
                        onChange={(event) =>
                            setData('password_confirmation', event.target.value)
                        }
                        required
                    />
                </div>

                <PrimaryButton disabled={processing}>
                    Valider mes nouveaux identifiants
                </PrimaryButton>
            </form>
        </GuestLayout>
    );
}

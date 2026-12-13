import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, useForm } from '@inertiajs/react';

export default function AdministrativeFirstLogin({ email, name }) {
    const { data, setData, put, processing, errors } = useForm({
        password: '',
        password_confirmation: '',
    });

    const submit = (event) => {
        event.preventDefault();
        put(route('account.first-login.update'));
    };

    return (
        <AuthenticatedLayout header={<h2 className="text-xl font-semibold leading-tight text-gray-800">Sécuriser votre compte</h2>}>
            <Head title="Première connexion" />
            <div className="py-12">
                <div className="mx-auto max-w-xl px-4 sm:px-6 lg:px-8">
                    <section className="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                        <div>
                            <h3 className="text-lg font-semibold text-gray-900">Bienvenue, {name}</h3>
                            <p className="mt-2 text-sm text-gray-600">
                                Connecté avec {email}. Pour continuer, remplacez le mot de passe provisoire par un mot de passe personnel.
                            </p>
                        </div>
                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <InputLabel htmlFor="password" value="Nouveau mot de passe" />
                                <TextInput id="password" type="password" autoComplete="new-password" className="mt-1 block w-full" value={data.password} onChange={(event) => setData('password', event.target.value)} required />
                                <InputError message={errors.password} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="password_confirmation" value="Confirmer le mot de passe" />
                                <TextInput id="password_confirmation" type="password" autoComplete="new-password" className="mt-1 block w-full" value={data.password_confirmation} onChange={(event) => setData('password_confirmation', event.target.value)} required />
                            </div>
                            <PrimaryButton disabled={processing}>Enregistrer mon nouveau mot de passe</PrimaryButton>
                        </form>
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

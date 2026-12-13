import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function UserManagement({ users, roles, groups, currentUserId, status }) {
    const [selectedUser, setSelectedUser] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors } = useForm({
        name: '',
        email: '',
        role_ids: [],
        group_ids: [],
    });

    const startCreating = () => {
        setSelectedUser(null);
        reset();
        clearErrors();
    };

    const editUser = (user) => {
        setSelectedUser(user);
        setData({
            name: user.name,
            email: user.email,
            role_ids: user.roleIds.map(Number),
            group_ids: user.groupIds.map(Number),
        });
        clearErrors();
    };

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: startCreating };

        if (selectedUser) {
            put(route('admin.users.update', selectedUser.id), options);
        } else {
            post(route('admin.users.store'), options);
        }
    };

    const toggleSelection = (field, id) => {
        const selected = new Set(data[field]);
        if (selected.has(id)) {
            selected.delete(id);
        } else {
            selected.add(id);
        }
        setData(field, [...selected]);
    };

    const updateActivation = (user) => {
        const nextState = !user.isActive;
        if (
            !window.confirm(
                nextState
                    ? `Activer le compte de ${user.name} ?`
                    : `Désactiver le compte de ${user.name} ?`,
            )
        ) {
            return;
        }

        router.patch(
            route('admin.users.activation.update', user.id),
            { is_active: nextState },
            {
                preserveScroll: true,
                onError: (activationErrors) => window.alert(Object.values(activationErrors).join('\n')),
            },
        );
    };

    const resendCredentials = (user) => {
        if (window.confirm(`Renvoyer des identifiants provisoires à ${user.email} ?`)) {
            router.post(route('admin.users.credentials.resend', user.id), {}, {
                preserveScroll: true,
                onError: (credentialErrors) => window.alert(Object.values(credentialErrors).join('\n')),
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Comptes utilisateurs</h2>
                    <Link href={route('admin.dashboard')} className="text-sm text-indigo-700 underline">
                        Tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title="Comptes utilisateurs" />
            <div className="py-8">
                <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:px-8">
                    <section className="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <h3 className="text-lg font-semibold text-gray-900">
                                {selectedUser ? 'Modifier le compte' : 'Créer un compte'}
                            </h3>
                            {selectedUser && (
                                <button type="button" onClick={startCreating} className="text-sm text-indigo-700 underline">
                                    Annuler
                                </button>
                            )}
                        </div>

                        {status && <p className="rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}

                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <InputLabel htmlFor="name" value="Nom complet" />
                                <TextInput id="name" className="mt-1 block w-full" value={data.name} onChange={(event) => setData('name', event.target.value)} required />
                                <InputError message={errors.name} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="email" value="Adresse e-mail / identifiant" />
                                <TextInput id="email" type="email" className="mt-1 block w-full" value={data.email} onChange={(event) => setData('email', event.target.value)} required />
                                <InputError message={errors.email} className="mt-2" />
                            </div>

                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-gray-700">Rôles directs</legend>
                                {roles.map((role) => (
                                    <label key={role.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={data.role_ids.includes(role.id)}
                                            disabled={selectedUser?.id === currentUserId}
                                            onChange={() => toggleSelection('role_ids', role.id)}
                                            className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        />
                                        {role.label}
                                    </label>
                                ))}
                                <InputError message={errors.role_ids} />
                            </fieldset>

                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-gray-700">Groupes d’accès</legend>
                                {groups.length === 0 && <p className="text-sm text-gray-500">Aucun groupe créé.</p>}
                                {groups.map((group) => (
                                    <label key={group.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input
                                            type="checkbox"
                                            checked={data.group_ids.includes(group.id)}
                                            disabled={selectedUser?.id === currentUserId}
                                            onChange={() => toggleSelection('group_ids', group.id)}
                                            className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                        />
                                        {group.name}
                                    </label>
                                ))}
                                <InputError message={errors.group_ids} />
                            </fieldset>

                            {selectedUser?.id === currentUserId && (
                                <p className="text-sm text-amber-700">Vos propres rôles et groupes ne peuvent pas être modifiés ici.</p>
                            )}

                            <PrimaryButton disabled={processing}>
                                {selectedUser ? 'Enregistrer les modifications' : 'Créer et envoyer les identifiants'}
                            </PrimaryButton>
                        </form>
                    </section>

                    <section className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-gray-900">Comptes enregistrés</h3>
                        {users.data.length === 0 ? (
                            <p className="text-sm text-gray-600">Aucun compte utilisateur.</p>
                        ) : (
                            <div className="space-y-3">
                                {users.data.map((user) => (
                                    <article key={user.id} className="space-y-3 rounded-md border border-gray-200 p-4">
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div>
                                                <h4 className="font-semibold text-gray-900">{user.name}</h4>
                                                <p className="text-sm text-gray-600">{user.email}</p>
                                            </div>
                                            <span className={`rounded-full px-2 py-1 text-xs font-medium ${user.isActive ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-700'}`}>
                                                {user.isActive ? 'Actif' : 'Désactivé'}
                                            </span>
                                        </div>
                                        <div className="space-y-1 text-sm text-gray-600">
                                            <p>
                                                Rôles directs : {user.directRoles.map((role) => role.label).join(', ') || 'Aucun'}
                                            </p>
                                            <p>
                                                Rôles hérités : {user.inheritedRoles.map((role) => role.label).join(', ') || 'Aucun'}
                                            </p>
                                            <p>
                                                Groupes : {user.groups.map((group) => group.name).join(', ') || 'Aucun'}
                                            </p>
                                            {user.mustChangeCredentials && (
                                                <p className="text-amber-700">
                                                    Première connexion requise
                                                    {user.credentialsExpireAt ? ` — expiration : ${new Date(user.credentialsExpireAt).toLocaleString('fr-FR')}` : ''}
                                                </p>
                                            )}
                                        </div>
                                        <div className="flex flex-wrap gap-3">
                                            <button type="button" onClick={() => editUser(user)} className="text-sm font-medium text-indigo-700 underline">
                                                Modifier
                                            </button>
                                            <button type="button" onClick={() => updateActivation(user)} disabled={user.id === currentUserId} className="text-sm font-medium text-indigo-700 underline disabled:text-gray-400">
                                                {user.isActive ? 'Désactiver' : 'Activer'}
                                            </button>
                                            {user.mustChangeCredentials && user.isActive && (
                                                <button type="button" onClick={() => resendCredentials(user)} className="text-sm font-medium text-indigo-700 underline">
                                                    Renvoyer les identifiants
                                                </button>
                                            )}
                                        </div>
                                    </article>
                                ))}
                            </div>
                        )}
                        {users.links.length > 3 && (
                            <nav className="flex flex-wrap gap-2 pt-2" aria-label="Pagination">
                                {users.links.map((link, index) => (
                                    <Link
                                        key={index}
                                        href={link.url || '#'}
                                        preserveScroll
                                        className={`rounded border px-3 py-1 text-sm ${link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-gray-300 text-gray-700'} ${!link.url ? 'pointer-events-none opacity-50' : ''}`}
                                    >
                                        {link.label
                                            .replace(/<[^>]*>/g, '')
                                            .replaceAll('&laquo;', '«')
                                            .replaceAll('&raquo;', '»')
                                            .replaceAll('&hellip;', '…')}
                                    </Link>
                                ))}
                            </nav>
                        )}
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

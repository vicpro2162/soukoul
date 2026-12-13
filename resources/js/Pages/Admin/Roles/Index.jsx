import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function RoleManagement({ roles, permissionGroups, status }) {
    const [selectedRole, setSelectedRole] = useState(null);
    const {
        data,
        setData,
        setError,
        post,
        put,
        processing,
        errors,
        reset,
        clearErrors,
    } = useForm({ name: '', permissions: [] });

    const startCreating = () => {
        setSelectedRole(null);
        reset();
        clearErrors();
    };

    const editRole = (role) => {
        setSelectedRole(role);
        setData({
            name: role.name,
            permissions: [...role.permissions],
        });
        clearErrors();
    };

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => startCreating(),
        };

        if (selectedRole) {
            put(route('admin.roles.update', selectedRole.id), options);
        } else {
            post(route('admin.roles.store'), options);
        }
    };

    const togglePermission = (permissionName) => {
        const permissions = new Set(data.permissions);

        if (permissions.has(permissionName)) {
            permissions.delete(permissionName);
        } else {
            permissions.add(permissionName);
        }

        setData('permissions', [...permissions]);
    };

    const removeRole = (role) => {
        if (window.confirm(`Supprimer le rôle « ${role.label} » ?`)) {
            router.delete(route('admin.roles.destroy', role.id), {
                preserveScroll: true,
                onSuccess: startCreating,
                onError: (deleteErrors) => setError('role', deleteErrors.role),
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">
                        Rôles et permissions
                    </h2>
                    <Link
                        href={route('admin.dashboard')}
                        className="text-sm text-indigo-700 underline"
                    >
                        Tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title="Rôles et permissions" />
            <div className="py-8">
                <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:px-8">
                    <section className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                        <div className="flex items-center justify-between gap-3">
                            <h3 className="text-lg font-semibold text-gray-900">Rôles</h3>
                            <button
                                type="button"
                                onClick={startCreating}
                                className="text-sm font-medium text-indigo-700 underline"
                            >
                                Nouveau rôle
                            </button>
                        </div>

                        {status && (
                            <p className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                                {status}
                            </p>
                        )}

                        {roles.map((role) => (
                            <div
                                key={role.id}
                                className="flex items-center justify-between gap-3 rounded-md border border-gray-200 p-3"
                            >
                                <div>
                                    <p className="font-medium text-gray-900">{role.label}</p>
                                    <p className="text-xs text-gray-500">
                                        {role.name} · {role.userCount} utilisateur(s)
                                    </p>
                                </div>
                                <div className="flex shrink-0 gap-3">
                                    <button
                                        type="button"
                                        onClick={() => editRole(role)}
                                        className="text-sm text-indigo-700 underline"
                                    >
                                        {role.isProtected ? 'Protégé' : 'Modifier'}
                                    </button>
                                    {!role.isSystem && (
                                        <button
                                            type="button"
                                            onClick={() => removeRole(role)}
                                            className="text-sm text-red-700 underline"
                                        >
                                            Supprimer
                                        </button>
                                    )}
                                </div>
                            </div>
                        ))}
                        <InputError message={errors.role} />
                    </section>

                    <form onSubmit={submit} className="space-y-6 rounded-lg bg-white p-6 shadow-sm">
                        <div>
                            <h3 className="text-lg font-semibold text-gray-900">
                                {selectedRole
                                    ? `Permissions — ${selectedRole.label}`
                                    : 'Créer un rôle'}
                            </h3>
                            <p className="mt-1 text-sm text-gray-600">
                                Les permissions contrôlent les actions autorisées dans les modules.
                            </p>
                        </div>

                        <div>
                            <InputLabel htmlFor="role-name" value="Identifiant du rôle" />
                            <TextInput
                                id="role-name"
                                value={data.name}
                                onChange={(event) => setData('name', event.target.value)}
                                className="mt-1 block w-full"
                                disabled={selectedRole?.isSystem}
                                required
                            />
                            <p className="mt-1 text-xs text-gray-500">
                                Minuscules, chiffres et tirets; cet identifiant sert dans le système.
                            </p>
                            <InputError message={errors.name} className="mt-2" />
                        </div>

                        <div className="space-y-5">
                            {permissionGroups.map((group) => (
                                <fieldset key={group.module} className="space-y-2">
                                    <legend className="font-semibold text-gray-800">
                                        {group.module}
                                    </legend>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        {group.permissions.map((permission) => (
                                            <label
                                                key={permission.name}
                                                className="flex items-start gap-2 rounded border border-gray-100 p-2 text-sm text-gray-700"
                                            >
                                                <input
                                                    type="checkbox"
                                                    checked={data.permissions.includes(permission.name)}
                                                    onChange={() => togglePermission(permission.name)}
                                                    disabled={selectedRole?.isProtected}
                                                    className="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                                />
                                                <span>{permission.label}</span>
                                            </label>
                                        ))}
                                    </div>
                                </fieldset>
                            ))}
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            {!selectedRole?.isProtected && (
                                <PrimaryButton disabled={processing}>
                                    {processing
                                        ? 'Enregistrement…'
                                        : selectedRole
                                          ? 'Enregistrer les permissions'
                                          : 'Créer le rôle'}
                                </PrimaryButton>
                            )}
                            {selectedRole && (
                                <DangerButton type="button" onClick={startCreating}>
                                    Annuler
                                </DangerButton>
                            )}
                        </div>
                    </form>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

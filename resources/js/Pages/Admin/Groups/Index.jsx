import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

export default function GroupManagement({ groups, roles, status }) {
    const [selectedGroup, setSelectedGroup] = useState(null);
    const { data, setData, post, put, processing, errors, reset, clearErrors, setError } = useForm({
        name: '',
        description: '',
        role_ids: [],
    });

    const startCreating = () => {
        setSelectedGroup(null);
        reset();
        clearErrors();
    };

    const editGroup = (group) => {
        setSelectedGroup(group);
        setData({
            name: group.name,
            description: group.description || '',
            role_ids: group.roleIds.map(Number),
        });
        clearErrors();
    };

    const submit = (event) => {
        event.preventDefault();
        const options = { preserveScroll: true, onSuccess: startCreating };

        if (selectedGroup) {
            put(route('admin.groups.update', selectedGroup.id), options);
        } else {
            post(route('admin.groups.store'), options);
        }
    };

    const toggleRole = (id) => {
        const selected = new Set(data.role_ids);
        if (selected.has(id)) {
            selected.delete(id);
        } else {
            selected.add(id);
        }
        setData('role_ids', [...selected]);
    };

    const deleteGroup = (group) => {
        if (group.memberCount > 0) {
            setError('group', 'Retirez les utilisateurs du groupe avant de le supprimer.');
            return;
        }
        if (window.confirm(`Supprimer le groupe « ${group.name} » ?`)) {
            router.delete(route('admin.groups.destroy', group.id), {
                preserveScroll: true,
                onError: (deleteErrors) => setError('group', deleteErrors.group),
            });
        }
    };

    return (
        <AuthenticatedLayout
            header={
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-xl font-semibold leading-tight text-gray-800">Groupes d’accès</h2>
                    <Link href={route('admin.dashboard')} className="text-sm text-indigo-700 underline">
                        Tableau de bord
                    </Link>
                </div>
            }
        >
            <Head title="Groupes d’accès" />
            <div className="py-8">
                <div className="mx-auto grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)] lg:px-8">
                    <section className="space-y-5 rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-gray-900">
                            {selectedGroup ? 'Modifier le groupe' : 'Créer un groupe'}
                        </h3>
                        {status && <p className="rounded-md bg-green-50 p-3 text-sm text-green-800">{status}</p>}
                        <InputError message={errors.group} />
                        <form onSubmit={submit} className="space-y-4">
                            <div>
                                <InputLabel htmlFor="group-name" value="Nom du groupe" />
                                <TextInput id="group-name" className="mt-1 block w-full" value={data.name} onChange={(event) => setData('name', event.target.value)} required />
                                <InputError message={errors.name} className="mt-2" />
                            </div>
                            <div>
                                <InputLabel htmlFor="group-description" value="Description (facultative)" />
                                <textarea id="group-description" value={data.description} onChange={(event) => setData('description', event.target.value)} rows="3" maxLength="1000" className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" />
                                <InputError message={errors.description} className="mt-2" />
                            </div>
                            <fieldset className="space-y-2">
                                <legend className="text-sm font-medium text-gray-700">Rôles hérités par les membres</legend>
                                {roles.map((role) => (
                                    <label key={role.id} className="flex items-center gap-2 text-sm text-gray-700">
                                        <input type="checkbox" checked={data.role_ids.includes(role.id)} onChange={() => toggleRole(role.id)} className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                                        {role.label}
                                    </label>
                                ))}
                                <InputError message={errors.role_ids} />
                            </fieldset>
                            <div className="flex flex-wrap gap-3">
                                <PrimaryButton disabled={processing}>
                                    {selectedGroup ? 'Enregistrer les modifications' : 'Créer le groupe'}
                                </PrimaryButton>
                                {selectedGroup && (
                                    <button type="button" onClick={startCreating} className="text-sm text-indigo-700 underline">
                                        Annuler
                                    </button>
                                )}
                            </div>
                        </form>
                    </section>

                    <section className="space-y-4 rounded-lg bg-white p-6 shadow-sm">
                        <h3 className="text-lg font-semibold text-gray-900">Groupes enregistrés</h3>
                        {groups.length === 0 ? (
                            <p className="text-sm text-gray-600">Aucun groupe d’accès.</p>
                        ) : (
                            groups.map((group) => (
                                <article key={group.id} className="space-y-2 rounded-md border border-gray-200 p-4">
                                    <div className="flex flex-wrap items-start justify-between gap-3">
                                        <div>
                                            <h4 className="font-semibold text-gray-900">{group.name}</h4>
                                            <p className="text-sm text-gray-600">{group.description || 'Aucune description'}</p>
                                        </div>
                                        <span className="text-sm text-gray-500">{group.memberCount} membre(s)</span>
                                    </div>
                                    <p className="text-sm text-gray-600">
                                        Rôles : {group.roles.map((role) => role.label).join(', ') || 'Aucun'}
                                    </p>
                                    <div className="flex gap-3">
                                        <button type="button" onClick={() => editGroup(group)} className="text-sm font-medium text-indigo-700 underline">
                                            Modifier
                                        </button>
                                        <button type="button" onClick={() => deleteGroup(group)} className="text-sm font-medium text-red-700 underline">
                                            Supprimer
                                        </button>
                                    </div>
                                </article>
                            ))
                        )}
                    </section>
                </div>
            </div>
        </AuthenticatedLayout>
    );
}

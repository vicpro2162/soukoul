import DangerButton from '@/Components/DangerButton';
import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import PrimaryButton from '@/Components/PrimaryButton';
import TextInput from '@/Components/TextInput';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout';
import { Head, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

function CatalogSection({
    title,
    description,
    idPrefix,
    fields,
    items,
    storeRoute,
    updateRoute,
    deleteRoute,
    describeItem,
}) {
    const [editingId, setEditingId] = useState(null);
    const { data, setData, post, put, errors, processing, reset } = useForm(
        Object.fromEntries(fields.map((field) => [field.name, field.defaultValue ?? ''])),
    );

    const submit = (event) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                setEditingId(null);
            },
        };

        if (editingId) {
            put(route(updateRoute, editingId), options);
        } else {
            post(route(storeRoute), options);
        }
    };

    const edit = (item) => {
        setEditingId(item.id);
        setData(
            Object.fromEntries(
                fields.map((field) => {
                    const value = item[field.name];

                    return [
                        field.name,
                        field.type === 'date' && value
                            ? String(value).slice(0, 10)
                            : (value ?? field.defaultValue ?? ''),
                    ];
                }),
            ),
        );
    };

    const cancelEdit = () => {
        reset();
        setEditingId(null);
    };

    const remove = (item) => {
        if (window.confirm(`Supprimer cet élément de « ${title} » ?`)) {
            router.delete(route(deleteRoute, item.id), { preserveScroll: true });
        }
    };

    return (
        <section className="rounded-lg bg-white p-6 shadow-sm">
            <h3 className="text-lg font-semibold text-gray-900">{title}</h3>
            {description && <p className="mt-1 text-sm text-gray-600">{description}</p>}

            <form onSubmit={submit} className="mt-4 space-y-4">
                {fields.map((field) => {
                    const id = `${idPrefix}-${field.name}`;
                    const options =
                        typeof field.options === 'function' ? field.options(editingId) : field.options;

                    if (field.type === 'checkbox') {
                        return (
                            <div key={field.name}>
                                <label htmlFor={id} className="flex items-center gap-2 text-sm text-gray-700">
                                    <input
                                        id={id}
                                        type="checkbox"
                                        checked={Boolean(data[field.name])}
                                        onChange={(event) => setData(field.name, event.target.checked)}
                                        className="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                                    />
                                    {field.label}
                                </label>
                                <InputError message={errors[field.name]} className="mt-2" />
                            </div>
                        );
                    }

                    return (
                        <div key={field.name}>
                            <InputLabel htmlFor={id} value={field.label} />
                            {field.type === 'select' ? (
                                <select
                                    id={id}
                                    value={data[field.name]}
                                    onChange={(event) => setData(field.name, event.target.value)}
                                    required
                                    className="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                                >
                                    <option value="">Choisir…</option>
                                    {options.map((option) => (
                                        <option key={option.value} value={option.value}>
                                            {option.label}
                                        </option>
                                    ))}
                                </select>
                            ) : (
                                <TextInput
                                    id={id}
                                    type={field.type ?? 'text'}
                                    value={data[field.name]}
                                    onChange={(event) => setData(field.name, event.target.value)}
                                    required
                                    maxLength={field.maxLength}
                                    min={field.min}
                                    max={field.max}
                                    step={field.step}
                                    className="mt-1 block w-full"
                                />
                            )}
                            <InputError message={errors[field.name]} className="mt-2" />
                        </div>
                    );
                })}

                <div className="flex flex-wrap gap-2">
                    <PrimaryButton disabled={processing}>
                        {editingId ? 'Enregistrer' : 'Ajouter'}
                    </PrimaryButton>
                    {editingId && (
                        <button
                            type="button"
                            onClick={cancelEdit}
                            className="rounded-md border border-gray-300 px-4 py-2 text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                        >
                            Annuler
                        </button>
                    )}
                </div>
            </form>

            <ul className="mt-6 divide-y divide-gray-200">
                {items.map((item) => (
                    <li key={item.id} className="flex flex-wrap items-center justify-between gap-3 py-3">
                        <span className="text-sm text-gray-800">{describeItem(item)}</span>
                        {(updateRoute || deleteRoute) && (
                            <div className="flex gap-2">
                                {updateRoute && (
                                    <button
                                        type="button"
                                        onClick={() => edit(item)}
                                        className="rounded-md border border-gray-300 px-3 py-1 text-sm text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                    >
                                        Modifier
                                    </button>
                                )}
                                {deleteRoute && (
                                    <DangerButton type="button" onClick={() => remove(item)}>
                                        Supprimer
                                    </DangerButton>
                                )}
                            </div>
                        )}
                    </li>
                ))}
                {items.length === 0 && (
                    <li className="py-3 text-sm text-gray-500">Aucun élément enregistré.</li>
                )}
            </ul>
        </section>
    );
}

export default function StructurePedagogique({
    academicYears,
    formations,
    rooms,
    teachingUnits: rawTeachingUnits,
    students,
    enrollments,
    professors,
    teachingAssignments,
    success,
    errors,
}) {
    const semesters = academicYears.flatMap((year) =>
        year.semesters.map((semester) => ({
            ...semester,
            academic_year_label: year.label,
        })),
    );
    const classes = formations.flatMap((formation) =>
        formation.classes.map((schoolClass) => ({
            ...schoolClass,
            formation_name: formation.name,
            default_room_label: schoolClass.default_room
                ? `${schoolClass.default_room.building} — ${schoolClass.default_room.code}`
                : 'Non définie',
        })),
    );
    const teachingUnits = rawTeachingUnits.map((teachingUnit) => {
        const classLabel = `${teachingUnit.school_class.formation.name} — ${teachingUnit.school_class.level}`;

        return {
            ...teachingUnit,
            class_label: classLabel,
            display_label: `${teachingUnit.name} — ${classLabel} — Semestre ${teachingUnit.semester_number}`,
        };
    });
    const subjects = teachingUnits.flatMap((teachingUnit) =>
        teachingUnit.subjects.map((subject) => ({
            ...subject,
            teaching_unit_label: teachingUnit.display_label,
        })),
    );

    return (
        <AuthenticatedLayout
            header={
                <h2 className="text-xl font-semibold leading-tight text-gray-800">
                    Structure pédagogique
                </h2>
            }
        >
            <Head title="Structure pédagogique" />

            <main className="py-8">
                <div className="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                    {success && (
                        <p role="status" className="rounded-md bg-green-50 p-3 text-sm text-green-800">
                            {success}
                        </p>
                    )}
                    {errors.catalog && (
                        <p role="alert" className="rounded-md bg-red-50 p-3 text-sm text-red-800">
                            {errors.catalog}
                        </p>
                    )}

                    <CatalogSection
                        title="Salles"
                        idPrefix="room"
                        fields={[
                            { name: 'building', label: 'Bâtiment', maxLength: 100 },
                            { name: 'code', label: 'Code de la salle', maxLength: 50 },
                            {
                                name: 'type',
                                label: 'Type de local',
                                type: 'select',
                                options: [
                                    { value: 'salle', label: 'Salle' },
                                    { value: 'laboratoire', label: 'Laboratoire' },
                                ],
                            },
                        ]}
                        items={rooms}
                        storeRoute="academic-structure.rooms.store"
                        updateRoute="academic-structure.rooms.update"
                        deleteRoute="academic-structure.rooms.destroy"
                        describeItem={(room) =>
                            `${room.building} — ${room.code} (${room.type === 'laboratoire' ? 'Laboratoire' : 'Salle'})`
                        }
                    />

                    <CatalogSection
                        title="Années académiques"
                        idPrefix="academic-year"
                        fields={[
                            { name: 'label', label: 'Libellé', maxLength: 20 },
                            { name: 'start_date', label: 'Date de début', type: 'date' },
                            { name: 'end_date', label: 'Date de fin', type: 'date' },
                        ]}
                        items={academicYears}
                        storeRoute="academic-structure.years.store"
                        updateRoute="academic-structure.years.update"
                        deleteRoute="academic-structure.years.destroy"
                        describeItem={(year) => `${year.label} — ${year.start_date} au ${year.end_date}`}
                    />

                    <CatalogSection
                        title="Semestres"
                        idPrefix="semester"
                        fields={[
                            {
                                name: 'academic_year_id',
                                label: 'Année académique',
                                type: 'select',
                                options: academicYears.map((year) => ({
                                    value: year.id,
                                    label: year.label,
                                })),
                            },
                            {
                                name: 'number',
                                label: 'Numéro',
                                type: 'select',
                                defaultValue: 1,
                                options: [
                                    { value: 1, label: 'Semestre 1' },
                                    { value: 2, label: 'Semestre 2' },
                                ],
                            },
                            { name: 'start_date', label: 'Date de début', type: 'date' },
                            { name: 'end_date', label: 'Date de fin', type: 'date' },
                        ]}
                        items={semesters}
                        storeRoute="academic-structure.semesters.store"
                        updateRoute="academic-structure.semesters.update"
                        deleteRoute="academic-structure.semesters.destroy"
                        describeItem={(semester) =>
                            `Semestre ${semester.number} — ${semester.academic_year_label} (${semester.start_date} au ${semester.end_date})`
                        }
                    />

                    <CatalogSection
                        title="Formations"
                        idPrefix="formation"
                        fields={[
                            { name: 'name', label: 'Nom', maxLength: 255 },
                            {
                                name: 'is_published',
                                label: 'Formation publiée',
                                type: 'checkbox',
                                defaultValue: false,
                            },
                        ]}
                        items={formations}
                        storeRoute="academic-structure.formations.store"
                        updateRoute="academic-structure.formations.update"
                        deleteRoute="academic-structure.formations.destroy"
                        describeItem={(formation) =>
                            `${formation.name} — ${formation.is_published ? 'Publiée' : 'Brouillon'}`
                        }
                    />

                    <CatalogSection
                        title="Classes / niveaux"
                        idPrefix="school-class"
                        fields={[
                            {
                                name: 'formation_id',
                                label: 'Formation',
                                type: 'select',
                                options: formations.map((formation) => ({
                                    value: formation.id,
                                    label: formation.name,
                                })),
                            },
                            { name: 'level', label: 'Niveau / libellé', maxLength: 100 },
                            {
                                name: 'default_room_id',
                                label: 'Salle par défaut',
                                type: 'select',
                                options: rooms.map((room) => ({
                                    value: room.id,
                                    label: `${room.building} — ${room.code} (${room.type === 'laboratoire' ? 'Laboratoire' : 'Salle'})`,
                                })),
                            },
                            {
                                name: 'is_published',
                                label: 'Classe publiée',
                                type: 'checkbox',
                                defaultValue: false,
                            },
                        ]}
                        items={classes}
                        storeRoute="academic-structure.classes.store"
                        updateRoute="academic-structure.classes.update"
                        deleteRoute="academic-structure.classes.destroy"
                        describeItem={(schoolClass) =>
                            `${schoolClass.formation_name} — ${schoolClass.level} — Salle par défaut : ${schoolClass.default_room_label} (${schoolClass.is_published ? 'Publiée' : 'Brouillon'})`
                        }
                    />

                    <CatalogSection
                        title="Inscriptions annuelles aux classes"
                        description={`${students.length === 0 ? 'Aucun étudiant issu d’une admission n’est encore disponible. ' : ''}Chaque étudiant peut avoir une inscription par année académique. Les frais d’inscription et de réinscription seront gérés dans le module Finances.`}
                        idPrefix="enrollment"
                        fields={[
                            {
                                name: 'student_id',
                                label: 'Étudiant',
                                type: 'select',
                                options: students.map((student) => ({
                                    value: student.id,
                                    label: `${student.student_number} — ${student.name}`,
                                })),
                            },
                            {
                                name: 'academic_year_id',
                                label: 'Année académique',
                                type: 'select',
                                options: academicYears.map((year) => ({
                                    value: year.id,
                                    label: year.label,
                                })),
                            },
                            {
                                name: 'school_class_id',
                                label: 'Classe / niveau',
                                type: 'select',
                                options: classes.map((schoolClass) => ({
                                    value: schoolClass.id,
                                    label: `${schoolClass.formation_name} — ${schoolClass.level}`,
                                })),
                            },
                        ]}
                        items={enrollments}
                        storeRoute="academic-structure.enrollments.store"
                        describeItem={(enrollment) =>
                            `${enrollment.student_number} — ${enrollment.student_name} — ${enrollment.class_name} — ${enrollment.academic_year} (inscrit le ${enrollment.enrolled_at})`
                        }
                    />

                    <CatalogSection
                        title="Unités d’enseignement"
                        idPrefix="teaching-unit"
                        fields={[
                            {
                                name: 'school_class_id',
                                label: 'Classe / niveau',
                                type: 'select',
                                options: classes.map((schoolClass) => ({
                                    value: schoolClass.id,
                                    label: `${schoolClass.formation_name} — ${schoolClass.level}`,
                                })),
                            },
                            { name: 'name', label: 'Nom de l’UE', maxLength: 255 },
                            { name: 'credits', label: 'Crédits', type: 'number', min: 1, step: 1 },
                            {
                                name: 'semester_number',
                                label: 'Semestre du parcours',
                                type: 'number',
                                min: 1,
                                max: 6,
                                step: 1,
                            },
                        ]}
                        items={teachingUnits}
                        storeRoute="academic-structure.teaching-units.store"
                        updateRoute="academic-structure.teaching-units.update"
                        deleteRoute="academic-structure.teaching-units.destroy"
                        describeItem={(teachingUnit) =>
                            `${teachingUnit.name} — ${teachingUnit.class_label} — Semestre ${teachingUnit.semester_number} — ${teachingUnit.credits} crédit(s)`
                        }
                    />

                    <CatalogSection
                        title="Matières"
                        idPrefix="subject"
                        fields={[
                            {
                                name: 'teaching_unit_id',
                                label: 'Unité d’enseignement',
                                type: 'select',
                                options: teachingUnits.map((teachingUnit) => ({
                                    value: teachingUnit.id,
                                    label: teachingUnit.display_label,
                                })),
                            },
                            { name: 'name', label: 'Nom de la matière', maxLength: 255 },
                            {
                                name: 'coefficient',
                                label: 'Coefficient (maximum 2 décimales)',
                                type: 'number',
                                min: 0.01,
                                max: 99.99,
                                step: 0.01,
                            },
                        ]}
                        items={subjects}
                        storeRoute="academic-structure.subjects.store"
                        updateRoute="academic-structure.subjects.update"
                        deleteRoute="academic-structure.subjects.destroy"
                        describeItem={(subject) =>
                            `${subject.name} — ${subject.teaching_unit_label} — Coefficient ${subject.coefficient}`
                        }
                    />

                    <CatalogSection
                        title="Affectations aux professeurs"
                        description={`${professors.length === 0 ? 'Aucun compte actif avec le rôle Professeur n’est disponible. ' : ''}Une matière d’une classe possède un seul professeur affecté; cette affectation peut être modifiée.`}
                        idPrefix="teaching-assignment"
                        fields={[
                            {
                                name: 'subject_id',
                                label: 'Matière / classe',
                                type: 'select',
                                options: (editingId) =>
                                    subjects
                                        .filter((subject) =>
                                            teachingAssignments.every(
                                                (assignment) =>
                                                    assignment.subject_id !== subject.id ||
                                                    assignment.id === editingId,
                                            ),
                                        )
                                        .map((subject) => ({
                                            value: subject.id,
                                            label: `${subject.name} — ${subject.teaching_unit_label}`,
                                        })),
                            },
                            {
                                name: 'professor_id',
                                label: 'Professeur',
                                type: 'select',
                                options: professors.map((professor) => ({
                                    value: professor.id,
                                    label: professor.name,
                                })),
                            },
                        ]}
                        items={teachingAssignments}
                        storeRoute="academic-structure.teaching-assignments.store"
                        updateRoute="academic-structure.teaching-assignments.update"
                        deleteRoute="academic-structure.teaching-assignments.destroy"
                        describeItem={(assignment) =>
                            `${assignment.subject_label} — ${assignment.class_label} — Professeur : ${assignment.professor_name}`
                        }
                    />
                </div>
            </main>
        </AuthenticatedLayout>
    );
}

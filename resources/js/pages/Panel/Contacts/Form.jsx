import { Head, Link, useForm } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

const copy = {
    client: {
        createTitle: 'Novo cliente',
        editTitle: 'Editar cliente',
        path: '/painel/clientes',
    },
    lead: {
        createTitle: 'Novo interessado',
        editTitle: 'Editar interessado',
        path: '/painel/interessados',
    },
};

export default function Form({ kind, record, origins, properties, lockedPropertyCount = 0 }) {
    const text = copy[kind];
    const { data, setData, post, put, processing, errors } = useForm({
        name: record?.name ?? '',
        phone: record?.phone ?? '',
        whatsapp: record?.whatsapp ?? '',
        email: record?.email ?? '',
        origin: record?.origin ?? 'telefone',
        price_min: record?.price_min ?? '',
        price_max: record?.price_max ?? '',
        notes: record?.notes ?? '',
        property_ids: record?.property_ids ?? [],
    });

    function submit(event) {
        event.preventDefault();

        if (record) {
            put(`${text.path}/${record.id}`);
            return;
        }

        post(text.path);
    }

    function toggleProperty(id) {
        setData('property_ids', data.property_ids.includes(id)
            ? data.property_ids.filter((current) => current !== id)
            : [...data.property_ids, id]);
    }

    const propertyError = errors.property_ids
        || Object.entries(errors).find(([key]) => key.startsWith('property_ids'))?.[1];

    return (
        <PanelLayout>
            <Head title={record ? text.editTitle : text.createTitle} />
            <div className="flex items-center justify-between gap-4">
                <h1 className="text-3xl font-semibold tracking-tight">{record ? text.editTitle : text.createTitle}</h1>
                <Link href={record ? `${text.path}/${record.id}` : text.path} className="text-sm font-semibold text-[#5c675f]">
                    Cancelar
                </Link>
            </div>

            {record?.message && (
                <p className="mt-6 whitespace-pre-wrap rounded-xl bg-white px-4 py-3 text-sm leading-relaxed">{record.message}</p>
            )}

            <form onSubmit={submit} className="mt-6 max-w-2xl space-y-4">
                <Field label="Nome" error={errors.name} required>
                    <input id="name" value={data.name} onChange={(event) => setData('name', event.target.value)} className={fieldClass} />
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Telefone" error={errors.phone} required>
                        <input id="phone" value={data.phone} onChange={(event) => setData('phone', event.target.value)} inputMode="tel" className={fieldClass} />
                    </Field>
                    <Field label="WhatsApp" error={errors.whatsapp}>
                        <input id="whatsapp" value={data.whatsapp} onChange={(event) => setData('whatsapp', event.target.value)} inputMode="tel" className={fieldClass} />
                    </Field>
                </div>
                <Field label="E-mail" error={errors.email}>
                    <input id="email" type="email" value={data.email} onChange={(event) => setData('email', event.target.value)} className={fieldClass} />
                </Field>
                <Field label="Origem" error={errors.origin} required>
                    <select id="origin" value={data.origin} onChange={(event) => setData('origin', event.target.value)} className={fieldClass}>
                        {origins.map((origin) => <option key={origin.value} value={origin.value}>{origin.label}</option>)}
                    </select>
                </Field>
                <div className="grid gap-4 sm:grid-cols-2">
                    <Field label="Valor mínimo" error={errors.price_min}>
                        <input id="price_min" value={data.price_min} onChange={(event) => setData('price_min', event.target.value)} inputMode="decimal" className={fieldClass} />
                    </Field>
                    <Field label="Valor máximo" error={errors.price_max}>
                        <input id="price_max" value={data.price_max} onChange={(event) => setData('price_max', event.target.value)} inputMode="decimal" className={fieldClass} />
                    </Field>
                </div>
                <Field label="Observações" error={errors.notes}>
                    <textarea id="notes" rows="4" value={data.notes} onChange={(event) => setData('notes', event.target.value)} className={fieldClass} />
                </Field>

                {kind === 'lead' && (
                    <fieldset>
                        <legend className="text-sm font-semibold">Imóveis de interesse</legend>
                        {properties.length === 0 ? (
                            <p className="mt-2 text-sm text-[#5c675f]">Nenhum imóvel cadastrado.</p>
                        ) : (
                            <ul className="mt-2 max-h-64 space-y-2 overflow-y-auto rounded-xl bg-white p-3">
                                {properties.map((property) => (
                                    <li key={property.id}>
                                        <label className="flex items-start gap-2 text-sm">
                                            <input
                                                type="checkbox"
                                                checked={data.property_ids.includes(property.id)}
                                                onChange={() => toggleProperty(property.id)}
                                                className="mt-1"
                                            />
                                            <span>
                                                <span className="font-semibold">{property.code}</span>
                                                <span className="text-[#5c675f]"> · {property.title} · {property.city}</span>
                                            </span>
                                        </label>
                                    </li>
                                ))}
                            </ul>
                        )}
                        {lockedPropertyCount > 0 && (
                            <p className="mt-2 text-sm text-[#5c675f]">
                                {lockedPropertyCount === 1
                                    ? 'Há 1 imóvel de outra carteira que permanece vinculado.'
                                    : `Há ${lockedPropertyCount} imóveis de outra carteira que permanecem vinculados.`}
                            </p>
                        )}
                        {propertyError && <p className="mt-1 text-sm text-[#8d3a32]">{propertyError}</p>}
                    </fieldset>
                )}

                <button type="submit" disabled={processing} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                    {processing ? 'Salvando...' : 'Salvar'}
                </button>
            </form>
        </PanelLayout>
    );
}

function Field({ label, error, required = false, children }) {
    return (
        <div>
            <label htmlFor={children.props.id} className="text-sm font-semibold">
                {label}{required ? ' *' : ''}
            </label>
            {children}
            {error && <p className="mt-1 text-sm text-[#8d3a32]">{error}</p>}
        </div>
    );
}

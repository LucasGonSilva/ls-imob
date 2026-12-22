import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Form({ property, options }) {
    const editing = property !== null;
    const { data, setData, post, processing, errors, transform } = useForm({
        code: property?.code ?? '',
        title: property?.title ?? '',
        description: property?.description ?? '',
        category: property?.category ?? 'casa',
        purpose: property?.purpose ?? 'venda',
        availability: property?.availability ?? 'disponivel',
        sale_price: property?.sale_price ?? '',
        rent_price: property?.rent_price ?? '',
        address: property?.address ?? '',
        neighborhood: property?.neighborhood ?? '',
        city: property?.city ?? '',
        state: property?.state ?? '',
        is_published: property?.is_published ?? false,
        is_featured: property?.is_featured ?? false,
        details: property?.details ?? {},
        features: property?.features ?? [],
        new_features: '',
        images: [],
        user_id: property?.user_id ?? '',
        share_ids: property?.share_ids ?? [],
    });
    const [gallery, setGallery] = useState(property?.images ?? []);
    const [removed, setRemoved] = useState([]);
    const [previews, setPreviews] = useState([]);

    const category = options.categories.find((item) => item.value === data.category);
    const purpose = options.purposes.find((item) => item.value === data.purpose);
    const imageError = errors.images ?? Object.entries(errors).find(([key]) => key.startsWith('images.'))?.[1];

    function submit(event) {
        event.preventDefault();
        transform((form) => {
            const payload = {
                ...form,
                image_order: gallery.map((image) => image.id),
                cover_image_id: gallery.find((image) => image.is_cover)?.id ?? '',
                remove_image_ids: removed,
                ...(editing ? { _method: 'put' } : {}),
            };

            if (!options.canShare) {
                delete payload.share_ids;
            } else if (payload.share_ids.length === 0) {
                payload.share_ids = [''];
            }

            return payload;
        });
        post(editing ? `/painel/imoveis/${property.id}` : '/painel/imoveis', { forceFormData: true });
    }

    function changeCategory(value) {
        const next = options.categories.find((item) => item.value === value);
        const allowed = new Set((next?.fields ?? []).map((field) => field.key));

        setData((current) => ({
            ...current,
            category: value,
            details: Object.fromEntries(Object.entries(current.details).filter(([key]) => allowed.has(key))),
        }));
    }

    function changePurpose(value) {
        const next = options.purposes.find((item) => item.value === value);

        setData((current) => ({
            ...current,
            purpose: value,
            sale_price: next?.sale ? current.sale_price : '',
            rent_price: next?.rent ? current.rent_price : '',
        }));
    }

    function changeFiles(event) {
        const files = Array.from(event.target.files ?? []);
        previews.forEach((preview) => URL.revokeObjectURL(preview.url));
        setData('images', files);
        setPreviews(files.map((file) => ({ name: file.name, url: URL.createObjectURL(file) })));
    }

    function toggleFeature(name) {
        setData((current) => ({
            ...current,
            features: current.features.includes(name)
                ? current.features.filter((item) => item !== name)
                : [...current.features, name],
        }));
    }

    function moveImage(index, direction) {
        setGallery((current) => {
            const target = index + direction;
            if (target < 0 || target >= current.length) {
                return current;
            }

            const next = [...current];
            [next[index], next[target]] = [next[target], next[index]];

            return next;
        });
    }

    function chooseCover(id) {
        setGallery((current) => current.map((image) => ({ ...image, is_cover: image.id === id })));
    }

    function removeImage(id) {
        setGallery((current) => {
            const next = current.filter((image) => image.id !== id);
            if (next.length > 0 && !next.some((image) => image.is_cover)) {
                next[0] = { ...next[0], is_cover: true };
            }

            return next;
        });
        setRemoved((current) => [...current, id]);
    }

    return (
        <PanelLayout>
            <Head title={editing ? 'Editar imóvel' : 'Novo imóvel'} />
            <div className="flex items-center justify-between gap-4">
                <h1 className="text-3xl font-semibold tracking-tight">{editing ? 'Editar imóvel' : 'Novo imóvel'}</h1>
                <Link href={editing ? `/painel/imoveis/${property.id}` : '/painel/imoveis'} className="text-sm font-semibold text-[#5c675f]">
                    Cancelar
                </Link>
            </div>

            <form onSubmit={submit} className="mt-6 space-y-8">
                {Object.keys(errors).length > 0 && (
                    <p className="rounded-lg bg-white px-4 py-3 text-sm text-[#8d3a32]">Revise os campos destacados antes de salvar.</p>
                )}

                <section className="grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2">
                    <Field label="Código" error={errors.code}>
                        <input id="code" value={data.code} onChange={(event) => setData('code', event.target.value)} className={fieldClass} />
                    </Field>
                    <Field label="Título" error={errors.title}>
                        <input id="title" value={data.title} onChange={(event) => setData('title', event.target.value)} className={fieldClass} />
                    </Field>
                    <Field label="Categoria" error={errors.category}>
                        <select id="category" value={data.category} onChange={(event) => changeCategory(event.target.value)} className={fieldClass}>
                            {options.categories.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                        </select>
                    </Field>
                    <Field label="Finalidade" error={errors.purpose}>
                        <select id="purpose" value={data.purpose} onChange={(event) => changePurpose(event.target.value)} className={fieldClass}>
                            {options.purposes.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                        </select>
                    </Field>
                    <div className="sm:col-span-2">
                        <Field label="Descrição" error={errors.description}>
                            <textarea id="description" rows="5" value={data.description} onChange={(event) => setData('description', event.target.value)} className={fieldClass} />
                        </Field>
                    </div>
                </section>

                <section className="grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2">
                    {purpose?.sale && (
                        <Field label="Valor de venda" error={errors.sale_price}>
                            <input id="sale_price" inputMode="decimal" value={data.sale_price} onChange={(event) => setData('sale_price', event.target.value)} className={fieldClass} />
                        </Field>
                    )}
                    {purpose?.rent && (
                        <Field label="Valor de aluguel" error={errors.rent_price}>
                            <input id="rent_price" inputMode="decimal" value={data.rent_price} onChange={(event) => setData('rent_price', event.target.value)} className={fieldClass} />
                        </Field>
                    )}
                    <Field label="Disponibilidade" error={errors.availability}>
                        <select id="availability" value={data.availability} onChange={(event) => setData('availability', event.target.value)} className={fieldClass}>
                            {options.availabilities.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                        </select>
                    </Field>
                </section>

                <section className="grid gap-4 rounded-xl bg-white p-5 sm:grid-cols-2">
                    <div className="sm:col-span-2">
                        <Field label="Endereço" error={errors.address}>
                            <input id="address" value={data.address} onChange={(event) => setData('address', event.target.value)} className={fieldClass} />
                        </Field>
                    </div>
                    <Field label="Bairro ou região" error={errors.neighborhood}>
                        <input id="neighborhood" value={data.neighborhood} onChange={(event) => setData('neighborhood', event.target.value)} className={fieldClass} />
                    </Field>
                    <Field label="Cidade" error={errors.city}>
                        <input id="city" value={data.city} onChange={(event) => setData('city', event.target.value)} className={fieldClass} />
                    </Field>
                    <Field label="Estado" error={errors.state}>
                        <select id="state" value={data.state} onChange={(event) => setData('state', event.target.value)} className={fieldClass}>
                            <option value="">Selecione</option>
                            {options.states.map((item) => <option key={item.value} value={item.value}>{item.label}</option>)}
                        </select>
                    </Field>
                </section>

                <section className="rounded-xl bg-white p-5">
                    <h2 className="font-semibold">Dados da categoria</h2>
                    <p className="mt-1 text-sm text-[#5c675f]">Terreno não pede quartos, suítes ou área construída. Casa e apartamento pedem quartos e banheiros.</p>
                    <div className="mt-4 grid gap-4 sm:grid-cols-2">
                        {category?.fields.map((field) => (
                            <Field key={field.key} label={field.label} required={field.required} error={errors[`details.${field.key}`]}>
                                <input
                                    id={`details-${field.key}`}
                                    inputMode={field.decimal ? 'decimal' : 'numeric'}
                                    value={data.details[field.key] ?? ''}
                                    onChange={(event) => setData((current) => ({
                                        ...current,
                                        details: { ...current.details, [field.key]: event.target.value },
                                    }))}
                                    className={fieldClass}
                                />
                            </Field>
                        ))}
                    </div>
                </section>

                <section className="rounded-xl bg-white p-5">
                    <h2 className="font-semibold">Características</h2>
                    {options.features.length > 0 && (
                        <div className="mt-4 flex flex-wrap gap-3">
                            {options.features.map((name) => (
                                <label key={name} className="flex items-center gap-2 text-sm">
                                    <input type="checkbox" checked={data.features.includes(name)} onChange={() => toggleFeature(name)} />
                                    {name}
                                </label>
                            ))}
                        </div>
                    )}
                    <div className="mt-4 max-w-xl">
                        <Field label="Novas características" error={errors.features}>
                            <input
                                id="new_features"
                                value={data.new_features}
                                onChange={(event) => setData('new_features', event.target.value)}
                                placeholder="Piscina, churrasqueira"
                                className={fieldClass}
                            />
                        </Field>
                    </div>
                </section>

                <section className="rounded-xl bg-white p-5">
                    <h2 className="font-semibold">Fotos</h2>
                    <p className="mt-1 text-sm text-[#5c675f]">Até 20 fotos, com no máximo 12 MB cada. JPG, PNG ou WebP.</p>
                    {gallery.length > 0 && (
                        <ul className="mt-4 grid gap-3 sm:grid-cols-2">
                            {gallery.map((image, index) => (
                                <li key={image.id} className="flex gap-3 rounded-lg border border-[#e4e0d8] p-2">
                                    <img src={image.url} alt={image.name} className="h-20 w-24 rounded object-cover" />
                                    <div className="flex flex-wrap items-center gap-2 text-sm">
                                        {image.is_cover && <span className="font-semibold text-[#1d738c]">Capa</span>}
                                        <button type="button" onClick={() => chooseCover(image.id)}>Definir capa</button>
                                        <button type="button" onClick={() => moveImage(index, -1)} disabled={index === 0}>Subir</button>
                                        <button type="button" onClick={() => moveImage(index, 1)} disabled={index === gallery.length - 1}>Descer</button>
                                        <button type="button" onClick={() => removeImage(image.id)} className="text-[#8d3a32]">Remover</button>
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="mt-4">
                        <label htmlFor="images" className="text-sm font-semibold">Adicionar fotos</label>
                        <input id="images" type="file" accept="image/jpeg,image/png,image/webp" multiple onChange={changeFiles} className="mt-1 block w-full text-sm" />
                        {imageError && <p className="mt-1 text-sm text-[#8d3a32]">{imageError}</p>}
                    </div>
                    {previews.length > 0 && (
                        <ul className="mt-3 flex flex-wrap gap-2">
                            {previews.map((preview) => (
                                <li key={preview.url}><img src={preview.url} alt={preview.name} className="h-16 w-20 rounded object-cover" /></li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="rounded-xl border border-[#e4e0d8] bg-white p-4">
                    <h2 className="text-base font-semibold">Carteira</h2>
                    {options.canAssign ? (
                        <Field label="Responsável" error={errors.user_id}>
                            <select
                                id="user_id"
                                value={data.user_id ?? ''}
                                onChange={(event) => {
                                    const value = event.target.value;
                                    setData({
                                        ...data,
                                        user_id: value,
                                        share_ids: data.share_ids.filter((id) => String(id) !== String(value)),
                                    });
                                }}
                                className={fieldClass}
                            >
                                <option value="">Acervo do escritório</option>
                                {options.brokers.map((broker) => (
                                    <option key={broker.id} value={broker.id}>{broker.name}</option>
                                ))}
                            </select>
                        </Field>
                    ) : (
                        <p className="mt-2 text-sm text-[#5c675f]">Responsável: {options.responsibleLabel}</p>
                    )}
                    {options.canShare && (
                        <fieldset className="mt-4">
                            <legend className="text-sm font-semibold">Compartilhar com</legend>
                            <ul className="mt-2 max-h-40 space-y-2 overflow-y-auto">
                                {options.brokers
                                    .filter((broker) => String(broker.id) !== String(data.user_id))
                                    .map((broker) => (
                                        <li key={broker.id}>
                                            <label className="flex items-center gap-2 text-sm">
                                                <input
                                                    type="checkbox"
                                                    checked={data.share_ids.some((id) => String(id) === String(broker.id))}
                                                    onChange={() => {
                                                        const selected = data.share_ids.some((id) => String(id) === String(broker.id));
                                                        setData('share_ids', selected
                                                            ? data.share_ids.filter((id) => String(id) !== String(broker.id))
                                                            : [...data.share_ids, broker.id]);
                                                    }}
                                                />
                                                {broker.name}
                                            </label>
                                        </li>
                                    ))}
                            </ul>
                            {(errors.share_ids ?? Object.entries(errors).find(([key]) => key.startsWith('share_ids.'))?.[1]) && (
                                <p className="mt-1 text-sm text-[#8d3a32]">
                                    {errors.share_ids ?? Object.entries(errors).find(([key]) => key.startsWith('share_ids.'))?.[1]}
                                </p>
                            )}
                        </fieldset>
                    )}
                </section>

                <section className="flex flex-wrap gap-6">
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={data.is_published} onChange={(event) => setData('is_published', event.target.checked)} />
                        Publicado no site
                    </label>
                    <label className="flex items-center gap-2 text-sm">
                        <input type="checkbox" checked={data.is_featured} onChange={(event) => setData('is_featured', event.target.checked)} />
                        Destaque
                    </label>
                </section>

                <button type="submit" disabled={processing} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                    {processing ? 'Salvando...' : 'Salvar imóvel'}
                </button>
            </form>
        </PanelLayout>
    );
}

function Field({ label, error, required = false, children }) {
    const id = children?.props?.id;

    return (
        <div>
            <label htmlFor={id} className="text-sm font-semibold">
                {label}{required ? ' *' : ''}
            </label>
            {children}
            {error && <p className="mt-1 text-sm text-[#8d3a32]">{error}</p>}
        </div>
    );
}

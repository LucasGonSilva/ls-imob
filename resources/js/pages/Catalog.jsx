import { router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '../Components/EmptyState';
import PropertyCard from '../Components/PropertyCard';
import Seo from '../Components/Seo';
import PublicLayout from '../Layouts/PublicLayout';

export default function Catalog({ filters, categories, purposes, cities, properties, url }) {
    const { errors } = usePage().props;
    const [form, setForm] = useState(filters);

    function update(key, value) {
        setForm((current) => ({ ...current, [key]: value }));
    }

    function search(event) {
        event.preventDefault();
        const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value !== null));
        router.get('/imoveis', query, { preserveState: true, replace: true });
    }

    const hasFilters = Object.values(filters).some((value) => value !== '' && value !== null);

    return (
        <PublicLayout>
            <Seo
                title="Imóveis"
                description="Catálogo de casas, apartamentos, terrenos e propriedades rurais publicados por Sidney Santos."
                url={url}
            />
            <h1 className="text-3xl font-semibold tracking-tight">Imóveis</h1>
            <p className="mt-2 text-sm text-[#5c675f]">
                {properties.total === 1 ? '1 imóvel disponível' : `${properties.total} imóveis disponíveis`}
            </p>

            <form onSubmit={search} className="mt-6 grid gap-3 rounded-xl bg-white p-4 sm:grid-cols-2 lg:grid-cols-3">
                <label className="text-sm font-semibold sm:col-span-2 lg:col-span-3">
                    Busca
                    <input value={form.q} onChange={(event) => update('q', event.target.value)} placeholder="Código, título, cidade ou bairro" className="mt-1 w-full rounded-lg border border-[#e4e0d8] px-3 py-2 font-normal outline-none focus:border-[#1d738c]" />
                </label>
                <Select label="Categoria" value={form.category} onChange={(value) => update('category', value)} options={categories} />
                <Select label="Finalidade" value={form.purpose} onChange={(value) => update('purpose', value)} options={purposes} />
                <label className="text-sm font-semibold">
                    Cidade
                    <select value={form.city} onChange={(event) => update('city', event.target.value)} className="mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 font-normal outline-none focus:border-[#1d738c]">
                        <option value="">Todas</option>
                        {cities.map((city) => <option key={city} value={city}>{city}</option>)}
                    </select>
                </label>
                <label className="text-sm font-semibold">
                    Valor mínimo
                    <input value={form.price_min} onChange={(event) => update('price_min', event.target.value)} inputMode="decimal" className="mt-1 w-full rounded-lg border border-[#e4e0d8] px-3 py-2 font-normal outline-none focus:border-[#1d738c]" />
                    {errors.price_min && <span className="mt-1 block font-normal text-[#8d3a32]">{errors.price_min}</span>}
                </label>
                <label className="text-sm font-semibold">
                    Valor máximo
                    <input value={form.price_max} onChange={(event) => update('price_max', event.target.value)} inputMode="decimal" className="mt-1 w-full rounded-lg border border-[#e4e0d8] px-3 py-2 font-normal outline-none focus:border-[#1d738c]" />
                    {errors.price_max && <span className="mt-1 block font-normal text-[#8d3a32]">{errors.price_max}</span>}
                </label>
                <div className="flex items-end gap-3">
                    <button type="submit" className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">Filtrar</button>
                    {hasFilters && <a href="/imoveis" className="py-2 text-sm font-semibold text-[#5c675f]">Limpar</a>}
                </div>
            </form>

            {properties.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState
                        title={hasFilters ? 'Nenhum imóvel encontrado' : 'Nenhum imóvel publicado'}
                        text={hasFilters
                            ? 'Tente outra cidade, categoria ou faixa de valor.'
                            : 'Quando um imóvel for publicado no painel, ele aparece neste catálogo.'}
                    />
                </div>
            ) : (
                <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    {properties.data.map((property) => <PropertyCard key={property.slug} property={property} />)}
                </div>
            )}

            {(properties.prev_page_url || properties.next_page_url) && (
                <div className="mt-6 flex justify-between text-sm font-semibold">
                    {properties.prev_page_url ? <a href={properties.prev_page_url}>Anterior</a> : <span />}
                    {properties.next_page_url && <a href={properties.next_page_url}>Próxima</a>}
                </div>
            )}
        </PublicLayout>
    );
}

function Select({ label, value, onChange, options }) {
    return (
        <label className="text-sm font-semibold">
            {label}
            <select value={value} onChange={(event) => onChange(event.target.value)} className="mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 font-normal outline-none focus:border-[#1d738c]">
                <option value="">Todas</option>
                {options.map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
            </select>
        </label>
    );
}

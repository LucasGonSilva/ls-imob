import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '../../../Components/EmptyState';
import PanelLayout from '../../../Layouts/PanelLayout';

export default function Index({ filters, properties }) {
    const [query, setQuery] = useState(filters.q ?? '');

    function search(event) {
        event.preventDefault();
        router.get('/painel/imoveis', { q: query }, { preserveState: true, replace: true });
    }

    return (
        <PanelLayout>
            <Head title="Imóveis" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">Imóveis</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">
                        {properties.total === 1 ? '1 imóvel' : `${properties.total} imóveis`}
                    </p>
                </div>
                <Link href="/painel/imoveis/create" className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                    Novo imóvel
                </Link>
            </div>

            <form onSubmit={search} className="mt-6 flex flex-col gap-2 sm:flex-row">
                <label className="sr-only" htmlFor="q">Buscar imóvel</label>
                <input
                    id="q"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder="Código, título, cidade ou bairro"
                    className="w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]"
                />
                <button type="submit" className="rounded-lg border border-[#1d738c] px-4 py-2 text-sm font-semibold text-[#1d738c]">
                    Buscar
                </button>
                {filters.q && (
                    <Link href="/painel/imoveis" className="px-2 py-2 text-sm font-semibold text-[#5c675f]">
                        Limpar
                    </Link>
                )}
            </form>

            {properties.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState
                        title={filters.q ? 'Nenhum imóvel encontrado' : 'Nenhum imóvel cadastrado'}
                        text={filters.q
                            ? 'Tente outro código, título, cidade ou bairro.'
                            : 'Cadastre o primeiro imóvel para começar a organizar a carteira.'}
                    />
                </div>
            ) : (
                <ul className="mt-6 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                    {properties.data.map((property) => (
                        <li key={property.id}>
                            <Link href={`/painel/imoveis/${property.id}`} className="flex gap-4 px-4 py-4 hover:bg-[#fbfaf7]">
                                {property.coverUrl ? (
                                    <img src={property.coverUrl} alt="" className="h-20 w-28 shrink-0 rounded-lg object-cover" />
                                ) : (
                                    <span className="flex h-20 w-28 shrink-0 items-center justify-center rounded-lg bg-[#f7f5f1] text-xs text-[#5c675f]">
                                        Sem foto
                                    </span>
                                )}
                                <span className="min-w-0">
                                    <span className="block text-xs font-semibold tracking-wide text-[#1d738c] uppercase">
                                        {property.code} · {property.category}
                                    </span>
                                    <span className="mt-1 block truncate text-base font-semibold">{property.title}</span>
                                    <span className="mt-1 block text-sm text-[#5c675f]">
                                        {property.neighborhood}, {property.city} · {property.priceLabel}
                                    </span>
                                    <span className="mt-1 block text-sm text-[#5c675f]">{property.responsible}</span>
                                    <span className="mt-2 flex flex-wrap gap-2 text-xs">
                                        <span className="rounded-full bg-[#f7f5f1] px-2 py-1">{property.isPublished ? 'Publicado' : 'Rascunho'}</span>
                                        <span className="rounded-full bg-[#f7f5f1] px-2 py-1">{property.availability}</span>
                                        {property.isFeatured && <span className="rounded-full bg-[#f7f5f1] px-2 py-1">Destaque</span>}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {(properties.prev_page_url || properties.next_page_url) && (
                <div className="mt-4 flex justify-between text-sm font-semibold">
                    {properties.prev_page_url ? (
                        <Link href={properties.prev_page_url}>Anterior</Link>
                    ) : <span />}
                    {properties.next_page_url && <Link href={properties.next_page_url}>Próxima</Link>}
                </div>
            )}
        </PanelLayout>
    );
}

import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '../../../Components/EmptyState';
import PanelLayout from '../../../Layouts/PanelLayout';

const copy = {
    client: {
        title: 'Clientes',
        singular: 'cliente',
        plural: 'clientes',
        create: 'Novo cliente',
        path: '/painel/clientes',
        emptyTitle: 'Nenhum cliente cadastrado',
        emptyText: 'Cadastre uma pessoa que o escritório já acompanha.',
        missingTitle: 'Nenhum cliente encontrado',
        missingText: 'Tente outro nome, telefone ou e-mail.',
    },
    lead: {
        title: 'Interessados',
        singular: 'interessado',
        plural: 'interessados',
        create: 'Novo interessado',
        path: '/painel/interessados',
        emptyTitle: 'Nenhum interessado cadastrado',
        emptyText: 'As mensagens do site aparecem aqui. Também é possível registrar um contato feito por telefone.',
        missingTitle: 'Nenhum interessado encontrado',
        missingText: 'Tente outro nome, telefone ou trecho da mensagem.',
    },
};

export default function Index({ kind, filters, people }) {
    const text = copy[kind];
    const [query, setQuery] = useState(filters.q ?? '');

    function search(event) {
        event.preventDefault();
        router.get(text.path, query === '' ? {} : { q: query }, { preserveState: true, replace: true });
    }

    const total = people.total === 1 ? `1 ${text.singular}` : `${people.total} ${text.plural}`;

    return (
        <PanelLayout>
            <Head title={text.title} />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">{text.title}</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">{total}</p>
                </div>
                <Link href={`${text.path}/create`} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                    {text.create}
                </Link>
            </div>

            <form onSubmit={search} className="mt-6 flex flex-col gap-2 sm:flex-row">
                <label className="sr-only" htmlFor="q">Buscar</label>
                <input
                    id="q"
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    placeholder="Nome, telefone ou e-mail"
                    className="w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]"
                />
                <button type="submit" className="rounded-lg border border-[#1d738c] px-4 py-2 text-sm font-semibold text-[#1d738c]">
                    Buscar
                </button>
                {filters.q && (
                    <Link href={text.path} className="px-2 py-2 text-sm font-semibold text-[#5c675f]">Limpar</Link>
                )}
            </form>

            {people.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState
                        title={filters.q ? text.missingTitle : text.emptyTitle}
                        text={filters.q ? text.missingText : text.emptyText}
                    />
                </div>
            ) : (
                <ul className="mt-6 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                    {people.data.map((person) => (
                        <li key={person.id}>
                            <Link href={`${text.path}/${person.id}`} className="block px-4 py-4 hover:bg-[#fbfaf7]">
                                <span className="block text-xs font-semibold tracking-wide text-[#1d738c] uppercase">{person.origin}</span>
                                <span className="mt-1 block text-base font-semibold">{person.name}</span>
                                <span className="mt-1 block text-sm text-[#5c675f]">
                                    {person.phone}
                                    {person.propertyCount !== null ? ` · ${person.propertyCount === 1 ? '1 imóvel' : `${person.propertyCount} imóveis`}` : ''}
                                    {` · ${person.priceLabel}`}
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {(people.prev_page_url || people.next_page_url) && (
                <div className="mt-4 flex justify-between text-sm font-semibold">
                    {people.prev_page_url ? <Link href={people.prev_page_url}>Anterior</Link> : <span />}
                    {people.next_page_url && <Link href={people.next_page_url}>Próxima</Link>}
                </div>
            )}
        </PanelLayout>
    );
}

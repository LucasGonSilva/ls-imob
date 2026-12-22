import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import EmptyState from '../../../Components/EmptyState';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Index({ filters, brokers, canCreate }) {
    const [form, setForm] = useState(filters);

    function search(event) {
        event.preventDefault();
        const query = Object.fromEntries(Object.entries(form).filter(([, value]) => value !== '' && value !== null));
        router.get('/painel/corretores', query, { preserveState: true, replace: true });
    }

    const hasFilters = filters.q !== '' || filters.status !== '' || filters.sort !== 'name' || filters.direction !== 'asc';
    const total = brokers.total === 1 ? '1 corretor' : `${brokers.total} corretores`;

    return (
        <PanelLayout>
            <Head title="Corretores" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold tracking-tight">Corretores</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">{total}</p>
                </div>
                {canCreate && (
                    <Link href="/painel/corretores/create" className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                        Novo corretor
                    </Link>
                )}
            </div>

            <form onSubmit={search} className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <label className="text-sm font-semibold sm:col-span-2">
                    Nome ou CRECI
                    <input value={form.q} onChange={(event) => setForm({ ...form, q: event.target.value })} className={`mt-1 ${fieldClass}`} />
                </label>
                <label className="text-sm font-semibold">
                    Situação
                    <select value={form.status} onChange={(event) => setForm({ ...form, status: event.target.value })} className={`mt-1 ${fieldClass}`}>
                        <option value="">Todas</option>
                        <option value="active">Ativos</option>
                        <option value="inactive">Desativados</option>
                    </select>
                </label>
                <label className="text-sm font-semibold">
                    Ordem
                    <select
                        value={`${form.sort}:${form.direction}`}
                        onChange={(event) => {
                            const [sort, direction] = event.target.value.split(':');
                            setForm({ ...form, sort, direction });
                        }}
                        className={`mt-1 ${fieldClass}`}
                    >
                        <option value="name:asc">Nome</option>
                        <option value="name:desc">Nome, do fim ao início</option>
                        <option value="creci:asc">CRECI</option>
                        <option value="hired_at:desc">Admissão mais recente</option>
                        <option value="hired_at:asc">Admissão mais antiga</option>
                    </select>
                </label>
                <div className="flex items-end gap-3 sm:col-span-2 lg:col-span-4">
                    <button type="submit" className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">Filtrar</button>
                    {hasFilters && <Link href="/painel/corretores" className="py-2 text-sm font-semibold text-[#5c675f]">Limpar</Link>}
                </div>
            </form>

            {brokers.data.length === 0 ? (
                <div className="mt-6">
                    <EmptyState
                        title={hasFilters ? 'Nenhum corretor encontrado' : 'Nenhum corretor cadastrado'}
                        text={hasFilters
                            ? 'Tente outro nome, CRECI ou situação.'
                            : 'Cadastre os profissionais que atendem no escritório.'}
                    />
                </div>
            ) : (
                <ul className="mt-6 grid gap-3">
                    {brokers.data.map((broker) => (
                        <li key={broker.id}>
                            <Link href={broker.url} className="flex items-center gap-4 rounded-xl border border-[#e4e0d8] bg-white p-4 hover:bg-[#fbfaf7]">
                                <Portrait name={broker.name} photoUrl={broker.photoUrl} />
                                <span className="min-w-0 flex-1">
                                    <span className="flex flex-wrap items-center gap-2">
                                        <span className="text-base font-semibold">{broker.name}</span>
                                        <span className={`rounded-full px-2 py-0.5 text-xs font-semibold ${broker.active ? 'bg-[#d5e3ea] text-[#1d738c]' : 'bg-[#f3e4e2] text-[#8d3a32]'}`}>
                                            {broker.status}
                                        </span>
                                    </span>
                                    <span className="mt-1 block text-sm text-[#5c675f]">
                                        CRECI {broker.creci} · {broker.phone}
                                    </span>
                                    <span className="mt-1 block truncate text-sm text-[#5c675f]">
                                        {broker.email} · Admissão {broker.hiredAt}
                                    </span>
                                </span>
                            </Link>
                        </li>
                    ))}
                </ul>
            )}

            {(brokers.prev_page_url || brokers.next_page_url) && (
                <div className="mt-4 flex justify-between text-sm font-semibold">
                    {brokers.prev_page_url ? <Link href={brokers.prev_page_url}>Anterior</Link> : <span />}
                    {brokers.next_page_url && <Link href={brokers.next_page_url}>Próxima</Link>}
                </div>
            )}
        </PanelLayout>
    );
}

function Portrait({ name, photoUrl }) {
    if (photoUrl) {
        return <img src={photoUrl} alt="" className="h-14 w-14 shrink-0 rounded-full object-cover" />;
    }

    const initial = (name || '?').trim().charAt(0).toUpperCase();

    return (
        <span className="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-[#d5e3ea] text-lg font-semibold text-[#1d738c]">
            {initial}
        </span>
    );
}

import { Head, Link, usePage } from '@inertiajs/react';
import PanelLayout from '../../Layouts/PanelLayout';

const cards = [
    { key: 'properties', label: 'Imóveis cadastrados', hint: 'Na carteira', href: '/painel/imoveis' },
    { key: 'available', label: 'Disponíveis', hint: 'Prontos para oferta', href: '/painel/imoveis' },
    { key: 'sold', label: 'Vendidos', hint: 'Já comercializados', href: '/painel/imoveis' },
    { key: 'rented', label: 'Alugados', hint: 'Com contrato de aluguel', href: '/painel/imoveis' },
    { key: 'leads', label: 'Interessados', hint: 'Pessoas no funil', href: '/painel/interessados' },
    { key: 'newContacts', label: 'Novos contatos', hint: 'Últimos 7 dias', href: '/painel/interessados' },
    { key: 'scheduledVisits', label: 'Visitas agendadas', hint: 'Ainda não realizadas', href: '/painel/visitas' },
    { key: 'openNegotiations', label: 'Negociações em andamento', hint: 'Fora de fechado e perdido', href: '/painel/negociacoes' },
];

export default function Home({ summary, latestProperties, latestLeads }) {
    const { auth } = usePage().props;

    return (
        <PanelLayout>
            <Head title="Painel" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <p className="text-xs font-semibold tracking-[0.08em] text-[#1d738c] uppercase">{auth.user.roleLabel}</p>
                    <h1 className="mt-3 text-3xl font-semibold tracking-tight">Olá, {auth.user.name}</h1>
                    <p className="mt-2 max-w-xl text-sm leading-relaxed text-[#5c675f]">
                        Os números saem do que está cadastrado agora. Imóvel, interessado ou visita excluídos não entram.
                    </p>
                </div>
                <Link href="/painel/relatorios" className="rounded-lg border border-[#1d738c] px-4 py-2.5 text-sm font-semibold text-[#1d738c]">
                    Ver relatórios
                </Link>
            </div>

            <ul className="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {cards.map((card) => (
                    <li key={card.key}>
                        <Link href={card.href} className="block rounded-xl border border-[#e4e0d8] bg-white px-4 py-4 hover:bg-[#fbfaf7]">
                            <span className="block text-3xl font-semibold tracking-tight">{summary[card.key]}</span>
                            <span className="mt-2 block text-sm font-semibold">{card.label}</span>
                            <span className="mt-1 block text-xs text-[#5c675f]">{card.hint}</span>
                        </Link>
                    </li>
                ))}
            </ul>

            <div className="mt-8 grid gap-6 lg:grid-cols-2">
                <section>
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">Últimos imóveis</h2>
                        <Link href="/painel/imoveis" className="text-sm font-semibold text-[#1d738c]">Ver todos</Link>
                    </div>
                    {latestProperties.length === 0 ? (
                        <p className="mt-3 text-sm text-[#5c675f]">Nenhum imóvel cadastrado.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                            {latestProperties.map((property) => (
                                <li key={property.id}>
                                    <Link href={property.url} className="block px-4 py-3 hover:bg-[#fbfaf7]">
                                        <span className="block text-sm font-semibold">{property.code} · {property.title}</span>
                                        <span className="mt-1 block text-xs text-[#5c675f]">{property.city} · {property.availability}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section>
                    <div className="flex items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">Últimos interessados</h2>
                        <Link href="/painel/interessados" className="text-sm font-semibold text-[#1d738c]">Ver todos</Link>
                    </div>
                    {latestLeads.length === 0 ? (
                        <p className="mt-3 text-sm text-[#5c675f]">Nenhum interessado cadastrado.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                            {latestLeads.map((lead) => (
                                <li key={lead.id}>
                                    <Link href={lead.url} className="block px-4 py-3 hover:bg-[#fbfaf7]">
                                        <span className="block text-sm font-semibold">{lead.name}</span>
                                        <span className="mt-1 block text-xs text-[#5c675f]">{lead.origin} · {lead.at}</span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
        </PanelLayout>
    );
}

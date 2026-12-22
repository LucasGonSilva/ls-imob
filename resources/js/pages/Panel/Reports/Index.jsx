import { Head, Link } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';

export default function Index({ groups, upcomingVisits }) {
    return (
        <PanelLayout>
            <Head title="Relatórios" />
            <h1 className="text-3xl font-semibold tracking-tight">Relatórios</h1>
            <p className="mt-2 max-w-xl text-sm leading-relaxed text-[#5c675f]">
                Contagens da carteira, do funil e da agenda. Cada linha inclui o zero, para o que ainda não aconteceu também aparecer.
            </p>

            <div className="mt-6 grid gap-4 lg:grid-cols-2">
                {groups.map((group) => (
                    <section key={group.title} className="rounded-xl border border-[#e4e0d8] bg-white px-4 py-4">
                        <h2 className="text-base font-semibold">{group.title}</h2>
                        <ul className="mt-3 divide-y divide-[#e4e0d8]">
                            {group.rows.map((row) => (
                                <li key={row.label} className="flex items-center justify-between gap-3 py-2 text-sm">
                                    <span>{row.label}</span>
                                    <span className="font-semibold">{row.count}</span>
                                </li>
                            ))}
                        </ul>
                    </section>
                ))}
            </div>

            <section className="mt-8">
                <h2 className="text-lg font-semibold">Próximas visitas agendadas</h2>
                {upcomingVisits.length === 0 ? (
                    <p className="mt-3 text-sm text-[#5c675f]">Nenhuma visita futura com situação agendada.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                        {upcomingVisits.map((visit) => (
                            <li key={visit.id}>
                                <Link href={visit.url} className="block px-4 py-3 hover:bg-[#fbfaf7]">
                                    <span className="block text-sm font-semibold">{visit.when}</span>
                                    <span className="mt-1 block text-xs text-[#5c675f]">{visit.person} · {visit.property}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </PanelLayout>
    );
}

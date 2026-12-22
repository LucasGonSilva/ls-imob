import { Head, Link, router } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';
import EmptyState from '../../../Components/EmptyState';

const filters = [
    { value: 'futuras', label: 'Futuras' },
    { value: 'anteriores', label: 'Anteriores' },
    { value: 'todas', label: 'Todas' },
];

export default function Index({ filters: current, visits }) {
    const when = current.when ?? 'futuras';

    return (
        <PanelLayout>
            <Head title="Visitas" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold text-[#1c241f]">Visitas</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">Horários ligados a uma pessoa e a um imóvel.</p>
                </div>
                <Link
                    href="/painel/visitas/create"
                    className="rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c]"
                >
                    Agendar visita
                </Link>
            </div>

            <div className="mt-6 flex flex-wrap gap-2">
                {filters.map((item) => (
                    <button
                        key={item.value}
                        type="button"
                        onClick={() => router.get('/painel/visitas', { when: item.value }, { preserveState: true })}
                        className={`rounded-full px-3 py-1 text-sm ${when === item.value ? 'bg-[#1d738c] text-white' : 'border border-[#e4e0d8] bg-white text-[#1c241f]'}`}
                    >
                        {item.label}
                    </button>
                ))}
            </div>

            <div className="mt-6">
                {visits.data.length === 0 ? (
                    <EmptyState
                        title={when === 'anteriores' ? 'Nenhuma visita anterior.' : when === 'todas' ? 'Nenhuma visita.' : 'Nenhuma visita futura.'}
                        text="Agende um horário ligado a uma pessoa e a um imóvel."
                    />
                ) : (
                    <ul className="divide-y divide-[#e4e0d8] overflow-hidden rounded-2xl border border-[#e4e0d8] bg-white">
                        {visits.data.map((visit) => (
                            <li key={visit.id}>
                                <Link href={`/painel/visitas/${visit.id}`} className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-[#f7f5f1]">
                                    <span>
                                        <span className="block font-semibold text-[#1c241f]">{visit.when}</span>
                                        <span className="mt-1 block text-sm text-[#5c675f]">
                                            {visit.personName}
                                            {visit.property ? ` · ${visit.property.visible === false ? visit.property.title : `${visit.property.code} · ${visit.property.title}`}` : ''}
                                        </span>
                                    </span>
                                    <span className="rounded-full bg-[#f7f5f1] px-3 py-1 text-xs font-semibold text-[#1c241f]">{visit.statusLabel}</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PanelLayout>
    );
}

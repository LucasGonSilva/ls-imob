import { Head, Link, router } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';
import EmptyState from '../../../Components/EmptyState';

export default function Index({ filters, stages, negotiations }) {
    const current = filters.stage ?? '';

    return (
        <PanelLayout>
            <Head title="Negociações" />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 className="text-3xl font-semibold text-[#1c241f]">Negociações</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">Funil do primeiro contato até o fechamento.</p>
                </div>
                <Link
                    href="/painel/negociacoes/create"
                    className="rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c]"
                >
                    Abrir negociação
                </Link>
            </div>

            <div className="mt-6 flex flex-wrap gap-2">
                <button
                    type="button"
                    onClick={() => router.get('/painel/negociacoes', {}, { preserveState: true })}
                    className={`rounded-full px-3 py-1 text-sm ${current === '' ? 'bg-[#1d738c] text-white' : 'border border-[#e4e0d8] bg-white text-[#1c241f]'}`}
                >
                    Todas
                </button>
                {stages.map((stage) => (
                    <button
                        key={stage.value}
                        type="button"
                        onClick={() => router.get('/painel/negociacoes', { stage: stage.value }, { preserveState: true })}
                        className={`rounded-full px-3 py-1 text-sm ${current === stage.value ? 'bg-[#1d738c] text-white' : 'border border-[#e4e0d8] bg-white text-[#1c241f]'}`}
                    >
                        {stage.label} · {stage.count}
                    </button>
                ))}
            </div>

            <div className="mt-6">
                {negotiations.data.length === 0 ? (
                    <EmptyState
                        title={current === '' ? 'Nenhuma negociação aberta.' : 'Nenhuma negociação nesta etapa.'}
                        text="O funil começa em Novo interessado e muda de etapa conforme o atendimento."
                    />
                ) : (
                    <ul className="divide-y divide-[#e4e0d8] overflow-hidden rounded-2xl border border-[#e4e0d8] bg-white">
                        {negotiations.data.map((negotiation) => (
                            <li key={negotiation.id}>
                                <Link href={`/painel/negociacoes/${negotiation.id}`} className="flex flex-wrap items-center justify-between gap-3 px-5 py-4 hover:bg-[#f7f5f1]">
                                    <span>
                                        <span className="block font-semibold text-[#1c241f]">{negotiation.leadName}</span>
                                        <span className="mt-1 block text-sm text-[#5c675f]">
                                            {negotiation.property
                                                ? (negotiation.property.visible === false ? negotiation.property.title : `${negotiation.property.code} · ${negotiation.property.title}`)
                                                : 'Sem imóvel'}
                                        </span>
                                    </span>
                                    <span className="text-right text-sm text-[#5c675f]">
                                        <span className="block font-semibold text-[#1c241f]">{negotiation.stageLabel}</span>
                                        {negotiation.updatedAt}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </PanelLayout>
    );
}

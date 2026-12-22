import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Show({ negotiation, stages }) {
    const [confirming, setConfirming] = useState(false);
    const stageForm = useForm({ stage: negotiation.stage, body: '' });
    const deleteForm = useForm({});

    return (
        <PanelLayout>
            <Head title="Negociação" />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-sm font-semibold text-[#1d738c]">{negotiation.stageLabel}</p>
                    <h1 className="mt-1 text-3xl font-semibold text-[#1c241f]">
                        {negotiation.leadUrl ? (
                            <Link href={negotiation.leadUrl} className="hover:underline">{negotiation.leadName}</Link>
                        ) : negotiation.leadName}
                    </h1>
                    <p className="mt-2 text-sm text-[#5c675f]">
                        {negotiation.property ? (
                            negotiation.property.visible === false ? (
                                negotiation.property.title
                            ) : negotiation.property.available ? (
                                <Link href={`/painel/imoveis/${negotiation.property.id}`} className="hover:underline">
                                    {negotiation.property.code} · {negotiation.property.title}
                                </Link>
                            ) : `${negotiation.property.code} · imóvel removido`
                        ) : 'Sem imóvel'}
                    </p>
                </div>
                <Link href={`/painel/negociacoes/${negotiation.id}/edit`} className="rounded-lg border border-[#e4e0d8] bg-white px-4 py-2 text-sm font-semibold text-[#1c241f] hover:bg-[#f7f5f1]">
                    Editar
                </Link>
            </div>

            {negotiation.notes && (
                <p className="mt-6 max-w-3xl whitespace-pre-wrap rounded-2xl border border-[#e4e0d8] bg-white p-6 text-base leading-7 text-[#1c241f]">{negotiation.notes}</p>
            )}

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    stageForm.patch(`/painel/negociacoes/${negotiation.id}/etapa`, {
                        onSuccess: () => stageForm.setData('body', ''),
                    });
                }}
                className="mt-8 max-w-xl rounded-2xl border border-[#e4e0d8] bg-white p-6"
            >
                <h2 className="text-lg font-semibold text-[#1c241f]">Mudar etapa</h2>
                <label className="mt-4 block text-sm font-medium text-[#1c241f]">
                    Etapa
                    <select value={stageForm.data.stage} onChange={(event) => stageForm.setData('stage', event.target.value)} className={fieldClass}>
                        {stages.map((stage) => (
                            <option key={stage.value} value={stage.value}>{stage.label}</option>
                        ))}
                    </select>
                    {stageForm.errors.stage && <span className="mt-1 block text-sm text-[#8d3a32]">{stageForm.errors.stage}</span>}
                </label>
                <label className="mt-4 block text-sm font-medium text-[#1c241f]">
                    Observação
                    <textarea value={stageForm.data.body} onChange={(event) => stageForm.setData('body', event.target.value)} rows={3} className={fieldClass} />
                    {stageForm.errors.body && <span className="mt-1 block text-sm text-[#8d3a32]">{stageForm.errors.body}</span>}
                </label>
                <button type="submit" disabled={stageForm.processing} className="mt-4 rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c] disabled:opacity-60">
                    Atualizar etapa
                </button>
            </form>

            <section className="mt-8 max-w-3xl rounded-2xl border border-[#e4e0d8] bg-white p-6">
                <h2 className="text-lg font-semibold text-[#1c241f]">Histórico de etapas</h2>
                <ul className="mt-4 space-y-4">
                    {negotiation.histories.map((history) => (
                        <li key={history.id} className="border-t border-[#e4e0d8] pt-4 first:border-t-0 first:pt-0">
                            <p className="text-sm font-semibold text-[#1c241f]">
                                {history.from ? `${history.from} → ${history.to}` : history.to}
                            </p>
                            {history.body && <p className="mt-2 whitespace-pre-wrap text-sm leading-6 text-[#1c241f]">{history.body}</p>}
                            <p className="mt-2 text-xs text-[#5c675f]">{history.author} · {history.at}</p>
                        </li>
                    ))}
                </ul>
            </section>

            <section className="mt-8 max-w-xl rounded-2xl border border-[#e4e0d8] bg-white p-6">
                <h2 className="text-lg font-semibold text-[#1c241f]">Excluir negociação</h2>
                <p className="mt-2 text-sm leading-6 text-[#5c675f]">A negociação sai do funil. O histórico de etapas permanece guardado.</p>
                {confirming ? (
                    <div className="mt-4 flex flex-wrap gap-3">
                        <button
                            type="button"
                            onClick={() => deleteForm.delete(`/painel/negociacoes/${negotiation.id}`)}
                            disabled={deleteForm.processing}
                            className="rounded-lg bg-[#8d3a32] px-4 py-2 text-sm font-semibold text-white disabled:opacity-60"
                        >
                            Confirmar exclusão
                        </button>
                        <button type="button" onClick={() => setConfirming(false)} className="rounded-lg border border-[#e4e0d8] px-4 py-2 text-sm">
                            Cancelar
                        </button>
                    </div>
                ) : (
                    <button type="button" onClick={() => setConfirming(true)} className="mt-4 rounded-lg border border-[#8d3a32] px-4 py-2 text-sm font-semibold text-[#8d3a32]">
                        Excluir negociação
                    </button>
                )}
            </section>
        </PanelLayout>
    );
}

import { Head, Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

const copy = {
    client: {
        path: '/painel/clientes',
        remove: 'Excluir cliente',
        confirm: 'O cliente sai da lista. O histórico permanece guardado.',
    },
    lead: {
        path: '/painel/interessados',
        remove: 'Excluir interessado',
        confirm: 'O interessado sai da lista. A mensagem e o histórico permanecem guardados.',
    },
};

export default function Show({ kind, record, agenda = { visits: [], negotiations: [] } }) {
    const text = copy[kind];
    const [confirming, setConfirming] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({ body: '' });

    function destroy() {
        router.delete(`${text.path}/${record.id}`);
    }

    function addHistory(event) {
        event.preventDefault();
        post(`${text.path}/${record.id}/historico`, {
            preserveScroll: true,
            onSuccess: () => reset('body'),
        });
    }

    return (
        <PanelLayout>
            <Head title={record.name} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-xs font-semibold tracking-[0.08em] text-[#1d738c] uppercase">{record.originLabel}</p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">{record.name}</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">{record.priceLabel}</p>
                </div>
                <div className="flex gap-3">
                    <Link href={`${text.path}/${record.id}/edit`} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                        Editar
                    </Link>
                    <Link href={text.path} className="px-2 py-2.5 text-sm font-semibold text-[#5c675f]">Voltar</Link>
                </div>
            </div>

            <div className="mt-6 flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold">
                <a href={`tel:${record.phone}`} className="text-[#1d738c]">{record.phone}</a>
                {record.whatsappUrl && (
                    <a href={record.whatsappUrl} className="text-[#1d738c]" target="_blank" rel="noreferrer">WhatsApp</a>
                )}
                {record.email && (
                    <a href={`mailto:${record.email}`} className="text-[#1d738c]">{record.email}</a>
                )}
            </div>

            {record.notes && <p className="mt-6 max-w-3xl whitespace-pre-wrap text-base leading-relaxed">{record.notes}</p>}

            {record.message && (
                <section className="mt-8">
                    <h2 className="text-lg font-semibold">Mensagem</h2>
                    <p className="mt-2 max-w-3xl whitespace-pre-wrap text-base leading-relaxed">{record.message}</p>
                    {record.inquiry && (
                        <p className="mt-2 text-sm">
                            Sobre o imóvel{' '}
                            {record.inquiry.visible === false ? (
                                <span>{record.inquiry.title}</span>
                            ) : record.inquiry.available ? (
                                <Link href={`/painel/imoveis/${record.inquiry.id}`} className="font-semibold text-[#1d738c]">
                                    {record.inquiry.code} · {record.inquiry.title}
                                </Link>
                            ) : (
                                <span>{record.inquiry.code} · {record.inquiry.title} (removido)</span>
                            )}
                        </p>
                    )}
                </section>
            )}

            {kind === 'lead' && (
                <section className="mt-8">
                    <h2 className="text-lg font-semibold">Imóveis de interesse</h2>
                    {record.properties.length === 0 ? (
                        <p className="mt-2 text-sm text-[#5c675f]">Nenhum imóvel vinculado.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                            {record.properties.map((property, index) => (
                                <li key={property.id ?? `hidden-${index}`} className="px-4 py-3 text-sm">
                                    {property.visible === false ? (
                                        <span className="font-semibold">{property.title}</span>
                                    ) : property.available ? (
                                        <Link href={`/painel/imoveis/${property.id}`} className="font-semibold">
                                            {property.code} · {property.title}
                                        </Link>
                                    ) : (
                                        <span className="font-semibold">{property.code} · {property.title} (removido)</span>
                                    )}
                                    {property.city && <span className="text-[#5c675f]"> · {property.city}</span>}
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section className="mt-8">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h2 className="text-lg font-semibold">Visitas</h2>
                    <Link
                        href={kind === 'client' ? `/painel/visitas/create?client=${record.id}` : `/painel/visitas/create?lead=${record.id}`}
                        className="text-sm font-semibold text-[#1d738c]"
                    >
                        Agendar visita
                    </Link>
                </div>
                {agenda.visits.length === 0 ? (
                    <p className="mt-2 text-sm text-[#5c675f]">Nenhuma visita ligada a este cadastro.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                        {agenda.visits.map((visit) => (
                            <li key={visit.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                                <Link href={`/painel/visitas/${visit.id}`} className="font-semibold">{visit.when}</Link>
                                <span className="text-[#5c675f]">
                                    {visit.statusLabel}
                                    {visit.property ? ` · ${visit.property.visible === false ? visit.property.title : visit.property.code}` : ''}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {kind === 'lead' && (
                <section className="mt-8">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h2 className="text-lg font-semibold">Negociações</h2>
                        <Link href={`/painel/negociacoes/create?lead=${record.id}`} className="text-sm font-semibold text-[#1d738c]">
                            Abrir negociação
                        </Link>
                    </div>
                    {agenda.negotiations.length === 0 ? (
                        <p className="mt-2 text-sm text-[#5c675f]">Nenhuma negociação ligada a este interessado.</p>
                    ) : (
                        <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                            {agenda.negotiations.map((negotiation) => (
                                <li key={negotiation.id} className="flex flex-wrap items-center justify-between gap-2 px-4 py-3 text-sm">
                                    <Link href={`/painel/negociacoes/${negotiation.id}`} className="font-semibold">{negotiation.stageLabel}</Link>
                                    <span className="text-[#5c675f]">{negotiation.property ? (negotiation.property.visible === false ? negotiation.property.title : negotiation.property.code) : 'Sem imóvel'}</span>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}

            <section className="mt-8">
                <h2 className="text-lg font-semibold">Histórico</h2>
                {record.histories.length === 0 ? (
                    <p className="mt-2 text-sm text-[#5c675f]">Nenhum contato registrado.</p>
                ) : (
                    <ol className="mt-3 space-y-3">
                        {record.histories.map((entry) => (
                            <li key={entry.id} className="rounded-xl bg-white px-4 py-3">
                                <p className="text-xs text-[#5c675f]">{entry.at} · {entry.author}</p>
                                <p className="mt-2 whitespace-pre-wrap text-sm leading-relaxed">{entry.body}</p>
                            </li>
                        ))}
                    </ol>
                )}

                <form onSubmit={addHistory} className="mt-4 max-w-2xl">
                    <label htmlFor="history-body" className="text-sm font-semibold">Registrar contato</label>
                    <textarea
                        id="history-body"
                        rows="3"
                        value={data.body}
                        onChange={(event) => setData('body', event.target.value)}
                        className={fieldClass}
                    />
                    {errors.body && <p className="mt-1 text-sm text-[#8d3a32]">{errors.body}</p>}
                    <button type="submit" disabled={processing} className="mt-3 rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                        {processing ? 'Salvando...' : 'Registrar'}
                    </button>
                </form>
            </section>

            <section className="mt-10 border-t border-[#e4e0d8] pt-6">
                {confirming ? (
                    <div className="max-w-xl rounded-xl bg-white p-4">
                        <p className="text-sm leading-relaxed">{text.confirm}</p>
                        <div className="mt-4 flex gap-3">
                            <button type="button" onClick={destroy} className="rounded-lg bg-[#8d3a32] px-4 py-2 text-sm font-semibold text-white">
                                Confirmar exclusão
                            </button>
                            <button type="button" onClick={() => setConfirming(false)} className="text-sm font-semibold">
                                Cancelar
                            </button>
                        </div>
                    </div>
                ) : (
                    <button type="button" onClick={() => setConfirming(true)} className="text-sm font-semibold text-[#8d3a32]">
                        {text.remove}
                    </button>
                )}
            </section>
        </PanelLayout>
    );
}

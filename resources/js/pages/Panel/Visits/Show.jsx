import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Show({ visit, statuses }) {
    const [confirming, setConfirming] = useState(false);
    const statusForm = useForm({ status: visit.status });
    const deleteForm = useForm({});

    return (
        <PanelLayout>
            <Head title="Visita" />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-sm font-semibold text-[#1d738c]">{visit.statusLabel}</p>
                    <h1 className="mt-1 text-3xl font-semibold text-[#1c241f]">{visit.when}</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">
                        {visit.personUrl ? (
                            <Link href={visit.personUrl} className="hover:underline">{visit.personName}</Link>
                        ) : visit.personName}
                        {visit.property ? (
                            <>
                                {' · '}
                                {visit.property.visible === false ? (
                                    visit.property.title
                                ) : visit.property.available ? (
                                    <Link href={`/painel/imoveis/${visit.property.id}`} className="hover:underline">
                                        {visit.property.code} · {visit.property.title}
                                    </Link>
                                ) : (
                                    `${visit.property.code} · imóvel removido`
                                )}
                            </>
                        ) : null}
                    </p>
                </div>
                <Link href={`/painel/visitas/${visit.id}/edit`} className="rounded-lg border border-[#e4e0d8] bg-white px-4 py-2 text-sm font-semibold text-[#1c241f] hover:bg-[#f7f5f1]">
                    Editar
                </Link>
            </div>

            {visit.notes && (
                <p className="mt-6 max-w-3xl whitespace-pre-wrap rounded-2xl border border-[#e4e0d8] bg-white p-6 text-base leading-7 text-[#1c241f]">{visit.notes}</p>
            )}

            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    statusForm.patch(`/painel/visitas/${visit.id}/situacao`);
                }}
                className="mt-8 max-w-xl rounded-2xl border border-[#e4e0d8] bg-white p-6"
            >
                <h2 className="text-lg font-semibold text-[#1c241f]">Situação</h2>
                <label className="mt-4 block text-sm font-medium text-[#1c241f]">
                    Nova situação
                    <select value={statusForm.data.status} onChange={(event) => statusForm.setData('status', event.target.value)} className={fieldClass}>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>{status.label}</option>
                        ))}
                    </select>
                    {statusForm.errors.status && <span className="mt-1 block text-sm text-[#8d3a32]">{statusForm.errors.status}</span>}
                </label>
                <button type="submit" disabled={statusForm.processing} className="mt-4 rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c] disabled:opacity-60">
                    Atualizar situação
                </button>
            </form>

            <section className="mt-8 max-w-xl rounded-2xl border border-[#e4e0d8] bg-white p-6">
                <h2 className="text-lg font-semibold text-[#1c241f]">Excluir visita</h2>
                <p className="mt-2 text-sm leading-6 text-[#5c675f]">A visita sai da lista. O horário deixa de aparecer na agenda.</p>
                {confirming ? (
                    <div className="mt-4 flex flex-wrap gap-3">
                        <button
                            type="button"
                            onClick={() => deleteForm.delete(`/painel/visitas/${visit.id}`)}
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
                        Excluir visita
                    </button>
                )}
            </section>
        </PanelLayout>
    );
}

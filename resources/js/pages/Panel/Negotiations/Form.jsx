import { Head, Link, useForm } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Form({ negotiation, leadId, leads, properties }) {
    const form = useForm({
        lead_id: negotiation?.leadId ?? leadId ?? '',
        property_id: negotiation?.propertyId ?? '',
        notes: negotiation?.notes ?? '',
        history_note: '',
    });

    const submit = (event) => {
        event.preventDefault();

        if (negotiation) {
            form.put(`/painel/negociacoes/${negotiation.id}`);
            return;
        }

        form.post('/painel/negociacoes');
    };

    return (
        <PanelLayout>
            <Head title={negotiation ? 'Editar negociação' : 'Abrir negociação'} />
            <h1 className="text-3xl font-semibold text-[#1c241f]">{negotiation ? 'Editar negociação' : 'Abrir negociação'}</h1>
            <form onSubmit={submit} className="mt-6 max-w-2xl space-y-4 rounded-2xl border border-[#e4e0d8] bg-white p-6">
                <label className="block text-sm font-medium text-[#1c241f]">
                    Interessado
                    <select
                        value={form.data.lead_id}
                        onChange={(event) => form.setData('lead_id', event.target.value)}
                        disabled={Boolean(negotiation)}
                        className={fieldClass}
                    >
                        <option value="">Selecione</option>
                        {leads.map((lead) => (
                            <option key={lead.id} value={lead.id}>{lead.name}</option>
                        ))}
                    </select>
                    {form.errors.lead_id && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.lead_id}</span>}
                </label>
                {negotiation?.propertyLocked ? (
                    <p className="text-sm text-[#5c675f]">Imóvel de outra carteira. O vínculo permanece ao salvar.</p>
                ) : (
                    <label className="block text-sm font-medium text-[#1c241f]">
                        Imóvel
                        <select value={form.data.property_id} onChange={(event) => form.setData('property_id', event.target.value)} className={fieldClass}>
                            <option value="">Nenhum</option>
                            {properties.map((property) => (
                                <option key={property.id} value={property.id}>{property.code} · {property.title} · {property.city}</option>
                            ))}
                        </select>
                        {form.errors.property_id && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.property_id}</span>}
                    </label>
                )}
                <label className="block text-sm font-medium text-[#1c241f]">
                    Observação
                    <textarea value={form.data.notes} onChange={(event) => form.setData('notes', event.target.value)} rows={4} className={fieldClass} />
                    {form.errors.notes && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.notes}</span>}
                </label>
                {!negotiation && (
                    <label className="block text-sm font-medium text-[#1c241f]">
                        Registro de abertura
                        <textarea value={form.data.history_note} onChange={(event) => form.setData('history_note', event.target.value)} rows={3} className={fieldClass} />
                        {form.errors.history_note && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.history_note}</span>}
                    </label>
                )}
                <div className="flex flex-wrap gap-3">
                    <button type="submit" disabled={form.processing} className="rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c] disabled:opacity-60">
                        Salvar
                    </button>
                    <Link href={negotiation ? `/painel/negociacoes/${negotiation.id}` : '/painel/negociacoes'} className="rounded-lg border border-[#e4e0d8] px-4 py-3 text-sm font-semibold text-[#1c241f]">
                        Cancelar
                    </Link>
                </div>
            </form>
        </PanelLayout>
    );
}

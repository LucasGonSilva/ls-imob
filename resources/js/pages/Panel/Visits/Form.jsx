import { Head, Link, useForm } from '@inertiajs/react';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Form({ visit, person, people, properties, statuses }) {
    const form = useForm({
        person: visit?.person ?? person ?? '',
        property_id: visit?.property_id ?? visit?.property?.id ?? '',
        scheduled_date: visit?.date ?? '',
        scheduled_time: visit?.time ?? '',
        status: visit?.status ?? 'agendada',
        notes: visit?.notes ?? '',
    });

    const submit = (event) => {
        event.preventDefault();

        if (visit) {
            form.put(`/painel/visitas/${visit.id}`);
            return;
        }

        form.post('/painel/visitas');
    };

    return (
        <PanelLayout>
            <Head title={visit ? 'Editar visita' : 'Agendar visita'} />
            <h1 className="text-3xl font-semibold text-[#1c241f]">{visit ? 'Editar visita' : 'Agendar visita'}</h1>
            <form onSubmit={submit} className="mt-6 max-w-2xl space-y-4 rounded-2xl border border-[#e4e0d8] bg-white p-6">
                <label className="block text-sm font-medium text-[#1c241f]">
                    Pessoa
                    <select value={form.data.person} onChange={(event) => form.setData('person', event.target.value)} className={fieldClass}>
                        <option value="">Selecione</option>
                        {people.map((item) => (
                            <option key={item.value} value={item.value}>{item.label}</option>
                        ))}
                    </select>
                    {form.errors.person && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.person}</span>}
                </label>
                {visit?.propertyLocked ? (
                    <p className="text-sm text-[#5c675f]">Imóvel de outra carteira. O vínculo permanece ao salvar.</p>
                ) : (
                    <label className="block text-sm font-medium text-[#1c241f]">
                        Imóvel
                        <select value={form.data.property_id} onChange={(event) => form.setData('property_id', event.target.value)} className={fieldClass}>
                            <option value="">Selecione</option>
                            {properties.map((property) => (
                                <option key={property.id} value={property.id}>{property.code} · {property.title} · {property.city}</option>
                            ))}
                        </select>
                        {form.errors.property_id && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.property_id}</span>}
                    </label>
                )}
                <div className="grid gap-4 sm:grid-cols-2">
                    <label className="block text-sm font-medium text-[#1c241f]">
                        Data
                        <input type="date" value={form.data.scheduled_date} onChange={(event) => form.setData('scheduled_date', event.target.value)} className={fieldClass} />
                        {form.errors.scheduled_date && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.scheduled_date}</span>}
                    </label>
                    <label className="block text-sm font-medium text-[#1c241f]">
                        Horário
                        <input type="time" value={form.data.scheduled_time} onChange={(event) => form.setData('scheduled_time', event.target.value)} className={fieldClass} />
                        {form.errors.scheduled_time && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.scheduled_time}</span>}
                    </label>
                </div>
                <label className="block text-sm font-medium text-[#1c241f]">
                    Situação
                    <select value={form.data.status} onChange={(event) => form.setData('status', event.target.value)} className={fieldClass}>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>{status.label}</option>
                        ))}
                    </select>
                    {form.errors.status && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.status}</span>}
                </label>
                <label className="block text-sm font-medium text-[#1c241f]">
                    Observação
                    <textarea value={form.data.notes} onChange={(event) => form.setData('notes', event.target.value)} rows={4} className={fieldClass} />
                    {form.errors.notes && <span className="mt-1 block text-sm text-[#8d3a32]">{form.errors.notes}</span>}
                </label>
                <div className="flex flex-wrap gap-3">
                    <button type="submit" disabled={form.processing} className="rounded-lg bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white hover:bg-[#15586c] disabled:opacity-60">
                        Salvar
                    </button>
                    <Link href={visit ? `/painel/visitas/${visit.id}` : '/painel/visitas'} className="rounded-lg border border-[#e4e0d8] px-4 py-3 text-sm font-semibold text-[#1c241f]">
                        Cancelar
                    </Link>
                </div>
            </form>
        </PanelLayout>
    );
}

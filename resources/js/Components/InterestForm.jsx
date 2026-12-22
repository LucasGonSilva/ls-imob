import { useForm } from '@inertiajs/react';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function InterestForm({ propertyId = null }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        phone: '',
        email: '',
        message: '',
        property_id: propertyId ?? '',
        hp_field: '',
    });

    function submit(event) {
        event.preventDefault();
        post('/interesse', {
            preserveScroll: true,
            onSuccess: () => reset('name', 'phone', 'email', 'message', 'hp_field'),
        });
    }

    return (
        <form onSubmit={submit} className="space-y-4">
            <Field label="Nome" error={errors.name}>
                <input id="interest-name" value={data.name} onChange={(event) => setData('name', event.target.value)} autoComplete="name" className={fieldClass} />
            </Field>
            <Field label="Telefone" error={errors.phone}>
                <input id="interest-phone" value={data.phone} onChange={(event) => setData('phone', event.target.value)} autoComplete="tel" inputMode="tel" className={fieldClass} />
            </Field>
            <Field label="E-mail" error={errors.email}>
                <input id="interest-email" type="email" value={data.email} onChange={(event) => setData('email', event.target.value)} autoComplete="email" className={fieldClass} />
            </Field>
            <Field label="Mensagem" error={errors.message}>
                <textarea id="interest-message" rows="4" value={data.message} onChange={(event) => setData('message', event.target.value)} className={fieldClass} />
            </Field>
            <div className="absolute -left-[9999px] h-0 overflow-hidden" aria-hidden="true">
                <label htmlFor="hp_field">Empresa</label>
                <input id="hp_field" tabIndex={-1} autoComplete="off" value={data.hp_field} onChange={(event) => setData('hp_field', event.target.value)} />
            </div>
            {errors.property_id && <p className="text-sm text-[#8d3a32]">{errors.property_id}</p>}
            <button type="submit" disabled={processing} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                {processing ? 'Enviando...' : 'Enviar mensagem'}
            </button>
        </form>
    );
}

function Field({ label, error, children }) {
    return (
        <div>
            <label htmlFor={children.props.id} className="text-sm font-semibold">{label}</label>
            {children}
            {error && <p className="mt-1 text-sm text-[#8d3a32]">{error}</p>}
        </div>
    );
}

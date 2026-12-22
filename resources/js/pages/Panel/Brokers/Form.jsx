import { Head, Link, useForm } from '@inertiajs/react';
import FormField from '../../../Components/FormField';
import PanelLayout from '../../../Layouts/PanelLayout';

const fieldClass = 'mt-1 w-full rounded-lg border border-[#e4e0d8] bg-white px-3 py-2 text-base outline-none focus:border-[#1d738c]';

export default function Form({ scope, record, roles, employmentTypes, states, managers }) {
    const self = scope === 'self';
    const { data, setData, post, processing, errors, transform } = useForm({
        name: record?.name ?? '',
        email: record?.email ?? '',
        password: '',
        password_confirmation: '',
        role: record?.role ?? 'corretor',
        cpf: record?.cpf ?? '',
        birth_date: record?.birth_date ?? '',
        phone: record?.phone ?? '',
        whatsapp: record?.whatsapp ?? '',
        address: record?.address ?? '',
        photo: null,
        remove_photo: false,
        creci_number: record?.creci_number ?? '',
        creci_state: record?.creci_state ?? 'SP',
        hired_at: record?.hired_at ?? '',
        employment_type: record?.employment_type ?? '',
        commission_percent: record?.commission_percent ?? '',
        notes: record?.notes ?? '',
        manager_user_id: record?.manager_user_id ?? '',
    });

    function submit(event) {
        event.preventDefault();
        transform((form) => {
            const payload = self
                ? {
                    birth_date: form.birth_date,
                    phone: form.phone,
                    whatsapp: form.whatsapp,
                    address: form.address,
                    notes: form.notes,
                    photo: form.photo,
                    remove_photo: form.remove_photo ? 1 : 0,
                    _method: 'patch',
                }
                : {
                    ...form,
                    remove_photo: form.remove_photo ? 1 : 0,
                    ...(record ? { _method: 'put' } : {}),
                };

            if (!payload.photo) {
                delete payload.photo;
            }

            return payload;
        });

        const url = !record
            ? '/painel/corretores'
            : self
                ? `/painel/corretores/${record.id}/perfil`
                : `/painel/corretores/${record.id}`;

        post(url, { forceFormData: true });
    }

    const title = !record ? 'Novo corretor' : self ? 'Meus dados' : 'Editar corretor';

    return (
        <PanelLayout>
            <Head title={title} />
            <div className="flex items-center justify-between gap-4">
                <h1 className="text-3xl font-semibold tracking-tight">{title}</h1>
                <Link href={record ? `/painel/corretores/${record.id}` : '/painel/corretores'} className="text-sm font-semibold text-[#5c675f]">
                    Cancelar
                </Link>
            </div>

            <form onSubmit={submit} className="mt-6 max-w-3xl space-y-8">
                <Section title="Dados pessoais">
                    {!self && (
                        <FormField label="Nome completo" error={errors.name} required>
                            <input id="name" value={data.name} onChange={(event) => setData('name', event.target.value)} className={fieldClass} />
                        </FormField>
                    )}
                    <div className="grid gap-4 sm:grid-cols-2">
                        {!self && (
                            <FormField label="CPF" error={errors.cpf}>
                                <input id="cpf" value={data.cpf} onChange={(event) => setData('cpf', event.target.value)} inputMode="numeric" className={fieldClass} />
                            </FormField>
                        )}
                        <FormField label="Data de nascimento" error={errors.birth_date}>
                            <input id="birth_date" type="date" value={data.birth_date} onChange={(event) => setData('birth_date', event.target.value)} className={fieldClass} />
                        </FormField>
                    </div>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField label="Telefone" error={errors.phone} required>
                            <input id="phone" value={data.phone} onChange={(event) => setData('phone', event.target.value)} inputMode="tel" className={fieldClass} />
                        </FormField>
                        <FormField label="WhatsApp" error={errors.whatsapp}>
                            <input id="whatsapp" value={data.whatsapp} onChange={(event) => setData('whatsapp', event.target.value)} inputMode="tel" className={fieldClass} />
                        </FormField>
                    </div>
                    {!self && (
                        <FormField label="E-mail de acesso" error={errors.email} required>
                            <input id="email" type="email" value={data.email} onChange={(event) => setData('email', event.target.value)} className={fieldClass} />
                        </FormField>
                    )}
                    <FormField label="Endereço" error={errors.address}>
                        <input id="address" value={data.address} onChange={(event) => setData('address', event.target.value)} className={fieldClass} />
                    </FormField>
                    <FormField label="Fotografia" error={errors.photo}>
                        <input id="photo" type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setData('photo', event.target.files?.[0] ?? null)} className="mt-1 block w-full text-sm" />
                    </FormField>
                    {record?.photoUrl && (
                        <label className="flex items-center gap-2 text-sm">
                            <input id="remove_photo" type="checkbox" checked={data.remove_photo} onChange={(event) => setData('remove_photo', event.target.checked)} />
                            Remover a fotografia atual
                        </label>
                    )}
                </Section>

                {!self && (
                    <Section title="Dados profissionais">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField label="Número do CRECI" error={errors.creci_number} required>
                                <input id="creci_number" value={data.creci_number} onChange={(event) => setData('creci_number', event.target.value)} className={fieldClass} />
                            </FormField>
                            <FormField label="Estado do CRECI" error={errors.creci_state} required>
                                <select id="creci_state" value={data.creci_state} onChange={(event) => setData('creci_state', event.target.value)} className={fieldClass}>
                                    {states.map((state) => <option key={state.value} value={state.value}>{state.label}</option>)}
                                </select>
                            </FormField>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField label="Data de admissão" error={errors.hired_at} required>
                                <input id="hired_at" type="date" value={data.hired_at} onChange={(event) => setData('hired_at', event.target.value)} className={fieldClass} />
                            </FormField>
                            <FormField label="Tipo de vínculo" error={errors.employment_type}>
                                <select id="employment_type" value={data.employment_type} onChange={(event) => setData('employment_type', event.target.value)} className={fieldClass}>
                                    <option value="">Não informado</option>
                                    {employmentTypes.map((type) => <option key={type.value} value={type.value}>{type.label}</option>)}
                                </select>
                            </FormField>
                        </div>
                        <FormField label="Comissão padrão (%)" error={errors.commission_percent} required>
                            <input id="commission_percent" value={data.commission_percent} onChange={(event) => setData('commission_percent', event.target.value)} inputMode="decimal" className={fieldClass} />
                        </FormField>
                        <FormField label="Observações" error={errors.notes}>
                            <textarea id="notes" rows="4" value={data.notes} onChange={(event) => setData('notes', event.target.value)} className={fieldClass} />
                        </FormField>
                    </Section>
                )}

                {self && (
                    <Section title="Observações">
                        <FormField label="Observações" error={errors.notes}>
                            <textarea id="notes" rows="4" value={data.notes} onChange={(event) => setData('notes', event.target.value)} className={fieldClass} />
                        </FormField>
                    </Section>
                )}

                {!self && (
                    <Section title="Dados de acesso">
                        <FormField label={record ? 'Nova senha' : 'Senha inicial'} error={errors.password} required={!record}>
                            <input id="password" type="password" value={data.password} onChange={(event) => setData('password', event.target.value)} autoComplete="new-password" className={fieldClass} />
                        </FormField>
                        <FormField label="Confirme a senha" error={errors.password_confirmation}>
                            <input id="password_confirmation" type="password" value={data.password_confirmation} onChange={(event) => setData('password_confirmation', event.target.value)} autoComplete="new-password" className={fieldClass} />
                        </FormField>
                        <p className="text-sm text-[#5c675f]">
                            {record ? 'Deixe a senha em branco para manter a atual.' : 'A senha fica armazenada com hash. O mínimo é 8 caracteres.'}
                        </p>
                    </Section>
                )}

                {!self && (
                    <Section title="Configurações">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <FormField label="Perfil de acesso" error={errors.role} required>
                                <select id="role" value={data.role} onChange={(event) => setData('role', event.target.value)} className={fieldClass}>
                                    {roles.map((role) => <option key={role.value} value={role.value}>{role.label}</option>)}
                                </select>
                            </FormField>
                            <FormField label="Gerente" error={errors.manager_user_id}>
                                <select id="manager_user_id" value={data.manager_user_id} onChange={(event) => setData('manager_user_id', event.target.value)} className={fieldClass}>
                                    <option value="">Sem gerente</option>
                                    {managers.map((manager) => <option key={manager.value} value={manager.value}>{manager.label}</option>)}
                                </select>
                            </FormField>
                        </div>
                        <p className="text-sm text-[#5c675f]">O perfil de administrador não é atribuído por este formulário. Ativar ou desativar a conta fica na ficha do corretor.</p>
                    </Section>
                )}

                <button type="submit" disabled={processing} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                    {processing ? 'Salvando...' : 'Salvar'}
                </button>
            </form>
        </PanelLayout>
    );
}

function Section({ title, children }) {
    return (
        <fieldset className="space-y-4 rounded-xl border border-[#e4e0d8] bg-white p-4 sm:p-5">
            <legend className="px-1 text-sm font-semibold text-[#1d738c]">{title}</legend>
            {children}
        </fieldset>
    );
}

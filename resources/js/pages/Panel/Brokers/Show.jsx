import { Head, Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

export default function Show({ broker, canEdit, canEditProfile, canActivate, canDeactivate }) {
    const statusForm = useForm({ status: broker.active ? 'inactive' : 'active' });
    const [confirming, setConfirming] = useState(false);

    function changeStatus(event) {
        event.preventDefault();
        statusForm.patch(`/painel/corretores/${broker.id}/situacao`, {
            onFinish: () => setConfirming(false),
        });
    }

    return (
        <PanelLayout>
            <Head title={broker.name} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div className="flex items-center gap-4">
                    {broker.photoUrl ? (
                        <img src={broker.photoUrl} alt="" className="h-16 w-16 rounded-full object-cover" />
                    ) : (
                        <span className="flex h-16 w-16 items-center justify-center rounded-full bg-[#d5e3ea] text-xl font-semibold text-[#1d738c]">
                            {(broker.name || '?').trim().charAt(0).toUpperCase()}
                        </span>
                    )}
                    <div>
                        <h1 className="text-3xl font-semibold tracking-tight">{broker.name}</h1>
                        <p className="mt-1 text-sm text-[#5c675f]">CRECI {broker.creci} · {broker.status}</p>
                    </div>
                </div>
                <div className="flex flex-wrap gap-3">
                    {(canEdit || canEditProfile) && (
                        <Link href={`/painel/corretores/${broker.id}/edit`} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                            Editar
                        </Link>
                    )}
                    <Link href={canEditProfile && !canEdit ? '/painel' : '/painel/corretores'} className="px-2 py-2 text-sm font-semibold text-[#5c675f]">Voltar</Link>
                </div>
            </div>

            <div className="mt-8 grid gap-4 lg:grid-cols-2">
                <Card title="Dados pessoais">
                    <Row label="CPF" value={broker.cpf || 'Não informado'} />
                    <Row label="Nascimento" value={broker.birthDate || 'Não informado'} />
                    <Row label="Telefone" value={broker.phone} />
                    <Row label="WhatsApp" value={broker.whatsapp || 'Não informado'} />
                    <Row label="E-mail" value={broker.email} />
                    <Row label="Endereço" value={broker.address || 'Não informado'} />
                </Card>
                <Card title="Dados profissionais">
                    <Row label="CRECI" value={`${broker.creciNumber}/${broker.creciState}`} />
                    <Row label="Admissão" value={broker.hiredAt} />
                    <Row label="Vínculo" value={broker.employment || 'Não informado'} />
                    <Row label="Comissão padrão" value={broker.commission} />
                    <Row label="Gerente" value={broker.manager || 'Sem gerente'} />
                    <Row label="Observações" value={broker.notes || 'Nenhuma'} />
                </Card>
                <Card title="Acesso">
                    <Row label="E-mail de acesso" value={broker.email} />
                    <Row label="Perfil" value={broker.role} />
                    <Row label="Situação" value={broker.status} />
                    <Row label="Cadastro" value={broker.registeredAt} />
                </Card>
                <Card title="Atividade registrada">
                    <Row label="Visitas lançadas por esta pessoa" value={String(broker.visitsRecorded)} />
                    <Row label="Mudanças de etapa registradas" value={String(broker.stageChanges)} />
                    <p className="text-sm leading-relaxed text-[#5c675f]">
                        Os indicadores da carteira individual entram quando cada imóvel, cliente e negociação tiver um responsável.
                    </p>
                </Card>
            </div>

            {(canDeactivate || (canActivate && !broker.active)) && (
                <form onSubmit={changeStatus} className="mt-6 rounded-xl border border-[#e4e0d8] bg-white p-4">
                    <h2 className="text-lg font-semibold">{broker.active ? 'Desativar acesso' : 'Ativar acesso'}</h2>
                    <p className="mt-2 max-w-2xl text-sm leading-relaxed text-[#5c675f]">
                        {broker.active
                            ? 'A pessoa deixa de entrar no sistema. Imóveis, clientes, visitas e negociações em que ela aparece continuam guardados.'
                            : 'A pessoa volta a poder entrar com o e-mail e a senha já cadastrados.'}
                    </p>
                    {confirming ? (
                        <div className="mt-4 flex flex-wrap gap-3">
                            <button type="submit" disabled={statusForm.processing} className="rounded-lg bg-[#8d3a32] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60">
                                {statusForm.processing ? 'Salvando...' : broker.active ? 'Confirmar desativação' : 'Confirmar ativação'}
                            </button>
                            <button type="button" onClick={() => setConfirming(false)} className="text-sm font-semibold text-[#5c675f]">Cancelar</button>
                        </div>
                    ) : (
                        <button type="button" onClick={() => setConfirming(true)} className="mt-4 rounded-lg border border-[#8d3a32] px-4 py-2.5 text-sm font-semibold text-[#8d3a32]">
                            {broker.active ? 'Desativar' : 'Ativar'}
                        </button>
                    )}
                    {statusForm.errors.status && <p className="mt-2 text-sm text-[#8d3a32]">{statusForm.errors.status}</p>}
                </form>
            )}

            <section className="mt-8">
                <h2 className="text-lg font-semibold">Registro da ficha</h2>
                {broker.activities.length === 0 ? (
                    <p className="mt-3 text-sm text-[#5c675f]">Nenhuma operação registrada.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-[#e4e0d8] overflow-hidden rounded-xl border border-[#e4e0d8] bg-white">
                        {broker.activities.map((activity, index) => (
                            <li key={`${activity.at}-${index}`} className="px-4 py-3">
                                <p className="text-sm">{activity.body}</p>
                                <p className="mt-1 text-xs text-[#5c675f]">{activity.at}{activity.author ? ` · ${activity.author}` : ''}</p>
                            </li>
                        ))}
                    </ul>
                )}
            </section>
        </PanelLayout>
    );
}

function Card({ title, children }) {
    return (
        <section className="space-y-3 rounded-xl border border-[#e4e0d8] bg-white p-4">
            <h2 className="text-lg font-semibold">{title}</h2>
            {children}
        </section>
    );
}

function Row({ label, value }) {
    return (
        <p className="text-sm">
            <span className="font-semibold">{label}: </span>
            <span className="text-[#3d4741]">{value}</span>
        </p>
    );
}

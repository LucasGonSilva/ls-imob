import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import PanelLayout from '../../../Layouts/PanelLayout';

export default function Show({ property }) {
    const [confirming, setConfirming] = useState(false);

    function destroy() {
        router.delete(`/painel/imoveis/${property.id}`);
    }

    return (
        <PanelLayout>
            <Head title={property.title} />
            <div className="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <p className="text-xs font-semibold tracking-[0.08em] text-[#1d738c] uppercase">
                        {property.code} · {property.category}
                    </p>
                    <h1 className="mt-2 text-3xl font-semibold tracking-tight">{property.title}</h1>
                    <p className="mt-2 text-sm text-[#5c675f]">
                        {property.neighborhood}, {property.city}/{property.state}
                    </p>
                    <p className="mt-1 text-sm text-[#5c675f]">Responsável: {property.responsible}</p>
                    {property.sharedWith.length > 0 && (
                        <p className="mt-1 text-sm text-[#5c675f]">Compartilhado com {property.sharedWith.join(', ')}</p>
                    )}
                </div>
                <div className="flex gap-3">
                    <Link href={`/painel/imoveis/${property.id}/edit`} className="rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                        Editar
                    </Link>
                    <Link href="/painel/imoveis" className="px-2 py-2.5 text-sm font-semibold text-[#5c675f]">
                        Voltar
                    </Link>
                </div>
            </div>

            <div className="mt-4 flex flex-wrap gap-2 text-xs">
                <span className="rounded-full bg-white px-2 py-1">{property.isPublished ? 'Publicado' : 'Rascunho'}</span>
                <span className="rounded-full bg-white px-2 py-1">{property.availability}</span>
                <span className="rounded-full bg-white px-2 py-1">{property.purpose}</span>
                {property.isFeatured && <span className="rounded-full bg-white px-2 py-1">Destaque</span>}
            </div>

            <p className="mt-6 text-lg font-semibold">{property.priceLabel}</p>
            <p className="mt-4 max-w-3xl whitespace-pre-wrap text-base leading-relaxed">{property.description}</p>
            <p className="mt-4 text-sm text-[#5c675f]">{property.address}</p>

            {property.details.length > 0 && (
                <dl className="mt-8 grid gap-4 sm:grid-cols-3">
                    {property.details.map((detail) => (
                        <div key={detail.label} className="rounded-xl bg-white px-4 py-3">
                            <dt className="text-xs text-[#5c675f]">{detail.label}</dt>
                            <dd className="mt-1 font-semibold">{detail.value}</dd>
                        </div>
                    ))}
                </dl>
            )}

            {property.features.length > 0 && (
                <ul className="mt-6 flex flex-wrap gap-2">
                    {property.features.map((feature) => (
                        <li key={feature} className="rounded-full bg-white px-3 py-1 text-sm">{feature}</li>
                    ))}
                </ul>
            )}

            <section className="mt-8">
                <h2 className="text-lg font-semibold">Fotos</h2>
                {property.images.length === 0 ? (
                    <p className="mt-3 text-sm text-[#5c675f]">Nenhuma foto enviada.</p>
                ) : (
                    <ul className="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        {property.images.map((image) => (
                            <li key={image.id} className="overflow-hidden rounded-xl bg-white">
                                <img src={image.url} alt={image.name} className="aspect-[4/3] w-full object-cover" />
                                {image.isCover && <p className="px-3 py-2 text-xs font-semibold text-[#1d738c]">Capa</p>}
                            </li>
                        ))}
                    </ul>
                )}
            </section>

            {property.canDelete && <section className="mt-10 border-t border-[#e4e0d8] pt-6">
                {confirming ? (
                    <div className="max-w-xl rounded-xl bg-white p-4">
                        <p className="text-sm leading-relaxed">
                            O imóvel sai da lista. O código continua reservado.
                        </p>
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
                        Excluir imóvel
                    </button>
                )}
            </section>}
        </PanelLayout>
    );
}

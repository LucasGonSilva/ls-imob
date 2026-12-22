import { useState } from 'react';
import InterestForm from '../Components/InterestForm';
import Seo from '../Components/Seo';
import PublicLayout from '../Layouts/PublicLayout';

export default function Property({ property }) {
    const coverIndex = Math.max(0, property.images.findIndex((image) => image.isCover));
    const [current, setCurrent] = useState(coverIndex);
    const image = property.images[current];

    return (
        <PublicLayout>
            <Seo title={property.title} description={property.summary || property.title} url={property.url} image={property.image} />
            <p className="text-xs font-semibold tracking-[0.08em] text-[#1d738c] uppercase">
                {property.code} · {property.category}
            </p>
            <h1 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">{property.title}</h1>
            <p className="mt-2 text-sm text-[#5c675f]">{property.neighborhood}, {property.city}/{property.state}</p>

            <div className="mt-4 flex flex-wrap gap-2 text-xs">
                <span className="rounded-full bg-white px-2 py-1">{property.purpose}</span>
                <span className="rounded-full bg-white px-2 py-1">{property.availabilityLabel}</span>
            </div>

            {!property.isAvailable && (
                <p className="mt-4 rounded-lg bg-white px-4 py-3 text-sm">Este imóvel não está mais disponível.</p>
            )}

            <div className="mt-6 grid gap-8 lg:grid-cols-[minmax(0,1.4fr)_minmax(18rem,0.8fr)]">
                <div>
                    {image ? (
                        <img src={image.url} alt={image.name || property.title} className="aspect-[4/3] w-full rounded-xl object-cover" />
                    ) : (
                        <p className="flex aspect-[4/3] items-center justify-center rounded-xl bg-white text-sm text-[#5c675f]">Sem fotos</p>
                    )}
                    {property.images.length > 1 && (
                        <ul className="mt-3 grid grid-cols-4 gap-2 sm:grid-cols-6">
                            {property.images.map((item, index) => (
                                <li key={item.url}>
                                    <button type="button" onClick={() => setCurrent(index)} className={index === current ? 'overflow-hidden rounded-lg ring-2 ring-[#1d738c]' : 'overflow-hidden rounded-lg'}>
                                        <img src={item.url} alt="" loading="lazy" className="aspect-square w-full object-cover" />
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}

                    <p className="mt-6 text-lg font-semibold">{property.priceLabel}</p>
                    <p className="mt-4 whitespace-pre-wrap text-base leading-relaxed">{property.description}</p>
                    <p className="mt-4 text-sm text-[#5c675f]">{property.address}</p>

                    {property.details.length > 0 && (
                        <dl className="mt-6 grid gap-3 sm:grid-cols-2">
                            {property.details.map((detail) => (
                                <div key={detail.label} className="rounded-xl bg-white px-4 py-3">
                                    <dt className="text-xs text-[#5c675f]">{detail.label}</dt>
                                    <dd className="mt-1 font-semibold">{detail.value}</dd>
                                </div>
                            ))}
                        </dl>
                    )}

                    {property.features.length > 0 && (
                        <ul className="mt-4 flex flex-wrap gap-2">
                            {property.features.map((feature) => (
                                <li key={feature} className="rounded-full bg-white px-3 py-1 text-sm">{feature}</li>
                            ))}
                        </ul>
                    )}
                </div>

                <aside className="h-fit rounded-xl bg-white p-5">
                    <h2 className="text-lg font-semibold">Tenho interesse</h2>
                    <p className="mt-2 text-sm leading-relaxed text-[#5c675f]">
                        Envie seus dados. Sidney retorna o contato sobre este imóvel.
                    </p>
                    {property.whatsappUrl && (
                        <a href={property.whatsappUrl} className="mt-4 inline-block text-sm font-semibold text-[#1d738c]" target="_blank" rel="noreferrer">
                            Chamar no WhatsApp
                        </a>
                    )}
                    <div className="mt-4">
                        <InterestForm propertyId={property.id} />
                    </div>
                </aside>
            </div>
        </PublicLayout>
    );
}

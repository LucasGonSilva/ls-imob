import { Link } from '@inertiajs/react';

export default function PropertyCard({ property }) {
    return (
        <Link href={`/imoveis/${property.slug}`} className="overflow-hidden rounded-2xl border border-[#e4e0d8] bg-white shadow-sm">
            <span className="relative block">
                {property.coverUrl ? (
                    <img src={property.coverUrl} alt="" loading="lazy" className="aspect-[4/3] w-full object-cover" />
                ) : (
                    <span className="flex aspect-[4/3] items-center justify-center bg-[#f3f0ea] text-sm text-[#5c675f]">Sem foto</span>
                )}
                <span className="absolute top-3 left-3 flex flex-wrap gap-2">
                    {property.purpose && (
                        <span className="rounded-full bg-white/95 px-2.5 py-1 text-xs font-semibold text-[#1d738c]">{property.purpose}</span>
                    )}
                    <span className="rounded-full bg-[#1d738c] px-2.5 py-1 text-xs font-semibold text-white">{property.category}</span>
                </span>
            </span>
            <span className="block p-4">
                <span className="text-xs font-semibold tracking-wide text-[#5c675f] uppercase">{property.code}</span>
                <span className="mt-1 block text-lg font-semibold">{property.title}</span>
                <span className="mt-1 block text-sm text-[#5c675f]">{property.neighborhood}, {property.city}</span>
                <span className="mt-3 block text-base font-semibold text-[#1d738c]">{property.priceLabel}</span>
            </span>
        </Link>
    );
}

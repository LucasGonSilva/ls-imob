import { Link } from '@inertiajs/react';
import Seo from '../Components/Seo';
import PublicLayout from '../Layouts/PublicLayout';

export default function About({ url }) {
    return (
        <PublicLayout>
            <Seo
                title="O corretor"
                description="Sidney Santos acompanha a compra, a venda e o aluguel de imóveis residenciais, comerciais e rurais."
                url={url}
            />
            <h1 className="text-3xl font-semibold tracking-tight sm:text-4xl">Sidney Santos</h1>
            <div className="mt-6 max-w-2xl space-y-4 text-base leading-relaxed text-[#3d4741]">
                <p>
                    Sidney acompanha a compra, a venda e o aluguel de casas, apartamentos, terrenos, salas, galpões, chácaras, sítios e fazendas.
                </p>
                <p>
                    O catálogo mostra os imóveis que o escritório publicou, com fotos, valor e localização. O contato é direto, pelo formulário ou pelo WhatsApp.
                </p>
            </div>
            <Link href="/contato" className="mt-8 inline-block rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white">
                Falar com Sidney
            </Link>
        </PublicLayout>
    );
}

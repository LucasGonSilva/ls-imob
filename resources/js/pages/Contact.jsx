import { usePage } from '@inertiajs/react';
import InterestForm from '../Components/InterestForm';
import Seo from '../Components/Seo';
import PublicLayout from '../Layouts/PublicLayout';

export default function Contact({ url }) {
    const { contact } = usePage().props;

    return (
        <PublicLayout>
            <Seo
                title="Contato"
                description="Fale com Sidney Santos sobre compra, venda ou aluguel de imóveis."
                url={url}
            />
            <h1 className="text-3xl font-semibold tracking-tight">Contato</h1>
            <p className="mt-3 max-w-xl text-base leading-relaxed text-[#5c675f]">
                Envie uma mensagem sobre um imóvel ou sobre o que você procura.
            </p>

            <div className="mt-8 grid gap-8 lg:grid-cols-[minmax(0,1fr)_20rem]">
                <div className="rounded-xl bg-white p-5">
                    <InterestForm />
                </div>
                <aside className="space-y-3 text-sm">
                    {contact.whatsapp && (
                        <a href={contact.whatsapp} className="block font-semibold text-[#1d738c]" target="_blank" rel="noreferrer">
                            Chamar no WhatsApp
                        </a>
                    )}
                    {contact.email && (
                        <a href={`mailto:${contact.email}`} className="block font-semibold text-[#1d738c]">
                            {contact.email}
                        </a>
                    )}
                    {!contact.whatsapp && !contact.email && (
                        <p className="leading-relaxed text-[#5c675f]">O formulário envia a mensagem direto para o escritório.</p>
                    )}
                </aside>
            </div>
        </PublicLayout>
    );
}

import { Link, router } from '@inertiajs/react';
import PropertyCard from '../Components/PropertyCard';
import Seo from '../Components/Seo';
import PublicLayout from '../Layouts/PublicLayout';

export default function Home({ heading, properties, url }) {
    function search(event) {
        event.preventDefault();
        const data = new FormData(event.currentTarget);
        const query = { purpose: String(data.get('purpose') || 'venda') };
        const term = String(data.get('q') || '').trim();

        if (term !== '') {
            query.q = term;
        }

        router.get('/imoveis', query);
    }

    return (
        <PublicLayout bleed>
            <Seo
                title="Início"
                description="Casas, apartamentos, terrenos e propriedades rurais com atendimento direto de Sidney Santos."
                url={url}
            />
            <section className="relative overflow-hidden bg-[#0d3d4e] text-white">
                <div
                    className="pointer-events-none absolute inset-0 bg-[radial-gradient(ellipse_at_top_right,rgba(255,255,255,0.18),transparent_42%),linear-gradient(165deg,#1d738c_0%,#0f5164_48%,#0b3948_100%)]"
                    aria-hidden="true"
                />
                <svg
                    className="pointer-events-none absolute inset-x-0 bottom-0 h-36 w-full text-white/10 sm:h-44"
                    viewBox="0 0 1200 180"
                    preserveAspectRatio="none"
                    aria-hidden="true"
                >
                    <path fill="currentColor" d="M0 180V110l70-48 70 48v70H0Zm180 0V92l90-62 90 62v88H180Zm220 0V78l110-74 110 74v102H400Zm260 0V96l80-54 80 54v84H660Zm200 0V70l120-80 120 80v110H860Zm280 0V104l60-40 60 40v76h-120Z" />
                </svg>
                <div className="relative mx-auto w-full max-w-6xl px-4 py-16 sm:py-24">
                    <h1 className="max-w-2xl text-4xl font-semibold tracking-tight sm:text-6xl sm:leading-[1.05]">
                        O imóvel certo, com atendimento <span className="text-[#f4efe4]">direto</span>.
                    </h1>
                    <p className="mt-5 max-w-xl text-base leading-relaxed text-white/80">
                        Casas, apartamentos, terrenos e propriedades rurais. Sidney Santos acompanha a compra, a venda e o aluguel.
                    </p>
                    <form onSubmit={search} className="mt-8 max-w-3xl rounded-2xl bg-white p-3 text-[#1c241f] shadow-[0_18px_40px_rgba(6,24,32,0.28)] sm:p-4">
                        <fieldset>
                            <legend className="sr-only">Finalidade</legend>
                            <div className="flex gap-2">
                                <label className="cursor-pointer">
                                    <input type="radio" name="purpose" value="venda" defaultChecked className="peer sr-only" />
                                    <span className="inline-flex rounded-full px-4 py-1.5 text-sm font-semibold text-[#5c675f] peer-checked:bg-[#1d738c] peer-checked:text-white">Comprar</span>
                                </label>
                                <label className="cursor-pointer">
                                    <input type="radio" name="purpose" value="aluguel" className="peer sr-only" />
                                    <span className="inline-flex rounded-full px-4 py-1.5 text-sm font-semibold text-[#5c675f] peer-checked:bg-[#1d738c] peer-checked:text-white">Alugar</span>
                                </label>
                            </div>
                        </fieldset>
                        <div className="mt-3 flex flex-col gap-2 sm:flex-row">
                            <label className="sr-only" htmlFor="home-search">Cidade, bairro ou código</label>
                            <input
                                id="home-search"
                                name="q"
                                placeholder="Cidade, bairro ou código"
                                className="w-full rounded-full border border-[#e4e0d8] px-4 py-3 text-sm outline-none focus:border-[#1d738c]"
                            />
                            <button type="submit" className="rounded-full bg-[#1d738c] px-6 py-3 text-sm font-semibold text-white">
                                Buscar
                            </button>
                        </div>
                    </form>
                </div>
            </section>

            <section className="mx-auto w-full max-w-6xl px-4 py-12">
                <div className="flex items-end justify-between gap-4">
                    <div>
                        <h2 className="text-2xl font-semibold tracking-tight">{heading}</h2>
                        <p className="mt-1 text-sm text-[#5c675f]">Publicados no catálogo de Sidney Santos.</p>
                    </div>
                    <Link href="/imoveis" className="shrink-0 text-sm font-semibold text-[#1d738c]">Ver todos</Link>
                </div>
                {properties.length === 0 ? (
                    <p className="mt-6 max-w-xl text-sm leading-relaxed text-[#5c675f]">
                        Os imóveis publicados aparecem aqui. O catálogo está vazio no momento.
                    </p>
                ) : (
                    <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        {properties.map((property) => <PropertyCard key={property.slug} property={property} />)}
                    </div>
                )}
            </section>
        </PublicLayout>
    );
}

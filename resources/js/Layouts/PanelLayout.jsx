import { Link, router, usePage } from '@inertiajs/react';
import BrandMark from '../Components/BrandMark';

export default function PanelLayout({ children }) {
    const { auth, flash } = usePage().props;

    function logout(event) {
        event.preventDefault();
        router.post('/logout');
    }

    return (
        <div className="min-h-screen bg-[#f7f5f1] text-[#1c241f]">
            <header className="border-b border-[#e4e0d8] bg-white">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-4">
                    <div className="flex flex-wrap items-center gap-x-5 gap-y-2">
                        <Link href="/painel" className="shrink-0">
                            <BrandMark className="h-12 w-auto" />
                        </Link>
                        <Link href="/painel/imoveis" className="text-sm font-semibold">Imóveis</Link>
                        <Link href="/painel/clientes" className="text-sm font-semibold">Clientes</Link>
                        <Link href="/painel/interessados" className="text-sm font-semibold">Interessados</Link>
                        <Link href="/painel/visitas" className="text-sm font-semibold">Visitas</Link>
                        <Link href="/painel/negociacoes" className="text-sm font-semibold">Negociações</Link>
                        <Link href="/painel/relatorios" className="text-sm font-semibold">Relatórios</Link>
                        {(auth.user?.role === 'admin' || auth.user?.role === 'gerente') && (
                            <Link href="/painel/corretores" className="text-sm font-semibold">Corretores</Link>
                        )}
                        {auth.user?.role === 'corretor' && auth.user.brokerUrl && (
                            <Link href={auth.user.brokerUrl} className="text-sm font-semibold">Meu perfil</Link>
                        )}
                    </div>
                    <div className="flex items-center gap-4">
                        <span className="hidden text-sm text-[#5c675f] sm:inline">{auth.user?.name}</span>
                        <button
                            type="button"
                            onClick={logout}
                            className="text-sm font-semibold text-[#1c241f]"
                        >
                            Sair
                        </button>
                    </div>
                </div>
            </header>
            <main className="mx-auto w-full max-w-6xl px-4 py-8">
                {flash?.success && (
                    <p className="mb-6 rounded-lg border border-[#d5e3ea] bg-white px-4 py-3 text-sm text-[#1d738c]">
                        {flash.success}
                    </p>
                )}
                {children}
            </main>
        </div>
    );
}

import { Link, usePage } from '@inertiajs/react';
import BrandMark from '../Components/BrandMark';

const links = [
    { href: '/', label: 'Início' },
    { href: '/imoveis', label: 'Imóveis' },
    { href: '/sobre', label: 'O corretor' },
    { href: '/contato', label: 'Contato' },
];

export default function PublicLayout({ children, bleed = false }) {
    const page = usePage();
    const { auth, flash } = page.props;
    const path = page.url.split('?')[0];

    return (
        <div className="flex min-h-screen flex-col bg-[#f7f5f1] text-[#1c241f]">
            <header className="border-b border-[#e4e0d8] bg-white">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-x-6 gap-y-3 px-4 py-4">
                    <Link href="/" className="shrink-0">
                        <BrandMark className="h-14 w-auto sm:h-16" />
                    </Link>
                    <nav className="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm font-semibold">
                        {links.map((link) => (
                            <Link
                                key={link.href}
                                href={link.href}
                                className={path === link.href ? 'text-[#1d738c]' : 'text-[#1c241f]'}
                            >
                                {link.label}
                            </Link>
                        ))}
                        <Link href={auth.user ? '/painel' : '/login'}>
                            {auth.user ? 'Painel' : 'Área do corretor'}
                        </Link>
                    </nav>
                </div>
            </header>
            <main className={bleed ? 'w-full flex-1' : 'mx-auto w-full max-w-6xl flex-1 px-4 py-10'}>
                {flash?.success && (
                    <div className={bleed ? 'mx-auto w-full max-w-6xl px-4 pt-6' : undefined}>
                        <p className="mb-6 rounded-lg border border-[#d5e3ea] bg-white px-4 py-3 text-sm text-[#1d738c]">
                            {flash.success}
                        </p>
                    </div>
                )}
                {children}
            </main>
            <footer className="border-t border-[#e4e0d8] bg-white">
                <div className="mx-auto flex w-full max-w-6xl flex-wrap items-center justify-between gap-3 py-6 pr-40 pl-4 text-sm text-[#5c675f]">
                    <BrandMark className="h-12 w-auto" />
                    <Link href="/contato" className="font-semibold text-[#1d738c]">Falar com Sidney</Link>
                </div>
            </footer>
            {path !== '/contato' && (
                <Link
                    href="/contato"
                    className="fixed right-4 bottom-4 z-30 rounded-full bg-[#1d738c] px-4 py-3 text-sm font-semibold text-white shadow-lg"
                >
                    Fale conosco
                </Link>
            )}
        </div>
    );
}

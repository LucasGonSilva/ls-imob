import { Head, useForm } from '@inertiajs/react';
import PublicLayout from '../../Layouts/PublicLayout';

export default function Login({ status }) {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    function submit(event) {
        event.preventDefault();
        post('/login', {
            onFinish: () => setData('password', ''),
        });
    }

    return (
        <PublicLayout>
            <Head title="Entrar" />
            <form onSubmit={submit} className="mx-auto w-full max-w-md rounded-xl border border-[#e4e0d8] bg-white p-6">
                <h1 className="text-2xl font-semibold tracking-tight">Entrar no painel</h1>
                <p className="mt-2 text-sm leading-relaxed text-[#5c675f]">
                    Acesso restrito à equipe do escritório.
                </p>

                {status && (
                    <p className="mt-4 rounded-lg bg-[#f7f5f1] px-3 py-2 text-sm text-[#1d738c]">{status}</p>
                )}

                <div className="mt-6">
                    <label htmlFor="email" className="text-sm font-semibold">E-mail</label>
                    <input
                        id="email"
                        type="email"
                        name="email"
                        autoComplete="username"
                        value={data.email}
                        onChange={(event) => setData('email', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-[#e4e0d8] px-3 py-2 text-base outline-none focus:border-[#1d738c]"
                    />
                    {errors.email && <p className="mt-1 text-sm text-[#8d3a32]">{errors.email}</p>}
                </div>

                <div className="mt-4">
                    <label htmlFor="password" className="text-sm font-semibold">Senha</label>
                    <input
                        id="password"
                        type="password"
                        name="password"
                        autoComplete="current-password"
                        value={data.password}
                        onChange={(event) => setData('password', event.target.value)}
                        className="mt-1 w-full rounded-lg border border-[#e4e0d8] px-3 py-2 text-base outline-none focus:border-[#1d738c]"
                    />
                    {errors.password && <p className="mt-1 text-sm text-[#8d3a32]">{errors.password}</p>}
                </div>

                <label className="mt-4 flex items-center gap-2 text-sm text-[#5c675f]">
                    <input
                        type="checkbox"
                        name="remember"
                        checked={data.remember}
                        onChange={(event) => setData('remember', event.target.checked)}
                    />
                    Manter conectado neste aparelho
                </label>

                <button
                    type="submit"
                    disabled={processing}
                    className="mt-6 w-full rounded-lg bg-[#1d738c] px-4 py-2.5 text-sm font-semibold text-white disabled:opacity-60"
                >
                    {processing ? 'Entrando...' : 'Entrar'}
                </button>
            </form>
        </PublicLayout>
    );
}

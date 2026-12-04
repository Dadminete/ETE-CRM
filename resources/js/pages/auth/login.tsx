import { Form, Head } from '@inertiajs/react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';
import { request } from '@/routes/password';
import { LockKeyhole, UserRound } from 'lucide-react';

type Props = {
    status?: string;
    canResetPassword: boolean;
};

export default function Login({ status, canResetPassword }: Props) {
    return (
        <>
            <Head title="Acceso al CRM | ETE" />

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-6"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-5">
                            <div className="grid gap-2.5">
                                <Label
                                    htmlFor="username"
                                    className="text-sm font-medium text-slate-700"
                                >
                                    Usuario o correo electrónico
                                </Label>
                                <div className="relative">
                                    <UserRound
                                        className="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-slate-400"
                                        aria-hidden="true"
                                    />
                                    <Input
                                        id="username"
                                        type="text"
                                        name="username"
                                        required
                                        autoFocus
                                        tabIndex={1}
                                        autoComplete="username"
                                        placeholder="Usuario o correo"
                                        className="h-12 rounded-xl border-slate-200 bg-slate-50/60 pl-11 text-sm placeholder:text-slate-400 focus-visible:bg-white focus-visible:ring-blue-600/15"
                                    />
                                </div>
                                <InputError message={errors.username} />
                            </div>

                            <div className="grid gap-2.5">
                                <div className="flex items-center justify-between">
                                    <Label
                                        htmlFor="password"
                                        className="text-sm font-medium text-slate-700"
                                    >
                                        Contraseña
                                    </Label>
                                    {canResetPassword && (
                                        <TextLink
                                            href={request()}
                                            className="text-xs font-medium text-blue-700 decoration-blue-200 underline-offset-4 hover:text-blue-800 hover:underline"
                                            tabIndex={3}
                                        >
                                            ¿Olvidaste tu contraseña?
                                        </TextLink>
                                    )}
                                </div>
                                <div className="relative">
                                    <LockKeyhole
                                        className="pointer-events-none absolute top-1/2 left-3.5 z-10 size-[17px] -translate-y-1/2 text-slate-400"
                                        aria-hidden="true"
                                    />
                                    <PasswordInput
                                        id="password"
                                        name="password"
                                        required
                                        tabIndex={2}
                                        autoComplete="current-password"
                                        placeholder="Ingresa tu contraseña"
                                        className="h-12 rounded-xl border-slate-200 bg-slate-50/60 pl-11 text-sm placeholder:text-slate-400 focus-visible:bg-white focus-visible:ring-blue-600/15"
                                    />
                                </div>
                                <InputError message={errors.password} />
                            </div>

                            <div className="flex items-center gap-2.5 pt-0.5">
                                <Checkbox
                                    id="remember"
                                    name="remember"
                                    tabIndex={4}
                                    className="size-4 rounded border-slate-300 data-[state=checked]:border-blue-700 data-[state=checked]:bg-blue-700"
                                />
                                <Label
                                    htmlFor="remember"
                                    className="cursor-pointer text-sm text-slate-600"
                                >
                                    Mantener mi sesión
                                </Label>
                            </div>

                            <Button
                                type="submit"
                                className="mt-1 h-12 w-full rounded-xl bg-blue-700 text-sm font-semibold text-white shadow-lg shadow-blue-900/15 transition-colors hover:bg-blue-800 focus-visible:ring-blue-700/30"
                                tabIndex={5}
                                disabled={processing}
                                data-test="login-button"
                            >
                                {processing && <Spinner />}
                                Iniciar sesión
                            </Button>
                        </div>

                        <p className="text-center text-xs leading-5 text-slate-400">
                            Acceso reservado para el personal autorizado de ETE.
                        </p>
                    </>
                )}
            </Form>

            {status && (
                <div className="mb-4 text-center text-sm font-medium text-green-600">
                    {status}
                </div>
            )}
        </>
    );
}

Login.layout = {
    title: 'Bienvenido de nuevo',
    description:
        'Inicia sesión para gestionar clientes, facturación y servicios de internet.',
};

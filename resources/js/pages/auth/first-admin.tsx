import { Head, useForm } from '@inertiajs/react';
import { LockKeyhole, Mail, ShieldCheck, UserRound } from 'lucide-react';
import { FormEvent } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

export default function FirstAdmin() {
    const form = useForm({
        name: '',
        username: '',
        email: '',
        password: '',
        password_confirmation: '',
        confirm_email_ownership: false,
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        form.post('/setup');
    }

    return (
        <>
            <Head title="Crear administrador | ETE" />

            <div className="space-y-6">
                <div className="flex items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/80 p-4">
                    <ShieldCheck className="mt-0.5 size-5 shrink-0 text-blue-700" />
                    <div>
                        <p className="text-sm font-semibold text-slate-900">
                            Configuración inicial
                        </p>
                        <p className="mt-1 text-xs leading-5 text-slate-600">
                            Esta página crea el primer administrador y se
                            desactiva automáticamente después.
                        </p>
                    </div>
                </div>

                <form onSubmit={submit} className="space-y-4">
                    <div className="grid gap-2">
                        <Label
                            htmlFor="name"
                            className="text-sm font-medium text-slate-700"
                        >
                            Nombre completo
                        </Label>
                        <div className="relative">
                            <UserRound className="pointer-events-none absolute top-1/2 left-3.5 size-[17px] -translate-y-1/2 text-slate-400" />
                            <Input
                                id="name"
                                value={form.data.name}
                                onChange={(event) =>
                                    form.setData('name', event.target.value)
                                }
                                autoComplete="name"
                                required
                                autoFocus
                                placeholder="Tu nombre"
                                className="h-12 rounded-xl border-slate-200 bg-slate-50/60 pl-11 focus-visible:bg-white focus-visible:ring-blue-600/15"
                            />
                        </div>
                        <InputError message={form.errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="username"
                            className="text-sm font-medium text-slate-700"
                        >
                            Usuario para iniciar sesión
                        </Label>
                        <Input
                            id="username"
                            value={form.data.username}
                            onChange={(event) =>
                                form.setData('username', event.target.value)
                            }
                            autoComplete="username"
                            required
                            placeholder="ej. ete.admin"
                            className="h-12 rounded-xl border-slate-200 bg-slate-50/60 focus-visible:bg-white focus-visible:ring-blue-600/15"
                        />
                        <p className="text-xs text-slate-500">
                            Usa letras, números, puntos, guiones o guiones
                            bajos.
                        </p>
                        <InputError message={form.errors.username} />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="email"
                            className="text-sm font-medium text-slate-700"
                        >
                            Correo electrónico
                        </Label>
                        <div className="relative">
                            <Mail className="pointer-events-none absolute top-1/2 left-3.5 size-[17px] -translate-y-1/2 text-slate-400" />
                            <Input
                                id="email"
                                type="email"
                                value={form.data.email}
                                onChange={(event) =>
                                    form.setData('email', event.target.value)
                                }
                                autoComplete="email"
                                required
                                placeholder="tu@empresa.com"
                                className="h-12 rounded-xl border-slate-200 bg-slate-50/60 pl-11 focus-visible:bg-white focus-visible:ring-blue-600/15"
                            />
                        </div>
                        <InputError message={form.errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="password"
                            className="text-sm font-medium text-slate-700"
                        >
                            Contraseña
                        </Label>
                        <div className="relative">
                            <LockKeyhole className="pointer-events-none absolute top-1/2 left-3.5 z-10 size-[17px] -translate-y-1/2 text-slate-400" />
                            <PasswordInput
                                id="password"
                                value={form.data.password}
                                onChange={(event) =>
                                    form.setData('password', event.target.value)
                                }
                                autoComplete="new-password"
                                minLength={12}
                                required
                                placeholder="Mínimo 12 caracteres"
                                className="h-12 rounded-xl border-slate-200 bg-slate-50/60 pl-11 focus-visible:bg-white focus-visible:ring-blue-600/15"
                            />
                        </div>
                        <InputError message={form.errors.password} />
                    </div>

                    <div className="grid gap-2">
                        <Label
                            htmlFor="password_confirmation"
                            className="text-sm font-medium text-slate-700"
                        >
                            Confirmar contraseña
                        </Label>
                        <PasswordInput
                            id="password_confirmation"
                            value={form.data.password_confirmation}
                            onChange={(event) =>
                                form.setData(
                                    'password_confirmation',
                                    event.target.value,
                                )
                            }
                            autoComplete="new-password"
                            minLength={12}
                            required
                            className="h-12 rounded-xl border-slate-200 bg-slate-50/60 focus-visible:bg-white focus-visible:ring-blue-600/15"
                        />
                    </div>

                    <div className="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                        <Checkbox
                            id="confirm_email_ownership"
                            checked={form.data.confirm_email_ownership}
                            onCheckedChange={(checked) =>
                                form.setData(
                                    'confirm_email_ownership',
                                    checked === true,
                                )
                            }
                        />
                        <div className="grid gap-1">
                            <Label
                                htmlFor="confirm_email_ownership"
                                className="cursor-pointer text-sm font-medium text-slate-700"
                            >
                                Confirmo que tengo acceso a este correo
                            </Label>
                            <p className="text-xs leading-5 text-slate-500">
                                El correo se usará para recuperación y avisos de
                                seguridad.
                            </p>
                            <InputError
                                message={form.errors.confirm_email_ownership}
                            />
                        </div>
                    </div>

                    <Button
                        type="submit"
                        disabled={form.processing}
                        className="h-12 w-full rounded-xl bg-blue-700 text-sm font-semibold text-white shadow-lg shadow-blue-900/15 hover:bg-blue-800 focus-visible:ring-blue-700/30"
                    >
                        {form.processing && <Spinner />}
                        Crear administrador
                    </Button>
                </form>
            </div>
        </>
    );
}

FirstAdmin.layout = {
    title: 'Crea el acceso administrador',
    description:
        'Configura la primera cuenta segura para administrar el CRM de ETE.',
};

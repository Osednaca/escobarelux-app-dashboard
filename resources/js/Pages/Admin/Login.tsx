import { Head, useForm } from "@inertiajs/react";
import { useRef, type FormEvent } from "react";

export default function Login() {
  const passwordInput = useRef<HTMLInputElement>(null);
  const form = useForm({ email: "", password: "" });

  function submit(event: FormEvent<HTMLFormElement>) {
    event.preventDefault();
    form.post("/admin/login", {
      onError: () => passwordInput.current?.focus(),
      onFinish: () => form.reset("password"),
    });
  }

  return (
    <>
      <Head title="Acceso de administración" />
      <div className="grid min-h-screen bg-[#f6f5f0] lg:grid-cols-2">
        <aside className="flex flex-col justify-between bg-[#191a17] px-8 py-12 text-[#f6f5f0] sm:px-16 lg:min-h-screen lg:py-16">
          <div className="flex items-center gap-5">
            <span className="font-display text-5xl text-[#b09a64]">Eʟ</span>
            <div>
              <p className="text-sm tracking-[0.2em]">ESCOBARE LUX</p>
              <p className="mt-2 text-[10px] tracking-[0.24em] text-[#b6b4aa]">CUSTOMER EXPERIENCE</p>
            </div>
          </div>
          <div className="my-12 max-w-lg lg:my-24">
            <p className="mb-6 text-xs tracking-[0.2em] text-[#b09a64]">LOS ANGELES, CALIFORNIA</p>
            <h1 className="font-display text-5xl leading-[1.05] sm:text-6xl">Cada detalle<br />hace la diferencia.</h1>
            <p className="mt-7 max-w-sm text-sm leading-7 text-[#b6b4aa]">Un espacio para cuidar las relaciones que hacen único cada viaje.</p>
          </div>
          <p className="text-[11px] tracking-wide text-[#b6b4aa]">Un estándar superior.</p>
        </aside>
        <main className="flex items-center justify-center px-7 py-16 sm:px-16">
          <div className="w-full max-w-md">
            <p className="mb-5 text-[11px] tracking-[0.2em] text-[#8f7b4d]">ADMINISTRACIÓN</p>
            <h2 className="font-display text-5xl text-[#252722]">Bienvenido de nuevo.</h2>
            <p className="mt-4 text-sm leading-7 text-[#707368]">Accede con tu cuenta de administrador de Escobare Lux.</p>
            <form onSubmit={submit} className="mt-10 space-y-7">
              <div>
                <label htmlFor="admin-email" className="mb-3 block text-xs text-[#55584f]">Correo electrónico</label>
                <input id="admin-email" name="email" type="email" autoComplete="username" required maxLength={255}
                  value={form.data.email} onChange={(event) => form.setData("email", event.target.value)}
                  aria-invalid={Boolean(form.errors.email)} aria-describedby={form.errors.email ? "login-email-error" : undefined}
                  className="w-full rounded-sm border border-[#d9d8ce] bg-transparent px-4 py-3 text-sm outline-offset-4 focus:outline-[#a18a57]" />
                {form.errors.email && <p id="login-email-error" role="alert" className="mt-3 text-sm text-[#963f36]">{form.errors.email}</p>}
              </div>
              <div>
                <label htmlFor="admin-password" className="mb-3 block text-xs text-[#55584f]">Contraseña</label>
                <input ref={passwordInput} id="admin-password" name="password" type="password" autoComplete="current-password" required maxLength={4096}
                  value={form.data.password} onChange={(event) => form.setData("password", event.target.value)}
                  aria-invalid={Boolean(form.errors.password)} aria-describedby={form.errors.password ? "login-password-error" : undefined}
                  className="w-full rounded-sm border border-[#d9d8ce] bg-transparent px-4 py-3 text-sm outline-offset-4 focus:outline-[#a18a57]" />
                {form.errors.password && <p id="login-password-error" role="alert" className="mt-3 text-sm text-[#963f36]">{form.errors.password}</p>}
              </div>
              <button type="submit" disabled={form.processing} className="w-full rounded-sm bg-[#252722] px-5 py-4 text-sm text-[#f6f5f0] outline-offset-4 transition-colors hover:bg-[#393b32] focus:outline-[#a18a57] disabled:cursor-wait disabled:opacity-60">
                {form.processing ? "Accediendo…" : "Entrar al dashboard"}
              </button>
            </form>
            <p className="mt-8 text-xs leading-6 text-[#7b7e73]">Acceso exclusivo para cuentas de administración.</p>
          </div>
        </main>
      </div>
    </>
  );
}

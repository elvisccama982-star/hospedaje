import { createContext, useCallback, useContext, useEffect, useMemo, useState, type ReactNode } from 'react';
import { api, borrarSesion, cargarSesion, guardarSesion, guardarUsuario, leerUsuario, setOnUnauthorized } from './api';

export type Permisos = {
  reservas: boolean; huespedes: boolean; habitaciones: boolean; housekeeping: boolean;
  cobros: boolean; caja: boolean; reportes: boolean; asistente: boolean;
};
export type Usuario = { id: number; nombre: string; email: string; rol: string; empresa: string | null; permisos: Permisos };

type LoginResult = { ok: true } | { ok: false; requiere2fa?: boolean; mensaje: string };

type AuthState = {
  listo: boolean;
  usuario: Usuario | null;
  login: (server: string, email: string, password: string, code?: string) => Promise<LoginResult>;
  logout: () => Promise<void>;
  refrescar: () => Promise<void>;
};

const Ctx = createContext<AuthState | null>(null);

export function AuthProvider({ children }: { children: ReactNode }) {
  const [listo, setListo] = useState(false);
  const [usuario, setUsuario] = useState<Usuario | null>(null);

  const refrescar = useCallback(async () => {
    const r = await api<{ usuario: Usuario }>('/me');
    setUsuario(r.usuario);
    await guardarUsuario(r.usuario);
  }, []);

  useEffect(() => {
    setOnUnauthorized(() => { borrarSesion(); setUsuario(null); });
    (async () => {
      const { token } = await cargarSesion();
      if (token) {
        // Se abre al instante con el usuario guardado; los permisos se actualizan en segundo plano.
        // Si el token ya no es válido, la API responde 401 y se vuelve al login.
        const guardado = await leerUsuario<Usuario>();
        if (guardado) {
          setUsuario(guardado);
          refrescar().catch(() => {});
        } else {
          try { await refrescar(); } catch { /* sin conexión: se pedirá login */ }
        }
      }
      setListo(true);
    })();
  }, [refrescar]);

  const login = useCallback<AuthState['login']>(async (server, email, password, code) => {
    try {
      const r = await api<any>('/auth/login', { method: 'POST', server, auth: false, body: { email, password, code: code || undefined, dispositivo: 'App Android' } });
      if (r.requiere_2fa) return { ok: false, requiere2fa: true, mensaje: r.mensaje };
      await guardarSesion(r.token, server);
      await guardarUsuario(r.usuario);
      setUsuario(r.usuario);
      return { ok: true };
    } catch (e: any) {
      return { ok: false, mensaje: e.message };
    }
  }, []);

  const logout = useCallback(async () => {
    try { await api('/auth/logout', { method: 'POST' }); } catch { /* el token se borra igual */ }
    await borrarSesion();
    setUsuario(null);
  }, []);

  const value = useMemo(() => ({ listo, usuario, login, logout, refrescar }), [listo, usuario, login, logout, refrescar]);
  return <Ctx.Provider value={value}>{children}</Ctx.Provider>;
}

export function useAuth() {
  const ctx = useContext(Ctx);
  if (!ctx) throw new Error('useAuth debe usarse dentro de AuthProvider');
  return ctx;
}

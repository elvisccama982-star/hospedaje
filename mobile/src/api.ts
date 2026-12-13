import Constants from 'expo-constants';
import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';

// En el teléfono se usa el almacenamiento cifrado; en la vista web de desarrollo, localStorage.
const store = Platform.OS === 'web'
  ? {
      getItemAsync: async (k: string) => globalThis.localStorage?.getItem(k) ?? null,
      setItemAsync: async (k: string, v: string) => { globalThis.localStorage?.setItem(k, v); },
      deleteItemAsync: async (k: string) => { globalThis.localStorage?.removeItem(k); },
    }
  : SecureStore;

const KEY_TOKEN = 'hp.token';
const KEY_SERVER = 'hp.server';

export const DEFAULT_SERVER: string = (Constants.expoConfig?.extra as { apiUrl?: string } | undefined)?.apiUrl ?? 'http://192.168.18.25:8081';

let token: string | null = null;
let server: string = DEFAULT_SERVER;

/** Carga token y servidor guardados (cifrados con el Keystore de Android). */
export async function cargarSesion() {
  token = await store.getItemAsync(KEY_TOKEN);
  server = (await store.getItemAsync(KEY_SERVER)) || DEFAULT_SERVER;
  return { token, server };
}

export async function guardarSesion(nuevoToken: string, nuevoServer: string) {
  token = nuevoToken;
  server = normalizar(nuevoServer);
  await store.setItemAsync(KEY_TOKEN, nuevoToken);
  await store.setItemAsync(KEY_SERVER, server);
}

export async function borrarSesion() {
  token = null;
  await store.deleteItemAsync(KEY_TOKEN);
  await store.deleteItemAsync(KEY_USUARIO);
}

// Copia local del usuario para abrir la app al instante, incluso sin conexión.
const KEY_USUARIO = 'hp.usuario';
export async function guardarUsuario(u: unknown) {
  await store.setItemAsync(KEY_USUARIO, JSON.stringify(u));
}
export async function leerUsuario<T>(): Promise<T | null> {
  try {
    const raw = await store.getItemAsync(KEY_USUARIO);
    return raw ? (JSON.parse(raw) as T) : null;
  } catch {
    return null;
  }
}

export const getServer = () => server;
export const normalizar = (url: string) => url.trim().replace(/\/+$/, '');

export class ApiError extends Error {
  constructor(message: string, public status: number, public data?: any) {
    super(message);
  }
}

let onUnauthorized: (() => void) | null = null;
export const setOnUnauthorized = (fn: () => void) => { onUnauthorized = fn; };

export async function api<T = any>(path: string, options: { method?: string; body?: unknown; server?: string; auth?: boolean } = {}): Promise<T> {
  const base = normalizar(options.server ?? server);
  const headers: Record<string, string> = { Accept: 'application/json', 'Content-Type': 'application/json' };
  if (options.auth !== false && token) headers.Authorization = `Bearer ${token}`;

  const controller = new AbortController();
  const timer = setTimeout(() => controller.abort(), path.startsWith('/asistente') ? 95000 : 20000);
  let res: Response;
  try {
    res = await fetch(`${base}/api/v1${path}`, {
      method: options.method ?? 'GET',
      headers,
      body: options.body !== undefined ? JSON.stringify(options.body) : undefined,
      signal: controller.signal,
    });
  } catch {
    throw new ApiError('No se pudo conectar con el servidor. Revisa tu conexión o la dirección del servidor.', 0);
  } finally {
    clearTimeout(timer);
  }

  let data: any = null;
  try { data = await res.json(); } catch { data = null; }

  if (res.status === 401 && options.auth !== false) {
    onUnauthorized?.();
    throw new ApiError('Tu sesión expiró. Vuelve a iniciar sesión.', 401, data);
  }
  if (!res.ok) {
    const msg = data?.mensaje || data?.message || (data?.errors ? Object.values(data.errors).flat()[0] : null) || 'Ocurrió un error inesperado.';
    throw new ApiError(String(msg), res.status, data);
  }
  return data as T;
}

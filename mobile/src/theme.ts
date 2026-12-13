// Paleta verde inspirada en el boceto.
export const C = {
  primary: '#0F5C45',
  primaryDark: '#0A4433',
  primarySoft: '#E7F4EE',
  mint: '#2FBF8A',
  bg: '#F5F8F6',
  card: '#FFFFFF',
  ink: '#14201B',
  muted: '#6B7A73',
  border: '#E5ECE8',
  danger: '#E5484D',
  dangerSoft: '#FDECEC',
  warning: '#F59E0B',
  warningSoft: '#FEF3DC',
  info: '#3B82F6',
  infoSoft: '#E8F0FE',
  violet: '#8B5CF6',
  violetSoft: '#F0EBFE',
  pink: '#EC4899',
  pinkSoft: '#FDE8F3',
};

export const gradient = ['#13765A', '#0A4433'] as const;

export const radius = { sm: 10, md: 16, lg: 22, xl: 28 };

export const shadow = {
  shadowColor: '#0A4433',
  shadowOpacity: 0.07,
  shadowRadius: 14,
  shadowOffset: { width: 0, height: 6 },
  elevation: 3,
};

export const estadoReserva: Record<string, { label: string; color: string; bg: string }> = {
  pendiente: { label: 'Pendiente', color: C.warning, bg: C.warningSoft },
  confirmada: { label: 'Confirmada', color: C.info, bg: C.infoSoft },
  checkin: { label: 'En estadía', color: C.primary, bg: C.primarySoft },
  checkout: { label: 'Finalizada', color: C.muted, bg: '#EEF2F0' },
  cancelada: { label: 'Cancelada', color: C.danger, bg: C.dangerSoft },
};

export const estadoHabitacion: Record<string, { label: string; color: string; bg: string; icon: string }> = {
  disponible: { label: 'Disponible', color: C.primary, bg: C.primarySoft, icon: 'checkmark-circle' },
  ocupada: { label: 'Ocupada', color: C.pink, bg: C.pinkSoft, icon: 'person' },
  limpieza: { label: 'Limpieza', color: C.violet, bg: C.violetSoft, icon: 'sparkles' },
  mantenimiento: { label: 'Mantenimiento', color: C.warning, bg: C.warningSoft, icon: 'construct' },
};

export const money = (n: number | null | undefined) =>
  'S/ ' + Number(n ?? 0).toLocaleString('es-PE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export const fecha = (iso?: string | null) => {
  if (!iso) return '—';
  const [y, m, d] = iso.slice(0, 10).split('-').map(Number);
  const meses = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
  return `${d} ${meses[m - 1]} ${y}`;
};

export const iniciales = (nombre?: string | null) =>
  (nombre ?? '?').split(' ').filter(Boolean).slice(0, 2).map((p) => p[0]?.toUpperCase()).join('');

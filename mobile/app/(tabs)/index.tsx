import { LinearGradient } from 'expo-linear-gradient';
import { useRouter, type Href } from 'expo-router';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { api } from '../../src/api';
import { useAuth } from '../../src/auth';
import { Avatar, Card, ErrorBox, IconBox, Ionicons, Loading, Row, Screen, SectionTitle, useData, type IconName } from '../../src/ui';
import { C, gradient, money } from '../../src/theme';

type Inicio = {
  saludo: string;
  ingresos_mes: number;
  ingresos_tendencia: number | null;
  ocupacion: { pct: number; ocupadas: number; total: number };
  llegadas_hoy: number;
  salidas_hoy: number;
  por_cobrar: number;
  limpieza_pendiente: number;
  actividad: { tipo: 'reserva' | 'pago' | 'consumo'; titulo: string; detalle: string; monto: number; hace: string }[];
};

const tipoActividad = {
  reserva: { icon: 'calendar' as IconName, color: C.info, bg: C.infoSoft, signo: '' },
  pago: { icon: 'cash' as IconName, color: C.primary, bg: C.primarySoft, signo: '+ ' },
  consumo: { icon: 'cafe' as IconName, color: C.warning, bg: C.warningSoft, signo: '' },
};

export default function InicioScreen() {
  const { usuario } = useAuth();
  const router = useRouter();
  const { data, error, loading, refreshing, reload } = useData(() => api<Inicio>('/inicio'));
  const p = usuario?.permisos;
  const nombre = usuario?.nombre?.split(' ')[0] ?? '';

  const acciones: { icon: IconName; label: string; href: Href; visible?: boolean }[] = [
    { icon: 'calendar-outline', label: 'Reservas', href: '/reservas', visible: p?.reservas },
    { icon: 'bed-outline', label: 'Habitaciones', href: '/habitaciones', visible: p?.habitaciones },
    { icon: 'sparkles-outline', label: 'Limpieza', href: '/housekeeping', visible: p?.housekeeping },
    { icon: 'chatbubble-ellipses-outline', label: 'Asistente', href: '/asistente', visible: p?.asistente },
  ];

  return (
    <Screen refreshing={refreshing} onRefresh={reload}>
      <View style={st.top}>
        <View style={{ flex: 1 }}>
          <Text style={st.hello}>{data?.saludo ?? 'Hola'},</Text>
          <Text style={st.name} numberOfLines={1}>{nombre} 👋</Text>
        </View>
        <Pressable onPress={() => router.push('/perfil')} accessibilityLabel="Abrir perfil">
          <Avatar nombre={usuario?.nombre} size={46} color="#fff" bg={C.primary} />
        </Pressable>
      </View>

      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <LinearGradient colors={gradient} start={{ x: 0, y: 0 }} end={{ x: 1, y: 1 }} style={st.balance}>
            <View style={st.balanceTop}>
              <Text style={st.balanceLabel}>Ingresos del mes</Text>
              <Ionicons name="trending-up" size={18} color="rgba(255,255,255,.8)" />
            </View>
            <Text style={st.balanceValue}>{money(data.ingresos_mes)}</Text>
            <Text style={st.balanceTrend}>
              {data.ingresos_tendencia === null ? 'Sin datos del mes anterior' : `${data.ingresos_tendencia >= 0 ? '▲' : '▼'} ${Math.abs(data.ingresos_tendencia)}% vs mes anterior`}
            </Text>
            <View style={st.balanceFoot}>
              <View><Text style={st.footLabel}>Por cobrar</Text><Text style={st.footValue}>{money(data.por_cobrar)}</Text></View>
              <View style={st.divider} />
              <View><Text style={st.footLabel}>Ocupación</Text><Text style={st.footValue}>{data.ocupacion.pct}% · {data.ocupacion.ocupadas}/{data.ocupacion.total}</Text></View>
            </View>
          </LinearGradient>

          <View style={st.actions}>
            {acciones.filter((a) => a.visible).map((a) => (
              <Pressable key={a.label} style={st.action} onPress={() => router.push(a.href)}>
                <View style={st.actionIcon}><Ionicons name={a.icon} size={22} color={C.primary} /></View>
                <Text style={st.actionLabel}>{a.label}</Text>
              </Pressable>
            ))}
          </View>

          <View style={st.kpis}>
            <Kpi icon="log-in-outline" label="Llegadas hoy" value={data.llegadas_hoy} color={C.info} bg={C.infoSoft} />
            <Kpi icon="log-out-outline" label="Salidas hoy" value={data.salidas_hoy} color={C.pink} bg={C.pinkSoft} />
            <Kpi icon="sparkles-outline" label="Por limpiar" value={data.limpieza_pendiente} color={C.violet} bg={C.violetSoft} />
          </View>

          <SectionTitle title="Actividad reciente" action={p?.reservas ? 'Ver todo' : undefined} onAction={() => router.push('/reservas')} />
          <Card style={{ paddingVertical: 6 }}>
            {data.actividad.length ? data.actividad.map((a, i) => {
              const t = tipoActividad[a.tipo];
              return (
                <View key={i} style={i > 0 ? st.sep : undefined}>
                  <Row icon={t.icon} iconColor={t.color} iconBg={t.bg} title={a.titulo} subtitle={`${a.detalle} · hace ${a.hace}`} right={t.signo + money(a.monto)} />
                </View>
              );
            }) : <Text style={st.muted}>Todavía no hay actividad.</Text>}
          </Card>
        </>
      ) : null}
    </Screen>
  );
}

function Kpi({ icon, label, value, color, bg }: { icon: IconName; label: string; value: number; color: string; bg: string }) {
  return (
    <Card style={st.kpi}>
      <IconBox name={icon} color={color} bg={bg} size={36} />
      <Text style={st.kpiValue}>{value}</Text>
      <Text style={st.kpiLabel}>{label}</Text>
    </Card>
  );
}

const st = StyleSheet.create({
  top: { flexDirection: 'row', alignItems: 'center', marginTop: 8, marginBottom: 18 },
  hello: { fontSize: 14, color: C.muted, fontWeight: '600' },
  name: { fontSize: 24, fontWeight: '900', color: C.ink, marginTop: 2 },
  balance: { borderRadius: 24, padding: 20 },
  balanceTop: { flexDirection: 'row', justifyContent: 'space-between' },
  balanceLabel: { color: 'rgba(255,255,255,.85)', fontSize: 14, fontWeight: '600' },
  balanceValue: { color: '#fff', fontSize: 32, fontWeight: '900', marginTop: 6, letterSpacing: -0.5 },
  balanceTrend: { color: '#B6F0D7', fontSize: 12, fontWeight: '700', marginTop: 4 },
  balanceFoot: { flexDirection: 'row', alignItems: 'center', gap: 16, marginTop: 18, paddingTop: 14, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,.18)' },
  footLabel: { color: 'rgba(255,255,255,.7)', fontSize: 11, fontWeight: '600' },
  footValue: { color: '#fff', fontSize: 14, fontWeight: '800', marginTop: 2 },
  divider: { width: 1, height: 30, backgroundColor: 'rgba(255,255,255,.2)' },
  actions: { flexDirection: 'row', justifyContent: 'space-between', marginTop: 18 },
  action: { alignItems: 'center', width: '24%', gap: 7 },
  actionIcon: { width: 56, height: 56, borderRadius: 18, backgroundColor: C.primarySoft, alignItems: 'center', justifyContent: 'center' },
  actionLabel: { fontSize: 12, fontWeight: '700', color: C.ink },
  kpis: { flexDirection: 'row', gap: 10, marginTop: 18 },
  kpi: { flex: 1, padding: 12, gap: 4 },
  kpiValue: { fontSize: 22, fontWeight: '900', color: C.ink, marginTop: 6 },
  kpiLabel: { fontSize: 11, color: C.muted, fontWeight: '600' },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  muted: { color: C.muted, paddingVertical: 14, textAlign: 'center' },
});

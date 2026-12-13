import { LinearGradient } from 'expo-linear-gradient';
import { useRouter, type Href } from 'expo-router';
import { Alert, Pressable, StyleSheet, Text, View } from 'react-native';
import Svg, { Circle } from 'react-native-svg';
import { api, getServer } from '../../src/api';
import { useAuth } from '../../src/auth';
import { Avatar, Card, IconBox, Ionicons, Screen, SectionTitle, useData, type IconName } from '../../src/ui';
import { C, gradient } from '../../src/theme';

const roles: Record<string, string> = { admin: 'Administrador', recepcionista: 'Recepción', recepcion: 'Recepción', housekeeping: 'Housekeeping' };

export default function PerfilScreen() {
  const { usuario, logout } = useAuth();
  const router = useRouter();
  const { data } = useData(() => api<{ ocupacion: { pct: number; ocupadas: number; total: number } }>('/inicio'));
  const p = usuario?.permisos;
  const pct = data?.ocupacion.pct ?? 0;
  const nivel = pct >= 70 ? 'Excelente' : pct >= 40 ? 'Buena' : 'Baja';

  const menu: { icon: IconName; label: string; sub: string; href: Href; visible?: boolean }[] = [
    { icon: 'people-outline', label: 'Huéspedes', sub: 'Buscar y ver historial', href: '/huespedes', visible: p?.huespedes },
    { icon: 'sparkles-outline', label: 'Housekeeping', sub: 'Limpieza y mantenimiento', href: '/housekeeping', visible: p?.housekeeping },
    { icon: 'cash-outline', label: 'Caja', sub: 'Sesión y movimientos del día', href: '/caja', visible: p?.caja },
    { icon: 'bar-chart-outline', label: 'Analítica', sub: 'Ingresos y ocupación', href: '/analitica', visible: p?.reportes },
    { icon: 'chatbubble-ellipses-outline', label: 'Asistente IA', sub: 'Pregunta sobre tu hotel', href: '/asistente', visible: p?.asistente },
  ];

  const salir = () => Alert.alert('Cerrar sesión', '¿Quieres salir de tu cuenta en este dispositivo?', [
    { text: 'Cancelar', style: 'cancel' },
    { text: 'Cerrar sesión', style: 'destructive', onPress: logout },
  ]);

  return (
    <Screen title="Perfil">
      <View style={st.head}>
        <Avatar nombre={usuario?.nombre} size={84} color="#fff" bg={C.primary} />
        <Text style={st.name}>{usuario?.nombre}</Text>
        <Text style={st.email}>{usuario?.email}</Text>
        <View style={st.roleRow}>
          <View style={st.role}><Text style={st.roleText}>{roles[usuario?.rol ?? ''] ?? usuario?.rol}</Text></View>
          {usuario?.empresa ? <View style={[st.role, { backgroundColor: C.card }]}><Text style={[st.roleText, { color: C.muted }]}>{usuario.empresa}</Text></View> : null}
        </View>
      </View>

      <LinearGradient colors={gradient} style={st.health}>
        <View style={{ flex: 1 }}>
          <Text style={st.healthLabel}>Ocupación de hoy</Text>
          <Text style={st.healthValue}>{nivel}</Text>
          <Text style={st.healthSub}>{data ? `${data.ocupacion.ocupadas} de ${data.ocupacion.total} habitaciones ocupadas` : 'Cargando…'}</Text>
        </View>
        <Ring pct={pct} />
      </LinearGradient>

      <SectionTitle title="Módulos" />
      <Card style={{ paddingVertical: 4 }}>
        {menu.filter((m) => m.visible).map((m, i) => (
          <Pressable key={m.label} onPress={() => router.push(m.href)} style={({ pressed }) => [st.item, i > 0 && st.sep, pressed && { opacity: 0.7 }]}>
            <IconBox name={m.icon} size={40} />
            <View style={{ flex: 1 }}><Text style={st.itemLabel}>{m.label}</Text><Text style={st.itemSub}>{m.sub}</Text></View>
            <Ionicons name="chevron-forward" size={18} color={C.muted} />
          </Pressable>
        ))}
      </Card>

      <SectionTitle title="Cuenta" />
      <Card style={{ paddingVertical: 4 }}>
        <View style={st.item}>
          <IconBox name="server-outline" size={40} color={C.info} bg={C.infoSoft} />
          <View style={{ flex: 1 }}><Text style={st.itemLabel}>Servidor</Text><Text style={st.itemSub} numberOfLines={1}>{getServer()}</Text></View>
        </View>
        <View style={[st.item, st.sep]}>
          <IconBox name="shield-checkmark-outline" size={40} color={C.violet} bg={C.violetSoft} />
          <View style={{ flex: 1 }}><Text style={st.itemLabel}>Seguridad</Text><Text style={st.itemSub}>Sesión protegida con token cifrado</Text></View>
        </View>
      </Card>

      <Pressable onPress={salir} style={({ pressed }) => [st.logout, pressed && { opacity: 0.8 }]}>
        <Ionicons name="log-out-outline" size={20} color={C.danger} />
        <Text style={st.logoutText}>Cerrar sesión</Text>
      </Pressable>
      <Text style={st.version}>Hospedaje Pro · versión 1.0.0</Text>
    </Screen>
  );
}

function Ring({ pct }: { pct: number }) {
  const r = 30;
  const c = 2 * Math.PI * r;
  return (
    <View style={{ width: 76, height: 76, alignItems: 'center', justifyContent: 'center' }}>
      <Svg width={76} height={76} style={{ position: 'absolute', transform: [{ rotate: '-90deg' }] }}>
        <Circle cx={38} cy={38} r={r} stroke="rgba(255,255,255,.22)" strokeWidth={8} fill="none" />
        <Circle cx={38} cy={38} r={r} stroke="#B6F0D7" strokeWidth={8} fill="none" strokeLinecap="round" strokeDasharray={`${(c * Math.min(pct, 100)) / 100} ${c}`} />
      </Svg>
      <Text style={{ color: '#fff', fontWeight: '900', fontSize: 16 }}>{Math.round(pct)}%</Text>
    </View>
  );
}

const st = StyleSheet.create({
  head: { alignItems: 'center', marginTop: 4 },
  name: { fontSize: 22, fontWeight: '900', color: C.ink, marginTop: 12 },
  email: { fontSize: 13, color: C.muted, marginTop: 3 },
  roleRow: { flexDirection: 'row', gap: 8, marginTop: 10, flexWrap: 'wrap', justifyContent: 'center' },
  role: { paddingHorizontal: 12, paddingVertical: 5, borderRadius: 999, backgroundColor: C.primarySoft },
  roleText: { fontSize: 12, fontWeight: '800', color: C.primary },
  health: { flexDirection: 'row', alignItems: 'center', borderRadius: 22, padding: 18, marginTop: 20 },
  healthLabel: { color: 'rgba(255,255,255,.8)', fontSize: 13, fontWeight: '600' },
  healthValue: { color: '#fff', fontSize: 24, fontWeight: '900', marginTop: 2 },
  healthSub: { color: 'rgba(255,255,255,.8)', fontSize: 12, marginTop: 4 },
  item: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 12 },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  itemLabel: { fontSize: 15, fontWeight: '800', color: C.ink },
  itemSub: { fontSize: 12, color: C.muted, marginTop: 2 },
  logout: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, marginTop: 22, height: 52, borderRadius: 14, backgroundColor: C.dangerSoft },
  logoutText: { color: C.danger, fontSize: 15, fontWeight: '800' },
  version: { textAlign: 'center', color: C.muted, fontSize: 11, marginTop: 14 },
});

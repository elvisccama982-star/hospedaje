import { LinearGradient } from 'expo-linear-gradient';
import { StyleSheet, Text, View } from 'react-native';
import { api } from '../src/api';
import { Card, Empty, ErrorBox, Loading, Row, Screen, SectionTitle, useData, type IconName } from '../src/ui';
import { C, gradient, money } from '../src/theme';

type Caja = {
  sesion: { id: number; abierta: string; usuario: string | null; monto_inicial: number; efectivo_esperado: number } | null;
  resumen: { efectivo: number; tarjeta: number; yape: number; transferencia: number; total: number };
  movimientos: { monto: number; metodo: string; hora: string; huesped: string | null; factura: string | null }[];
};

const metodos: { key: keyof Caja['resumen']; label: string; icon: IconName; color: string; bg: string }[] = [
  { key: 'efectivo', label: 'Efectivo', icon: 'cash-outline', color: C.primary, bg: C.primarySoft },
  { key: 'tarjeta', label: 'Tarjeta', icon: 'card-outline', color: C.info, bg: C.infoSoft },
  { key: 'yape', label: 'Yape', icon: 'phone-portrait-outline', color: C.violet, bg: C.violetSoft },
  { key: 'transferencia', label: 'Transferencia', icon: 'swap-horizontal-outline', color: C.warning, bg: C.warningSoft },
];

export default function CajaScreen() {
  const { data, error, loading, refreshing, reload } = useData(() => api<Caja>('/caja'));

  return (
    <Screen title="Caja" back refreshing={refreshing} onRefresh={reload}>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        !data.sesion ? (
          <Empty icon="lock-closed-outline" title="Caja cerrada" text="No hay una caja abierta. Ábrela desde el panel web para registrar los cobros del día." />
        ) : (
          <>
            <LinearGradient colors={gradient} style={st.hero}>
              <Text style={st.label}>Cobrado en esta caja</Text>
              <Text style={st.value}>{money(data.resumen.total)}</Text>
              <Text style={st.sub}>Abierta {data.sesion.abierta}{data.sesion.usuario ? ` · ${data.sesion.usuario}` : ''}</Text>
              <View style={st.heroFoot}>
                <View><Text style={st.footLabel}>Monto inicial</Text><Text style={st.footValue}>{money(data.sesion.monto_inicial)}</Text></View>
                <View><Text style={st.footLabel}>Efectivo esperado</Text><Text style={st.footValue}>{money(data.sesion.efectivo_esperado)}</Text></View>
              </View>
            </LinearGradient>

            <SectionTitle title="Por método" />
            <Card style={{ paddingVertical: 4 }}>
              {metodos.map((m, i) => {
                const v = data.resumen[m.key];
                const pct = data.resumen.total ? Math.round((v / data.resumen.total) * 100) : 0;
                return (
                  <View key={m.key} style={i > 0 ? st.sep : undefined}>
                    <Row icon={m.icon} iconColor={m.color} iconBg={m.bg} title={m.label} subtitle={`${pct}% del total`} right={money(v)} />
                  </View>
                );
              })}
            </Card>

            <SectionTitle title="Movimientos" />
            <Card style={{ paddingVertical: 4 }}>
              {data.movimientos.length ? data.movimientos.map((p, i) => (
                <View key={i} style={i > 0 ? st.sep : undefined}>
                  <Row icon="arrow-down-circle-outline" title={p.huesped ?? 'Pago'} subtitle={`${p.factura ?? ''} · ${p.metodo} · ${p.hora}`} right={'+ ' + money(p.monto)} />
                </View>
              )) : <Text style={st.muted}>Aún no hay cobros en esta caja.</Text>}
            </Card>
          </>
        )
      ) : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  hero: { borderRadius: 24, padding: 20 },
  label: { color: 'rgba(255,255,255,.85)', fontSize: 14, fontWeight: '600' },
  value: { color: '#fff', fontSize: 32, fontWeight: '900', marginTop: 4 },
  sub: { color: 'rgba(255,255,255,.8)', fontSize: 12, marginTop: 4 },
  heroFoot: { flexDirection: 'row', gap: 24, marginTop: 16, paddingTop: 14, borderTopWidth: 1, borderTopColor: 'rgba(255,255,255,.18)' },
  footLabel: { color: 'rgba(255,255,255,.7)', fontSize: 11, fontWeight: '600' },
  footValue: { color: '#fff', fontSize: 14, fontWeight: '800', marginTop: 2 },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  muted: { color: C.muted, paddingVertical: 14, textAlign: 'center' },
});

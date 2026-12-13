import { useState } from 'react';
import { StyleSheet, Text, View } from 'react-native';
import Svg, { Circle, Rect, Text as SvgText } from 'react-native-svg';
import { api } from '../src/api';
import { Card, ErrorBox, Loading, Row, Screen, SectionTitle, Segmented, useData } from '../src/ui';
import { C, estadoHabitacion, money } from '../src/theme';

type Resp = {
  meses: { mes: string; ingresos: number; reservas: number }[];
  por_tipo: { tipo: string; total: number; ocupadas: number }[];
  estados: Record<string, number>;
  top_productos: { producto: string; total: number }[];
};

export default function AnaliticaScreen() {
  const [serie, setSerie] = useState<'ingresos' | 'reservas'>('ingresos');
  const { data, error, loading, refreshing, reload } = useData(() => api<Resp>('/analitica'));

  const valores = data?.meses.map((m) => m[serie]) ?? [];
  const max = Math.max(1, ...valores);
  const ultimo = valores[valores.length - 1] ?? 0;
  const previo = valores[valores.length - 2] ?? 0;
  const tendencia = previo ? Math.round(((ultimo - previo) / previo) * 100) : null;
  const mejor = valores.indexOf(Math.max(...valores, 0));

  return (
    <Screen title="Analítica" back refreshing={refreshing} onRefresh={reload}>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <Segmented options={[{ value: 'ingresos', label: 'Ingresos' }, { value: 'reservas', label: 'Reservas' }]} value={serie} onChange={setSerie} />
          <Card style={{ marginTop: 10 }}>
            <Text style={st.label}>{serie === 'ingresos' ? 'Ingresos cobrados' : 'Reservas con llegada'} · {data.meses[data.meses.length - 1]?.mes}</Text>
            <Text style={st.big}>{serie === 'ingresos' ? money(ultimo) : ultimo}</Text>
            {tendencia !== null ? <Text style={[st.trend, { color: tendencia >= 0 ? C.primary : C.danger }]}>{tendencia >= 0 ? '▲' : '▼'} {Math.abs(tendencia)}% vs mes anterior</Text> : <Text style={st.trendMuted}>Sin datos del mes anterior</Text>}
            <Barras valores={valores} etiquetas={data.meses.map((m) => m.mes)} max={max} destacado={mejor} formato={(v) => (serie === 'ingresos' ? `S/${Math.round(v / 100) / 10}k` : String(v))} />
          </Card>

          <SectionTitle title="Estado de habitaciones" />
          <Card style={st.donutCard}>
            <Dona estados={data.estados} />
            <View style={{ flex: 1, gap: 10 }}>
              {Object.entries(estadoHabitacion).map(([k, e]) => (
                <View key={k} style={st.legend}>
                  <View style={[st.dot, { backgroundColor: e.color }]} />
                  <Text style={st.legendLabel}>{e.label}</Text>
                  <Text style={st.legendValue}>{data.estados[k] ?? 0}</Text>
                </View>
              ))}
            </View>
          </Card>

          <SectionTitle title="Ocupación por tipo" />
          <Card style={{ gap: 14 }}>
            {data.por_tipo.map((t) => {
              const pct = t.total ? Math.round((t.ocupadas / t.total) * 100) : 0;
              return (
                <View key={t.tipo}>
                  <View style={st.typeRow}><Text style={st.typeName}>{t.tipo}</Text><Text style={st.typePct}>{t.ocupadas}/{t.total} · {pct}%</Text></View>
                  <View style={st.track}><View style={[st.fill, { width: `${Math.max(pct, 2)}%` }]} /></View>
                </View>
              );
            })}
          </Card>

          <SectionTitle title="Productos más vendidos" />
          <Card style={{ paddingVertical: 4 }}>
            {data.top_productos.length ? data.top_productos.map((p, i) => (
              <View key={p.producto} style={i > 0 ? st.sep : undefined}>
                <Row icon="cafe-outline" iconColor={C.warning} iconBg={C.warningSoft} title={p.producto} subtitle={`#${i + 1} en ventas`} right={money(p.total)} />
              </View>
            )) : <Text style={st.muted}>Aún no hay consumos registrados.</Text>}
          </Card>
        </>
      ) : null}
    </Screen>
  );
}

function Barras({ valores, etiquetas, max, destacado, formato }: { valores: number[]; etiquetas: string[]; max: number; destacado: number; formato: (v: number) => string }) {
  const W = 320, H = 170, base = 140, ancho = 30;
  const paso = W / valores.length;
  return (
    <Svg width="100%" height={H} viewBox={`0 0 ${W} ${H}`} style={{ marginTop: 14 }}>
      {valores.map((v, i) => {
        const h = Math.max(4, (v / max) * 110);
        const x = i * paso + (paso - ancho) / 2;
        const activo = i === destacado && v > 0;
        return (
          <Rect key={`b${i}`} x={x} y={base - h} width={ancho} height={h} rx={8} fill={activo ? C.primary : '#BFE5D3'} />
        );
      })}
      {valores.map((v, i) => i === destacado && v > 0 ? (
        <SvgText key={`v${i}`} x={i * paso + paso / 2} y={base - Math.max(4, (v / max) * 110) - 8} fontSize={10} fontWeight="bold" fill={C.primary} textAnchor="middle">{formato(v)}</SvgText>
      ) : null)}
      {etiquetas.map((t, i) => (
        <SvgText key={`t${i}`} x={i * paso + paso / 2} y={H - 8} fontSize={11} fill={C.muted} textAnchor="middle">{t}</SvgText>
      ))}
    </Svg>
  );
}

function Dona({ estados }: { estados: Record<string, number> }) {
  const r = 46, c = 2 * Math.PI * r;
  const total = Object.values(estados).reduce((a, b) => a + b, 0) || 1;
  let offset = 0;
  return (
    <View style={{ width: 120, height: 120, alignItems: 'center', justifyContent: 'center' }}>
      <Svg width={120} height={120} style={{ position: 'absolute', transform: [{ rotate: '-90deg' }] }}>
        <Circle cx={60} cy={60} r={r} stroke={C.border} strokeWidth={14} fill="none" />
        {Object.entries(estadoHabitacion).map(([k, e]) => {
          const len = ((estados[k] ?? 0) / total) * c;
          const el = len > 0 ? <Circle key={k} cx={60} cy={60} r={r} stroke={e.color} strokeWidth={14} fill="none" strokeDasharray={`${len} ${c}`} strokeDashoffset={-offset} /> : null;
          offset += len;
          return el;
        })}
      </Svg>
      <Text style={{ fontSize: 20, fontWeight: '900', color: C.ink }}>{total}</Text>
      <Text style={{ fontSize: 11, color: C.muted }}>habitaciones</Text>
    </View>
  );
}

const st = StyleSheet.create({
  label: { fontSize: 13, color: C.muted, fontWeight: '600' },
  big: { fontSize: 30, fontWeight: '900', color: C.ink, marginTop: 4 },
  trend: { fontSize: 12, fontWeight: '800', marginTop: 2 },
  trendMuted: { fontSize: 12, color: C.muted, marginTop: 2 },
  donutCard: { flexDirection: 'row', alignItems: 'center', gap: 18 },
  legend: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  dot: { width: 10, height: 10, borderRadius: 5 },
  legendLabel: { flex: 1, fontSize: 13, color: C.muted },
  legendValue: { fontSize: 13, fontWeight: '800', color: C.ink },
  typeRow: { flexDirection: 'row', justifyContent: 'space-between', marginBottom: 6 },
  typeName: { fontSize: 14, fontWeight: '800', color: C.ink },
  typePct: { fontSize: 12, color: C.muted, fontWeight: '700' },
  track: { height: 8, borderRadius: 4, backgroundColor: C.primarySoft, overflow: 'hidden' },
  fill: { height: 8, borderRadius: 4, backgroundColor: C.primary },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  muted: { color: C.muted, paddingVertical: 14, textAlign: 'center' },
});

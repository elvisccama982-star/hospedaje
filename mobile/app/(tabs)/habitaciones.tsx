import { useState } from 'react';
import { Pressable, StyleSheet, Text, View } from 'react-native';
import { api } from '../../src/api';
import { Card, Empty, ErrorBox, Ionicons, Loading, Screen, useData } from '../../src/ui';
import { C, estadoHabitacion, money } from '../../src/theme';

type Habitacion = { id: number; numero: string; piso: number; tipo: string | null; capacidad: number; precio_noche: number; estado: string; huesped: string | null };
type Resp = { data: Habitacion[]; conteo: Record<string, number> };

export default function HabitacionesScreen() {
  const [estado, setEstado] = useState<string | null>(null);
  const { data, error, loading, refreshing, reload } = useData(() => api<Resp>('/habitaciones'));

  const lista = (data?.data ?? []).filter((h) => !estado || h.estado === estado);
  const pisos = lista.reduce<Record<string, Habitacion[]>>((acc, h) => { (acc[h.piso] ??= []).push(h); return acc; }, {});
  const total = data?.data.length ?? 0;

  return (
    <Screen title="Habitaciones" refreshing={refreshing} onRefresh={reload}>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <View style={st.summary}>
            {Object.entries(estadoHabitacion).map(([key, e]) => {
              const active = estado === key;
              const n = data.conteo[key] ?? 0;
              return (
                <Pressable key={key} onPress={() => setEstado(active ? null : key)} style={[st.sumCard, { backgroundColor: active ? e.color : C.card }]}>
                  <Ionicons name={e.icon as any} size={18} color={active ? '#fff' : e.color} />
                  <Text style={[st.sumValue, active && { color: '#fff' }]}>{n}</Text>
                  <Text style={[st.sumLabel, active && { color: 'rgba(255,255,255,.9)' }]} numberOfLines={1}>{e.label}</Text>
                  <View style={st.sumBar}><View style={[st.sumFill, { width: `${total ? (n / total) * 100 : 0}%`, backgroundColor: active ? '#fff' : e.color }]} /></View>
                </Pressable>
              );
            })}
          </View>
          {estado ? <Text style={st.filter} onPress={() => setEstado(null)}>Mostrando: {estadoHabitacion[estado]?.label} · Quitar filtro ✕</Text> : null}

          {!lista.length ? <Empty icon="bed-outline" title="Sin habitaciones" text="No hay habitaciones en este estado." /> : Object.entries(pisos).map(([piso, items]) => (
            <View key={piso}>
              <Text style={st.floor}>Piso {piso}</Text>
              <View style={st.grid}>
                {items.map((h) => {
                  const e = estadoHabitacion[h.estado] ?? estadoHabitacion.disponible;
                  return (
                    <Card key={h.id} style={st.room}>
                      <View style={[st.roomStripe, { backgroundColor: e.color }]} />
                      <Text style={st.roomNum}>{h.numero}</Text>
                      <Text style={st.roomType} numberOfLines={1}>{h.tipo ?? 'Habitación'}</Text>
                      <View style={[st.badge, { backgroundColor: e.bg }]}><Text style={[st.badgeText, { color: e.color }]}>{e.label}</Text></View>
                      <Text style={st.roomInfo} numberOfLines={1}>{h.huesped ?? `${money(h.precio_noche)} · ${h.capacidad} pers.`}</Text>
                    </Card>
                  );
                })}
              </View>
            </View>
          ))}
        </>
      ) : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  summary: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  sumCard: { width: '48%', flexGrow: 1, padding: 14, borderRadius: 18, gap: 4, borderWidth: 1, borderColor: C.border },
  sumValue: { fontSize: 24, fontWeight: '900', color: C.ink, marginTop: 4 },
  sumLabel: { fontSize: 12, fontWeight: '700', color: C.muted },
  sumBar: { height: 5, borderRadius: 3, backgroundColor: 'rgba(0,0,0,.06)', marginTop: 6, overflow: 'hidden' },
  sumFill: { height: 5, borderRadius: 3 },
  filter: { color: C.primary, fontWeight: '700', fontSize: 12, marginTop: 12 },
  floor: { fontSize: 13, fontWeight: '800', color: C.muted, marginTop: 20, marginBottom: 10 },
  grid: { flexDirection: 'row', flexWrap: 'wrap', gap: 10 },
  room: { width: '31%', flexGrow: 0, padding: 12, gap: 3, overflow: 'hidden' },
  roomStripe: { position: 'absolute', left: 0, right: 0, top: 0, height: 4 },
  roomNum: { fontSize: 20, fontWeight: '900', color: C.ink, marginTop: 2 },
  roomType: { fontSize: 11, color: C.muted, fontWeight: '600' },
  badge: { alignSelf: 'flex-start', paddingHorizontal: 7, paddingVertical: 3, borderRadius: 999, marginTop: 4 },
  badgeText: { fontSize: 10, fontWeight: '800' },
  roomInfo: { fontSize: 10, color: C.muted, marginTop: 4 },
});

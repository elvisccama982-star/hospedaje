import { useRouter } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, Text, TextInput, View } from 'react-native';
import { api } from '../../src/api';
import { Card, Empty, ErrorBox, Ionicons, Loading, Row, Screen, Segmented, useData } from '../../src/ui';
import { C, estadoReserva, fecha, money } from '../../src/theme';

type Reserva = { id: number; codigo: string; huesped: string; habitacion: string; tipo: string; checkin: string; checkout: string; noches: number; total: number; estado: string };
type Filtro = 'activas' | 'hoy' | 'proximas' | 'estadia' | 'todas';

const filtros: { value: Filtro; label: string }[] = [
  { value: 'activas', label: 'Activas' },
  { value: 'hoy', label: 'Hoy' },
  { value: 'estadia', label: 'En estadía' },
  { value: 'proximas', label: 'Próximas' },
  { value: 'todas', label: 'Todas' },
];

export default function ReservasScreen() {
  const router = useRouter();
  const [filtro, setFiltro] = useState<Filtro>('activas');
  const [q, setQ] = useState('');
  const [buscar, setBuscar] = useState('');
  const { data, error, loading, refreshing, reload } = useData(
    () => api<{ data: Reserva[] }>(`/reservas?filtro=${filtro}&q=${encodeURIComponent(buscar)}`),
    [filtro, buscar],
  );

  // Agrupa por fecha de llegada, como las transacciones del boceto.
  const grupos = (data?.data ?? []).reduce<Record<string, Reserva[]>>((acc, r) => {
    (acc[r.checkin] ??= []).push(r);
    return acc;
  }, {});

  return (
    <Screen title="Reservas" refreshing={refreshing} onRefresh={reload}>
      <View style={st.search}>
        <Ionicons name="search" size={18} color={C.muted} />
        <TextInput style={st.searchInput} placeholder="Código, huésped o documento" placeholderTextColor={C.muted} value={q} onChangeText={setQ} onSubmitEditing={() => setBuscar(q.trim())} returnKeyType="search" />
        {q ? <Ionicons name="close-circle" size={18} color={C.muted} onPress={() => { setQ(''); setBuscar(''); }} /> : null}
      </View>
      <Segmented options={filtros} value={filtro} onChange={setFiltro} />

      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : !data?.data.length ? (
        <Empty icon="calendar-outline" title="No hay reservas" text="Prueba con otro filtro o búsqueda." />
      ) : Object.entries(grupos).map(([dia, items]) => (
        <View key={dia}>
          <Text style={st.day}>Llegada {fecha(dia)}</Text>
          <Card style={{ paddingVertical: 4 }}>
            {items.map((r, i) => {
              const e = estadoReserva[r.estado] ?? estadoReserva.pendiente;
              return (
                <View key={r.id} style={i > 0 ? st.sep : undefined}>
                  <Row
                    icon="bed" iconColor={e.color} iconBg={e.bg}
                    title={r.huesped ?? 'Sin huésped'}
                    subtitle={`Hab. ${r.habitacion} · ${r.noches} noche${r.noches === 1 ? '' : 's'} · ${r.codigo}`}
                    right={money(r.total)} rightSub={e.label}
                    onPress={() => router.push({ pathname: '/reserva/[id]', params: { id: String(r.id) } })}
                  />
                </View>
              );
            })}
          </Card>
        </View>
      ))}
      {data?.data.length === 20 ? <Text style={st.hint}>Mostrando las 20 más recientes. Usa la búsqueda para encontrar otras.</Text> : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  search: { flexDirection: 'row', alignItems: 'center', gap: 10, height: 48, paddingHorizontal: 14, borderRadius: 14, backgroundColor: C.card, borderWidth: 1, borderColor: C.border, marginBottom: 10 },
  searchInput: { flex: 1, fontSize: 14, color: C.ink },
  day: { fontSize: 13, fontWeight: '800', color: C.muted, marginTop: 18, marginBottom: 8 },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  hint: { textAlign: 'center', fontSize: 12, color: C.muted, marginTop: 16 },
});


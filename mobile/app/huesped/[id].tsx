import { useLocalSearchParams, useRouter } from 'expo-router';
import { Linking, StyleSheet, Text, View } from 'react-native';
import { api } from '../../src/api';
import { Avatar, Card, ErrorBox, Loading, Pill, Row, Screen, SectionTitle, useData } from '../../src/ui';
import { C, estadoReserva, fecha, money } from '../../src/theme';

type Detalle = {
  id: number; nombre: string; documento: string; telefono: string | null; email: string | null; nacionalidad: string | null; vip: boolean; notas: string | null;
  reservas: { id: number; codigo: string; habitacion: string; checkin: string; noches: number; total: number; estado: string }[];
};

export default function HuespedDetalle() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const router = useRouter();
  const { data, error, loading, reload } = useData(() => api<{ huesped: Detalle }>(`/huespedes/${id}`).then((r) => r.huesped), [id]);

  return (
    <Screen title="Huésped" back>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <View style={st.head}>
            <Avatar nombre={data.nombre} size={76} color="#fff" bg={C.primary} />
            <Text style={st.name}>{data.nombre}</Text>
            <Text style={st.doc}>{data.documento || 'Sin documento'}</Text>
            {data.vip ? <Pill label="★ Huésped VIP" color={C.warning} bg={C.warningSoft} /> : null}
          </View>

          <Card>
            <Row icon="call-outline" title={data.telefono || 'Sin teléfono'} subtitle={data.telefono ? 'Toca para llamar' : undefined} onPress={data.telefono ? () => Linking.openURL(`tel:${data.telefono}`) : undefined} />
            <Row icon="mail-outline" title={data.email || 'Sin correo'} subtitle={data.email ? 'Toca para escribir' : undefined} onPress={data.email ? () => Linking.openURL(`mailto:${data.email}`) : undefined} />
            <Row icon="flag-outline" title={data.nacionalidad || 'Nacionalidad no registrada'} />
          </Card>

          {data.notas ? <><SectionTitle title="Notas" /><Card><Text style={{ color: C.ink, lineHeight: 20 }}>{data.notas}</Text></Card></> : null}

          <SectionTitle title={`Historial (${data.reservas.length})`} />
          <Card style={{ paddingVertical: 4 }}>
            {data.reservas.length ? data.reservas.map((r, i) => {
              const e = estadoReserva[r.estado] ?? estadoReserva.pendiente;
              return (
                <View key={r.id} style={i > 0 ? st.sep : undefined}>
                  <Row icon="calendar-outline" iconColor={e.color} iconBg={e.bg} title={`${r.codigo} · Hab. ${r.habitacion}`} subtitle={`${fecha(r.checkin)} · ${r.noches} noche${r.noches === 1 ? '' : 's'}`} right={money(r.total)} rightSub={e.label}
                    onPress={() => router.push({ pathname: '/reserva/[id]', params: { id: String(r.id) } })} />
                </View>
              );
            }) : <Text style={st.muted}>Aún no tiene reservas.</Text>}
          </Card>
        </>
      ) : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  head: { alignItems: 'center', gap: 6, marginBottom: 18 },
  name: { fontSize: 22, fontWeight: '900', color: C.ink, marginTop: 6 },
  doc: { fontSize: 13, color: C.muted },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
  muted: { color: C.muted, paddingVertical: 14, textAlign: 'center' },
});

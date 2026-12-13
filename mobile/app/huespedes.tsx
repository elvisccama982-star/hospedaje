import { useRouter } from 'expo-router';
import { useState } from 'react';
import { StyleSheet, TextInput, View } from 'react-native';
import { api } from '../src/api';
import { Avatar, Card, Empty, ErrorBox, Ionicons, Loading, Row, Screen, useData } from '../src/ui';
import { C } from '../src/theme';

type Huesped = { id: number; nombre: string; documento: string; telefono: string | null; email: string | null; vip: boolean; reservas: number };

export default function HuespedesScreen() {
  const router = useRouter();
  const [q, setQ] = useState('');
  const [buscar, setBuscar] = useState('');
  const { data, error, loading, refreshing, reload } = useData(() => api<{ data: Huesped[] }>(`/huespedes?q=${encodeURIComponent(buscar)}`), [buscar]);

  return (
    <Screen title="Huéspedes" back refreshing={refreshing} onRefresh={reload}>
      <View style={st.search}>
        <Ionicons name="search" size={18} color={C.muted} />
        <TextInput style={st.input} placeholder="Nombre, documento o correo" placeholderTextColor={C.muted} value={q} onChangeText={setQ} onSubmitEditing={() => setBuscar(q.trim())} returnKeyType="search" />
        {q ? <Ionicons name="close-circle" size={18} color={C.muted} onPress={() => { setQ(''); setBuscar(''); }} /> : null}
      </View>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : !data?.data.length ? (
        <Empty icon="people-outline" title="Sin resultados" text="No encontramos huéspedes con esa búsqueda." />
      ) : (
        <Card style={{ paddingVertical: 4 }}>
          {data.data.map((h, i) => (
            <View key={h.id} style={[st.item, i > 0 && st.sep]}>
              <Avatar nombre={h.nombre} size={40} />
              <View style={{ flex: 1 }}>
                <Row title={`${h.nombre}${h.vip ? ' ★' : ''}`} subtitle={`${h.documento || 'Sin documento'} · ${h.reservas} reserva${h.reservas === 1 ? '' : 's'}`} onPress={() => router.push({ pathname: '/huesped/[id]', params: { id: String(h.id) } })} />
              </View>
            </View>
          ))}
        </Card>
      )}
    </Screen>
  );
}

const st = StyleSheet.create({
  search: { flexDirection: 'row', alignItems: 'center', gap: 10, height: 48, paddingHorizontal: 14, borderRadius: 14, backgroundColor: C.card, borderWidth: 1, borderColor: C.border, marginBottom: 14 },
  input: { flex: 1, fontSize: 14, color: C.ink },
  item: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
});

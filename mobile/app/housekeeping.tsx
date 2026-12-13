import { useState } from 'react';
import { Alert, Pressable, StyleSheet, Text, View } from 'react-native';
import { api } from '../src/api';
import { Card, Empty, ErrorBox, IconBox, Loading, Pill, Screen, useData } from '../src/ui';
import { C } from '../src/theme';

type Tarea = { estado: string; prioridad: string; responsable: string | null; notas: string | null } | null;
type Hab = { id: number; numero: string; piso: number; tipo: string | null; estado: string; tarea: Tarea };

const pasos = [
  { value: 'en_limpieza', label: 'Limpiando', color: C.info },
  { value: 'inspeccion', label: 'Inspección', color: C.violet },
  { value: 'lista', label: 'Lista', color: C.primary },
  { value: 'mantenimiento', label: 'Mant.', color: C.warning },
] as const;

const etiqueta: Record<string, string> = { pendiente: 'Pendiente', en_limpieza: 'Limpiando', inspeccion: 'Inspección', lista: 'Lista', mantenimiento: 'Mantenimiento' };
const prioridadColor: Record<string, [string, string]> = { urgente: [C.danger, C.dangerSoft], alta: [C.warning, C.warningSoft], normal: [C.muted, '#EEF2F0'], baja: [C.muted, '#EEF2F0'] };

export default function HousekeepingScreen() {
  const [guardando, setGuardando] = useState<string | null>(null);
  const { data, error, loading, refreshing, reload } = useData(() => api<{ data: Hab[]; listas_hoy: number }>('/housekeeping'));

  const actualizar = async (h: Hab, estado: string) => {
    setGuardando(`${h.id}-${estado}`);
    try {
      await api(`/housekeeping/${h.id}`, { method: 'PATCH', body: { estado_tarea: estado } });
      reload();
    } catch (e: any) {
      Alert.alert('No se pudo actualizar', e.message);
    } finally {
      setGuardando(null);
    }
  };

  return (
    <Screen title="Housekeeping" back refreshing={refreshing} onRefresh={reload}>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <View style={st.stats}>
            <Card style={st.stat}><IconBox name="sparkles" color={C.violet} bg={C.violetSoft} size={36} /><Text style={st.statValue}>{data.data.filter((h) => h.estado === 'limpieza').length}</Text><Text style={st.statLabel}>Por limpiar</Text></Card>
            <Card style={st.stat}><IconBox name="construct" color={C.warning} bg={C.warningSoft} size={36} /><Text style={st.statValue}>{data.data.filter((h) => h.estado === 'mantenimiento').length}</Text><Text style={st.statLabel}>Mantenimiento</Text></Card>
            <Card style={st.stat}><IconBox name="checkmark-done" size={36} /><Text style={st.statValue}>{data.listas_hoy}</Text><Text style={st.statLabel}>Listas hoy</Text></Card>
          </View>

          {!data.data.length ? <Empty icon="sparkles-outline" title="Todo limpio" text="No hay habitaciones pendientes de limpieza ni mantenimiento." /> : data.data.map((h) => {
            const actual = h.tarea?.estado ?? 'pendiente';
            const [pc, pb] = prioridadColor[h.tarea?.prioridad ?? 'normal'] ?? prioridadColor.normal;
            return (
              <Card key={h.id} style={st.card}>
                <View style={st.top}>
                  <View style={st.num}><Text style={st.numText}>{h.numero}</Text></View>
                  <View style={{ flex: 1 }}>
                    <Text style={st.type}>{h.tipo ?? 'Habitación'} · Piso {h.piso}</Text>
                    <Text style={st.meta}>{etiqueta[actual] ?? actual}{h.tarea?.responsable ? ` · ${h.tarea.responsable}` : ''}</Text>
                  </View>
                  {h.tarea?.prioridad && h.tarea.prioridad !== 'normal' ? <Pill label={h.tarea.prioridad.toUpperCase()} color={pc} bg={pb} /> : null}
                </View>
                {h.tarea?.notas ? <Text style={st.notes} numberOfLines={2}>{h.tarea.notas}</Text> : null}
                <View style={st.steps}>
                  {pasos.map((p) => {
                    const active = actual === p.value;
                    return (
                      <Pressable key={p.value} disabled={!!guardando || active} onPress={() => actualizar(h, p.value)}
                        style={[st.step, { borderColor: p.color }, active && { backgroundColor: p.color }, guardando === `${h.id}-${p.value}` && { opacity: 0.5 }]}>
                        <Text style={[st.stepText, { color: active ? '#fff' : p.color }]}>{p.label}</Text>
                      </Pressable>
                    );
                  })}
                </View>
              </Card>
            );
          })}
        </>
      ) : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  stats: { flexDirection: 'row', gap: 10, marginBottom: 16 },
  stat: { flex: 1, padding: 12, gap: 4 },
  statValue: { fontSize: 22, fontWeight: '900', color: C.ink, marginTop: 6 },
  statLabel: { fontSize: 11, color: C.muted, fontWeight: '600' },
  card: { marginBottom: 12, gap: 10 },
  top: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  num: { width: 50, height: 50, borderRadius: 14, backgroundColor: C.primarySoft, alignItems: 'center', justifyContent: 'center' },
  numText: { fontSize: 17, fontWeight: '900', color: C.primary },
  type: { fontSize: 15, fontWeight: '800', color: C.ink },
  meta: { fontSize: 12, color: C.muted, marginTop: 2 },
  notes: { fontSize: 12, color: C.muted, lineHeight: 17 },
  steps: { flexDirection: 'row', gap: 6 },
  step: { flex: 1, paddingVertical: 9, borderRadius: 10, borderWidth: 1.5, alignItems: 'center' },
  stepText: { fontSize: 11, fontWeight: '800' },
});

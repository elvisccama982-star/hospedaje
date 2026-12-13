import { LinearGradient } from 'expo-linear-gradient';
import { useRouter } from 'expo-router';
import { useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';
import { api } from '../../src/api';
import { useAuth } from '../../src/auth';
import { PagoSheet } from '../../src/PagoSheet';
import { Button, Card, Empty, ErrorBox, Ionicons, Loading, Row, Screen, SectionTitle, useData } from '../../src/ui';
import { C, fecha, gradient, money } from '../../src/theme';

type Factura = { id: number; numero: string; fecha: string; total: number; saldo: number; huesped: string | null; habitacion: string | null; reserva_id: number | null };

export default function CobrosScreen() {
  const router = useRouter();
  const { usuario } = useAuth();
  const [factura, setFactura] = useState<Factura | null>(null);
  const { data, error, loading, refreshing, reload } = useData(() => api<{ data: Factura[]; total: number }>('/cobros'));

  return (
    <Screen title="Cobros" refreshing={refreshing} onRefresh={reload}>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data ? (
        <>
          <LinearGradient colors={gradient} style={st.total}>
            <Text style={st.totalLabel}>Total por cobrar</Text>
            <Text style={st.totalValue}>{money(data.total)}</Text>
            <View style={st.totalRow}>
              <Ionicons name="document-text-outline" size={15} color="rgba(255,255,255,.85)" />
              <Text style={st.totalSub}>{data.data.length} factura{data.data.length === 1 ? '' : 's'} pendiente{data.data.length === 1 ? '' : 's'}</Text>
            </View>
          </LinearGradient>

          {usuario?.permisos.caja ? (
            <Button label="Ver caja del día" icon="cash-outline" variant="soft" onPress={() => router.push('/caja')} style={{ marginTop: 14 }} />
          ) : null}

          <SectionTitle title="Pendientes" />
          {!data.data.length ? <Empty icon="checkmark-done-circle-outline" title="Todo cobrado" text="No hay facturas con saldo pendiente." /> : (
            <Card style={{ paddingVertical: 4 }}>
              {data.data.map((f, i) => (
                <View key={f.id} style={i > 0 ? st.sep : undefined}>
                  <Row
                    icon="receipt-outline" iconColor={C.warning} iconBg={C.warningSoft}
                    title={f.huesped ?? 'Sin huésped'}
                    subtitle={`${f.numero}${f.habitacion ? ` · Hab. ${f.habitacion}` : ''} · ${fecha(f.fecha)}`}
                    right={money(f.saldo)} rightSub="Cobrar ›"
                    onPress={() => setFactura(f)}
                  />
                </View>
              ))}
            </Card>
          )}

          <PagoSheet
            factura={factura}
            onClose={() => setFactura(null)}
            onDone={(m) => { setFactura(null); Alert.alert('Pago registrado', m); reload(); }}
          />
        </>
      ) : null}
    </Screen>
  );
}

const st = StyleSheet.create({
  total: { borderRadius: 24, padding: 20 },
  totalLabel: { color: 'rgba(255,255,255,.85)', fontSize: 14, fontWeight: '600' },
  totalValue: { color: '#fff', fontSize: 32, fontWeight: '900', marginTop: 4 },
  totalRow: { flexDirection: 'row', alignItems: 'center', gap: 6, marginTop: 10 },
  totalSub: { color: 'rgba(255,255,255,.85)', fontSize: 13, fontWeight: '600' },
  sep: { borderTopWidth: 1, borderTopColor: C.border },
});

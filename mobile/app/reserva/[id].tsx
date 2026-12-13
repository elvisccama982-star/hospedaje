import { useLocalSearchParams } from 'expo-router';
import { useState } from 'react';
import { Alert, StyleSheet, Text, View } from 'react-native';
import { api } from '../../src/api';
import { useAuth } from '../../src/auth';
import { PagoSheet } from '../../src/PagoSheet';
import { Avatar, Button, Card, ErrorBox, IconBox, Loading, Pill, Row, Screen, SectionTitle, useData, type IconName } from '../../src/ui';
import { C, estadoReserva, fecha, money } from '../../src/theme';

type Detalle = {
  id: number; codigo: string; huesped: string; habitacion: string; tipo: string; checkin: string; checkout: string; noches: number; total: number; estado: string;
  adultos: number; ninos: number; tarifa_noche: number; notas: string | null;
  huesped_detalle: { documento: string; telefono: string | null; email: string | null; nacionalidad: string | null } | null;
  factura: { id: number; numero: string; total: number; pagado: number; saldo: number; estado: string } | null;
  consumos: { descripcion: string; cantidad: number; subtotal: number; fecha: string }[];
  acciones: string[];
};

const accion: Record<string, { label: string; icon: IconName; variant: 'primary' | 'outline' | 'danger' }> = {
  confirmada: { label: 'Confirmar reserva', icon: 'checkmark-done', variant: 'outline' },
  checkin: { label: 'Hacer check-in', icon: 'log-in', variant: 'primary' },
  checkout: { label: 'Hacer check-out', icon: 'log-out', variant: 'primary' },
  cancelada: { label: 'Cancelar reserva', icon: 'close-circle', variant: 'danger' },
};

export default function ReservaDetalle() {
  const { id } = useLocalSearchParams<{ id: string }>();
  const { usuario } = useAuth();
  const [procesando, setProcesando] = useState<string | null>(null);
  const [cobrar, setCobrar] = useState(false);
  const { data, error, loading, reload } = useData(() => api<{ reserva: Detalle }>(`/reservas/${id}`).then((r) => r.reserva), [id]);

  const cambiar = (estado: string) => {
    if (!data) return;
    const confirmar = async () => {
      setProcesando(estado);
      try {
        const r = await api<{ mensaje: string }>(`/reservas/${data.id}/estado`, { method: 'PATCH', body: { estado } });
        Alert.alert('Listo', r.mensaje);
        reload();
      } catch (e: any) {
        Alert.alert('No se pudo completar', e.message);
      } finally {
        setProcesando(null);
      }
    };
    Alert.alert(accion[estado].label, `¿Confirmas esta acción para ${data.codigo}?`, [
      { text: 'Volver', style: 'cancel' },
      { text: 'Sí, continuar', style: estado === 'cancelada' ? 'destructive' : 'default', onPress: confirmar },
    ]);
  };

  const e = data ? estadoReserva[data.estado] ?? estadoReserva.pendiente : null;

  return (
    <Screen title={data?.codigo ?? 'Reserva'} back>
      {loading && !data ? <Loading /> : error && !data ? <ErrorBox message={error} onRetry={reload} /> : data && e ? (
        <>
          <Card style={st.hero}>
            <View style={st.heroTop}>
              <Avatar nombre={data.huesped} size={52} />
              <View style={{ flex: 1 }}>
                <Text style={st.guest}>{data.huesped}</Text>
                <Text style={st.muted}>{data.huesped_detalle?.documento || 'Sin documento'}</Text>
              </View>
              <Pill label={e.label} color={e.color} bg={e.bg} />
            </View>
            <View style={st.stay}>
              <Info icon="log-in-outline" label="Llegada" value={fecha(data.checkin)} />
              <Info icon="log-out-outline" label="Salida" value={fecha(data.checkout)} />
              <Info icon="bed-outline" label="Habitación" value={`${data.habitacion} · ${data.tipo ?? ''}`} />
              <Info icon="people-outline" label="Huéspedes" value={`${data.adultos} adulto${data.adultos === 1 ? '' : 's'}${data.ninos ? ` · ${data.ninos} niño${data.ninos === 1 ? '' : 's'}` : ''}`} />
            </View>
          </Card>

          {data.acciones.length ? (
            <View style={{ gap: 10, marginTop: 16 }}>
              {data.acciones.map((a) => (
                <Button key={a} label={accion[a].label} icon={accion[a].icon} variant={accion[a].variant} loading={procesando === a} onPress={() => cambiar(a)} />
              ))}
            </View>
          ) : null}

          <SectionTitle title="Cuenta" />
          <Card>
            <Row icon="moon-outline" title={`${data.noches} noche${data.noches === 1 ? '' : 's'} × ${money(data.tarifa_noche)}`} right={money(data.total)} />
            {data.consumos.map((c, i) => <Row key={i} icon="cafe-outline" iconColor={C.warning} iconBg={C.warningSoft} title={c.descripcion} subtitle={`x${c.cantidad} · ${fecha(c.fecha)}`} right={money(c.subtotal)} />)}
            {data.factura ? (
              <View style={st.totals}>
                <Line label="Total facturado" value={money(data.factura.total)} />
                <Line label="Pagado" value={money(data.factura.pagado)} />
                <Line label="Saldo pendiente" value={money(data.factura.saldo)} strong color={data.factura.saldo > 0.001 ? C.danger : C.primary} />
              </View>
            ) : <Text style={[st.muted, { marginTop: 8 }]}>Sin factura asociada.</Text>}
            {data.factura && data.factura.saldo > 0.001 && usuario?.permisos.cobros ? (
              <Button label="Registrar pago" icon="wallet-outline" variant="soft" onPress={() => setCobrar(true)} style={{ marginTop: 14 }} />
            ) : null}
          </Card>

          {data.huesped_detalle ? (
            <>
              <SectionTitle title="Contacto" />
              <Card>
                <Row icon="call-outline" title={data.huesped_detalle.telefono || 'Sin teléfono'} />
                <Row icon="mail-outline" title={data.huesped_detalle.email || 'Sin correo'} />
                <Row icon="flag-outline" title={data.huesped_detalle.nacionalidad || 'Nacionalidad no registrada'} />
              </Card>
            </>
          ) : null}

          {data.notas ? (<><SectionTitle title="Notas" /><Card><Text style={{ color: C.ink, lineHeight: 20 }}>{data.notas}</Text></Card></>) : null}

          <PagoSheet
            factura={cobrar && data.factura ? { ...data.factura, huesped: data.huesped } : null}
            onClose={() => setCobrar(false)}
            onDone={(m) => { setCobrar(false); Alert.alert('Pago registrado', m); reload(); }}
          />
        </>
      ) : null}
    </Screen>
  );
}

function Info({ icon, label, value }: { icon: IconName; label: string; value: string }) {
  return (
    <View style={st.info}>
      <IconBox name={icon} size={34} />
      <View style={{ flex: 1 }}><Text style={st.infoLabel}>{label}</Text><Text style={st.infoValue} numberOfLines={1}>{value}</Text></View>
    </View>
  );
}

function Line({ label, value, strong, color }: { label: string; value: string; strong?: boolean; color?: string }) {
  return (
    <View style={st.line}>
      <Text style={[st.lineLabel, strong && { fontWeight: '800', color: C.ink }]}>{label}</Text>
      <Text style={[st.lineValue, strong && { fontSize: 17 }, color ? { color } : null]}>{value}</Text>
    </View>
  );
}

const st = StyleSheet.create({
  hero: { gap: 16 },
  heroTop: { flexDirection: 'row', alignItems: 'center', gap: 12 },
  guest: { fontSize: 18, fontWeight: '900', color: C.ink },
  muted: { fontSize: 13, color: C.muted, marginTop: 2 },
  stay: { flexDirection: 'row', flexWrap: 'wrap', rowGap: 14 },
  info: { width: '50%', flexDirection: 'row', alignItems: 'center', gap: 8, paddingRight: 6 },
  infoLabel: { fontSize: 11, color: C.muted, fontWeight: '600' },
  infoValue: { fontSize: 13, color: C.ink, fontWeight: '800' },
  totals: { marginTop: 8, paddingTop: 10, borderTopWidth: 1, borderTopColor: C.border, gap: 6 },
  line: { flexDirection: 'row', justifyContent: 'space-between' },
  lineLabel: { fontSize: 13, color: C.muted },
  lineValue: { fontSize: 14, fontWeight: '800', color: C.ink },
});

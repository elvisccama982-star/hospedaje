import { useState } from 'react';
import { KeyboardAvoidingView, Modal, Platform, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from './api';
import { Button, Ionicons } from './ui';
import { C, money } from './theme';

const metodos = [
  { value: 'efectivo', label: 'Efectivo', icon: 'cash-outline' },
  { value: 'tarjeta', label: 'Tarjeta', icon: 'card-outline' },
  { value: 'yape', label: 'Yape', icon: 'phone-portrait-outline' },
  { value: 'transferencia', label: 'Transfer.', icon: 'swap-horizontal-outline' },
] as const;

/** Hoja inferior para registrar un pago sobre una factura. */
export function PagoSheet({ factura, onClose, onDone }: {
  factura: { id: number; numero: string; saldo: number; huesped?: string | null } | null;
  onClose: () => void;
  onDone: (mensaje: string) => void;
}) {
  const insets = useSafeAreaInsets();
  const [monto, setMonto] = useState('');
  const [metodo, setMetodo] = useState<(typeof metodos)[number]['value']>('efectivo');
  const [error, setError] = useState<string | null>(null);
  const [enviando, setEnviando] = useState(false);

  const abrir = () => { setMonto(factura ? factura.saldo.toFixed(2) : ''); setError(null); setMetodo('efectivo'); };

  const registrar = async () => {
    if (!factura) return;
    const valor = Number(monto.replace(',', '.'));
    if (!valor || valor <= 0) { setError('Ingresa un monto válido.'); return; }
    if (valor > factura.saldo + 0.001) { setError(`El monto no puede superar el saldo (${money(factura.saldo)}).`); return; }
    setEnviando(true);
    try {
      const r = await api<{ mensaje: string }>(`/cobros/${factura.id}/pagos`, { method: 'POST', body: { monto: valor, metodo_pago: metodo } });
      onDone(r.mensaje);
    } catch (e: any) {
      setError(e.message);
    } finally {
      setEnviando(false);
    }
  };

  return (
    <Modal visible={!!factura} transparent animationType="slide" onShow={abrir} onRequestClose={onClose}>
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : 'height'}>
        <Pressable style={st.backdrop} onPress={onClose} />
        <View style={[st.sheet, { paddingBottom: insets.bottom + 18 }]}>
          <View style={st.grabber} />
          <Text style={st.title}>Registrar pago</Text>
          <Text style={st.sub}>{factura?.numero}{factura?.huesped ? ` · ${factura.huesped}` : ''} · Saldo {money(factura?.saldo)}</Text>

          <Text style={st.label}>Monto (S/)</Text>
          <TextInput style={st.amount} value={monto} onChangeText={setMonto} keyboardType="decimal-pad" selectTextOnFocus />

          <Text style={st.label}>Método de pago</Text>
          <View style={st.methods}>
            {metodos.map((m) => {
              const active = m.value === metodo;
              return (
                <Pressable key={m.value} onPress={() => setMetodo(m.value)} style={[st.method, active && st.methodActive]}>
                  <Ionicons name={m.icon} size={20} color={active ? '#fff' : C.primary} />
                  <Text style={[st.methodText, active && { color: '#fff' }]}>{m.label}</Text>
                </Pressable>
              );
            })}
          </View>

          {error ? <Text style={st.error}>{error}</Text> : null}
          <Button label={`Cobrar ${monto ? money(Number(monto.replace(',', '.')) || 0) : ''}`} icon="checkmark-circle" onPress={registrar} loading={enviando} style={{ marginTop: 18 }} />
        </View>
      </KeyboardAvoidingView>
    </Modal>
  );
}

const st = StyleSheet.create({
  backdrop: { flex: 1, backgroundColor: 'rgba(10,30,22,.45)' },
  sheet: { backgroundColor: C.card, borderTopLeftRadius: 28, borderTopRightRadius: 28, paddingHorizontal: 22, paddingTop: 10 },
  grabber: { alignSelf: 'center', width: 44, height: 5, borderRadius: 3, backgroundColor: C.border, marginBottom: 14 },
  title: { fontSize: 20, fontWeight: '900', color: C.ink },
  sub: { fontSize: 13, color: C.muted, marginTop: 4 },
  label: { fontSize: 13, fontWeight: '700', color: C.ink, marginTop: 18, marginBottom: 8 },
  amount: { height: 58, borderRadius: 14, borderWidth: 1, borderColor: C.border, backgroundColor: C.bg, paddingHorizontal: 16, fontSize: 24, fontWeight: '900', color: C.ink },
  methods: { flexDirection: 'row', gap: 8 },
  method: { flex: 1, alignItems: 'center', gap: 6, paddingVertical: 12, borderRadius: 14, backgroundColor: C.primarySoft },
  methodActive: { backgroundColor: C.primary },
  methodText: { fontSize: 11, fontWeight: '800', color: C.primary },
  error: { color: C.danger, fontSize: 13, fontWeight: '600', marginTop: 12 },
});

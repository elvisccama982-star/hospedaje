import { useRef, useState } from 'react';
import { ActivityIndicator, KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { api } from '../src/api';
import { IconBox, Ionicons, Screen } from '../src/ui';
import { C } from '../src/theme';

type Msg = { role: 'user' | 'assistant'; content: string };

const sugerencias = ['¿Cuántas habitaciones están disponibles hoy?', '¿Qué facturas están pendientes?', '¿Cuál fue mi mejor mes en ingresos?', '¿Qué producto se vende más?'];

/** Muestra **negrita** del texto del asistente. */
function Rico({ text, style }: { text: string; style: any }) {
  const partes = text.split(/(\*\*[^*]+\*\*)/g);
  return (
    <Text style={style}>
      {partes.map((p, i) => p.startsWith('**') && p.endsWith('**') ? <Text key={i} style={{ fontWeight: '900' }}>{p.slice(2, -2)}</Text> : p)}
    </Text>
  );
}

export default function AsistenteScreen() {
  const insets = useSafeAreaInsets();
  const [msgs, setMsgs] = useState<Msg[]>([]);
  const [texto, setTexto] = useState('');
  const [pensando, setPensando] = useState(false);
  // En RN 0.88 ScrollView no expone un tipo de instancia simple; basta con scrollToEnd.
  const scroll = useRef<{ scrollToEnd: (o?: { animated?: boolean }) => void } | null>(null);

  const enviar = async (t: string) => {
    const mensaje = t.trim();
    if (!mensaje || pensando) return;
    const historial = msgs.slice(-8);
    setMsgs((m) => [...m, { role: 'user', content: mensaje }]);
    setTexto('');
    setPensando(true);
    try {
      const r = await api<{ texto: string }>('/asistente', { method: 'POST', body: { mensaje, historial } });
      setMsgs((m) => [...m, { role: 'assistant', content: r.texto }]);
    } catch (e: any) {
      setMsgs((m) => [...m, { role: 'assistant', content: `⚠️ ${e.message}` }]);
    } finally {
      setPensando(false);
    }
  };

  return (
    <Screen title="Asistente IA" back scroll={false} padded={false}>
      <KeyboardAvoidingView style={{ flex: 1 }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
        <ScrollView ref={scroll as any} contentContainerStyle={st.list} onContentSizeChange={() => scroll.current?.scrollToEnd({ animated: true })} keyboardShouldPersistTaps="handled">
          {!msgs.length ? (
            <View style={st.intro}>
              <IconBox name="sparkles" size={64} />
              <Text style={st.introTitle}>¿Qué quieres saber de tu hotel?</Text>
              <Text style={st.introText}>La IA consulta tus datos reales (solo lectura) y te responde.</Text>
              <View style={{ gap: 8, width: '100%', marginTop: 10 }}>
                {sugerencias.map((s) => (
                  <Pressable key={s} style={st.sug} onPress={() => enviar(s)}>
                    <Ionicons name="chatbubble-outline" size={16} color={C.primary} />
                    <Text style={st.sugText}>{s}</Text>
                  </Pressable>
                ))}
              </View>
            </View>
          ) : msgs.map((m, i) => (
            <View key={i} style={[st.bubble, m.role === 'user' ? st.me : st.bot]}>
              <Rico text={m.content} style={[st.msg, m.role === 'user' && { color: '#fff' }]} />
            </View>
          ))}
          {pensando ? (
            <View style={[st.bubble, st.bot, st.thinking]}>
              <ActivityIndicator size="small" color={C.primary} />
              <Text style={st.thinkingText}>Consultando los datos del hotel…</Text>
            </View>
          ) : null}
        </ScrollView>

        <View style={[st.composer, { paddingBottom: insets.bottom + 10 }]}>
          <TextInput style={st.input} value={texto} onChangeText={setTexto} placeholder="Escribe tu pregunta…" placeholderTextColor={C.muted} multiline maxLength={500} />
          <Pressable onPress={() => enviar(texto)} disabled={!texto.trim() || pensando} style={[st.send, (!texto.trim() || pensando) && { opacity: 0.5 }]} accessibilityLabel="Enviar">
            <Ionicons name="arrow-up" size={22} color="#fff" />
          </Pressable>
        </View>
      </KeyboardAvoidingView>
    </Screen>
  );
}

const st = StyleSheet.create({
  list: { padding: 18, gap: 10, flexGrow: 1 },
  intro: { alignItems: 'center', gap: 8, marginTop: 20 },
  introTitle: { fontSize: 20, fontWeight: '900', color: C.ink, textAlign: 'center', marginTop: 8 },
  introText: { fontSize: 13, color: C.muted, textAlign: 'center' },
  sug: { flexDirection: 'row', alignItems: 'center', gap: 10, padding: 14, borderRadius: 14, backgroundColor: C.card, borderWidth: 1, borderColor: C.border },
  sugText: { flex: 1, fontSize: 14, fontWeight: '600', color: C.ink },
  bubble: { maxWidth: '86%', paddingHorizontal: 14, paddingVertical: 10, borderRadius: 18 },
  me: { alignSelf: 'flex-end', backgroundColor: C.primary, borderBottomRightRadius: 6 },
  bot: { alignSelf: 'flex-start', backgroundColor: C.card, borderBottomLeftRadius: 6, borderWidth: 1, borderColor: C.border },
  msg: { fontSize: 14, lineHeight: 21, color: C.ink },
  thinking: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  thinkingText: { fontSize: 13, color: C.muted },
  composer: { flexDirection: 'row', alignItems: 'flex-end', gap: 10, paddingHorizontal: 14, paddingTop: 10, backgroundColor: C.card, borderTopWidth: 1, borderTopColor: C.border },
  input: { flex: 1, minHeight: 46, maxHeight: 120, paddingHorizontal: 14, paddingVertical: 12, borderRadius: 16, backgroundColor: C.bg, fontSize: 15, color: C.ink },
  send: { width: 46, height: 46, borderRadius: 15, backgroundColor: C.primary, alignItems: 'center', justifyContent: 'center' },
});

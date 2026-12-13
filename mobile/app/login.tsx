import { useEffect, useState } from 'react';
import { KeyboardAvoidingView, Platform, Pressable, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { cargarSesion } from '../src/api';
import { useAuth } from '../src/auth';
import { Button, Ionicons } from '../src/ui';
import { C } from '../src/theme';

export default function Login() {
  const { login } = useAuth();
  const insets = useSafeAreaInsets();
  const [server, setServer] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [code, setCode] = useState('');
  const [pide2fa, setPide2fa] = useState(false);
  const [verClave, setVerClave] = useState(false);
  const [verServidor, setVerServidor] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [cargando, setCargando] = useState(false);

  useEffect(() => { cargarSesion().then((s) => setServer(s.server)); }, []);

  const entrar = async () => {
    if (!email.trim() || !password) { setError('Ingresa tu correo y contraseña.'); return; }
    setCargando(true);
    setError(null);
    const r = await login(server, email.trim(), password, pide2fa ? code.trim() : undefined);
    setCargando(false);
    if (!r.ok) {
      if (r.requiere2fa) setPide2fa(true);
      setError(r.mensaje);
    }
  };

  return (
    <KeyboardAvoidingView style={{ flex: 1, backgroundColor: C.bg }} behavior={Platform.OS === 'ios' ? 'padding' : undefined}>
      <ScrollView contentContainerStyle={[st.wrap, { paddingTop: insets.top + 40, paddingBottom: insets.bottom + 24 }]} keyboardShouldPersistTaps="handled">
        <View style={st.logo}><Ionicons name="business" size={26} color="#fff" /></View>
        <Text style={st.title}>Bienvenido de nuevo</Text>
        <Text style={st.sub}>Ingresa con la cuenta de tu hotel.</Text>

        <Text style={st.label}>Correo electrónico</Text>
        <View style={st.input}>
          <Ionicons name="mail-outline" size={18} color={C.muted} />
          <TextInput style={st.field} value={email} onChangeText={setEmail} placeholder="nombre@hotel.com" placeholderTextColor={C.muted} autoCapitalize="none" keyboardType="email-address" autoComplete="email" />
        </View>

        <Text style={st.label}>Contraseña</Text>
        <View style={st.input}>
          <Ionicons name="lock-closed-outline" size={18} color={C.muted} />
          <TextInput style={st.field} value={password} onChangeText={setPassword} placeholder="Tu contraseña" placeholderTextColor={C.muted} secureTextEntry={!verClave} autoComplete="password" />
          <Pressable onPress={() => setVerClave((v) => !v)} hitSlop={8} accessibilityLabel="Mostrar contraseña">
            <Ionicons name={verClave ? 'eye-off-outline' : 'eye-outline'} size={18} color={C.muted} />
          </Pressable>
        </View>

        {pide2fa ? (
          <>
            <Text style={st.label}>Código de verificación</Text>
            <View style={st.input}>
              <Ionicons name="shield-checkmark-outline" size={18} color={C.muted} />
              <TextInput style={st.field} value={code} onChangeText={setCode} placeholder="123456" placeholderTextColor={C.muted} keyboardType="number-pad" autoFocus />
            </View>
          </>
        ) : null}

        {error ? <View style={st.error}><Ionicons name="alert-circle" size={16} color={C.danger} /><Text style={st.errorText}>{error}</Text></View> : null}

        <Button label={pide2fa ? 'Verificar e ingresar' : 'Ingresar'} icon="log-in-outline" onPress={entrar} loading={cargando} style={{ marginTop: 22 }} />

        <Pressable onPress={() => setVerServidor((v) => !v)} style={st.serverToggle}>
          <Ionicons name="server-outline" size={14} color={C.muted} />
          <Text style={st.serverText} numberOfLines={1}>Servidor: {server}</Text>
          <Ionicons name={verServidor ? 'chevron-up' : 'chevron-down'} size={14} color={C.muted} />
        </Pressable>
        {verServidor ? (
          <View style={st.input}>
            <Ionicons name="globe-outline" size={18} color={C.muted} />
            <TextInput style={st.field} value={server} onChangeText={setServer} autoCapitalize="none" keyboardType="url" placeholder="http://192.168.1.10:8081" placeholderTextColor={C.muted} />
          </View>
        ) : null}
      </ScrollView>
    </KeyboardAvoidingView>
  );
}

const st = StyleSheet.create({
  wrap: { paddingHorizontal: 24 },
  logo: { width: 56, height: 56, borderRadius: 18, backgroundColor: C.primary, alignItems: 'center', justifyContent: 'center' },
  title: { fontSize: 28, fontWeight: '900', color: C.ink, marginTop: 22 },
  sub: { fontSize: 15, color: C.muted, marginTop: 6, marginBottom: 18 },
  label: { fontSize: 13, fontWeight: '700', color: C.ink, marginTop: 14, marginBottom: 7 },
  input: { flexDirection: 'row', alignItems: 'center', gap: 10, height: 52, paddingHorizontal: 14, borderRadius: 14, backgroundColor: C.card, borderWidth: 1, borderColor: C.border },
  field: { flex: 1, fontSize: 15, color: C.ink },
  error: { flexDirection: 'row', gap: 8, alignItems: 'center', marginTop: 14, padding: 12, borderRadius: 12, backgroundColor: C.dangerSoft },
  errorText: { flex: 1, color: C.danger, fontSize: 13, fontWeight: '600' },
  serverToggle: { flexDirection: 'row', alignItems: 'center', gap: 6, justifyContent: 'center', marginTop: 22, marginBottom: 10 },
  serverText: { fontSize: 12, color: C.muted, maxWidth: '80%' },
});

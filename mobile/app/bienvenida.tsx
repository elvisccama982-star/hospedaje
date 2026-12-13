import { LinearGradient } from 'expo-linear-gradient';
import { useRouter } from 'expo-router';
import { StyleSheet, Text, View } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { Button, Ionicons } from '../src/ui';
import { C, gradient } from '../src/theme';

export default function Bienvenida() {
  const router = useRouter();
  const insets = useSafeAreaInsets();

  return (
    <LinearGradient colors={['#E9F6F0', '#F5F8F6', '#FFFFFF']} style={[st.wrap, { paddingTop: insets.top + 24, paddingBottom: insets.bottom + 24 }]}>
      <View style={st.brand}>
        <View style={st.logo}><Ionicons name="business" size={20} color="#fff" /></View>
        <Text style={st.brandText}>Hospedaje Pro</Text>
      </View>

      <Text style={st.title}>Tu hotel,{'\n'}en tu bolsillo</Text>
      <Text style={st.text}>Reservas, habitaciones, cobros y tu equipo al día. Gestiona la operación desde cualquier lugar.</Text>

      <LinearGradient colors={gradient} style={st.hero}>
        <View style={st.heroRow}>
          <View>
            <Text style={st.heroLabel}>Ocupación de hoy</Text>
            <Text style={st.heroValue}>78%</Text>
          </View>
          <View style={st.heroBadge}><Ionicons name="trending-up" size={14} color="#fff" /><Text style={st.heroBadgeText}>+12%</Text></View>
        </View>
        <View style={st.heroBars}>
          {[40, 62, 48, 75, 58, 88, 70].map((h, i) => <View key={i} style={[st.bar, { height: h }]} />)}
        </View>
        <View style={st.heroChips}>
          {[['calendar', 'Reservas'], ['bed', 'Habitaciones'], ['card', 'Cobros']].map(([icon, label]) => (
            <View key={label} style={st.chip}><Ionicons name={icon as any} size={13} color="#fff" /><Text style={st.chipText}>{label}</Text></View>
          ))}
        </View>
      </LinearGradient>

      <View style={{ flex: 1 }} />
      <Button label="Comenzar" icon="arrow-forward" onPress={() => router.push('/login')} />
      <Text style={st.foot}>Usa la misma cuenta del panel web de tu hotel.</Text>
    </LinearGradient>
  );
}

const st = StyleSheet.create({
  wrap: { flex: 1, paddingHorizontal: 24 },
  brand: { flexDirection: 'row', alignItems: 'center', gap: 10 },
  logo: { width: 38, height: 38, borderRadius: 12, backgroundColor: C.primary, alignItems: 'center', justifyContent: 'center' },
  brandText: { fontSize: 17, fontWeight: '800', color: C.ink },
  title: { marginTop: 34, fontSize: 36, lineHeight: 42, fontWeight: '900', color: C.ink, letterSpacing: -0.8 },
  text: { marginTop: 12, fontSize: 15, lineHeight: 22, color: C.muted },
  hero: { marginTop: 28, borderRadius: 26, padding: 20 },
  heroRow: { flexDirection: 'row', justifyContent: 'space-between', alignItems: 'flex-start' },
  heroLabel: { color: 'rgba(255,255,255,.8)', fontSize: 13, fontWeight: '600' },
  heroValue: { color: '#fff', fontSize: 34, fontWeight: '900', marginTop: 2 },
  heroBadge: { flexDirection: 'row', alignItems: 'center', gap: 4, backgroundColor: 'rgba(255,255,255,.18)', paddingHorizontal: 10, paddingVertical: 5, borderRadius: 999 },
  heroBadgeText: { color: '#fff', fontWeight: '800', fontSize: 12 },
  heroBars: { flexDirection: 'row', alignItems: 'flex-end', gap: 8, height: 90, marginTop: 14 },
  bar: { flex: 1, borderRadius: 8, backgroundColor: 'rgba(255,255,255,.28)' },
  heroChips: { flexDirection: 'row', gap: 8, marginTop: 16, flexWrap: 'wrap' },
  chip: { flexDirection: 'row', alignItems: 'center', gap: 5, backgroundColor: 'rgba(255,255,255,.14)', paddingHorizontal: 10, paddingVertical: 6, borderRadius: 999 },
  chipText: { color: '#fff', fontSize: 12, fontWeight: '700' },
  foot: { textAlign: 'center', color: C.muted, fontSize: 12, marginTop: 14 },
});

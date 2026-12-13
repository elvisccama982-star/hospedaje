import { Tabs } from 'expo-router';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { useAuth } from '../../src/auth';
import { Ionicons } from '../../src/ui';
import { C } from '../../src/theme';

export default function TabsLayout() {
  const { usuario } = useAuth();
  const insets = useSafeAreaInsets();
  const p = usuario?.permisos;

  return (
    <Tabs
      screenOptions={{
        headerShown: false,
        tabBarActiveTintColor: C.primary,
        tabBarInactiveTintColor: '#9AA8A1',
        tabBarLabelStyle: { fontSize: 11, fontWeight: '700' },
        tabBarStyle: { height: 68 + insets.bottom, paddingTop: 8, paddingBottom: insets.bottom + 10, borderTopColor: C.border, backgroundColor: '#fff' },
        sceneStyle: { backgroundColor: C.bg },
      }}
    >
      <Tabs.Screen name="index" options={{ title: 'Inicio', tabBarIcon: ({ color, focused }) => <Ionicons name={focused ? 'home' : 'home-outline'} size={22} color={color as string} /> }} />
      <Tabs.Screen name="reservas" options={{ title: 'Reservas', href: p?.reservas ? undefined : null, tabBarIcon: ({ color, focused }) => <Ionicons name={focused ? 'calendar' : 'calendar-outline'} size={22} color={color as string} /> }} />
      <Tabs.Screen name="habitaciones" options={{ title: 'Cuartos', href: p?.habitaciones ? undefined : null, tabBarIcon: ({ color, focused }) => <Ionicons name={focused ? 'bed' : 'bed-outline'} size={22} color={color as string} /> }} />
      <Tabs.Screen name="cobros" options={{ title: 'Cobros', href: p?.cobros ? undefined : null, tabBarIcon: ({ color, focused }) => <Ionicons name={focused ? 'wallet' : 'wallet-outline'} size={22} color={color as string} /> }} />
      <Tabs.Screen name="perfil" options={{ title: 'Perfil', tabBarIcon: ({ color, focused }) => <Ionicons name={focused ? 'person' : 'person-outline'} size={22} color={color as string} /> }} />
    </Tabs>
  );
}

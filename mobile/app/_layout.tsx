import { Stack } from 'expo-router';
import * as SplashScreen from 'expo-splash-screen';
import { StatusBar } from 'expo-status-bar';
import { useEffect } from 'react';
import { SafeAreaProvider } from 'react-native-safe-area-context';
import { AuthProvider, useAuth } from '../src/auth';
import { C } from '../src/theme';

// El splash nativo se mantiene hasta saber si hay una sesión guardada.
SplashScreen.preventAutoHideAsync().catch(() => {});

function Navegacion() {
  const { listo, usuario } = useAuth();

  useEffect(() => {
    if (listo) SplashScreen.hideAsync().catch(() => {});
  }, [listo]);

  // El navegador se renderiza siempre (Expo Router lo necesita desde el primer render).
  return (
    <Stack screenOptions={{ headerShown: false, contentStyle: { backgroundColor: C.bg }, animation: 'slide_from_right' }}>
      <Stack.Protected guard={!!usuario}>
        <Stack.Screen name="(tabs)" />
        <Stack.Screen name="reserva/[id]" />
        <Stack.Screen name="huespedes" />
        <Stack.Screen name="huesped/[id]" />
        <Stack.Screen name="housekeeping" />
        <Stack.Screen name="caja" />
        <Stack.Screen name="analitica" />
        <Stack.Screen name="asistente" />
      </Stack.Protected>
      <Stack.Protected guard={!usuario}>
        <Stack.Screen name="bienvenida" />
        <Stack.Screen name="login" />
      </Stack.Protected>
    </Stack>
  );
}

export default function RootLayout() {
  return (
    <SafeAreaProvider>
      <AuthProvider>
        <StatusBar style="dark" />
        <Navegacion />
      </AuthProvider>
    </SafeAreaProvider>
  );
}

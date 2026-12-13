import Ionicons from '@expo/vector-icons/Ionicons';
import { useFocusEffect, useRouter } from 'expo-router';
import { useCallback, useState, type ComponentProps, type ReactNode } from 'react';
import { ActivityIndicator, Pressable, RefreshControl, ScrollView, StyleSheet, Text, View, type ViewStyle } from 'react-native';
import { useSafeAreaInsets } from 'react-native-safe-area-context';
import { C, radius, shadow, iniciales } from './theme';

export type IconName = ComponentProps<typeof Ionicons>['name'];
export { Ionicons };

/** Carga datos de la API al enfocar la pantalla, con estado de error y recarga. */
export function useData<T>(loader: () => Promise<T>, deps: unknown[] = []) {
  const [data, setData] = useState<T | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);

  // eslint-disable-next-line react-hooks/exhaustive-deps
  const run = useCallback(async (pull = false) => {
    pull ? setRefreshing(true) : setLoading((v) => v && !data);
    try {
      setData(await loader());
      setError(null);
    } catch (e: any) {
      setError(e.message ?? 'Error');
    } finally {
      setLoading(false);
      setRefreshing(false);
    }
  }, deps);

  useFocusEffect(useCallback(() => { run(); }, [run]));
  return { data, error, loading, refreshing, reload: () => run(true), setData };
}

export function Screen({ children, title, back, right, refreshing, onRefresh, scroll = true, padded = true }: {
  children: ReactNode; title?: string; back?: boolean; right?: ReactNode; refreshing?: boolean; onRefresh?: () => void; scroll?: boolean; padded?: boolean;
}) {
  const insets = useSafeAreaInsets();
  const router = useRouter();
  const header = title ? (
    <View style={[s.header, { paddingTop: insets.top + 8 }]}>
      {back ? (
        <Pressable onPress={() => router.back()} style={s.headerBtn} hitSlop={8} accessibilityLabel="Volver">
          <Ionicons name="arrow-back" size={22} color={C.ink} />
        </Pressable>
      ) : <View style={{ width: 4 }} />}
      <Text style={s.headerTitle} numberOfLines={1}>{title}</Text>
      <View style={s.headerRight}>{right}</View>
    </View>
  ) : <View style={{ height: insets.top }} />;

  if (!scroll) return <View style={s.flex}>{header}<View style={[s.flex, padded && s.pad]}>{children}</View></View>;
  return (
    <View style={s.flex}>
      {header}
      <ScrollView
        contentContainerStyle={[padded && s.pad, { paddingBottom: 32 }]}
        refreshControl={onRefresh ? <RefreshControl refreshing={!!refreshing} onRefresh={onRefresh} tintColor={C.primary} colors={[C.primary]} /> : undefined}
        keyboardShouldPersistTaps="handled"
      >
        {children}
      </ScrollView>
    </View>
  );
}

export function Card({ children, style, onPress }: { children: ReactNode; style?: ViewStyle | ViewStyle[]; onPress?: () => void }) {
  if (onPress) {
    return <Pressable onPress={onPress} style={({ pressed }) => [s.card, style as ViewStyle, pressed && { opacity: 0.85 }]}>{children}</Pressable>;
  }
  return <View style={[s.card, style as ViewStyle]}>{children}</View>;
}

export function SectionTitle({ title, action, onAction }: { title: string; action?: string; onAction?: () => void }) {
  return (
    <View style={s.section}>
      <Text style={s.sectionTitle}>{title}</Text>
      {action ? <Pressable onPress={onAction} hitSlop={8}><Text style={s.sectionAction}>{action} ›</Text></Pressable> : null}
    </View>
  );
}

export function IconBox({ name, color = C.primary, bg = C.primarySoft, size = 42 }: { name: IconName; color?: string; bg?: string; size?: number }) {
  return (
    <View style={[s.iconBox, { width: size, height: size, borderRadius: size * 0.32, backgroundColor: bg }]}>
      <Ionicons name={name} size={size * 0.48} color={color} />
    </View>
  );
}

export function Avatar({ nombre, size = 40, color = C.primary, bg = C.primarySoft }: { nombre?: string | null; size?: number; color?: string; bg?: string }) {
  return (
    <View style={[s.avatar, { width: size, height: size, borderRadius: size / 2, backgroundColor: bg }]}>
      <Text style={{ color, fontWeight: '800', fontSize: size * 0.36 }}>{iniciales(nombre)}</Text>
    </View>
  );
}

export function Pill({ label, color, bg }: { label: string; color: string; bg: string }) {
  return <View style={[s.pill, { backgroundColor: bg }]}><Text style={[s.pillText, { color }]}>{label}</Text></View>;
}

export function Segmented<T extends string>({ options, value, onChange }: { options: { value: T; label: string }[]; value: T; onChange: (v: T) => void }) {
  return (
    <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={s.segment}>
      {options.map((o) => {
        const active = o.value === value;
        return (
          <Pressable key={o.value} onPress={() => onChange(o.value)} style={[s.segBtn, active && s.segBtnActive]}>
            <Text style={[s.segText, active && s.segTextActive]}>{o.label}</Text>
          </Pressable>
        );
      })}
    </ScrollView>
  );
}

export function Button({ label, onPress, icon, variant = 'primary', loading, disabled, style }: {
  label: string; onPress: () => void; icon?: IconName; variant?: 'primary' | 'outline' | 'danger' | 'soft'; loading?: boolean; disabled?: boolean; style?: ViewStyle;
}) {
  const v = {
    primary: { bg: C.primary, fg: '#fff', border: C.primary },
    outline: { bg: 'transparent', fg: C.primary, border: C.primary },
    danger: { bg: C.dangerSoft, fg: C.danger, border: C.dangerSoft },
    soft: { bg: C.primarySoft, fg: C.primary, border: C.primarySoft },
  }[variant];
  return (
    <Pressable
      onPress={onPress}
      disabled={disabled || loading}
      style={({ pressed }) => [s.btn, { backgroundColor: v.bg, borderColor: v.border }, (pressed || disabled) && { opacity: 0.7 }, style]}
    >
      {loading ? <ActivityIndicator color={v.fg} /> : (
        <>
          {icon ? <Ionicons name={icon} size={18} color={v.fg} /> : null}
          <Text style={[s.btnText, { color: v.fg }]}>{label}</Text>
        </>
      )}
    </Pressable>
  );
}

export function Empty({ icon = 'file-tray-outline', title, text }: { icon?: IconName; title: string; text?: string }) {
  return (
    <View style={s.empty}>
      <IconBox name={icon} size={54} />
      <Text style={s.emptyTitle}>{title}</Text>
      {text ? <Text style={s.emptyText}>{text}</Text> : null}
    </View>
  );
}

export function Loading() {
  return <View style={s.loading}><ActivityIndicator size="large" color={C.primary} /></View>;
}

export function ErrorBox({ message, onRetry }: { message: string; onRetry?: () => void }) {
  return (
    <Card style={{ alignItems: 'center', gap: 10, paddingVertical: 24 }}>
      <IconBox name="cloud-offline-outline" color={C.danger} bg={C.dangerSoft} size={50} />
      <Text style={[s.emptyText, { color: C.ink }]}>{message}</Text>
      {onRetry ? <Button label="Reintentar" variant="soft" onPress={onRetry} icon="refresh" /> : null}
    </Card>
  );
}

export function Row({ icon, iconColor, iconBg, title, subtitle, right, rightSub, onPress }: {
  icon?: IconName; iconColor?: string; iconBg?: string; title: string; subtitle?: string; right?: string; rightSub?: string; onPress?: () => void;
}) {
  return (
    <Pressable onPress={onPress} disabled={!onPress} style={({ pressed }) => [s.row, pressed && { opacity: 0.7 }]}>
      {icon ? <IconBox name={icon} color={iconColor} bg={iconBg} size={40} /> : null}
      <View style={s.grow}>
        <Text style={s.rowTitle} numberOfLines={1}>{title}</Text>
        {subtitle ? <Text style={s.rowSub} numberOfLines={1}>{subtitle}</Text> : null}
      </View>
      {right ? (
        <View style={{ alignItems: 'flex-end' }}>
          <Text style={s.rowRight}>{right}</Text>
          {rightSub ? <Text style={s.rowSub}>{rightSub}</Text> : null}
        </View>
      ) : onPress ? <Ionicons name="chevron-forward" size={18} color={C.muted} /> : null}
    </Pressable>
  );
}

export const s = StyleSheet.create({
  flex: { flex: 1, backgroundColor: C.bg },
  grow: { flex: 1, minWidth: 0 },
  pad: { paddingHorizontal: 18, paddingTop: 6 },
  header: { flexDirection: 'row', alignItems: 'center', gap: 10, paddingHorizontal: 14, paddingBottom: 10, backgroundColor: C.bg },
  headerBtn: { width: 38, height: 38, borderRadius: 12, alignItems: 'center', justifyContent: 'center', backgroundColor: C.card, ...shadow, elevation: 1 },
  headerTitle: { flex: 1, fontSize: 18, fontWeight: '800', color: C.ink },
  headerRight: { minWidth: 38, alignItems: 'flex-end' },
  card: { backgroundColor: C.card, borderRadius: radius.md, padding: 16, ...shadow },
  section: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between', marginTop: 22, marginBottom: 10 },
  sectionTitle: { fontSize: 16, fontWeight: '800', color: C.ink },
  sectionAction: { fontSize: 13, fontWeight: '700', color: C.primary },
  iconBox: { alignItems: 'center', justifyContent: 'center' },
  avatar: { alignItems: 'center', justifyContent: 'center' },
  pill: { paddingHorizontal: 10, paddingVertical: 4, borderRadius: 999, alignSelf: 'flex-start' },
  pillText: { fontSize: 11, fontWeight: '800' },
  segment: { gap: 8, paddingVertical: 4 },
  segBtn: { paddingHorizontal: 16, paddingVertical: 9, borderRadius: 999, backgroundColor: C.card, borderWidth: 1, borderColor: C.border },
  segBtnActive: { backgroundColor: C.primary, borderColor: C.primary },
  segText: { fontSize: 13, fontWeight: '700', color: C.muted },
  segTextActive: { color: '#fff' },
  btn: { flexDirection: 'row', alignItems: 'center', justifyContent: 'center', gap: 8, minHeight: 50, paddingHorizontal: 18, borderRadius: 14, borderWidth: 1.5 },
  btnText: { fontSize: 15, fontWeight: '800' },
  empty: { alignItems: 'center', gap: 8, paddingVertical: 40, paddingHorizontal: 20 },
  emptyTitle: { fontSize: 16, fontWeight: '800', color: C.ink, marginTop: 6 },
  emptyText: { fontSize: 13, color: C.muted, textAlign: 'center', lineHeight: 19 },
  loading: { paddingVertical: 60, alignItems: 'center' },
  row: { flexDirection: 'row', alignItems: 'center', gap: 12, paddingVertical: 11 },
  rowTitle: { fontSize: 14, fontWeight: '700', color: C.ink },
  rowSub: { fontSize: 12, color: C.muted, marginTop: 2 },
  rowRight: { fontSize: 14, fontWeight: '800', color: C.ink },
});

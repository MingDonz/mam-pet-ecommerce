import { ActivityIndicator, Pressable, StyleSheet, Text, View } from 'react-native';
import type { Shop } from './api';
import { colors, ui } from './theme';

export function Button({ label, onPress, primary, selected, disabled, busy }: {
  label: string; onPress: () => void; primary?: boolean; selected?: boolean;
  disabled?: boolean; busy?: boolean;
}) {
  return (
    <Pressable
      accessibilityRole="button" accessibilityState={{ selected, disabled, busy }} disabled={disabled}
      onPress={onPress}
      style={({ pressed }) => [ui.button, primary && ui.primary, selected && ui.selected, (pressed || disabled) && ui.pressed]}
    >
      {busy ? <ActivityIndicator color={primary ? colors.white : colors.accent} accessibilityLabel={label} /> :
        <Text style={[ui.buttonText, primary && ui.primaryText]}>{label}</Text>}
    </Pressable>
  );
}

export function ShopSummary({ shop }: { shop: Shop }) {
  const status = shop.open_now === true ? 'Đang mở' : shop.open_now === false ? 'Đã đóng' : 'Chưa rõ giờ mở cửa';
  return (
    <View style={styles.summary}>
      <Text style={ui.title}>{shop.name}</Text>
      <Text style={ui.muted}>{shop.address || 'Chưa có địa chỉ'} · {shop.distance_km.toFixed(1).replace('.', ',')} km</Text>
      <View style={[ui.row, styles.tags]}>
        <Text style={[styles.status, shop.open_now === true && styles.open]}>{status}</Text>
        <Text style={ui.muted}>{shop.verified ? 'Đã xác thực' : 'Nguồn Google Maps'}</Text>
        {shop.rating !== null && <Text style={ui.muted}>{shop.rating.toFixed(1).replace('.', ',')}/5</Text>}
      </View>
    </View>
  );
}

export function StatusPanel({ title, text, busy, retry }: {
  title: string; text?: string; busy?: boolean; retry?: () => void;
}) {
  return (
    <View style={ui.state} accessibilityLiveRegion="polite">
      {busy && <ActivityIndicator color={colors.accent} />}
      <Text style={[ui.title, ui.centered]}>{title}</Text>
      {text && <Text style={[ui.muted, ui.centered]}>{text}</Text>}
      {retry && <Button label="Thử lại" onPress={retry} />}
    </View>
  );
}

const styles = StyleSheet.create({
  summary: { minWidth: 0, gap: 4 },
  tags: { flexWrap: 'wrap' },
  status: { backgroundColor: colors.canvas, color: colors.muted, borderRadius: 6, paddingHorizontal: 7, paddingVertical: 3, fontSize: 13, fontWeight: '600' },
  open: { backgroundColor: colors.positiveBg, color: colors.positive },
});

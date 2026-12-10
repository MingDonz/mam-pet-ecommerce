import { StyleSheet } from 'react-native';

export const colors = {
  ink: '#24233A', muted: '#57596B', line: '#DCDEE8', white: '#FFFFFF', canvas: '#F7F7FB',
  accent: '#4338A0', soft: '#ECEAFB', positive: '#176344', positiveBg: '#E7F5ED',
  secondaryPin: '#8F501E', map: '#E5E9E4',
};

export const ui = StyleSheet.create({
  screen: { flex: 1, backgroundColor: colors.canvas },
  row: { flexDirection: 'row', alignItems: 'center', gap: 8 },
  heading: { fontSize: 28, fontWeight: '800', color: colors.ink, letterSpacing: -0.7 },
  title: { fontSize: 17, fontWeight: '700', color: colors.ink },
  text: { fontSize: 15, lineHeight: 21, color: colors.ink },
  muted: { fontSize: 14, lineHeight: 20, color: colors.muted },
  button: {
    minHeight: 48, justifyContent: 'center', alignItems: 'center', paddingHorizontal: 14,
    borderRadius: 8, borderWidth: 1, borderColor: colors.line, backgroundColor: colors.white,
  },
  buttonText: { fontSize: 14, fontWeight: '700', color: colors.ink, textAlign: 'center' },
  primary: { backgroundColor: colors.accent, borderColor: colors.accent },
  primaryText: { color: colors.white },
  selected: { backgroundColor: colors.soft, borderColor: colors.accent },
  pressed: { opacity: 0.72 },
  state: { flex: 1, justifyContent: 'center', alignItems: 'center', gap: 10, padding: 20 },
  centered: { textAlign: 'center' },
});

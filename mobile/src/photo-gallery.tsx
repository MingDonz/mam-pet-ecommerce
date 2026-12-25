import { useState } from 'react';
import { Image, Modal, Pressable, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { photoUrl } from './api';
import { Button } from './controls';
import { colors, ui } from './theme';

export type GalleryPhoto = { id: number | string; path: string; caption?: string };

export function PhotoGallery({ title, photos, emptyText }: {
  title: string;
  photos: GalleryPhoto[];
  emptyText?: string;
}) {
  const [viewerIndex, setViewerIndex] = useState<number | null>(null);
  const current = viewerIndex !== null ? photos[viewerIndex] : undefined;

  return (
    <View style={styles.section}>
      <Text accessibilityRole="header" style={ui.title}>{title}</Text>
      {!photos.length && !!emptyText && <Text style={ui.muted}>{emptyText}</Text>}
      {!!photos.length && (
        <ScrollView horizontal showsHorizontalScrollIndicator={false} contentContainerStyle={styles.row}>
          {photos.map((photo, index) => (
            <Pressable
              key={photo.id}
              accessibilityRole="button"
              accessibilityLabel={'Xem ảnh ' + (index + 1) + ' trong ' + photos.length}
              onPress={() => setViewerIndex(index)}
            >
              <Image source={{ uri: photoUrl(photo.path) }} style={styles.thumb} />
            </Pressable>
          ))}
        </ScrollView>
      )}
      <Modal visible={!!current} animationType="fade" onRequestClose={() => setViewerIndex(null)}>
        <SafeAreaView style={styles.viewer}>
          <View style={styles.viewerHeader}>
            <Text style={styles.viewerCount}>
              {viewerIndex !== null ? `${viewerIndex + 1}/${photos.length}` : ''}
            </Text>
            <Button label="Đóng" onPress={() => setViewerIndex(null)} />
          </View>
          {current && (
            <Image
              source={{ uri: photoUrl(current.path) }}
              style={styles.full}
              resizeMode="contain"
              accessibilityLabel={current.caption || title}
            />
          )}
          {!!current?.caption && <Text style={styles.caption}>{current.caption}</Text>}
          <View style={styles.viewerActions}>
            <Button
              label="Ảnh trước"
              disabled={viewerIndex === null || viewerIndex <= 0}
              onPress={() => setViewerIndex(value => Math.max(0, (value ?? 0) - 1))}
            />
            <Button
              label="Ảnh sau"
              disabled={viewerIndex === null || viewerIndex >= photos.length - 1}
              onPress={() => setViewerIndex(value => Math.min(photos.length - 1, (value ?? 0) + 1))}
            />
          </View>
        </SafeAreaView>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  section: { gap: 8, borderTopWidth: 1, borderColor: colors.line, paddingTop: 12 },
  row: { gap: 8 },
  thumb: { width: 208, height: 144, borderRadius: 8, backgroundColor: colors.map },
  viewer: { flex: 1, backgroundColor: colors.ink, padding: 16, gap: 12 },
  viewerHeader: { flexDirection: 'row', alignItems: 'center', justifyContent: 'space-between' },
  viewerCount: { color: colors.white, fontSize: 15, fontWeight: '700' },
  full: { flex: 1, width: '100%', borderRadius: 8 },
  caption: { color: colors.white, fontSize: 14, lineHeight: 20 },
  viewerActions: { flexDirection: 'row', justifyContent: 'space-between', gap: 8 },
});

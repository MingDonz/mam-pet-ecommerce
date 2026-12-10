import { useEffect, useState } from 'react';
import { Image, Linking, Modal, ScrollView, StyleSheet, Text, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { detail, errorText, photoUrl, type Shop, type ShopDetail } from './api';
import { Button, ShopSummary, StatusPanel } from './controls';
import { colors, ui } from './theme';

export function ShopDetailScreen({ shop, onClose }: { shop: Shop; onClose: () => void }) {
  const [data, setData] = useState<ShopDetail>();
  const [error, setError] = useState('');
  const [linkError, setLinkError] = useState('');
  const [attempt, setAttempt] = useState(0);
  useEffect(() => {
    const controller = new AbortController();
    detail(shop, controller.signal).then(
      result => { if (!controller.signal.aborted) setData(result); },
      failure => { if (!controller.signal.aborted) setError(errorText(failure)); },
    );
    return () => controller.abort();
  }, [shop, attempt]);

  function openLink(url: string) {
    setLinkError('');
    Linking.openURL(url).catch(() => setLinkError('Không mở được liên kết trên thiết bị này.'));
  }

  const coordinates = shop.latitude + ',' + shop.longitude;
  const directions = 'https://www.google.com/maps/dir/?api=1&destination=' + encodeURIComponent(coordinates);

  return (
    <Modal animationType="slide" onRequestClose={onClose} presentationStyle="pageSheet">
      <SafeAreaView style={ui.screen} accessibilityViewIsModal>
        <View style={styles.header}>
          <Text accessibilityRole="header" style={[ui.title, styles.headerTitle]}>Chi tiết shop</Text>
          <Button label="Đóng" onPress={onClose} />
        </View>
        <ScrollView contentContainerStyle={styles.content}>
          <ShopSummary shop={shop} />
          {!data && <StatusPanel title={error ? 'Chưa tải được chi tiết' : 'Đang tải chi tiết'} text={error}
            busy={!error} retry={error ? () => { setError(''); setAttempt(value => value + 1); } : undefined} />}
          {data && <>
            {data.description && <Text style={ui.text}>{data.description}</Text>}
            {data.opening_time && data.closing_time && <Text style={ui.text}>
              Giờ mở cửa {data.opening_time.slice(0, 5)}–{data.closing_time.slice(0, 5)}
            </Text>}
            <View style={[ui.row, styles.actions]}>
              <Button label="Chỉ đường" primary onPress={() => openLink(directions)} />
              {data.phone && /^[+0-9 ()-]+$/.test(data.phone) &&
                <Button label="Gọi shop" onPress={() => openLink('tel:' + data.phone?.replace(/[^+0-9]/g, ''))} />}
            </View>
            {!!linkError && <Text accessibilityLiveRegion="polite" style={ui.muted}>{linkError}</Text>}
            {!!data.images?.length && <View style={styles.section}>
              <Text accessibilityRole="header" style={ui.title}>Ảnh cửa hàng</Text>
              <ScrollView horizontal contentContainerStyle={styles.photos}>
                {data.images.map(image => <Image key={image.id} source={{ uri: photoUrl(image.path) }}
                  style={styles.image} accessibilityLabel={'Ảnh cửa hàng ' + shop.name} />)}
              </ScrollView>
            </View>}
            {shop.verified && <>
              <View style={styles.section}>
                <Text accessibilityRole="header" style={ui.title}>Sản phẩm</Text>
                {!data.products?.length && <Text style={ui.muted}>Shop chưa đăng sản phẩm.</Text>}
                {data.products?.map(product => <View key={product.id} style={styles.item}>
                  <Text style={ui.text}>{product.name}</Text>
                  <Text style={ui.muted}>{new Intl.NumberFormat('vi-VN', { style: 'currency', currency: 'VND' }).format(Number(product.price))}
                    {' · '}{product.stock > 0 ? 'Còn hàng' : 'Hết hàng'}</Text>
                </View>)}
              </View>
              <View style={styles.section}>
                <Text accessibilityRole="header" style={ui.title}>Đánh giá</Text>
                {!data.reviews?.length && <Text style={ui.muted}>Chưa có đánh giá.</Text>}
                {data.reviews?.map(review => <View key={review.id} style={styles.item}>
                  <Text style={ui.text}>{review.rating}/5</Text>
                  {!!review.comment && <Text style={ui.muted}>{review.comment}</Text>}
                </View>)}
              </View>
            </>}
          </>}
        </ScrollView>
      </SafeAreaView>
    </Modal>
  );
}

const styles = StyleSheet.create({
  header: { paddingHorizontal: 16, paddingVertical: 8, flexDirection: 'row', alignItems: 'center', borderBottomWidth: 1, borderColor: colors.line, backgroundColor: colors.white },
  headerTitle: { flex: 1 },
  content: { padding: 20, gap: 16, width: '100%', maxWidth: 720, alignSelf: 'center' },
  actions: { flexWrap: 'wrap' },
  section: { gap: 8, borderTopWidth: 1, borderColor: colors.line, paddingTop: 12 },
  item: { paddingVertical: 8, gap: 2 },
  photos: { gap: 8 },
  image: { width: 208, height: 144, borderRadius: 8, backgroundColor: colors.map },
});

import * as Location from 'expo-location';
import { StatusBar } from 'expo-status-bar';
import { useEffect, useRef, useState } from 'react';
import { FlatList, Pressable, StyleSheet, Text, useWindowDimensions, View } from 'react-native';
import MapView, { Marker, type Region } from 'react-native-maps';
import { SafeAreaProvider, SafeAreaView } from 'react-native-safe-area-context';
import { errorText, nearby, shopKey, type Coordinates, type Shop } from './src/api';
import { CatProfileScreen } from './src/cat-profile';
import { Button, ShopSummary, StatusPanel } from './src/controls';
import { ShopDetailScreen } from './src/shop-detail';
import { colors, ui } from './src/theme';

const initialCenter = { latitude: 10.775, longitude: 106.7 };
const regionAt = (center: Coordinates): Region => ({ ...center, latitudeDelta: 0.09, longitudeDelta: 0.09 });

export default function App() {
  const [tab, setTab] = useState<'shops' | 'cats'>('shops');

  return (
    <SafeAreaProvider>
      <SafeAreaView style={ui.screen}>
        <StatusBar style="dark" />
        <View style={styles.tabBody}>
          {tab === 'shops' ? <DiscoveryScreen /> : <CatProfileScreen />}
        </View>
        <View style={styles.tabBar} accessibilityRole="tablist">
          <View style={styles.tabItem}>
            <Button label="Khám phá shop" selected={tab === 'shops'} onPress={() => setTab('shops')} />
          </View>
          <View style={styles.tabItem}>
            <Button label="Hồ sơ mèo" selected={tab === 'cats'} onPress={() => setTab('cats')} />
          </View>
        </View>
      </SafeAreaView>
    </SafeAreaProvider>
  );
}

function DiscoveryScreen() {
  const map = useRef<MapView>(null);
  const viewport = useRef(regionAt(initialCenter));
  const [center, setCenter] = useState<Coordinates>(initialCenter);
  const [centerLabel, setCenterLabel] = useState('TP.HCM');
  const [moved, setMoved] = useState(false);
  const [openOnly, setOpenOnly] = useState(false);
  const [mode, setMode] = useState<'map' | 'list'>('map');
  const [shops, setShops] = useState<Shop[]>([]);
  const [selectedId, setSelectedId] = useState<string>();
  const [openedShop, setOpenedShop] = useState<Shop>();
  const [location, setLocation] = useState<Coordinates>();
  const [locating, setLocating] = useState(false);
  const [locationMessage, setLocationMessage] = useState('');
  const [attempt, setAttempt] = useState(0);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const selected = shops.find(shop => shopKey(shop) === selectedId) ?? shops[0];
  const { height } = useWindowDimensions();

  useEffect(() => {
    const controller = new AbortController();
    nearby(center, openOnly, controller.signal).then(
      results => {
        if (!controller.signal.aborted) {
          setShops(results);
          setLoading(false);
        }
      },
      failure => {
        if (!controller.signal.aborted) {
          setError(errorText(failure));
          setLoading(false);
        }
      },
    );
    return () => controller.abort();
  }, [center, openOnly, attempt]);

  function prepareSearch() {
    setLoading(true);
    setError('');
    setSelectedId(undefined);
    setShops([]);
  }

  function searchArea() {
    prepareSearch();
    setCenter({ latitude: viewport.current.latitude, longitude: viewport.current.longitude });
    setCenterLabel('Vùng đã chọn');
    setMoved(false);
  }

  async function locate() {
    setLocating(true);
    setLocationMessage('');
    try {
      const permission = await Location.requestForegroundPermissionsAsync();
      if (!permission.granted) {
        setLocationMessage(permission.canAskAgain
          ? 'Chưa có quyền vị trí. Bạn có thể tìm bằng cách kéo bản đồ.'
          : 'Vị trí đang bị tắt cho app. Bạn có thể bật trong cài đặt hoặc kéo bản đồ để tìm.');
        return;
      }
      const { coords } = await Location.getCurrentPositionAsync({ accuracy: Location.Accuracy.Balanced });
      const userCenter = { latitude: coords.latitude, longitude: coords.longitude };
      viewport.current = regionAt(userCenter);
      setLocation(userCenter);
      setCenter(userCenter);
      setCenterLabel('Gần vị trí của bạn');
      setMoved(false);
      prepareSearch();
      map.current?.animateToRegion(viewport.current);
    } catch {
      setLocationMessage('Chưa lấy được vị trí. Hãy kiểm tra dịch vụ vị trí hoặc tìm theo vùng bản đồ.');
    } finally {
      setLocating(false);
    }
  }

  let state;
  if (loading) state = <StatusPanel title="Đang tìm shop" busy />;
  else if (error) state = <StatusPanel title="Chưa tải được danh sách" text={error}
    retry={() => { prepareSearch(); setAttempt(value => value + 1); }} />;
  else if (!shops.length) state = <StatusPanel title={openOnly ? 'Không tìm thấy shop đang mở' : 'Chưa tìm thấy shop'}
    text={openOnly ? 'Tắt bộ lọc để xem tất cả shop trong vùng.' : 'Di chuyển bản đồ và tìm ở khu vực khác.'} />;

  return (
    <View style={ui.screen}>
      <View style={styles.header}>
        <Text style={ui.heading} accessibilityRole="header">Tìm shop thức ăn mèo</Text>
        <Text style={ui.muted}>{centerLabel} · Bán kính 5 km</Text>
        <View style={styles.toolbar}>
          <Button label="Đang mở" selected={openOnly} onPress={() => { prepareSearch(); setOpenOnly(value => !value); }} />
          <Button label="Gần tôi" onPress={locate} disabled={locating} busy={locating} />
          <Button label={mode === 'map' ? 'Danh sách' : 'Bản đồ'} onPress={() => setMode(value => value === 'map' ? 'list' : 'map')} />
        </View>
        {!!locationMessage && <Text style={ui.muted} accessibilityLiveRegion="polite">{locationMessage}</Text>}
      </View>

      {mode === 'map' ? <>
        <View style={styles.mapFrame}>
          <MapView
            ref={map} style={StyleSheet.absoluteFill} initialRegion={viewport.current}
            showsUserLocation={!!location} showsMyLocationButton={false}
            accessibilityLabel="Bản đồ các cửa hàng"
            onRegionChangeComplete={region => {
              viewport.current = region;
              setMoved(Math.abs(region.latitude - center.latitude) + Math.abs(region.longitude - center.longitude) > 0.005);
            }}
          >
            {shops.map(shop => <Marker key={shopKey(shop)} coordinate={shop}
              title={shop.name} accessibilityLabel={shop.name}
              pinColor={shop.verified ? colors.accent : colors.secondaryPin}
              onPress={() => setSelectedId(shopKey(shop))} />)}
          </MapView>
          {moved && <View style={styles.searchArea}>
            <Button label="Tìm ở khu vực này" primary onPress={searchArea} />
          </View>}
        </View>
        <View style={[styles.result, { maxHeight: height * 0.42 }]}>
          {state ?? (selected && <FlatList
            data={[selected]}
            keyExtractor={shopKey}
            contentContainerStyle={styles.preview}
            renderItem={({ item }) => <>
              <Text style={ui.muted} accessibilityLiveRegion="polite">{shops.length} shop trong vùng</Text>
              <ShopSummary shop={item} />
              <Button label="Xem chi tiết" primary onPress={() => setOpenedShop(item)} />
            </>}
          />)}
        </View>
      </> : state ?? (
        <FlatList
          data={shops} keyExtractor={shopKey}
          ListHeaderComponent={<Text style={styles.resultCount}>{shops.length} shop trong vùng</Text>}
          renderItem={({ item }) => <Pressable
            accessibilityRole="button" accessibilityHint="Mở chi tiết shop"
            style={({ pressed }) => [styles.listItem, pressed && ui.pressed]}
            onPress={() => setOpenedShop(item)}
          >
            <ShopSummary shop={item} />
            <Text style={styles.detailLink}>Xem chi tiết</Text>
          </Pressable>}
        />
      )}
      {openedShop && <ShopDetailScreen key={shopKey(openedShop)} shop={openedShop} onClose={() => setOpenedShop(undefined)} />}
    </View>
  );
}

const styles = StyleSheet.create({
  header: { paddingHorizontal: 16, paddingTop: 12, paddingBottom: 12, gap: 6, backgroundColor: colors.white, borderBottomWidth: 1, borderColor: colors.line },
  toolbar: { flexDirection: 'row', flexWrap: 'wrap', gap: 8, marginTop: 4 },
  mapFrame: { flex: 1, minHeight: 120, backgroundColor: colors.map },
  searchArea: { position: 'absolute', top: 12, alignSelf: 'center' },
  result: { minHeight: 126, backgroundColor: colors.white, borderTopWidth: 1, borderColor: colors.line },
  preview: { padding: 16, gap: 8 },
  resultCount: { paddingHorizontal: 16, paddingVertical: 10, color: colors.muted, fontSize: 14 },
  listItem: { backgroundColor: colors.white, borderBottomWidth: 1, borderColor: colors.line, padding: 16, gap: 8 },
  detailLink: { color: colors.accent, fontSize: 14, fontWeight: '700' },
  tabBody: { flex: 1 },
  tabBar: {
    flexDirection: 'row', gap: 8, paddingHorizontal: 16, paddingVertical: 8,
    backgroundColor: colors.white, borderTopWidth: 1, borderColor: colors.line,
  },
  tabItem: { flex: 1 },
});

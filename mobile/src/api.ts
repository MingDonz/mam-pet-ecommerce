import { Platform } from 'react-native';

export type Coordinates = { latitude: number; longitude: number };
export type Shop = Coordinates & {
  id: string | number;
  name: string;
  address: string | null;
  verified: boolean;
  open_now: boolean | null;
  rating: number | null;
  distance_km: number;
  google_place_id?: string | null;
};
export type ShopDetail = {
  name: string;
  address: string | null;
  description?: string | null;
  phone?: string | null;
  opening_time?: string | null;
  closing_time?: string | null;
  google_maps_uri?: string;
  products?: { id: number; name: string; price: number | string; stock: number }[];
  images?: { id: number; path: string }[];
  reviews?: { id: number; rating: number; comment: string | null }[];
};

export const apiBase = (process.env.EXPO_PUBLIC_API_URL?.trim() ||
  (Platform.OS === 'android' ? 'http://10.0.2.2:8000' : 'http://127.0.0.1:8000')).replace(/\/+$/, '');
const base = apiBase;

async function get<T>(path: string, signal: AbortSignal): Promise<T> {
  const operation = new AbortController();
  const abort = () => operation.abort();
  signal.addEventListener('abort', abort, { once: true });
  if (signal.aborted) abort();
  const timeout = setTimeout(abort, 12000);
  try {
    const response = await fetch(base + '/api' + path, {
      signal: operation.signal,
      headers: { Accept: 'application/json' },
    });
    if (response.status === 404) throw new Error('Shop này hiện không còn hiển thị.');
    if (response.status === 429) throw new Error('Bạn đã tìm nhiều lần. Hãy thử lại sau ít phút.');
    if (!response.ok) throw new Error('Máy chủ chưa trả được dữ liệu.');
    return await response.json() as T;
  } catch (error) {
    if (!signal.aborted && operation.signal.aborted) {
      throw new Error('Máy chủ phản hồi quá lâu. Hãy thử lại.');
    }
    throw error;
  } finally {
    clearTimeout(timeout);
    signal.removeEventListener('abort', abort);
  }
}

export async function nearby(center: Coordinates, openOnly: boolean, signal: AbortSignal) {
  const query = new URLSearchParams({
    lat: center.latitude.toFixed(6),
    lng: center.longitude.toFixed(6),
    radius: '5',
  });
  if (openOnly) query.set('open_now', '1');
  const shops = await get<Shop[]>('/shops/nearby?' + query.toString(), signal);
  // Google Places markers are only displayed on a Google basemap.
  return shops.filter(shop => shop.verified || Platform.OS === 'android');
}

export function detail(shop: Shop, signal: AbortSignal) {
  const path = shop.verified ? '/shops/' + shop.id : '/google-shops/' + shop.google_place_id;
  return get<ShopDetail>(path, signal);
}

export function shopKey(shop: Shop) {
  return (shop.verified ? 'shop:' : 'google:') + shop.id;
}

export function photoUrl(path: string) {
  if (/^https?:\/\//i.test(path)) return path;
  return base + '/storage/' + path.replace(/^\/+/, '');
}

export function errorText(error: unknown) {
  if (error instanceof Error && error.message && error.name !== 'TypeError') return error.message;
  return 'Không kết nối được máy chủ. Kiểm tra mạng rồi thử lại.';
}

import * as SecureStore from 'expo-secure-store';
import { apiBase } from './api';

export type Review = {
  id: number;
  shop_id: number;
  user_id: number;
  rating: number;
  comment: string | null;
  photo_path?: string | null;
  created_at: string;
  user?: { id: number; name: string };
};

export type ReviewPage = {
  data: Review[];
  current_page: number;
  last_page: number;
  total: number;
  average_rating?: number | null;
};

const TOKEN_KEY = 'mam-pet-token';
const USER_KEY = 'mam-pet-user';

export type SessionUser = { id: number; name: string; email: string; role: string };

export async function loadSession(): Promise<{ token: string; user: SessionUser } | null> {
  const [token, rawUser] = await Promise.all([
    SecureStore.getItemAsync(TOKEN_KEY),
    SecureStore.getItemAsync(USER_KEY),
  ]);
  if (!token || !rawUser) return null;
  try {
    return { token, user: JSON.parse(rawUser) as SessionUser };
  } catch {
    return null;
  }
}

async function saveSession(token: string, user: SessionUser) {
  await Promise.all([
    SecureStore.setItemAsync(TOKEN_KEY, token),
    SecureStore.setItemAsync(USER_KEY, JSON.stringify(user)),
  ]);
}

export async function clearSession() {
  await Promise.all([
    SecureStore.deleteItemAsync(TOKEN_KEY),
    SecureStore.deleteItemAsync(USER_KEY),
  ]);
}

async function request<T>(path: string, init: RequestInit = {}, token?: string): Promise<T> {
  const response = await fetch(apiBase + '/api' + path, {
    ...init,
    headers: {
      Accept: 'application/json',
      ...(init.body instanceof FormData ? {} : { 'Content-Type': 'application/json' }),
      ...(token ? { Authorization: 'Bearer ' + token } : {}),
      ...init.headers,
    },
  });
  if (response.status === 204) return undefined as T;
  const payload = await response.json().catch(() => null);
  if (!response.ok) {
    const firstError = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
    throw new Error(
      (typeof firstError === 'string' && firstError) ||
      payload?.message ||
      'Máy chủ chưa xử lý được yêu cầu.',
    );
  }
  return payload as T;
}

export async function login(email: string, password: string) {
  const result = await request<{ user: SessionUser; token: string }>('/login', {
    method: 'POST',
    body: JSON.stringify({ email, password }),
  });
  await saveSession(result.token, result.user);
  return result;
}

export async function register(name: string, email: string, password: string) {
  const result = await request<{ user: SessionUser; token: string }>('/register', {
    method: 'POST',
    body: JSON.stringify({
      name,
      email,
      password,
      password_confirmation: password,
      role: 'customer',
    }),
  });
  await saveSession(result.token, result.user);
  return result;
}

export function fetchReviews(shopId: number, page = 1) {
  return request<ReviewPage>(`/shops/${shopId}/reviews?page=${page}`);
}

export function postReview(
  token: string,
  shopId: number,
  rating: number,
  comment: string,
  photo?: { uri: string; name: string; type: string } | null,
) {
  const form = new FormData();
  form.append('rating', String(rating));
  if (comment.trim()) form.append('comment', comment.trim());
  if (photo) form.append('photo', photo as unknown as Blob);
  return request<Review>(`/shops/${shopId}/reviews`, { method: 'POST', body: form }, token);
}

export function deleteReview(token: string, reviewId: number) {
  return request<void>(`/reviews/${reviewId}`, { method: 'DELETE' }, token);
}

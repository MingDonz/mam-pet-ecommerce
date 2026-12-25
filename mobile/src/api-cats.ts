import { apiBase } from './api';
import { clearSession, loadSession } from './api-reviews';

export type CatGender = 'male' | 'female' | 'unknown';

export type Cat = {
  id: number;
  user_id: number;
  name: string;
  photo_path: string | null;
  birth_date: string | null;
  gender: CatGender | null;
  current_weight_kg: string | null;
  current_food: string | null;
  created_at: string;
  updated_at: string;
};

export type CatInput = {
  name: string;
  birth_date?: string | null;
  gender?: CatGender | null;
  current_weight_kg?: number | null;
  current_food?: string | null;
};

export type CatPage = {
  data: Cat[];
  current_page: number;
  last_page: number;
  total: number;
};

export class UnauthorizedError extends Error {
  constructor(message = 'Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.') {
    super(message);
    this.name = 'UnauthorizedError';
  }
}

async function request<T>(path: string, init: RequestInit = {}): Promise<T> {
  const session = await loadSession();
  if (!session?.token) {
    throw new UnauthorizedError('Vui lòng đăng nhập để xem hồ sơ mèo.');
  }

  const response = await fetch(apiBase + '/api' + path, {
    ...init,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      Authorization: 'Bearer ' + session.token,
      ...init.headers,
    },
  });

  if (response.status === 401) {
    await clearSession();
    throw new UnauthorizedError('Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.');
  }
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

export function listCats(page = 1) {
  return request<CatPage>(`/cats?page=${page}`);
}

export function createCat(input: CatInput) {
  return request<Cat>('/cats', {
    method: 'POST',
    body: JSON.stringify(input),
  });
}

export function updateCat(id: number, input: Partial<CatInput>) {
  return request<Cat>(`/cats/${id}`, {
    method: 'PATCH',
    body: JSON.stringify(input),
  });
}

export function deleteCat(id: number) {
  return request<void>(`/cats/${id}`, { method: 'DELETE' });
}

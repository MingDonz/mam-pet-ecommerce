import { useCallback, useEffect, useMemo, useState } from 'react';
import { Image, Pressable, StyleSheet, Text, TextInput, View } from 'react-native';
import * as ImagePicker from 'expo-image-picker';
import { errorText, photoUrl } from './api';
import {
  clearSession, deleteReview, fetchReviews, loadSession, login, postReview, register,
  type Review, type SessionUser,
} from './api-reviews';
import { Button } from './controls';
import { PhotoGallery } from './photo-gallery';
import { colors, ui } from './theme';

function Stars({ value, onChange }: { value: number; onChange?: (value: number) => void }) {
  return (
    <View style={styles.stars} accessibilityLabel={value + ' trên 5 sao'}>
      {[1, 2, 3, 4, 5].map(star => (
        <Pressable
          key={star}
          disabled={!onChange}
          accessibilityRole={onChange ? 'button' : undefined}
          accessibilityLabel={'Chấm ' + star + ' sao'}
          onPress={() => onChange?.(star)}
          style={styles.starButton}
        >
          <Text style={[styles.star, star <= value && styles.starActive]}>★</Text>
        </Pressable>
      ))}
    </View>
  );
}

export function ReviewsSection({ shopId, shopName }: { shopId: number; shopName: string }) {
  const [reviews, setReviews] = useState<Review[]>([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [total, setTotal] = useState(0);
  const [serverAverage, setServerAverage] = useState<number | null>(null);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  const [session, setSession] = useState<{ token: string; user: SessionUser } | null>(null);
  const [rating, setRating] = useState(5);
  const [comment, setComment] = useState('');
  const [photo, setPhoto] = useState<{ uri: string; name: string; type: string } | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [formError, setFormError] = useState('');
  const [authMode, setAuthMode] = useState<'login' | 'register'>('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');

  const load = useCallback(async (nextPage: number, replace: boolean) => {
    setLoading(true);
    setError('');
    try {
      const result = await fetchReviews(shopId, nextPage);
      setReviews(previous => replace ? result.data : [...previous, ...result.data]);
      setPage(result.current_page);
      setLastPage(result.last_page);
      setTotal(result.total);
      setServerAverage(result.average_rating ?? null);
    } catch (failure) {
      setError(errorText(failure));
    } finally {
      setLoading(false);
    }
  }, [shopId]);

  useEffect(() => { load(1, true); }, [load]);
  useEffect(() => { loadSession().then(setSession).catch(() => setSession(null)); }, []);

  const average = useMemo(() => {
    if (serverAverage !== null) return serverAverage;
    if (!reviews.length) return null;
    return reviews.reduce((sum, review) => sum + review.rating, 0) / reviews.length;
  }, [reviews, serverAverage]);

  const reviewPhotos = reviews
    .filter(review => review.photo_path)
    .map(review => ({
      id: review.id,
      path: review.photo_path as string,
      caption: (review.user?.name || 'Khách') + ' · ' + review.rating + '/5' +
        (review.comment ? ' · ' + review.comment : ''),
    }));

  async function pickPhoto() {
    const permission = await ImagePicker.requestMediaLibraryPermissionsAsync();
    if (!permission.granted) {
      setFormError('Bạn chưa cấp quyền xem thư viện ảnh.');
      return;
    }
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ['images'],
      quality: 0.8,
    });
    const asset = result.assets?.[0];
    if (asset) {
      setPhoto({
        uri: asset.uri,
        name: asset.fileName || 'review-photo.jpg',
        type: asset.mimeType || 'image/jpeg',
      });
    }
  }

  async function submitAuth() {
    setSubmitting(true);
    setFormError('');
    try {
      const result = authMode === 'login'
        ? await login(email.trim(), password)
        : await register(name.trim(), email.trim(), password);
      setSession(result);
      setPassword('');
    } catch (failure) {
      setFormError(errorText(failure));
    } finally {
      setSubmitting(false);
    }
  }

  async function submitReview() {
    if (!session) return;
    setSubmitting(true);
    setFormError('');
    try {
      await postReview(session.token, shopId, rating, comment, photo);
      setComment('');
      setPhoto(null);
      await load(1, true);
    } catch (failure) {
      setFormError(errorText(failure));
    } finally {
      setSubmitting(false);
    }
  }

  async function removeReview(review: Review) {
    if (!session) return;
    try {
      await deleteReview(session.token, review.id);
      await load(1, true);
    } catch (failure) {
      setFormError(errorText(failure));
    }
  }

  return (
    <View style={styles.section}>
      <Text accessibilityRole="header" style={ui.title}>
        Đánh giá{average !== null ? ` · ${average.toFixed(1).replace('.', ',')}/5 (${total})` : ''}
      </Text>

      <PhotoGallery title="Ảnh khách chụp tại shop" photos={reviewPhotos} />

      {loading && !reviews.length && <Text style={ui.muted}>Đang tải đánh giá…</Text>}
      {!!error && <Text style={ui.muted}>{error}</Text>}
      {!loading && !reviews.length && !error && (
        <Text style={ui.muted}>Chưa có đánh giá. Hãy là người đầu tiên chia sẻ trải nghiệm tại {shopName}.</Text>
      )}

      {reviews.map(review => (
        <View key={review.id} style={styles.review}>
          <View style={[ui.row, styles.reviewHeader]}>
            <Text style={styles.author}>{review.user?.name || 'Khách'}</Text>
            <Stars value={review.rating} />
          </View>
          {!!review.comment && <Text style={ui.text}>{review.comment}</Text>}
          {!!review.photo_path && (
            <Image source={{ uri: photoUrl(review.photo_path) }} style={styles.reviewPhoto} />
          )}
          <Text style={ui.muted}>{new Date(review.created_at).toLocaleDateString('vi-VN')}</Text>
          {session?.user.id === review.user_id && (
            <Button label="Xóa đánh giá của tôi" onPress={() => removeReview(review)} />
          )}
        </View>
      ))}

      {page < lastPage && (
        <Button label="Xem thêm đánh giá" busy={loading} onPress={() => load(page + 1, false)} />
      )}

      <View style={styles.form}>
        <Text style={ui.title}>{session ? 'Viết đánh giá của bạn' : 'Đăng nhập để đánh giá'}</Text>
        {!!formError && <Text accessibilityLiveRegion="polite" style={styles.formError}>{formError}</Text>}

        {!session && (
          <>
            {authMode === 'register' && (
              <TextInput value={name} onChangeText={setName} placeholder="Tên của bạn"
                autoCapitalize="words" style={styles.input} />
            )}
            <TextInput value={email} onChangeText={setEmail} placeholder="Email"
              keyboardType="email-address" autoCapitalize="none" style={styles.input} />
            <TextInput value={password} onChangeText={setPassword} placeholder="Mật khẩu"
              secureTextEntry style={styles.input} />
            <Button
              label={authMode === 'login' ? 'Đăng nhập' : 'Tạo tài khoản khách'}
              primary busy={submitting} onPress={submitAuth}
            />
            <Button
              label={authMode === 'login' ? 'Chưa có tài khoản? Đăng ký' : 'Đã có tài khoản? Đăng nhập'}
              onPress={() => setAuthMode(authMode === 'login' ? 'register' : 'login')}
            />
          </>
        )}

        {!!session && (
          <>
            <Stars value={rating} onChange={setRating} />
            <TextInput
              value={comment} onChangeText={setComment} multiline maxLength={3000}
              placeholder="Shop có đúng loại hạt bạn cần không? Giá và thái độ phục vụ thế nào?"
              style={[styles.input, styles.comment]}
            />
            {!!photo && <Image source={{ uri: photo.uri }} style={styles.preview} />}
            <View style={[ui.row, styles.formActions]}>
              <Button label={photo ? 'Đổi ảnh' : 'Thêm ảnh tại shop'} onPress={pickPhoto} />
              {!!photo && <Button label="Bỏ ảnh" onPress={() => setPhoto(null)} />}
            </View>
            <Button label="Gửi đánh giá" primary busy={submitting} onPress={submitReview} />
            <Button
              label={'Đăng xuất ' + session.user.name}
              onPress={() => { clearSession().finally(() => setSession(null)); }}
            />
          </>
        )}
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  section: { gap: 12, borderTopWidth: 1, borderColor: colors.line, paddingTop: 12 },
  stars: { flexDirection: 'row', alignItems: 'center' },
  starButton: { paddingHorizontal: 2, paddingVertical: 4 },
  star: { fontSize: 24, color: colors.line },
  starActive: { color: '#D97706' },
  review: { gap: 6, paddingVertical: 10, borderBottomWidth: 1, borderColor: colors.line },
  reviewHeader: { justifyContent: 'space-between' },
  author: { fontSize: 15, fontWeight: '700', color: colors.ink },
  reviewPhoto: { width: '100%', height: 220, borderRadius: 8, backgroundColor: colors.map },
  form: { gap: 10, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line, borderRadius: 12, padding: 14 },
  formError: { color: '#B42318', fontSize: 14, lineHeight: 20 },
  input: {
    minHeight: 48, borderWidth: 1, borderColor: colors.line, borderRadius: 8,
    paddingHorizontal: 12, paddingVertical: 10, fontSize: 15, color: colors.ink,
    backgroundColor: colors.white,
  },
  comment: { minHeight: 96, textAlignVertical: 'top' },
  preview: { width: '100%', height: 200, borderRadius: 8, backgroundColor: colors.map },
  formActions: { flexWrap: 'wrap' },
});

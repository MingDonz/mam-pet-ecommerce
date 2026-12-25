import { useCallback, useEffect, useState } from 'react';
import { FlatList, Modal, ScrollView, StyleSheet, Text, TextInput, View } from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { errorText } from './api';
import {
  createCat, deleteCat, listCats, UnauthorizedError, updateCat,
  type Cat, type CatGender, type CatInput,
} from './api-cats';
import {
  clearSession, loadSession, login, register,
  type SessionUser,
} from './api-reviews';
import { Button, StatusPanel } from './controls';
import { colors, ui } from './theme';

const GENDER_OPTIONS: { value: CatGender; label: string }[] = [
  { value: 'male', label: 'Đực' },
  { value: 'female', label: 'Cái' },
  { value: 'unknown', label: 'Chưa rõ' },
];

function genderLabel(gender: CatGender | null) {
  return GENDER_OPTIONS.find(option => option.value === gender)?.label ?? 'Chưa rõ';
}

function formatBirthDate(value: string | null) {
  if (!value) return 'Chưa rõ';
  const parts = value.slice(0, 10).split('-');
  return parts.length === 3 ? `${parts[2]}/${parts[1]}/${parts[0]}` : value;
}

function formatWeight(value: string | null) {
  if (!value) return 'Chưa cập nhật';
  return value.replace('.', ',') + ' kg';
}

function isValidPastOrTodayDate(value: string): boolean {
  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
  const [year, month, day] = value.split('-').map(Number);
  const date = new Date(Date.UTC(year, month - 1, day));
  if (
    date.getUTCFullYear() !== year ||
    date.getUTCMonth() !== month - 1 ||
    date.getUTCDate() !== day
  ) {
    return false;
  }
  const now = new Date();
  const todayStr = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
  return value <= todayStr;
}

export function CatProfileScreen() {
  const [session, setSession] = useState<{ token: string; user: SessionUser } | null>(null);
  const [checkingSession, setCheckingSession] = useState(true);
  const [authMode, setAuthMode] = useState<'login' | 'register'>('login');
  const [authName, setAuthName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [authBusy, setAuthBusy] = useState(false);
  const [authError, setAuthError] = useState('');

  const [cats, setCats] = useState<Cat[]>([]);
  const [page, setPage] = useState(1);
  const [lastPage, setLastPage] = useState(1);
  const [loading, setLoading] = useState(false);
  const [loadError, setLoadError] = useState('');

  const [formVisible, setFormVisible] = useState(false);
  const [editingCat, setEditingCat] = useState<Cat | null>(null);
  const [name, setName] = useState('');
  const [birthDate, setBirthDate] = useState('');
  const [gender, setGender] = useState<CatGender | null>(null);
  const [weight, setWeight] = useState('');
  const [currentFood, setCurrentFood] = useState('');
  const [formError, setFormError] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const [pendingDelete, setPendingDelete] = useState<Cat | null>(null);
  const [deleteError, setDeleteError] = useState('');
  const [deleting, setDeleting] = useState(false);

  const handleSessionExpiry = useCallback((failure: unknown) => {
    if (failure instanceof UnauthorizedError) {
      setSession(null);
      setCats([]);
      setFormVisible(false);
      setPendingDelete(null);
      setAuthError(failure.message);
      return true;
    }
    return false;
  }, []);

  const fetchList = useCallback(async (nextPage: number, replace: boolean) => {
    setLoading(true);
    setLoadError('');
    try {
      const result = await listCats(nextPage);
      setCats(previous => replace ? result.data : [...previous, ...result.data]);
      setPage(result.current_page);
      setLastPage(result.last_page);
    } catch (failure) {
      if (!handleSessionExpiry(failure)) {
        setLoadError(errorText(failure));
      }
    } finally {
      setLoading(false);
    }
  }, [handleSessionExpiry]);

  useEffect(() => {
    loadSession()
      .then(loaded => {
        setSession(loaded);
        if (loaded) fetchList(1, true);
      })
      .catch(() => setSession(null))
      .finally(() => setCheckingSession(false));
  }, [fetchList]);

  async function submitAuth() {
    setAuthBusy(true);
    setAuthError('');
    try {
      const result = authMode === 'login'
        ? await login(email.trim(), password)
        : await register(authName.trim(), email.trim(), password);
      setSession(result);
      setPassword('');
      await fetchList(1, true);
    } catch (failure) {
      setAuthError(errorText(failure));
    } finally {
      setAuthBusy(false);
    }
  }

  function openCreate() {
    setEditingCat(null);
    setName('');
    setBirthDate('');
    setGender(null);
    setWeight('');
    setCurrentFood('');
    setFormError('');
    setFormVisible(true);
  }

  function openEdit(cat: Cat) {
    setEditingCat(cat);
    setName(cat.name);
    setBirthDate(cat.birth_date ? cat.birth_date.slice(0, 10) : '');
    setGender(cat.gender);
    setWeight(cat.current_weight_kg ? String(Number(cat.current_weight_kg)) : '');
    setCurrentFood(cat.current_food ?? '');
    setFormError('');
    setFormVisible(true);
  }

  function validateForm(): CatInput | null {
    const trimmedName = name.trim();
    if (!trimmedName) {
      setFormError('Vui lòng nhập tên mèo.');
      return null;
    }
    if (trimmedName.length > 100) {
      setFormError('Tên mèo tối đa 100 ký tự.');
      return null;
    }

    const trimmedDate = birthDate.trim();
    if (trimmedDate && !isValidPastOrTodayDate(trimmedDate)) {
      setFormError('Ngày sinh phải theo dạng YYYY-MM-DD và không ở tương lai.');
      return null;
    }

    const trimmedWeight = weight.trim();
    let parsedWeight: number | null = null;
    if (trimmedWeight) {
      const normalized = Number(trimmedWeight.replace(',', '.'));
      if (!Number.isFinite(normalized) || normalized <= 0 || normalized >= 50) {
        setFormError('Cân nặng phải là số lớn hơn 0 và nhỏ hơn 50 kg.');
        return null;
      }
      parsedWeight = Math.round(normalized * 100) / 100;
    }

    const trimmedFood = currentFood.trim();
    if (trimmedFood.length > 255) {
      setFormError('Tên loại hạt tối đa 255 ký tự.');
      return null;
    }

    return {
      name: trimmedName,
      birth_date: trimmedDate || null,
      gender,
      current_weight_kg: parsedWeight,
      current_food: trimmedFood || null,
    };
  }

  async function submitCat() {
    const payload = validateForm();
    if (!payload) return;

    setSubmitting(true);
    setFormError('');
    try {
      if (editingCat) {
        await updateCat(editingCat.id, payload);
      } else {
        await createCat(payload);
      }
      setFormVisible(false);
      await fetchList(1, true);
    } catch (failure) {
      if (!handleSessionExpiry(failure)) {
        setFormError(errorText(failure));
      }
    } finally {
      setSubmitting(false);
    }
  }

  async function confirmDelete() {
    if (!pendingDelete) return;
    setDeleting(true);
    setDeleteError('');
    try {
      await deleteCat(pendingDelete.id);
      setPendingDelete(null);
      await fetchList(1, true);
    } catch (failure) {
      if (!handleSessionExpiry(failure)) {
        setDeleteError(errorText(failure));
      }
    } finally {
      setDeleting(false);
    }
  }

  if (checkingSession) {
    return <StatusPanel title="Đang kiểm tra đăng nhập" busy />;
  }

  if (!session) {
    return (
      <ScrollView contentContainerStyle={styles.authContainer}>
        <Text style={ui.heading} accessibilityRole="header">Hồ sơ mèo</Text>
        <Text style={ui.muted}>Đăng nhập để lưu hồ sơ, cân nặng và loại hạt của các bé mèo.</Text>
        <View style={styles.card}>
          <Text style={ui.title}>{authMode === 'login' ? 'Đăng nhập' : 'Tạo tài khoản khách'}</Text>
          {!!authError && <Text accessibilityLiveRegion="polite" style={styles.errorText}>{authError}</Text>}
          {authMode === 'register' && (
            <TextInput
              value={authName}
              onChangeText={setAuthName}
              placeholder="Tên của bạn"
              autoCapitalize="words"
              style={styles.input}
            />
          )}
          <TextInput
            value={email}
            onChangeText={setEmail}
            placeholder="Email"
            keyboardType="email-address"
            autoCapitalize="none"
            style={styles.input}
          />
          <TextInput
            value={password}
            onChangeText={setPassword}
            placeholder="Mật khẩu"
            secureTextEntry
            style={styles.input}
          />
          <Button
            label={authMode === 'login' ? 'Đăng nhập' : 'Tạo tài khoản khách'}
            primary
            busy={authBusy}
            disabled={authBusy}
            onPress={submitAuth}
          />
          <Button
            label={authMode === 'login' ? 'Chưa có tài khoản? Đăng ký' : 'Đã có tài khoản? Đăng nhập'}
            disabled={authBusy}
            onPress={() => {
              setAuthError('');
              setAuthMode(mode => mode === 'login' ? 'register' : 'login');
            }}
          />
        </View>
      </ScrollView>
    );
  }

  let body;
  if (loading && !cats.length) {
    body = <StatusPanel title="Đang tải hồ sơ mèo" busy />;
  } else if (loadError && !cats.length) {
    body = (
      <StatusPanel
        title="Chưa tải được danh sách mèo"
        text={loadError}
        retry={() => fetchList(1, true)}
      />
    );
  } else if (!cats.length) {
    body = (
      <View style={ui.state}>
        <Text style={[ui.title, ui.centered]}>Chưa có hồ sơ mèo nào</Text>
        <Text style={[ui.muted, ui.centered]}>
          Hãy thêm bé mèo đầu tiên để bắt đầu theo dõi chế độ ăn và cân nặng.
        </Text>
        <Button label="Thêm mèo đầu tiên" primary onPress={openCreate} />
      </View>
    );
  } else {
    body = (
      <FlatList
        data={cats}
        keyExtractor={item => String(item.id)}
        contentContainerStyle={styles.list}
        ListHeaderComponent={loadError ? (
          <View style={styles.inlineBanner}>
            <Text style={styles.errorText}>{loadError}</Text>
            <Button label="Thử lại" onPress={() => fetchList(page, false)} />
          </View>
        ) : undefined}
        renderItem={({ item }) => (
          <View style={styles.card}>
            <View style={[ui.row, styles.cardHeader]}>
              <Text style={styles.catName}>{item.name}</Text>
              <Text style={styles.badge}>{genderLabel(item.gender)}</Text>
            </View>
            <Text style={ui.text}>Ngày sinh: {formatBirthDate(item.birth_date)}</Text>
            <Text style={ui.text}>Cân nặng hiện tại: {formatWeight(item.current_weight_kg)}</Text>
            <Text style={ui.text}>Hạt đang ăn: {item.current_food || 'Chưa cập nhật'}</Text>
            <View style={[ui.row, styles.cardActions]}>
              <Button label="Sửa" onPress={() => openEdit(item)} />
              <Button
                label="Xóa"
                onPress={() => {
                  setDeleteError('');
                  setPendingDelete(item);
                }}
              />
            </View>
          </View>
        )}
        ListFooterComponent={page < lastPage ? (
          <Button
            label="Xem thêm mèo"
            busy={loading}
            disabled={loading}
            onPress={() => fetchList(page + 1, false)}
          />
        ) : undefined}
      />
    );
  }

  return (
    <View style={ui.screen}>
      <View style={styles.header}>
        <View style={[ui.row, styles.headerTop]}>
          <View style={styles.headerInfo}>
            <Text style={ui.heading} accessibilityRole="header">Hồ sơ mèo</Text>
            <Text style={ui.muted}>Tài khoản: {session.user.name}</Text>
          </View>
          <Button label="Thêm mèo" primary onPress={openCreate} />
        </View>
        <View style={[ui.row, styles.headerActions]}>
          <Button
            label="Tải lại"
            disabled={loading}
            onPress={() => fetchList(1, true)}
          />
          <Button
            label="Đăng xuất"
            onPress={() => {
              clearSession().finally(() => {
                setSession(null);
                setCats([]);
              });
            }}
          />
        </View>
      </View>

      {body}

      <Modal
        visible={formVisible}
        animationType="slide"
        presentationStyle="pageSheet"
        onRequestClose={() => { if (!submitting) setFormVisible(false); }}
      >
        <SafeAreaView style={ui.screen} accessibilityViewIsModal>
          <View style={styles.modalHeader}>
            <Text accessibilityRole="header" style={[ui.title, styles.modalTitle]}>
              {editingCat ? 'Sửa hồ sơ mèo' : 'Thêm hồ sơ mèo'}
            </Text>
            <Button label="Đóng" disabled={submitting} onPress={() => setFormVisible(false)} />
          </View>
          <ScrollView contentContainerStyle={styles.modalContent}>
            {!!formError && (
              <View style={styles.inlineBanner}>
                <Text accessibilityLiveRegion="polite" style={styles.errorText}>{formError}</Text>
                <Button label="Thử lại" disabled={submitting} onPress={submitCat} />
              </View>
            )}

            <View style={styles.field}>
              <Text style={styles.label}>Tên mèo *</Text>
              <TextInput
                value={name}
                onChangeText={setName}
                placeholder="Ví dụ: Miu, Béo..."
                maxLength={100}
                style={styles.input}
              />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>Giới tính</Text>
              <View style={[ui.row, styles.genderRow]}>
                {GENDER_OPTIONS.map(option => (
                  <Button
                    key={option.value}
                    label={option.label}
                    selected={gender === option.value}
                    onPress={() => setGender(current => current === option.value ? null : option.value)}
                  />
                ))}
              </View>
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>Ngày sinh ước tính (YYYY-MM-DD)</Text>
              <TextInput
                value={birthDate}
                onChangeText={setBirthDate}
                placeholder="Ví dụ: 2024-05-01"
                maxLength={10}
                autoCapitalize="none"
                style={styles.input}
              />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>Cân nặng hiện tại (kg)</Text>
              <TextInput
                value={weight}
                onChangeText={setWeight}
                placeholder="Ví dụ: 3.5"
                keyboardType="decimal-pad"
                style={styles.input}
              />
            </View>

            <View style={styles.field}>
              <Text style={styles.label}>Loại hạt đang ăn</Text>
              <TextInput
                value={currentFood}
                onChangeText={setCurrentFood}
                placeholder="Ví dụ: Royal Canin Indoor"
                maxLength={255}
                style={styles.input}
              />
            </View>

            <Button
              label={editingCat ? 'Lưu thay đổi' : 'Lưu hồ sơ mèo'}
              primary
              busy={submitting}
              disabled={submitting}
              onPress={submitCat}
            />
          </ScrollView>
        </SafeAreaView>
      </Modal>

      <Modal
        visible={!!pendingDelete}
        transparent
        animationType="fade"
        onRequestClose={() => { if (!deleting) setPendingDelete(null); }}
      >
        <View style={styles.dialogBackdrop}>
          <View style={styles.dialogCard}>
            <Text style={ui.title}>Xóa hồ sơ mèo?</Text>
            <Text style={ui.text}>
              Bạn có chắc muốn xóa hồ sơ của {pendingDelete?.name}?
            </Text>
            {!!deleteError && (
              <Text accessibilityLiveRegion="polite" style={styles.errorText}>{deleteError}</Text>
            )}
            <View style={[ui.row, styles.dialogActions]}>
              <Button
                label="Hủy"
                disabled={deleting}
                onPress={() => setPendingDelete(null)}
              />
              <Button
                label={deleteError ? 'Thử lại' : 'Xác nhận xóa'}
                primary
                busy={deleting}
                disabled={deleting}
                onPress={confirmDelete}
              />
            </View>
          </View>
        </View>
      </Modal>
    </View>
  );
}

const styles = StyleSheet.create({
  authContainer: { padding: 20, gap: 12, width: '100%', maxWidth: 540, alignSelf: 'center' },
  header: {
    paddingHorizontal: 16, paddingTop: 12, paddingBottom: 12, gap: 8,
    backgroundColor: colors.white, borderBottomWidth: 1, borderColor: colors.line,
  },
  headerTop: { justifyContent: 'space-between', alignItems: 'flex-start' },
  headerInfo: { flex: 1, gap: 2 },
  headerActions: { flexWrap: 'wrap' },
  list: { padding: 16, gap: 12 },
  card: {
    gap: 8, backgroundColor: colors.white, borderWidth: 1, borderColor: colors.line,
    borderRadius: 12, padding: 14,
  },
  cardHeader: { justifyContent: 'space-between' },
  catName: { fontSize: 18, fontWeight: '700', color: colors.ink, flex: 1 },
  badge: {
    backgroundColor: colors.soft, color: colors.accent, borderRadius: 6,
    paddingHorizontal: 8, paddingVertical: 4, fontSize: 13, fontWeight: '700',
  },
  cardActions: { marginTop: 4, flexWrap: 'wrap' },
  input: {
    minHeight: 48, borderWidth: 1, borderColor: colors.line, borderRadius: 8,
    paddingHorizontal: 12, paddingVertical: 10, fontSize: 15, color: colors.ink,
    backgroundColor: colors.white,
  },
  field: { gap: 6 },
  label: { fontSize: 14, fontWeight: '600', color: colors.ink },
  genderRow: { flexWrap: 'wrap' },
  errorText: { color: '#B42318', fontSize: 14, lineHeight: 20 },
  inlineBanner: {
    gap: 8, padding: 12, borderRadius: 8, backgroundColor: '#FEF3F2',
    borderWidth: 1, borderColor: '#FECDCA',
  },
  modalHeader: {
    paddingHorizontal: 16, paddingVertical: 8, flexDirection: 'row', alignItems: 'center',
    borderBottomWidth: 1, borderColor: colors.line, backgroundColor: colors.white,
  },
  modalTitle: { flex: 1 },
  modalContent: { padding: 20, gap: 14, width: '100%', maxWidth: 600, alignSelf: 'center' },
  dialogBackdrop: {
    flex: 1, backgroundColor: 'rgba(36, 35, 58, 0.45)',
    justifyContent: 'center', alignItems: 'center', padding: 20,
  },
  dialogCard: {
    width: '100%', maxWidth: 420, backgroundColor: colors.white, borderRadius: 12,
    padding: 18, gap: 12, borderWidth: 1, borderColor: colors.line,
  },
  dialogActions: { justifyContent: 'flex-end', flexWrap: 'wrap' },
});

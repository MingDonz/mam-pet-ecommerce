import axios from "axios";

export const api = axios.create({
  baseURL: "/api",
  headers: { Accept: "application/json" },
  timeout: 15000,
});

api.interceptors.request.use((config) => {
  const token = sessionStorage.getItem("sales_token");
  if (token) config.headers.Authorization = "Bearer " + token;
  return config;
});

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      sessionStorage.removeItem("sales_token");
      window.dispatchEvent(new Event("sales:unauthorized"));
    }
    return Promise.reject(error);
  },
);

export function errorMessage(error) {
  if (!error.response)
    return "Không kết nối được máy chủ. Kiểm tra backend và thử lại.";
  if (error.response.status === 403)
    return "Tài khoản chưa có quyền quản lý cửa hàng.";
  return (
    error.response.data?.message ||
    "Không thể thực hiện thao tác. Vui lòng thử lại."
  );
}

export const money = (value) =>
  Number(value || 0).toLocaleString("vi-VN") + " đ";

import { useState } from "react";
import { PawPrint } from "lucide-react";
import { api, errorMessage } from "@/api/client";
import { Field } from "@/components/admin-ui";

export default function Login({ onLogin }) {
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState({});
  const [message, setMessage] = useState("");
  async function submit(event) {
    event.preventDefault();
    setBusy(true);
    setErrors({});
    setMessage("");
    try {
      const fields = Object.fromEntries(new FormData(event.currentTarget));
      const { data } = await api.post("/login", fields);
      if (!["admin", "staff"].includes(data.user.role)) {
        sessionStorage.setItem("sales_token", data.token);
        await api.post("/logout");
        sessionStorage.removeItem("sales_token");
        setMessage("Trang quản trị dành cho tài khoản admin hoặc staff.");
        return;
      }
      sessionStorage.setItem("sales_token", data.token);
      onLogin(data.user);
    } catch (error) {
      setErrors(error.response?.data?.errors || {});
      setMessage(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }
  return (
    <main className="login-page">
      <div className="login-card">
        <div className="brand">
          <PawPrint size={28} />
          <span>
            Măm Pet<small>Quản lý bán hàng</small>
          </span>
        </div>
        <h1>Đăng nhập quản trị</h1>
        <p>Quản lý sản phẩm, tồn kho và đơn hàng của cửa hàng.</p>
        <form onSubmit={submit}>
          <Field label="Email" error={errors.email?.[0]}>
            <input
              type="email"
              name="email"
              autoComplete="username"
              required
              placeholder="admin@mampet.test"
            />
          </Field>
          <Field label="Mật khẩu" error={errors.password?.[0]}>
            <input
              type="password"
              name="password"
              autoComplete="current-password"
              minLength={8}
              required
            />
          </Field>
          {message ? (
            <p className="field-error" role="alert">
              {message}
            </p>
          ) : null}
          <button className="primary" disabled={busy}>
            {busy ? "Đang đăng nhập…" : "Đăng nhập"}
          </button>
        </form>
      </div>
    </main>
  );
}

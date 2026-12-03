"use client";

import { useEffect, useState } from "react";
import { Toaster, toast } from "sonner";
import { api, errorMessage } from "@/api/client";
import AdminShell from "./admin-shell";
import Login from "@/features/sales/login";
import Dashboard from "@/features/sales/dashboard";
import Catalog from "@/features/sales/catalog";
import Orders from "@/features/sales/orders";
import CreateOrder from "@/features/sales/create-order";
import DeletedProducts from "@/features/sales/deleted-products";

export default function SalesApp({ section }) {
  const [session, setSession] = useState({ loading: true, user: null });

  useEffect(() => {
    let active = true;
    const reset = () => setSession({ loading: false, user: null });
    window.addEventListener("sales:unauthorized", reset);
    if (!sessionStorage.getItem("sales_token")) reset();
    else
      api
        .get("/user")
        .then(({ data }) => {
          if (active) setSession({ loading: false, user: data });
        })
        .catch(() => {
          if (active) reset();
        });
    return () => {
      active = false;
      window.removeEventListener("sales:unauthorized", reset);
    };
  }, []);

  async function logout() {
    try {
      await api.post("/logout");
    } catch (error) {
      if (error.response?.status !== 401) {
        toast.error(errorMessage(error));
        return;
      }
    }
    sessionStorage.removeItem("sales_token");
    setSession({ loading: false, user: null });
  }

  if (session.loading)
    return (
      <div className="loading-page" role="status">
        Đang mở cửa hàng…
      </div>
    );
  return (
    <>
      <Toaster position="top-right" richColors closeButton />
      {!session.user ? (
        <Login onLogin={(user) => setSession({ loading: false, user })} />
      ) : !["admin", "staff"].includes(session.user.role) ? (
        <div className="login-card">
          <h1>Tài khoản khách hàng</h1>
          <p>Trang này dành cho quản trị viên và nhân viên.</p>
          <button onClick={logout}>Đăng xuất</button>
        </div>
      ) : (
        <AdminShell user={session.user} section={section} onLogout={logout}>
          <a className="skip-link" href="#main-content">
            Đến nội dung
          </a>
          {section === "deleted-products" ? (
            <DeletedProducts />
          ) : ["products", "categories"].includes(section) ? (
            <Catalog kind={section} key={section} />
          ) : section === "orders" ? (
            <Orders />
          ) : section === "create-order" ? (
            <CreateOrder />
          ) : (
            <Dashboard />
          )}
        </AdminShell>
      )}
    </>
  );
}

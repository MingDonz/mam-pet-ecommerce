import { useState } from "react";
import Link from "next/link";
import {
  BarChart3,
  Package,
  Tags,
  ReceiptText,
  LogOut,
  Menu,
  Search,
  PawPrint,
  Plus,
  ArchiveRestore,
} from "lucide-react";
import { Badge } from "./admin-ui";

const menu = [
  { id: "dashboard", href: "/", label: "Tổng quan", icon: BarChart3 },
  { id: "products", href: "/products", label: "Sản phẩm", icon: Package },
  {
    id: "deleted-products",
    href: "/deleted-products",
    label: "Sản phẩm đã xóa",
    icon: ArchiveRestore,
  },
  { id: "categories", href: "/categories", label: "Danh mục", icon: Tags },
  { id: "orders", href: "/orders", label: "Đơn hàng", icon: ReceiptText },
];

export function Sidebar({ section, open, close, onLogout }) {
  return (
    <>
      {open ? (
        <button
          className="sidebar-backdrop"
          aria-label="Đóng menu"
          onClick={close}
        />
      ) : null}
      <aside className={"sidebar " + (open ? "sidebar-open" : "")}>
        <Link href="/" className="brand" onClick={close}>
          <PawPrint size={25} />
          <span>
            Măm Pet<small>Quản lý bán hàng</small>
          </span>
        </Link>
        <nav aria-label="Điều hướng chính">
          {menu.map(({ id, href, label, icon: Icon }) => (
            <Link
              key={id}
              href={href}
              className={section === id ? "nav-active" : ""}
              aria-current={section === id ? "page" : undefined}
              onClick={close}
            >
              <Icon size={19} />
              {label}
            </Link>
          ))}
        </nav>
        <Link
          className="button primary create-link"
          href="/create-order"
          onClick={close}
        >
          <Plus size={18} />
          Tạo đơn hàng
        </Link>
        <button className="logout" onClick={onLogout}>
          <LogOut size={18} />
          Đăng xuất
        </button>
      </aside>
    </>
  );
}

export function Topbar({ user, openMenu }) {
  return (
    <header className="topbar">
      <button
        className="icon-button menu-toggle"
        aria-label="Mở menu"
        onClick={openMenu}
      >
        <Menu size={22} />
      </button>
      <form action="/products" className="global-search">
        <Search size={18} />
        <input
          name="search"
          aria-label="Tìm sản phẩm theo tên hoặc SKU"
          placeholder="Tìm sản phẩm theo tên, SKU…"
        />
      </form>
      <div className="user-info">
        <div className="avatar">{user.name.slice(0, 1).toUpperCase()}</div>
        <span>{user.name}</span>
        <Badge status={user.role} />
      </div>
    </header>
  );
}

export default function AdminShell({ user, section, onLogout, children }) {
  const [open, setOpen] = useState(false);
  return (
    <div className="app-shell">
      <Sidebar
        section={section}
        open={open}
        close={() => setOpen(false)}
        onLogout={onLogout}
      />
      <div className="workspace">
        <Topbar user={user} openMenu={() => setOpen(true)} />
        <main id="main-content">{children}</main>
      </div>
    </div>
  );
}

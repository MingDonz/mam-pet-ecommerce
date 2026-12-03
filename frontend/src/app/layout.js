import "./globals.css";

export const metadata = {
  title: "Măm Pet · Quản lý bán hàng",
  description: "Quản lý sản phẩm, tồn kho và đơn hàng",
};

export default function RootLayout({ children }) {
  return (
    <html lang="vi">
      <body>{children}</body>
    </html>
  );
}

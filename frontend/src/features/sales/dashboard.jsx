import Link from "next/link";
import { Banknote, ReceiptText, Clock3, PackageX } from "lucide-react";
import useQuery from "@/api/use-query";
import { money } from "@/api/client";
import { DataTable, QueryState, StatCard } from "@/components/admin-ui";

export default function Dashboard() {
  const query = useQuery("/management/dashboard");
  const data = query.data;
  const max = Math.max(
    1,
    ...(data?.daily_revenue || []).map((day) => Number(day.total)),
  );
  return (
    <>
      <div className="page-heading">
        <div>
          <h1>Tổng quan</h1>
          <p>Tình hình bán hàng và tồn kho của cửa hàng.</p>
        </div>
        <Link href="/create-order" className="button primary">
          Tạo đơn hàng
        </Link>
      </div>
      <QueryState query={query}>
        {data ? (
          <>
            <div className="stats">
              <StatCard
                label="Doanh thu"
                value={money(data.revenue)}
                icon={Banknote}
                note="Từ các đơn đã thanh toán"
              />
              <StatCard
                label="Tổng đơn hàng"
                value={data.orders}
                icon={ReceiptText}
                note="Tất cả trạng thái"
              />
              <StatCard
                label="Đơn chờ xử lý"
                value={data.pending}
                icon={Clock3}
                note="Cần kiểm tra thanh toán"
              />
              <StatCard
                label="Sản phẩm sắp hết"
                value={data.low_stock_count}
                icon={PackageX}
                note="Đang bán, tồn kho từ 0 đến 5"
              />
            </div>
            <section className="panel">
              <div className="panel-heading">
                <h2>Doanh thu 7 ngày</h2>
                <span className="muted">Theo ngày tạo đơn · VND</span>
              </div>
              <div
                className="revenue-chart"
                role="group"
                aria-label="Doanh thu từng ngày trong 7 ngày gần nhất"
              >
                {data.daily_revenue.map((day) => (
                  <div className="chart-column" key={day.date}>
                    <span>{money(day.total)}</span>
                    <div className="bar-track">
                      <div
                        className="bar"
                        style={{
                          height: (Number(day.total) / max) * 100 + "%",
                        }}
                      />
                    </div>
                    <strong>{day.date}</strong>
                  </div>
                ))}
              </div>
              {data.daily_revenue.every((day) => !Number(day.total)) ? (
                <p className="chart-note">
                  Chưa có doanh thu trong 7 ngày gần nhất.
                </p>
              ) : null}
            </section>
            <div className="dashboard-tables">
              <section className="panel">
                <div className="panel-heading">
                  <h2>Top 5 sản phẩm bán chạy</h2>
                  <span className="muted">Đơn đã thanh toán</span>
                </div>
                <DataTable
                  columns={[
                    { key: "name", label: "Sản phẩm" },
                    { key: "quantity", label: "Đã bán" },
                    {
                      key: "revenue",
                      label: "Doanh thu",
                      render: (row) => money(row.revenue),
                    },
                  ]}
                  rows={data.top_products}
                  rowKey="name"
                />
              </section>
              <section className="panel">
                <div className="panel-heading">
                  <h2>Cảnh báo tồn kho</h2>
                  <Link href="/products">Xem sản phẩm</Link>
                </div>
                <DataTable
                  columns={[
                    { key: "name", label: "Sản phẩm" },
                    {
                      key: "stock",
                      label: "Tồn kho",
                      render: (row) => (
                        <strong className="danger-text">{row.stock}</strong>
                      ),
                    },
                  ]}
                  rows={data.low_stock}
                />
              </section>
            </div>
          </>
        ) : null}
      </QueryState>
    </>
  );
}

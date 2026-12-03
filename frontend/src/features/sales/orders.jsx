import { useState } from "react";
import Link from "next/link";
import { toast } from "sonner";
import { api, errorMessage, money } from "@/api/client";
import useQuery from "@/api/use-query";
import {
  Badge,
  DataTable,
  Field,
  Modal,
  Pagination,
  QueryState,
} from "@/components/admin-ui";

export default function Orders() {
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const [search, setSearch] = useState("");
  const [selected, setSelected] = useState(null);
  const [confirm, setConfirm] = useState(null);
  const [busy, setBusy] = useState(false);
  const query = useQuery(
    "/management/orders?" + new URLSearchParams({ status, search, page }),
  );

  async function changeStatus() {
    setBusy(true);
    try {
      const { data } = await api.post(
        "/management/orders/" + confirm.order.id + "/" + confirm.action,
      );
      toast.success(data.message);
      setConfirm(null);
      setSelected(null);
      query.refresh();
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }

  const columns = [
    {
      key: "id",
      label: "Mã đơn",
      render: (row) => (
        <button className="text-button" onClick={() => setSelected(row)}>
          DH-{String(row.id).padStart(5, "0")}
        </button>
      ),
    },
    { key: "customer_name", label: "Khách hàng" },
    { key: "phone", label: "Điện thoại" },
    {
      key: "total_price",
      label: "Tổng tiền",
      render: (row) => money(row.total_price),
    },
    {
      key: "status",
      label: "Trạng thái",
      render: (row) => <Badge status={row.status} />,
    },
    {
      key: "created_at",
      label: "Ngày tạo",
      render: (row) =>
        row.created_at
          ? new Date(row.created_at).toLocaleString("vi-VN")
          : "Dữ liệu cũ",
    },
    {
      key: "actions",
      label: "Thao tác",
      render: (row) => (
        <button onClick={() => setSelected(row)}>Chi tiết</button>
      ),
    },
  ];
  return (
    <>
      <div className="page-heading">
        <div>
          <h1>Đơn hàng</h1>
          <p>Kiểm tra đơn, ghi nhận thanh toán và xử lý hủy đơn.</p>
        </div>
        <Link className="button primary" href="/create-order">
          Tạo đơn hàng
        </Link>
      </div>
      <section className="panel">
        <div className="filters">
          <Field label="Tìm khách hàng">
            <input
              value={search}
              onChange={(event) => {
                setSearch(event.target.value);
                setPage(1);
              }}
              placeholder="Tên khách hàng"
            />
          </Field>
          <Field label="Trạng thái">
            <select
              value={status}
              onChange={(event) => {
                setStatus(event.target.value);
                setPage(1);
              }}
            >
              <option value="">Tất cả trạng thái</option>
              <option value="pending">Chờ xử lý</option>
              <option value="paid">Đã thanh toán</option>
              <option value="cancelled">Đã hủy</option>
            </select>
          </Field>
        </div>
        <QueryState query={query}>
          <DataTable
            columns={columns}
            rows={query.data?.data || []}
            emptyAction={
              <Link href="/create-order" className="button">
                Tạo đơn hàng
              </Link>
            }
          />
          {query.data ? (
            <Pagination data={query.data} onChange={setPage} />
          ) : null}
        </QueryState>
      </section>
      {selected && !confirm ? (
        <Modal
          title={"Đơn DH-" + String(selected.id).padStart(5, "0")}
          onClose={() => setSelected(null)}
        >
          <div className="order-info">
            <p>
              <strong>{selected.customer_name}</strong>
              <br />
              {selected.phone}
            </p>
            <Badge status={selected.status} />
          </div>
          <DataTable
            columns={[
              {
                key: "name",
                label: "Sản phẩm",
                render: (row) => row.product?.name || "Sản phẩm đã xóa",
              },
              { key: "quantity", label: "SL" },
              {
                key: "price",
                label: "Đơn giá",
                render: (row) => money(row.price),
              },
              {
                key: "subtotal",
                label: "Thành tiền",
                render: (row) => money(row.subtotal),
              },
            ]}
            rows={selected.details || []}
          />
          <p className="order-total">
            Tổng tiền <strong>{money(selected.total_price)}</strong>
          </p>
          <div className="modal-actions">
            {["pending", "paid"].includes(selected.status) ? (
              <button
                className="danger"
                onClick={() =>
                  setConfirm({ order: selected, action: "cancel" })
                }
              >
                Hủy đơn
              </button>
            ) : null}
            {selected.status === "pending" ? (
              <button
                className="primary"
                onClick={() => setConfirm({ order: selected, action: "pay" })}
              >
                Đã nhận thanh toán
              </button>
            ) : null}
          </div>
        </Modal>
      ) : null}
      {confirm ? (
        <Modal
          title={
            confirm.action === "cancel"
              ? "Hủy đơn hàng?"
              : "Xác nhận thanh toán?"
          }
          onClose={() => {
            if (!busy) setConfirm(null);
          }}
        >
          <p>
            {confirm.action === "cancel"
              ? "Sau khi hủy, số lượng sản phẩm trong đơn sẽ được hoàn lại kho."
              : "Xác nhận cửa hàng đã nhận đủ " +
                money(confirm.order.total_price) +
                " cho đơn này."}
          </p>
          <div className="modal-actions">
            <button disabled={busy} onClick={() => setConfirm(null)}>
              Quay lại
            </button>
            <button
              className={confirm.action === "cancel" ? "danger" : "primary"}
              disabled={busy}
              onClick={changeStatus}
            >
              {busy ? "Đang xử lý…" : "Xác nhận"}
            </button>
          </div>
        </Modal>
      ) : null}
    </>
  );
}

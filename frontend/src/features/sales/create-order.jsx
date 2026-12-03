import { useRef, useState } from "react";
import { useRouter } from "next/navigation";
import { Trash2, Plus } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage, money } from "@/api/client";
import useQuery from "@/api/use-query";
import {
  DataTable,
  Field,
  Pagination,
  QueryState,
} from "@/components/admin-ui";

export default function CreateOrder() {
  const router = useRouter();
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [items, setItems] = useState([]);
  const [errors, setErrors] = useState({});
  const [busy, setBusy] = useState(false);
  const [uncertain, setUncertain] = useState(false);
  const requestKey = useRef(null);
  const locked = busy || uncertain;
  const query = useQuery(
    "/management/products?" +
      new URLSearchParams({ search, status: "active", page }),
  );
  const total = items.reduce(
    (sum, item) => sum + Number(item.price) * item.quantity,
    0,
  );
  function add(product) {
    setItems((current) => {
      const existing = current.find((item) => item.id === product.id);
      if (existing)
        return current.map((item) =>
          item.id === product.id
            ? { ...item, quantity: Math.min(item.stock, item.quantity + 1) }
            : item,
        );
      return [...current, { ...product, quantity: 1 }];
    });
  }
  async function submit(event) {
    event.preventDefault();
    if (!items.length || busy) return;
    setBusy(true);
    setErrors({});
    try {
      const fields = Object.fromEntries(new FormData(event.currentTarget));
      requestKey.current ??= crypto.randomUUID();
      await api.post("/management/orders", {
        ...fields,
        request_key: requestKey.current,
        items: items.map((item) => ({
          product_id: item.id,
          quantity: item.quantity,
        })),
      });
      toast.success("Đã tạo đơn và trừ tồn kho.");
      router.push("/orders");
    } catch (error) {
      if (error.response && error.response.status < 500) {
        requestKey.current = null;
        setUncertain(false);
      } else {
        setUncertain(true);
      }
      setErrors(error.response?.data?.errors || {});
      toast.error(errorMessage(error));
      query.refresh();
    } finally {
      setBusy(false);
    }
  }
  return (
    <>
      <div className="page-heading">
        <div>
          <h1>Tạo đơn hàng</h1>
          <p>Chọn sản phẩm, nhập thông tin khách và kiểm tra tổng tiền.</p>
        </div>
      </div>
      <div className="create-layout">
        <section className="panel">
          <div className="filters">
            <Field label="Tìm sản phẩm">
              <input
                value={search}
                placeholder="Tên hoặc SKU"
                onChange={(event) => {
                  setSearch(event.target.value);
                  setPage(1);
                }}
              />
            </Field>
          </div>
          <QueryState query={query}>
            <DataTable
              columns={[
                { key: "name", label: "Sản phẩm" },
                {
                  key: "price",
                  label: "Giá",
                  render: (row) => money(row.price),
                },
                { key: "stock", label: "Tồn" },
                {
                  key: "add",
                  label: "Chọn",
                  render: (row) => (
                    <button
                      aria-label={"Thêm " + row.name}
                      disabled={!row.stock || locked}
                      onClick={() => add(row)}
                    >
                      <Plus size={16} />
                      Thêm
                    </button>
                  ),
                },
              ]}
              rows={query.data?.data || []}
            />
            {query.data ? (
              <Pagination data={query.data} onChange={setPage} />
            ) : null}
          </QueryState>
        </section>
        <section className="panel order-form">
          <h2>Thông tin đơn hàng</h2>
          <form onSubmit={submit}>
            <Field label="Tên khách hàng" error={errors.customer_name?.[0]}>
              <input
                name="customer_name"
                required
                maxLength={100}
                readOnly={locked}
              />
            </Field>
            <Field label="Số điện thoại" error={errors.customer_phone?.[0]}>
              <input
                name="customer_phone"
                type="tel"
                required
                minLength={8}
                maxLength={20}
                pattern={String.raw`[0-9+ \(\)\-]{8,20}`}
                readOnly={locked}
              />
            </Field>
            {items.length === 0 ? (
              <p className="muted">
                Chọn ít nhất một sản phẩm ở danh sách bên cạnh.
              </p>
            ) : null}
            <fieldset disabled={locked} className="order-items">
              {items.map((item) => (
                <div className="order-line" key={item.id}>
                  <div>
                    <strong>{item.name}</strong>
                    <small>
                      {money(item.price)} · Tồn lúc chọn {item.stock}
                    </small>
                  </div>
                  <input
                    aria-label={"Số lượng " + item.name}
                    type="number"
                    min="1"
                    max={item.stock}
                    step="1"
                    required
                    value={item.quantity}
                    onChange={(event) =>
                      setItems((current) =>
                        current.map((row) =>
                          row.id === item.id
                            ? {
                                ...row,
                                quantity:
                                  event.target.value === ""
                                    ? ""
                                    : Number(event.target.value),
                              }
                            : row,
                        ),
                      )
                    }
                  />
                  <button
                    type="button"
                    className="icon-button"
                    aria-label={"Bỏ " + item.name}
                    onClick={() =>
                      setItems((current) =>
                        current.filter((row) => row.id !== item.id),
                      )
                    }
                  >
                    <Trash2 size={17} />
                  </button>
                </div>
              ))}
            </fieldset>
            {errors.items ? (
              <p className="field-error" role="alert">
                {errors.items[0]}
              </p>
            ) : null}
            {uncertain ? (
              <p className="field-error" role="alert">
                Chưa nhận được kết quả từ máy chủ. Bấm xác nhận tạo đơn để kiểm
                tra lại cùng đơn hàng.
              </p>
            ) : null}
            <p className="order-total">
              Tổng tiền<strong>{money(total)}</strong>
            </p>
            <button className="primary" disabled={busy || !items.length}>
              {busy ? "Đang tạo đơn…" : "Xác nhận tạo đơn"}
            </button>
            <small className="muted">
              Đơn mới ở trạng thái chờ xử lý. Tồn kho được kiểm tra lại khi xác
              nhận.
            </small>
          </form>
        </section>
      </div>
    </>
  );
}

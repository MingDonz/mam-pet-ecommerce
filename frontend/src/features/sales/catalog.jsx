import { useState } from "react";
import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { Plus, Pencil, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage, money } from "@/api/client";
import useQuery from "@/api/use-query";
import ProductThumbnail from "@/components/product-thumbnail";
import ProductImagePicker from "@/components/product-image-picker";
import {
  Badge,
  DataTable,
  Field,
  Modal,
  Pagination,
  QueryState,
} from "@/components/admin-ui";

export default function Catalog({ kind }) {
  const product = kind === "products";
  const params = useSearchParams();
  const [search, setSearch] = useState(params.get("search") || "");
  const [category, setCategory] = useState("");
  const [status, setStatus] = useState("");
  const [page, setPage] = useState(1);
  const [editing, setEditing] = useState(null);
  const [deleting, setDeleting] = useState(null);
  const [busy, setBusy] = useState(false);
  const [errors, setErrors] = useState({});
  const [selectedImage, setSelectedImage] = useState(null);
  const categoryQuery = useQuery("/management/categories");
  const filters = new URLSearchParams({
    search,
    category_id: category,
    status,
    page,
  });
  const query = useQuery("/management/" + kind + "?" + filters);
  const rows = product
    ? query.data?.data || []
    : (query.data || []).filter(
        (row) =>
          row.name.toLowerCase().includes(search.toLowerCase()) &&
          (!status || String(row.status) === status),
      );
  const label = product ? "sản phẩm" : "danh mục";

  function openForm(row) {
    setErrors({});
    setSelectedImage(null);
    setEditing(row);
  }
  async function save(event) {
    event.preventDefault();
    const fields = Object.fromEntries(new FormData(event.currentTarget));
    if (!product) fields.status = Number(fields.status);
    setBusy(true);
    setErrors({});
    try {
      const endpoint = "/management/" + kind;
      if (product) {
        const body = new FormData();
        Object.entries(fields).forEach(([key, value]) =>
          body.append(key, value),
        );
        if (selectedImage) body.append("image_file", selectedImage);
        if (editing.id) body.append("_method", "PUT");
        await api.post(
          editing.id ? endpoint + "/" + editing.id : endpoint,
          body,
        );
      } else if (editing.id) await api.put(endpoint + "/" + editing.id, fields);
      else await api.post(endpoint, fields);
      setEditing(null);
      query.refresh();
      categoryQuery.refresh();
      toast.success("Đã lưu " + label + ".");
    } catch (error) {
      setErrors(error.response?.data?.errors || {});
      toast.error(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }
  async function remove() {
    setBusy(true);
    try {
      const { data } = await api.delete(
        "/management/" + kind + "/" + deleting.id,
      );
      setDeleting(null);
      setPage(1);
      query.refresh();
      categoryQuery.refresh();
      toast.success(data.message);
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }

  const columns = [
    {
      key: "name",
      label: product ? "Sản phẩm" : "Tên danh mục",
      render: (row) =>
        product ? (
          <div className="product-cell">
            <ProductThumbnail image={row.image} name={row.name} />
            <strong>{row.name}</strong>
          </div>
        ) : (
          <strong>{row.name}</strong>
        ),
    },
    ...(product
      ? [
          { key: "sku", label: "SKU" },
          {
            key: "category",
            label: "Danh mục",
            render: (row) => row.category?.name || "Danh mục đã xóa",
          },
          { key: "price", label: "Giá bán", render: (row) => money(row.price) },
          {
            key: "stock",
            label: "Tồn kho",
            render: (row) => (
              <span className={row.stock <= 5 ? "danger-text" : ""}>
                {row.stock}
              </span>
            ),
          },
        ]
      : [{ key: "products_count", label: "Số sản phẩm" }]),
    {
      key: "status",
      label: "Trạng thái",
      render: (row) =>
        product ? (
          <Badge status={row.status} />
        ) : (
          <span
            className={
              "badge " + (row.status ? "badge-active" : "badge-inactive")
            }
          >
            {row.status ? "Hoạt động" : "Ngừng hoạt động"}
          </span>
        ),
    },
    {
      key: "actions",
      label: "Thao tác",
      render: (row) => (
        <div className="actions">
          <button
            className="icon-button"
            aria-label={"Sửa " + row.name}
            onClick={() => openForm(row)}
          >
            <Pencil size={17} />
          </button>
          <button
            className="icon-button danger-text"
            aria-label={"Xóa " + row.name}
            onClick={() => setDeleting(row)}
          >
            <Trash2 size={17} />
          </button>
        </div>
      ),
    },
  ];

  return (
    <>
      <div className="page-heading">
        <div>
          <h1>{product ? "Sản phẩm" : "Danh mục"}</h1>
          <p>
            {product
              ? "Quản lý giá bán, trạng thái và tồn kho."
              : "Sắp xếp các nhóm sản phẩm của cửa hàng."}
          </p>
        </div>
        <div className="actions">
          {product ? (
            <Link className="button" href="/deleted-products">
              Sản phẩm đã xóa
            </Link>
          ) : null}
          <button className="primary" onClick={() => openForm({})}>
            <Plus size={18} />
            Thêm {label}
          </button>
        </div>
      </div>
      <section className="panel">
        <div className="filters">
          <Field label={"Tìm " + label}>
            <input
              value={search}
              placeholder={product ? "Tên hoặc SKU" : "Tên danh mục"}
              onChange={(event) => {
                setSearch(event.target.value);
                setPage(1);
              }}
            />
          </Field>
          {product ? (
            <Field label="Danh mục">
              <select
                value={category}
                onChange={(event) => {
                  setCategory(event.target.value);
                  setPage(1);
                }}
              >
                <option value="">Tất cả danh mục</option>
                {(categoryQuery.data || []).map((row) => (
                  <option key={row.id} value={row.id}>
                    {row.name}
                  </option>
                ))}
              </select>
            </Field>
          ) : null}
          <Field label="Trạng thái">
            <select
              value={status}
              onChange={(event) => {
                setStatus(event.target.value);
                setPage(1);
              }}
            >
              <option value="">Tất cả trạng thái</option>
              <option value={product ? "active" : "1"}>
                {product ? "Đang bán" : "Hoạt động"}
              </option>
              <option value={product ? "inactive" : "0"}>
                {product ? "Ngừng bán" : "Ngừng hoạt động"}
              </option>
            </select>
          </Field>
        </div>
        <QueryState query={query}>
          <DataTable
            columns={columns}
            rows={rows}
            emptyAction={
              <button onClick={() => openForm({})}>Thêm {label}</button>
            }
          />
          {product && query.data ? (
            <Pagination data={query.data} onChange={setPage} />
          ) : null}
        </QueryState>
      </section>
      {editing ? (
        <Modal
          title={(editing.id ? "Sửa " : "Thêm ") + label}
          onClose={() => {
            if (!busy) setEditing(null);
          }}
        >
          <form onSubmit={save}>
            <Field
              label={product ? "Tên sản phẩm" : "Tên danh mục"}
              error={errors.name?.[0]}
            >
              <input
                name="name"
                defaultValue={editing.name || ""}
                required
                maxLength={product ? 255 : 100}
              />
            </Field>
            {product ? (
              <>
                <ProductImagePicker
                  image={editing.image}
                  name={editing.name || "sản phẩm mới"}
                  error={errors.image_file?.[0]}
                  onChoose={setSelectedImage}
                  disabled={busy}
                />
                <Field label="Mã SKU" error={errors.sku?.[0]}>
                  <input
                    name="sku"
                    defaultValue={editing.sku || ""}
                    required
                    maxLength={80}
                  />
                </Field>
                <Field label="Danh mục" error={errors.category_id?.[0]}>
                  <select
                    name="category_id"
                    defaultValue={editing.category_id || ""}
                    required
                  >
                    <option value="" disabled>
                      Chọn danh mục
                    </option>
                    {(categoryQuery.data || []).map((row) => (
                      <option key={row.id} value={row.id}>
                        {row.name}
                      </option>
                    ))}
                  </select>
                </Field>
                <div className="form-grid">
                  <Field label="Giá bán (đ)" error={errors.price?.[0]}>
                    <input
                      name="price"
                      type="number"
                      min="0"
                      max="1000000000"
                      step="1"
                      defaultValue={editing.price ?? ""}
                      required
                    />
                  </Field>
                  <Field label="Tồn kho" error={errors.stock?.[0]}>
                    <input
                      name="stock"
                      type="number"
                      min="0"
                      max="1000000"
                      step="1"
                      defaultValue={editing.stock ?? ""}
                      required
                    />
                  </Field>
                </div>
              </>
            ) : null}
            <Field label="Trạng thái" error={errors.status?.[0]}>
              <select
                name="status"
                defaultValue={editing.status ?? (product ? "active" : "1")}
              >
                <option value={product ? "active" : "1"}>
                  {product ? "Đang bán" : "Hoạt động"}
                </option>
                <option value={product ? "inactive" : "0"}>
                  {product ? "Ngừng bán" : "Ngừng hoạt động"}
                </option>
              </select>
            </Field>
            <div className="modal-actions">
              <button
                type="button"
                disabled={busy}
                onClick={() => setEditing(null)}
              >
                Hủy
              </button>
              <button
                className="primary"
                disabled={busy || (product && categoryQuery.loading)}
              >
                {busy ? "Đang lưu…" : "Lưu " + label}
              </button>
            </div>
          </form>
        </Modal>
      ) : null}
      {deleting ? (
        <Modal
          title={
            product ? "Chuyển sản phẩm vào danh sách đã xóa?" : "Xóa danh mục?"
          }
          onClose={() => {
            if (!busy) setDeleting(null);
          }}
        >
          <p>
            {product
              ? `“${deleting.name}” sẽ được xóa mềm. Bạn có thể khôi phục tại mục Sản phẩm đã xóa. Sản phẩm đã có đơn hàng cần chuyển sang ngừng bán.`
              : `Bạn muốn xóa “${deleting.name}”? Danh mục có sản phẩm cần chuyển sang ngừng hoạt động.`}
          </p>
          <div className="modal-actions">
            <button disabled={busy} onClick={() => setDeleting(null)}>
              Giữ lại
            </button>
            <button className="danger" disabled={busy} onClick={remove}>
              {busy ? "Đang xóa…" : product ? "Xóa mềm" : "Xóa"}
            </button>
          </div>
        </Modal>
      ) : null}
    </>
  );
}

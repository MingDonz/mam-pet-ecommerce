import { useState } from "react";
import Link from "next/link";
import { RotateCcw, Trash2 } from "lucide-react";
import { toast } from "sonner";
import { api, errorMessage, money } from "@/api/client";
import useQuery from "@/api/use-query";
import ProductThumbnail from "@/components/product-thumbnail";
import {
  DataTable,
  Field,
  Modal,
  Pagination,
  QueryState,
} from "@/components/admin-ui";

export default function DeletedProducts() {
  const [search, setSearch] = useState("");
  const [page, setPage] = useState(1);
  const [busy, setBusy] = useState(false);
  const [deleting, setDeleting] = useState(null);
  const query = useQuery(
    "/management/products/trashed?" + new URLSearchParams({ search, page }),
  );

  async function restore(product) {
    setBusy(true);
    try {
      const { data } = await api.patch(
        "/management/products/" + product.id + "/restore",
      );
      toast.success(data.message);
      setPage(1);
      query.refresh();
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }

  async function forceDelete() {
    setBusy(true);
    try {
      const { data } = await api.delete(
        "/management/products/" + deleting.id + "/force",
      );
      toast.success(data.message);
      setDeleting(null);
      setPage(1);
      query.refresh();
    } catch (error) {
      toast.error(errorMessage(error));
    } finally {
      setBusy(false);
    }
  }

  const columns = [
    {
      key: "name",
      label: "Sản phẩm",
      render: (row) => (
        <div className="product-cell">
          <ProductThumbnail image={row.image} name={row.name} />
          <strong>{row.name}</strong>
        </div>
      ),
    },
    { key: "sku", label: "SKU" },
    {
      key: "category",
      label: "Danh mục",
      render: (row) => row.category?.name || "Danh mục đã xóa",
    },
    { key: "price", label: "Giá bán", render: (row) => money(row.price) },
    { key: "stock", label: "Tồn kho" },
    {
      key: "deleted_at",
      label: "Ngày xóa",
      render: (row) => new Date(row.deleted_at).toLocaleString("vi-VN"),
    },
    {
      key: "actions",
      label: "Thao tác",
      render: (row) => (
        <div className="actions">
          <button
            disabled={busy}
            onClick={() => restore(row)}
            aria-label={"Khôi phục " + row.name}
          >
            <RotateCcw size={16} />
            Khôi phục
          </button>
          <button
            className="icon-button danger-text"
            disabled={busy}
            aria-label={"Xóa vĩnh viễn " + row.name}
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
          <h1>Sản phẩm đã xóa</h1>
          <p>Khôi phục sản phẩm về danh sách hoặc xóa vĩnh viễn.</p>
        </div>
        <Link className="button" href="/products">
          Về sản phẩm
        </Link>
      </div>
      <section className="panel">
        <div className="filters">
          <Field label="Tìm sản phẩm đã xóa">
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
            columns={columns}
            rows={query.data?.data || []}
            emptyTitle="Không tìm thấy sản phẩm đã xóa"
            emptyDescription="Sản phẩm được xóa mềm sẽ xuất hiện ở đây. Thử đổi từ khóa nếu bạn đang tìm kiếm."
            emptyAction={
              <Link className="button" href="/products">
                Về danh sách sản phẩm
              </Link>
            }
          />
          {query.data ? (
            <Pagination data={query.data} onChange={setPage} />
          ) : null}
        </QueryState>
      </section>
      {deleting ? (
        <Modal
          title="Xóa vĩnh viễn sản phẩm?"
          onClose={() => {
            if (!busy) setDeleting(null);
          }}
        >
          <p>
            Bạn sẽ xóa vĩnh viễn “{deleting.name}”. Sau thao tác này, sản phẩm
            không thể khôi phục.
          </p>
          <p className="muted">
            Sản phẩm có đơn hàng hoặc lịch sử kho sẽ bị chặn xóa vĩnh viễn để
            bảo toàn dữ liệu.
          </p>
          <div className="modal-actions">
            <button disabled={busy} onClick={() => setDeleting(null)}>
              Giữ lại
            </button>
            <button className="danger" disabled={busy} onClick={forceDelete}>
              {busy ? "Đang xóa…" : "Xóa vĩnh viễn"}
            </button>
          </div>
        </Modal>
      ) : null}
    </>
  );
}

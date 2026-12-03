import * as Dialog from "@radix-ui/react-dialog";
import { PackageOpen, X } from "lucide-react";

export function Badge({ status }) {
  const labels = {
    active: "Đang bán",
    inactive: "Ngừng bán",
    pending: "Chờ xử lý",
    paid: "Đã thanh toán",
    cancelled: "Đã hủy",
    completed: "Hoàn tất",
    admin: "Quản trị",
    staff: "Nhân viên",
  };
  return (
    <span className={"badge badge-" + status}>{labels[status] || status}</span>
  );
}

export function Modal({ title, children, onClose }) {
  return (
    <Dialog.Root
      open
      onOpenChange={(open) => {
        if (!open) onClose();
      }}
    >
      <Dialog.Portal>
        <Dialog.Overlay className="modal-overlay" />
        <Dialog.Content className="modal-panel" aria-describedby={undefined}>
          <div className="modal-heading">
            <Dialog.Title>{title}</Dialog.Title>
            <Dialog.Close className="icon-button" aria-label="Đóng">
              <X size={20} />
            </Dialog.Close>
          </div>
          {children}
        </Dialog.Content>
      </Dialog.Portal>
    </Dialog.Root>
  );
}

export function Field({ label, error, children }) {
  return (
    <label className="field">
      <span>{label}</span>
      {children}
      {error ? (
        <span className="field-error" role="alert">
          {error}
        </span>
      ) : null}
    </label>
  );
}

export function DataTable({
  columns,
  rows,
  rowKey = "id",
  emptyAction,
  emptyTitle = "Chưa có dữ liệu phù hợp",
  emptyDescription = "Thử bộ lọc khác hoặc thêm dữ liệu mới.",
}) {
  return (
    <div className="table-wrap">
      <table>
        <thead>
          <tr>
            {columns.map((column) => (
              <th key={column.key}>{column.label}</th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.map((row) => (
            <tr key={row[rowKey]}>
              {columns.map((column) => (
                <td key={column.key}>
                  {column.render ? column.render(row) : row[column.key]}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
      {rows.length === 0 ? (
        <div className="empty">
          <PackageOpen size={32} />
          <h3>{emptyTitle}</h3>
          <p>{emptyDescription}</p>
          {emptyAction}
        </div>
      ) : null}
    </div>
  );
}

export function QueryState({ query, children }) {
  if (query.loading)
    return (
      <div className="skeleton" role="status" aria-label="Đang tải dữ liệu">
        {[1, 2, 3, 4, 5].map((id) => (
          <div key={id} />
        ))}
      </div>
    );
  if (query.error)
    return (
      <div className="error-panel" role="alert">
        <p>{query.error}</p>
        <button onClick={query.refresh}>Thử lại</button>
      </div>
    );
  return children;
}

export function Pagination({ data, onChange }) {
  return (
    <div className="pagination">
      <span>
        {data.total} kết quả · Trang {data.current_page}/{data.last_page}
      </span>
      <div className="actions">
        <button
          disabled={data.current_page <= 1}
          onClick={() => onChange(data.current_page - 1)}
        >
          Trước
        </button>
        <button
          disabled={data.current_page >= data.last_page}
          onClick={() => onChange(data.current_page + 1)}
        >
          Sau
        </button>
      </div>
    </div>
  );
}

export function StatCard({ label, value, icon: Icon, note }) {
  return (
    <article className="stat">
      <div className="stat-label">
        <span>{label}</span>
        <Icon size={18} />
      </div>
      <strong>{value}</strong>
      <small>{note}</small>
    </article>
  );
}

import { useEffect, useRef, useState } from "react";
import Image from "next/image";
import ProductThumbnail from "./product-thumbnail";

export default function ProductImagePicker({
  image,
  name,
  error,
  onChoose,
  disabled,
}) {
  const [preview, setPreview] = useState("");
  const [filename, setFilename] = useState(
    (image || "").split("/").pop().split("?")[0],
  );
  const [localError, setLocalError] = useState("");
  const reader = useRef(null);
  const fileInput = useRef(null);

  useEffect(() => () => reader.current?.abort(), []);

  function choose(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    if (
      !["image/jpeg", "image/png", "image/webp"].includes(file.type) ||
      file.size > 5 * 1024 * 1024
    ) {
      setLocalError("Chọn ảnh JPG, PNG hoặc WebP, tối đa 5 MB.");
      event.target.value = "";
      return;
    }
    reader.current?.abort();
    onChoose(file);
    const nextReader = new FileReader();
    reader.current = nextReader;
    nextReader.onload = () => {
      setPreview(String(nextReader.result));
      setFilename(file.name);
      setLocalError("");
    };
    nextReader.onerror = () =>
      setLocalError("Không đọc được ảnh. Vui lòng chọn lại.");
    nextReader.readAsDataURL(file);
  }

  return (
    <div className="image-picker">
      <span className="image-picker-label">Ảnh sản phẩm</span>
      <div className="image-picker-content">
        <div className="image-picker-preview">
          {preview ? (
            <Image
              src={preview}
              alt={"Xem trước ảnh " + name}
              width={96}
              height={96}
              unoptimized
            />
          ) : (
            <ProductThumbnail image={image} name={name} />
          )}
        </div>
        <div className="image-picker-controls">
          <button
            type="button"
            disabled={disabled}
            onClick={() => fileInput.current?.click()}
          >
            {filename ? "Đổi ảnh" : "Chọn ảnh từ máy"}
          </button>
          <input
            ref={fileInput}
            type="file"
            accept="image/jpeg,image/png,image/webp"
            onChange={choose}
            disabled={disabled}
            style={{ display: "none" }}
            aria-label="File ảnh sản phẩm"
          />
          <span className="image-filename" title={filename}>
            {filename || "Chưa chọn ảnh"}
          </span>
          <small className="muted">JPG, PNG hoặc WebP · Tối đa 5 MB</small>
        </div>
      </div>
      {localError || error ? (
        <span className="field-error" role="alert">
          {localError || error}
        </span>
      ) : null}
    </div>
  );
}

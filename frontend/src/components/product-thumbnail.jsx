import { useState } from "react";
import Image from "next/image";
import { ImageOff } from "lucide-react";

export default function ProductThumbnail({ image, name }) {
  const [failedImage, setFailedImage] = useState(null);
  const value = typeof image === "string" ? image.trim() : "";
  let source = "";

  if (/^https?:\/\//i.test(value)) source = value;
  else if (value && !value.startsWith("//") && !value.includes(":")) {
    source = "/product-media/" + value.replace(/^\/+/, "");
  }

  return (
    <span className="product-thumbnail">
      {source && failedImage !== image ? (
        <Image
          src={source}
          alt={"Ảnh " + name}
          width={48}
          height={48}
          unoptimized
          onError={() => setFailedImage(image)}
        />
      ) : (
        <span role="img" aria-label={"Chưa có ảnh cho " + name} title="Chưa có ảnh hoặc ảnh không tải được">
          <ImageOff size={20} aria-hidden="true" />
        </span>
      )}
    </span>
  );
}

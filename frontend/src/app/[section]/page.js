import { notFound } from "next/navigation";
import SalesApp from "@/components/sales-app";

export default async function Page({ params }) {
  const { section } = await params;
  if (
    ![
      "products",
      "categories",
      "orders",
      "create-order",
      "login",
      "deleted-products",
    ].includes(section)
  )
    notFound();
  return <SalesApp section={section} />;
}

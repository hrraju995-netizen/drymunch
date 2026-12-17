import { redirect } from "next/navigation";

function resolveBackendOrigin() {
  const explicit = process.env.NEXT_PUBLIC_BACKEND_URL?.replace(/\/+$/, "");
  if (explicit) return explicit;
  const apiUrl = process.env.NEXT_PUBLIC_API_URL;
  if (apiUrl) {
    try {
      return new URL(apiUrl).origin;
    } catch {
      // fall back
    }
  }
  return "http://127.0.0.1:8000";
}

export default function AdminLoginRedirectPage() {
  redirect(`${resolveBackendOrigin()}/admin/login`);
}

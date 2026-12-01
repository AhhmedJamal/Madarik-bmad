export interface ApiEnvelope<T> {
  success: boolean;
  data?: T;
  message: string;
  errors?: Record<string, string[]>;
  meta?: { current_page: number; per_page: number; total: number };
}

const API_BASE = process.env.NEXT_PUBLIC_API_URL ?? "http://localhost:8000/api/v1";

export async function apiRequest<T>(
  path: string,
  options: RequestInit = {}
): Promise<{ status: number; body: ApiEnvelope<T> }> {
  const autoHeaders: Record<string, string> = {};

  if (typeof window !== "undefined") {
    const token = localStorage.getItem("madarik_token");
    const activeChildId = localStorage.getItem("madarik_active_child_id");
    if (token) autoHeaders.Authorization = `Bearer ${token}`;
    if (activeChildId) autoHeaders["X-Active-Child-Id"] = activeChildId;
  }

  const res = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers: {
      "Content-Type": "application/json",
      Accept: "application/json",
      ...autoHeaders,
      ...(options.headers ?? {}),
    },
  });

  const text = await res.text();
  let body: ApiEnvelope<T>;
  try {
    body = JSON.parse(text) as ApiEnvelope<T>;
  } catch {
    body = {
      success: false,
      message: res.ok ? "استجابة غير متوقعة من الخادم." : `خطأ من الخادم (${res.status})`,
    };
  }
  return { status: res.status, body };
}

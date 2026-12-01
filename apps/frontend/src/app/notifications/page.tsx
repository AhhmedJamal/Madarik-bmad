"use client";

import { useCallback, useEffect, useState } from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import PortalTopbar from "@/components/PortalTopbar";
import { apiRequest } from "@/lib/api-client";

interface NotificationItem {
  id: number;
  type: string;
  title: string;
  body: string;
  child_id: number | null;
  is_read: boolean;
  read_at: string | null;
  created_at: string | null;
}

interface NotificationsPayload {
  unread_count: number;
  notifications: NotificationItem[];
}

function resolveNotificationLink(type: string): { href: string; label: string } | null {
  if (type === "badge_awarded") {
    return { href: "/badges", label: "عرض الأوسمة" };
  }
  if (type.startsWith("subscription")) {
    return { href: "/subscription", label: "عرض الاشتراك" };
  }
  return null;
}

export default function NotificationsPage() {
  const router = useRouter();
  const [notifications, setNotifications] = useState<NotificationItem[]>([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [loading, setLoading] = useState(true);
  const [markingAll, setMarkingAll] = useState(false);
  const [errorBanner, setErrorBanner] = useState<string | null>(null);

  const loadNotifications = useCallback(async () => {
    setLoading(true);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<NotificationsPayload>("/notifications");
      if (status === 401) {
        localStorage.removeItem("madarik_token");
        router.push("/login");
        return;
      }
      if (status === 200 && body.success && body.data) {
        setNotifications(Array.isArray(body.data.notifications) ? body.data.notifications : []);
        const count = body.data.unread_count ?? 0;
        setUnreadCount(count);
        window.dispatchEvent(new CustomEvent("madarik:notifications-updated", { detail: count }));
      } else {
        setErrorBanner(body.message || "تعذر تحميل الإشعارات.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setLoading(false);
    }
  }, [router]);

  useEffect(() => {
    loadNotifications();
  }, [loadNotifications]);

  async function handleMarkAsRead(id: number) {
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<{ notification: NotificationItem; unread_count: number }>(
        `/notifications/${id}/read`,
        { method: "PATCH" }
      );
      if (status === 200 && body.success && body.data) {
        setNotifications((prev) =>
          prev.map((n) => (n.id === id ? { ...n, is_read: true, read_at: body.data!.notification.read_at } : n))
        );
        const nextUnread = body.data.unread_count ?? 0;
        setUnreadCount(nextUnread);
        window.dispatchEvent(new CustomEvent("madarik:notifications-updated", { detail: nextUnread }));
      } else {
        setErrorBanner(body.message || "تعذر تحديث حالة الإشعار.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    }
  }

  async function handleMarkAllAsRead() {
    setMarkingAll(true);
    setErrorBanner(null);
    try {
      const { status, body } = await apiRequest<{ unread_count: number }>("/notifications/read-all", {
        method: "PATCH",
      });
      if (status === 200 && body.success) {
        setNotifications((prev) => prev.map((n) => ({ ...n, is_read: true })));
        setUnreadCount(0);
        window.dispatchEvent(new CustomEvent("madarik:notifications-updated", { detail: 0 }));
      } else {
        setErrorBanner(body.message || "تعذر تحديد الإشعارات كمقروءة.");
      }
    } catch {
      setErrorBanner("تعذر الاتصال بالخادم.");
    } finally {
      setMarkingAll(false);
    }
  }

  return (
    <div dir="rtl" lang="ar" className="min-h-screen bg-surface-bg flex flex-col">
      <PortalTopbar />
      <main className="flex-1 max-w-3xl mx-auto w-full p-6 space-y-6">
        <div className="flex flex-wrap items-center justify-between gap-4">
          <div>
            <h1 className="font-heading font-bold text-2xl text-primary">مركز الإشعارات</h1>
            <p className="text-sm text-text-secondary">
              الإشعارات غير المقروءة: <span className="font-bold text-primary">{unreadCount}</span>
            </p>
          </div>
          {unreadCount > 0 && (
            <button
              type="button"
              disabled={markingAll}
              onClick={handleMarkAllAsRead}
              className="px-4 py-2 rounded-lg bg-primary text-white text-sm font-bold disabled:opacity-50"
            >
              {markingAll ? "جارٍ التحديث..." : "تحديد الكل كمقروء"}
            </button>
          )}
        </div>

        {errorBanner && (
          <div role="alert" className="bg-red-50 border border-red-200 text-status-danger p-3 rounded-lg text-sm flex items-center justify-between">
            <span>{errorBanner}</span>
            <button
              type="button"
              onClick={loadNotifications}
              className="px-3 py-1 rounded bg-white border border-red-300 text-xs font-bold"
            >
              إعادة المحاولة
            </button>
          </div>
        )}

        {loading ? (
          <div className="space-y-3">
            {[1, 2, 3].map((i) => (
              <div key={i} className="bg-surface-card border border-border-default rounded-xl h-24 animate-pulse" />
            ))}
          </div>
        ) : notifications.length === 0 ? (
          <div className="bg-surface-card border border-border-default rounded-xl p-10 text-center text-text-secondary">
            لا توجد إشعارات حالياً.
          </div>
        ) : (
          <div className="space-y-3">
            {notifications.map((n) => {
              const ctxLink = resolveNotificationLink(n.type);
              return (
                <article
                  key={n.id}
                  className={`border rounded-xl p-4 flex flex-wrap items-start justify-between gap-3 ${
                    n.is_read
                      ? "bg-surface-card border-border-default"
                      : "bg-amber-50/60 border-amber-300"
                  }`}
                >
                  <div className="space-y-1 flex-1">
                    <div className="flex items-center gap-2">
                      {!n.is_read && (
                        <span className="inline-block w-2.5 h-2.5 rounded-full bg-primary" aria-label="غير مقروء" />
                      )}
                      <h2 className="font-heading font-bold text-base text-text-primary">{n.title}</h2>
                    </div>
                    <p className="text-sm text-text-secondary">{n.body}</p>
                    <div className="flex items-center gap-3 pt-1 text-xs text-text-secondary">
                      {n.created_at && (
                        <span>{new Date(n.created_at).toLocaleDateString("ar-EG")}</span>
                      )}
                      {ctxLink && (
                        <Link href={ctxLink.href} className="text-primary font-bold hover:underline">
                          {ctxLink.label} ←
                        </Link>
                      )}
                    </div>
                  </div>

                  {!n.is_read && (
                    <button
                      type="button"
                      onClick={() => handleMarkAsRead(n.id)}
                      className="px-3 py-1.5 rounded-lg border border-primary text-primary text-xs font-bold hover:bg-primary hover:text-white transition"
                    >
                      تحديد كمقروء
                    </button>
                  )}
                </article>
              );
            })}
          </div>
        )}
      </main>
    </div>
  );
}

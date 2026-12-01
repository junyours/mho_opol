import { API_BASE_URL } from "@/lib/api";

export type PatientNotification = {
  id: string;
  type: string;
  title: string;
  body: string;
  isRead: boolean;
  createdAt: string | null;
  /**
   * The abstract destination the server worked out for this row
   * (`appointments`, `queue`, `transactions`, `patient-records`, …). Null when
   * the notification carries no reference record to navigate to.
   */
  route: string | null;
};

function titleFromType(type: string): string {
  const normalized = type.trim().toLowerCase();
  if (normalized === "appointment") return "Appointment Update";
  if (normalized === "payment") return "Payment Update";
  return "System Update";
}

export function parseNotificationMessage(message: unknown, type: unknown) {
  const safeMessage = typeof message === "string" ? message.trim() : "";
  const safeType = typeof type === "string" ? type : "system";
  const bracketMatch = safeMessage.match(/^\[([^\]]+)\]\s*(.*)$/s);

  if (bracketMatch) {
    return {
      title: bracketMatch[1].trim(),
      body: bracketMatch[2].trim() || titleFromType(safeType),
    };
  }

  return {
    title: titleFromType(safeType),
    body: safeMessage || "No additional details available.",
  };
}

export function mapPatientNotification(raw: any): PatientNotification {
  const type = typeof raw?.type === "string" ? raw.type : "system";
  const parsed = parseNotificationMessage(raw?.message, type);
  const route = raw?.navigation?.route;
  // The API sends `read_at`, not `is_read` - reading only the latter left every
  // row flagged unread, so the red dots never went away even after the account
  // had been swept.
  const readAt = raw?.read_at;

  return {
    id: String(raw?.notification_id ?? raw?.id ?? ""),
    type,
    title: parsed.title,
    body: parsed.body,
    isRead:
      typeof raw?.is_read === "boolean"
        ? raw.is_read
        : readAt != null && readAt !== "",
    createdAt: typeof raw?.created_at === "string" ? raw.created_at : null,
    route:
      typeof route === "string" && route.trim().length > 0
        ? route.trim()
        : null,
  };
}

// The dashboard's own sections, keyed by the server's abstract route name. A
// row the server could not classify falls back to matching its wording.
const SCREEN_ROUTES: Record<string, string> = {
  appointment: "/screenviews/appointments",
  appointments: "/screenviews/appointments",
  queue: "/screenviews/queue",
  queue_history: "/screenviews/queuehistory",
  payment: "/screenviews/transactions",
  payments: "/screenviews/transactions",
  transaction: "/screenviews/transactions",
  transactions: "/screenviews/transactions",
  medical_record: "/screenviews/records",
  "medical-record": "/screenviews/records",
  "patient-records": "/screenviews/records",
  records: "/screenviews/records",
  message: "/screenviews/chat",
  messages: "/screenviews/chat",
  verification: "/screenviews/verify",
  verifications: "/screenviews/verify",
};

/**
 * The screen a notification should open, or null when there is nothing to open
 * (a plain "system" row such as an account or password change). Callers use the
 * null case to leave the row non-interactive rather than pushing a dead screen.
 */
export function notificationScreenRoute(
  notification: Pick<PatientNotification, "type" | "title" | "body" | "route">,
): string | null {
  const mapped = notification.route
    ? SCREEN_ROUTES[notification.route.toLowerCase().replace(/\s+/g, "_")]
    : undefined;
  if (mapped) return mapped;

  // Most "system" rows carry no reference record, so the wording is the only
  // thing left to go on. Queue is tested first because a queue update can also
  // mention the appointment it belongs to.
  const haystack =
    `${notification.type} ${notification.title} ${notification.body}`.toLowerCase();
  if (haystack.includes("queue")) return "/screenviews/queue";
  if (
    haystack.includes("payment") ||
    haystack.includes("transaction") ||
    haystack.includes("bill")
  ) {
    return "/screenviews/transactions";
  }
  if (
    haystack.includes("appointment") ||
    haystack.includes("schedule") ||
    haystack.includes("reschedul") ||
    haystack.includes("doctor")
  ) {
    return "/screenviews/appointments";
  }
  return null;
}

export function formatNotificationTimestamp(value: string | null): string {
  if (!value) return "Recently";

  const date = new Date(value);
  if (Number.isNaN(date.getTime())) return "Recently";

  return date.toLocaleString([], {
    month: "short",
    day: "numeric",
    hour: "numeric",
    minute: "2-digit",
  });
}

export type NotificationPage = {
  items: PatientNotification[];
  hasMore: boolean;
  total: number;
};

/**
 * One page of the notification history, newest first. `hasMore` comes from the
 * server's own pagination so the list can offer a Load more button without
 * knowing how many rows exist in total.
 *
 * Chat alerts are excluded: they exist only so the header can count unread
 * messages, and are cleared by opening the chat screen rather than by reading
 * the notification list.
 */
export async function fetchPatientNotificationsPage(
  token: string,
  page = 1,
  perPage = 10,
): Promise<NotificationPage> {
  const safePage = page > 0 ? page : 1;
  const response = await fetch(
    `${API_BASE_URL}/notifications?per_page=${perPage}&page=${safePage}&exclude_message=1`,
    {
      headers: {
        Accept: "application/json",
        Authorization: `Bearer ${token}`,
      },
    },
  );

  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    const message =
      typeof data?.message === "string" && data.message.trim().length > 0
        ? data.message
        : "Unable to load notifications.";
    throw new Error(message);
  }

  const records = Array.isArray(data?.data) ? data.data : [];
  const items = records
    .map(mapPatientNotification)
    .filter((item: PatientNotification) => item.id);
  const currentPage =
    typeof data?.current_page === "number" ? data.current_page : safePage;
  const lastPage =
    typeof data?.last_page === "number" ? data.last_page : currentPage;
  const total = typeof data?.total === "number" ? data.total : items.length;

  return { items, hasMore: currentPage < lastPage, total };
}

export async function fetchPatientNotifications(
  token: string,
  perPage = 10,
  page = 1,
): Promise<PatientNotification[]> {
  const result = await fetchPatientNotificationsPage(token, page, perPage);
  return result.items;
}

async function readAll(token: string, search: string): Promise<void> {
  const response = await fetch(
    `${API_BASE_URL}/notifications/read-all${search}`,
    {
      method: "PUT",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
        Authorization: `Bearer ${token}`,
      },
    },
  );

  if (!response.ok) {
    throw new Error("Unable to update notifications.");
  }
}

/**
 * Clears the account's unread notification rows in one request - used when the
 * patient opens the notification list, so the unread indicator disappears
 * without tapping each row. Unread chat messages are left alone: they have
 * their own badge and are only cleared by opening the chat screen.
 */
export async function markAllPatientNotificationsAsRead(
  token: string,
): Promise<void> {
  await readAll(token, "");
}

/** Clears the unread chat rows behind the header's message badge. */
export async function markPatientMessagesAsRead(token: string): Promise<void> {
  await readAll(token, "?type=message");
}

export type UnreadCount = {
  total: number;
  messages: number;
  notifications: number;
};

export async function fetchNotificationUnreadCount(
  token: string,
): Promise<UnreadCount> {
  const response = await fetch(`${API_BASE_URL}/notifications/unread-count`, {
    headers: {
      Accept: "application/json",
      Authorization: `Bearer ${token}`,
    },
  });

  const data = await response.json().catch(() => ({}));
  if (!response.ok) {
    return { total: 0, messages: 0, notifications: 0 };
  }

  return {
    total: typeof data?.total === "number" ? data.total : 0,
    messages: typeof data?.messages === "number" ? data.messages : 0,
    notifications:
      typeof data?.notifications === "number" ? data.notifications : 0,
  };
}

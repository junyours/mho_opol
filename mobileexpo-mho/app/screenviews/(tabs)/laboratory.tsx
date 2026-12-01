//Mao ni ang part sa record nga para sa laboratory.
// Diri, kung mo-save ka og result sa web, ma-display ra siya sa Laboratory section sa lab records.//

import React, { useEffect, useState } from "react";
import {
  ActivityIndicator,
  Pressable,
  StyleSheet,
  Text,
  View,
} from "react-native";
import { Ionicons } from "@expo/vector-icons";
import { API_BASE_URL } from "@/lib/api";
import {
  EMPTY_DATE_RANGE,
  inDateRange,
  isDateRangeActive,
  type DateRange,
} from "@/components/date-range-filter";
import { DocumentModal } from "@/components/document-modal";
import EmptyState from "@/components/empty-state";
import { RecordCard, recordCardStyles } from "@/components/record-card";
import { labResultDoc, type PrintDoc } from "@/lib/print-docs";
import { useI18n } from "@/lib/i18n";

const T = {
  green700: "#15803D",
  green100: "#cffafe",
  slate50: "#f8fafc",
  slate200: "#e2e8f0",
  slate500: "#64748b",
  slate600: "#475569",
  slate800: "#1e293b",
  red700: "#b91c1c",
};

type LabTestItem = {
  id: string;
  testName: string;
  result: string;
  unit: string;
  referenceRange: string;
  flag: string;
};

type LabRecord = {
  id: string;
  dateKey: string;
  date: string;
  doctor: string;
  patientId: number;
  patientName: string;
  patientAge: number | null;
  patientSex: string | null;
  patientAddress: string | null;
  serviceName: string;
  panelName: string;
  notes: string;
  items: LabTestItem[];
  /**
   * Raw appointment status. Only a closed-out ("completed") visit may be
   * printed, so the card hides its "See result" action until it gets there.
   */
  appointmentStatus: string;
  performedBySignatureUrl: string | null;
  images: string[];
};

// The Records screen owns the date filter and hands the picked range down; the
// sub-tab only filters the pages it fetched.
type LaboratoryTabProps = {
  dateRange?: DateRange;
};

function formatDate(value: any): string {
  if (!value) return "Date unavailable";
  const d = new Date(value);
  return Number.isNaN(d.getTime())
    ? "Date unavailable"
    : // "Sep 28, 2026" - the same shape the web result form prints.
      d.toLocaleDateString(undefined, {
        month: "short",
        day: "numeric",
        year: "numeric",
      });
}

function toDateKey(value: any): string {
  if (!value) return "";
  const d = new Date(value);
  if (Number.isNaN(d.getTime())) return "";
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, "0");
  const day = String(d.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

// Opens on the ten newest records; "Load more" pulls the next ten.
const LAB_PAGE_SIZE = 10;

export default function LaboratoryTab({ dateRange }: LaboratoryTabProps) {
  const { t } = useI18n();
  const [records, setRecords] = useState<LabRecord[]>([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const [expandedId, setExpandedId] = useState<string | null>(null);
  const [page, setPage] = useState(1);
  const [hasMore, setHasMore] = useState(false);
  const [loadingMore, setLoadingMore] = useState(false);
  const [doc, setDoc] = useState<PrintDoc | null>(null);
  const currentUserId = Number((globalThis as any)?.currentUser?.user_id ?? 0);

  // `append` keeps "Load more" from replacing what is already on screen.
  async function load(targetPage = 1, append = false) {
    if (!append) {
      setLoading(true);
      setError("");
    }
    try {
      const token = (globalThis as any)?.apiToken as string | undefined;
      if (!token) {
        setError("Please log in again.");
        return;
      }
      const res = await fetch(
        `${API_BASE_URL}/lab-records?type=laboratory&per_page=${LAB_PAGE_SIZE}&page=${targetPage}`,
        {
          headers: {
            Accept: "application/json",
            Authorization: `Bearer ${token}`,
          },
        },
      );
      const data = await res.json().catch(() => ({}));
      if (!res.ok) {
        setError(data?.message || "Unable to load Laboratory records.");
        return;
      }
      // A lab belonging to an appointment that was never closed out stays out
      // of the results list entirely.
      const rows = (Array.isArray(data?.data) ? data.data : []).filter(
        (row: any) =>
          String(row?.appointment_status ?? "")
            .trim()
            .toLowerCase() === "completed",
      );
      const mapped: LabRecord[] = rows.map((row: any) => ({
        id: String(row?.id ?? ""),
        dateKey: toDateKey(row?.result_datetime ?? row?.created_at),
        date: formatDate(row?.result_datetime ?? row?.created_at),
        doctor: row?.doctor
          ? `Dr. ${row.doctor.firstname ?? ""} ${row.doctor.lastname ?? ""}`.trim()
          : "Doctor",
        panelName: row?.panel_name ?? "Laboratory Panel",
        patientId: Number(row?.patient_id ?? 0),
        patientName: String(row?.patient_name ?? "").trim() || "Patient",
        patientAge:
          typeof row?.patient_age === "number" ? row.patient_age : null,
        patientSex:
          typeof row?.patient_sex === "string" ? row.patient_sex : null,
        patientAddress:
          typeof row?.patient_address === "string" ? row.patient_address : null,
        serviceName: String(row?.service_name ?? "").trim() || "Laboratory",
        notes: row?.notes ?? "",
        appointmentStatus: String(row?.appointment_status ?? "")
          .trim()
          .toLowerCase(),
        performedBySignatureUrl:
          typeof row?.performed_by_signature_url === "string" &&
          row.performed_by_signature_url.trim() !== ""
            ? row.performed_by_signature_url
            : null,
        images: Array.isArray(row?.images)
          ? row.images.filter((image: any) => typeof image === "string")
          : [],
        items: (Array.isArray(row?.items) ? row.items : []).map(
          (item: any, idx: number) => ({
            id: String(item?.id ?? idx),
            testName: item?.test_name ?? "Test",
            result: item?.result ?? "-",
            unit: item?.unit ?? "",
            referenceRange: item?.reference_range ?? "-",
            flag: item?.flag ?? "",
          }),
        ),
      }));
      const currentPage =
        typeof data?.current_page === "number" ? data.current_page : targetPage;
      const lastPage =
        typeof data?.last_page === "number" ? data.last_page : currentPage;

      setRecords((current) => {
        if (!append) return mapped;
        const seen = new Set(current.map((item) => item.id));
        return [...current, ...mapped.filter((item) => !seen.has(item.id))];
      });
      setPage(currentPage);
      setHasMore(currentPage < lastPage);
      setError("");
    } catch {
      setError("Network error. Please try again.");
    } finally {
      if (!append) setLoading(false);
    }
  }

  async function loadMore() {
    if (loadingMore || !hasMore) return;
    setLoadingMore(true);
    try {
      await load(page + 1, true);
    } finally {
      setLoadingMore(false);
    }
  }

  useEffect(() => {
    void load();
  }, []);

  const visible = records.filter((item) =>
    inDateRange(item.dateKey, dateRange ?? EMPTY_DATE_RANGE),
  );

  function openResult(record: LabRecord) {
    setDoc(
      labResultDoc({
        patientName: record.patientName,
        patientAge: record.patientAge,
        patientSex: record.patientSex,
        date: record.date,
        address: record.patientAddress,
        serviceName: record.serviceName,
        notes: record.notes,
        performedBySignatureUrl: record.performedBySignatureUrl,
        images: record.images,
        items: record.items.map((item) => ({
          testName: item.testName,
          result: [item.result, item.unit].filter(Boolean).join(" "),
        })),
      }),
    );
  }

  if (loading) return <ActivityIndicator color={T.green700} />;
  if (error) {
    return (
      <View style={[styles.messageBadge, styles.messageBadgeError]}>
        <Ionicons name="alert-circle" size={14} color={T.red700} />
        <Text style={[styles.messageBadgeText, { color: T.red700 }]}>
          {error}
        </Text>
      </View>
    );
  }
  if (records.length === 0)
    return (
      <EmptyState
        icon="flask-outline"
        title={t("records.empty.labTitle")}
        text={t("records.empty.laboratory")}
      />
    );

  return (
    <View>
      {visible.length === 0 ? (
        <EmptyState
          icon="flask-outline"
          title={t("records.empty.labTitle")}
          text={
            isDateRangeActive(dateRange ?? EMPTY_DATE_RANGE)
              ? t("records.empty.laboratoryRange")
              : t("records.empty.laboratory")
          }
        />
      ) : null}

      {visible.map((r) => {
        const expanded = expandedId === r.id;
        return (
          <RecordCard
            key={r.id}
            badges={
              currentUserId > 0 &&
              r.patientId > 0 &&
              r.patientId !== currentUserId
                ? [{ label: "Dependent" }]
                : []
            }
            title={r.panelName}
            subtitle={`${r.doctor} · ${r.date}`}
            metaLines={[`Service: ${r.serviceName}`]}
            expanded={expanded}
            onToggle={() => setExpandedId(expanded ? null : r.id)}
            actions={
              // A result from a visit that has not been closed out yet is not
              // printable.
              r.appointmentStatus === "completed"
                ? [
                    {
                      label: "See result",
                      icon: "document-text-outline",
                      onPress: () => openResult(r),
                    },
                  ]
                : []
            }
          >
            {r.items.length > 0 ? (
              <>
                <View style={styles.tableHeader}>
                  <Text style={[styles.tableHeaderText, { flex: 2 }]}>
                    Test
                  </Text>
                  <Text style={[styles.tableHeaderText, { flex: 1 }]}>
                    Result
                  </Text>
                  <Text style={[styles.tableHeaderText, { flex: 1.5 }]}>
                    Reference
                  </Text>
                </View>
                {r.items.map((item) => (
                  <View key={item.id} style={styles.tableRow}>
                    <Text style={[styles.cell, { flex: 2 }]} numberOfLines={2}>
                      {item.testName}
                    </Text>
                    <Text style={[styles.cell, { flex: 1 }]}>
                      {[item.result, item.unit].filter(Boolean).join(" ")}
                    </Text>
                    <Text
                      style={[styles.cell, { flex: 1.5 }]}
                      numberOfLines={2}
                    >
                      {item.referenceRange}
                    </Text>
                  </View>
                ))}
              </>
            ) : (
              <Text style={recordCardStyles.value}>
                No test items recorded.
              </Text>
            )}
            {r.notes ? (
              <>
                <Text style={recordCardStyles.label}>Notes</Text>
                <Text style={recordCardStyles.value}>{r.notes}</Text>
              </>
            ) : null}
          </RecordCard>
        );
      })}

      {hasMore ? (
        <Pressable
          onPress={loadMore}
          disabled={loadingMore}
          style={({ pressed }) => [
            styles.loadMoreButton,
            pressed && { opacity: 0.85 },
          ]}
        >
          {loadingMore ? (
            <ActivityIndicator size="small" color={T.green700} />
          ) : (
            <Text style={styles.loadMoreText}>
              {`Load ${LAB_PAGE_SIZE} more`}
            </Text>
          )}
        </Pressable>
      ) : null}

      <DocumentModal
        visible={doc !== null}
        doc={doc}
        onClose={() => setDoc(null)}
      />
    </View>
  );
}

const styles = StyleSheet.create({
  tableHeader: {
    flexDirection: "row",
    backgroundColor: T.green100,
    borderRadius: 8,
    paddingVertical: 6,
    paddingHorizontal: 8,
    marginBottom: 4,
  },
  tableHeaderText: {
    fontSize: 9,
    fontWeight: "700",
    color: T.green700,
    textTransform: "uppercase",
  },
  tableRow: {
    flexDirection: "row",
    paddingVertical: 8,
    paddingHorizontal: 8,
    borderBottomWidth: 1,
    borderBottomColor: T.slate200,
  },
  cell: { fontSize: 11, color: T.slate600 },
  // Badged error/success messages, tinted with the same palette as their text.
  messageBadge: {
    flexDirection: "row",
    alignItems: "flex-start",
    gap: 8,
    borderRadius: 12,
    borderWidth: 1,
    paddingHorizontal: 12,
    paddingVertical: 10,
    marginBottom: 10,
  },
  messageBadgeError: {
    backgroundColor: "rgba(239,68,68,0.10)",
    borderColor: "rgba(185,28,28,0.28)",
  },
  messageBadgeText: {
    flex: 1,
    fontSize: 12,
    fontWeight: "600",
    lineHeight: 17,
  },
  empty: { fontSize: 12, color: T.slate500 },
  loadMoreButton: {
    alignSelf: "center",
    alignItems: "center",
    justifyContent: "center",
    marginTop: 2,
    marginBottom: 4,
    borderRadius: 999,
    borderWidth: 1,
    borderColor: T.slate200,
    backgroundColor: T.slate50,
    paddingHorizontal: 18,
    paddingVertical: 10,
  },
  loadMoreText: {
    fontSize: 11,
    fontWeight: "700",
    color: T.green700,
  },
});

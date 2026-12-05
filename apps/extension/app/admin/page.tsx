"use client";
/* eslint-disable @next/next/no-img-element */
import {
  useCallback,
  useEffect,
  useRef,
  useState,
  type CSSProperties,
  type FormEvent,
  type ReactNode,
} from "react";
import { AnimatePresence, motion } from "framer-motion";
import { createPortal } from "react-dom";
import {
  Activity,
  Archive,
  BarChart3,
  Bell,
  Check,
  CreditCard,
  Database,
  FileText,
  Globe2,
  HeartPulse,
  KeyRound,
  LayoutDashboard,
  LifeBuoy,
  Mail,
  Megaphone,
  MessageCircle,
  MoreVertical,
  Monitor,
  Smartphone,
  Send,
  RotateCcw,
  Save,
  Package,
  Palette,
  Pencil,
  Plus,
  ScrollText,
  Server,
  Settings as SettingsIcon,
  SlidersHorizontal,
  Moon,
  Sun,
  Trash2,
  Ticket,
  Users,
  UserCog,
  X,
  Zap,
} from "lucide-react";
const API =
  (globalThis as unknown as { __VEEPRO_API_BASE_URL__?: string })
    .__VEEPRO_API_BASE_URL__ ||
  (typeof process !== "undefined"
    ? process.env.NEXT_PUBLIC_API_URL
    : undefined) ||
  "https://veeprovpn.store/api/v1";
type Section =
  | "Dashboard"
  | "Users"
  | "Locations"
  | "Proxy Servers"
  | "Packages"
  | "Feature Manager"
  | "Payments"
  | "Subscriptions"
  | "Usage & Analytics"
  | "Notifications"
  | "Support Tickets"
  | "Appearance"
  | "VPN Settings"
  | "Integrations"
  | "Email & SMTP"
  | "Email Templates"
  | "General Settings"
  | "Database & Infrastructure"
  | "Backups & Restore"
  | "System Health"
  | "Admin Users"
  | "Roles & Permissions"
  | "Audit Logs"
  | "Offers & Campaigns"
  | "Coupon Codes"
  | "User Feedback";
const menu: { name: Section; icon: any }[] = [
  ["Dashboard", LayoutDashboard],
  ["Users", Users],
  ["Locations", Globe2],
  ["Proxy Servers", Server],
  ["Packages", Package],
  ["Feature Manager", Zap],
  ["Payments", CreditCard],
  ["Subscriptions", ScrollText],
  ["Usage & Analytics", BarChart3],
  ["Notifications", Bell],
  ["Support Tickets", LifeBuoy],
  ["Appearance", Palette],
  ["VPN Settings", SettingsIcon],
  ["Integrations", SettingsIcon],
  ["Email & SMTP", Mail],
  ["Email Templates", FileText],
  ["General Settings", SlidersHorizontal],
  ["Database & Infrastructure", Database],
  ["Backups & Restore", Archive],
  ["System Health", HeartPulse],
  ["Admin Users", UserCog],
  ["Roles & Permissions", KeyRound],
  ["Audit Logs", Activity],
  ["Offers & Campaigns", Megaphone],
  ["Coupon Codes", Ticket],
  ["User Feedback", MessageCircle],
].map(([name, icon]) => ({ name: name as Section, icon }));
const groups = [
  ["WORKSPACE", menu.slice(0, 11)],
  ["CONFIGURATION", menu.slice(11, 17)],
  ["SYSTEM", menu.slice(17)],
] as const;
type NoticeType = { kind: "success" | "error"; text: string };
const headers = () => ({
  Accept: "application/json",
  Authorization: `Bearer ${typeof window === "undefined" ? "" : (localStorage.getItem("zero_proxy_admin_token") ?? sessionStorage.getItem("zero_proxy_admin_token") ?? "")}`,
});
async function adminFetch(input: RequestInfo | URL, init: RequestInit = {}) {
  const request = (token?: string) =>
    fetch(input, {
      ...init,
      headers: {
        ...headers(),
        ...(init.headers ?? {}),
        ...(token ? { Authorization: `Bearer ${token}` } : {}),
      },
    });
  let response = await request();
  if (response.status !== 401) return response;
  const session =
    localStorage.getItem("zero_proxy_admin_session") ??
    sessionStorage.getItem("zero_proxy_admin_session") ??
    "";
  if (!session) return response;
  const refreshed = await fetch(`${API}/auth/refresh`, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ sessionToken: session }),
  }).catch(() => null);
  if (!refreshed?.ok) return response;
  const body = await refreshed.json();
  localStorage.setItem("zero_proxy_admin_token", body.accessToken);
  if (body.sessionToken)
    localStorage.setItem("zero_proxy_admin_session", body.sessionToken);
  return request(body.accessToken);
}
function Notice({ n, close }: { n: NoticeType | null; close: () => void }) {
  useEffect(() => {
    if (!n) return;
    const timer = window.setTimeout(close, 3000);
    return () => window.clearTimeout(timer);
  }, [n, close]);
  return (
    <AnimatePresence>
      {n && (
        <motion.div
          className={"admin-notice " + n.kind}
          initial={{ opacity: 0, x: 35 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: 35 }}
        >
          <span>
            {n.kind === "success" ? <Check size={16} /> : <X size={16} />}
          </span>
          {n.text}
          <button onClick={close}>
            <X size={14} />
          </button>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
function Confirm({
  row,
  cancel,
  confirm,
}: {
  row: any | null;
  cancel: () => void;
  confirm: () => void;
}) {
  return (
    <AnimatePresence>
      {row && (
        <motion.div
          className="admin-overlay"
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
        >
          <motion.div
            className="admin-dialog"
            initial={{ scale: 0.96 }}
            animate={{ scale: 1 }}
          >
            <h3>Delete record?</h3>
            <p>
              Delete <b>{row.name ?? row.identifier}</b>? Related data may be
              archived by the backend.
            </p>
            <button className="secondary" onClick={cancel}>
              Cancel
            </button>
            <button className="danger" onClick={confirm}>
              Delete
            </button>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}

function confirmWithDialog(message: string, title = "Confirm action"): Promise<boolean> {
  return new Promise((resolve) => {
    const existing = document.querySelector("[data-extension-confirm]");
    existing?.remove();
    const backdrop = document.createElement("div");
    backdrop.dataset.extensionConfirm = "true";
    backdrop.className = "admin-overlay extension-confirm-overlay";
    backdrop.innerHTML = `<section class="admin-dialog" role="dialog" aria-modal="true" aria-labelledby="extension-confirm-title"><h3 id="extension-confirm-title"></h3><p></p><div class="confirm-actions"><button type="button" class="secondary" data-confirm-cancel>Cancel</button><button type="button" class="danger" data-confirm-ok>Continue</button></div></section>`;
    backdrop.querySelector("h3")!.textContent = title;
    backdrop.querySelector("p")!.textContent = message;
    document.body.append(backdrop);
    const finish = (value: boolean) => { backdrop.remove(); document.removeEventListener("keydown", onKeydown); resolve(value); };
    const onKeydown = (event: KeyboardEvent) => { if (event.key === "Escape") finish(false); };
    backdrop.querySelector("[data-confirm-cancel]")!.addEventListener("click", () => finish(false));
    backdrop.querySelector("[data-confirm-ok]")!.addEventListener("click", () => finish(true));
    backdrop.addEventListener("click", (event) => { if (event.target === backdrop) finish(false); });
    document.addEventListener("keydown", onKeydown);
    (backdrop.querySelector("[data-confirm-cancel]") as HTMLButtonElement).focus();
  });
}
function Actions({
  view,
  edit,
  del,
  duplicate,
}: {
  view: () => void;
  edit: () => void;
  del: () => void;
  duplicate?: () => void;
}) {
  const [open, setOpen] = useState(false);
  const triggerRef = useRef<HTMLButtonElement>(null);
  const popoverRef = useRef<HTMLDivElement>(null);
  const [menuStyle, setMenuStyle] = useState<CSSProperties>();
  const toggle = () => {
    if (open) {
      setOpen(false);
      return;
    }
    const rect = triggerRef.current?.getBoundingClientRect();
    if (rect) {
      const width = Math.min(180, window.innerWidth - 16);
      const left = Math.max(
        8,
        Math.min(rect.right - width, window.innerWidth - width - 8),
      );
      const below = window.innerHeight - rect.bottom;
      const above = rect.top;
      const flip = below < 180 && above > below;
      setMenuStyle({
        position: "fixed",
        left,
        width,
        minWidth: 0,
        right: "auto",
        top: flip ? "auto" : rect.bottom + 6,
        bottom: flip ? window.innerHeight - rect.top + 6 : "auto",
        maxHeight: Math.max(0, (flip ? above : below) - 14),
      });
    }
    document.dispatchEvent(new Event("admin-action-menu-open"));
    setOpen(true);
  };
  useEffect(() => {
    if (!open) return;
    const close = () => setOpen(false);
    const outside = (event: PointerEvent) => {
      const target = event.target as Node;
      if (
        !triggerRef.current?.contains(target) &&
        !popoverRef.current?.contains(target)
      )
        close();
    };
    const escape = (event: KeyboardEvent) => {
      if (event.key === "Escape") {
        close();
        triggerRef.current?.focus();
      }
    };
    const scroll = (event: Event) => {
      if (event.target !== popoverRef.current) close();
    };
    popoverRef.current?.querySelector("button")?.focus({ preventScroll: true });
    document.addEventListener("pointerdown", outside);
    document.addEventListener("admin-action-menu-open", close);
    document.addEventListener("keydown", escape);
    window.addEventListener("resize", close);
    window.addEventListener("scroll", scroll, true);
    return () => {
      document.removeEventListener("pointerdown", outside);
      document.removeEventListener("admin-action-menu-open", close);
      document.removeEventListener("keydown", escape);
      window.removeEventListener("resize", close);
      window.removeEventListener("scroll", scroll, true);
    };
  }, [open]);
  return (
    <div className="action-menu">
      <button
        className="icon-btn"
        ref={triggerRef}
        aria-label="Actions"
        aria-expanded={open}
        onClick={toggle}
      >
        <MoreVertical size={18} />
      </button>
      {open &&
        createPortal(
          <div
            ref={popoverRef}
            className={`action-popover ${triggerRef.current?.closest(".dark-mode") ? "dark-mode" : ""}`}
            style={menuStyle}
            onKeyDown={(event) => {
              if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return;
              event.preventDefault();
              const buttons = Array.from(
                event.currentTarget.querySelectorAll("button"),
              );
              const index = buttons.indexOf(
                document.activeElement as HTMLButtonElement,
              );
              buttons[
                (index +
                  (event.key === "ArrowDown" ? 1 : -1) +
                  buttons.length) %
                  buttons.length
              ]?.focus();
            }}
          >
            <button
              onClick={() => {
                view();
                setOpen(false);
              }}
            >
              View details
            </button>
            <button
              onClick={() => {
                edit();
                setOpen(false);
              }}
            >
              <Pencil size={14} /> Edit
            </button>
            {duplicate && (
              <button
                onClick={() => {
                  duplicate();
                  setOpen(false);
                }}
              >
                Duplicate
              </button>
            )}
            <button
              className="danger-text"
              onClick={() => {
                del();
                setOpen(false);
              }}
            >
              <Trash2 size={14} /> Delete
            </button>
          </div>,
          document.body,
        )}
    </div>
  );
}
function Drawer({
  title,
  children,
  close,
}: {
  title: string;
  children: ReactNode;
  close: () => void;
}) {
  return (
    <div className="admin-drawer-layer" onMouseDown={close}>
      <motion.aside
        className="admin-drawer"
        initial={{ x: "100%" }}
        animate={{ x: 0 }}
        exit={{ x: "100%" }}
        onMouseDown={(event) => event.stopPropagation()}
      >
        <div className="drawer-head">
          <h2>{title}</h2>
          <button className="icon-btn" onClick={close}>
            <X />
          </button>
        </div>
        {children}
      </motion.aside>
    </div>
  );
}
const relationshipEndpoints: Record<string, [string, string]> = {
  countryId: ["Country", "countries"],
  regionId: ["Region", "regions"],
  locationId: ["Location", "admin/locations"],
  packageId: ["Package", "packages"],
  popupTemplateId: ["Popup template", "admin/popup-templates"],
  packageIds: ["Package access", "packages"],
  serverId: ["Proxy server", "admin/proxy-servers"],
  serverIds: ["Assign proxy servers", "admin/proxy-servers"],
  userId: ["User", "admin/users"],
  subscriptionId: ["Subscription", "admin/subscriptions"],
  roleId: ["Role", "admin/roles"],
  roleName: ["Administrator role", "admin/roles"],
};

function RelationshipField({
  field,
  data,
  setData,
}: {
  field: string;
  data: any;
  setData: (value: any) => void;
}) {
  const [label, endpoint] = relationshipEndpoints[field];
  const [rows, setRows] = useState<any[]>([]);
  const [query, setQuery] = useState("");
  const [open, setOpen] = useState(false);
  const [status, setStatus] = useState("Loading…");
  const countryId = data.countryId;
  const url =
    field === "regionId"
      ? countryId && `regions?countryId=${encodeURIComponent(countryId)}`
      : field === "packageIds"
        ? "packages?includeArchived=true"
        : endpoint;
  useEffect(() => {
    const controller = new AbortController();
    setRows([]);
    setStatus(url ? "Loading…" : "Choose a country first");
    if (!url) return;
    fetch(`${API}/${url}`, { headers: headers(), signal: controller.signal })
      .then(async (response) => {
        if (!response.ok) throw Error();
        const body = await response.json();
        const records = Array.isArray(body) ? body : (body.items ?? []);
        setRows(
          field === "roleName"
            ? records.filter((row: any) =>
                ["ADMIN", "SUPER_ADMIN"].includes(row.name),
              )
            : records,
        );
        setStatus("No matching records");
      })
      .catch(() => {
        if (!controller.signal.aborted) setStatus("Could not load records");
      });
    return () => controller.abort();
  }, [field, url]);
  const display = (row: any) =>
    [
      row.flag?.startsWith("http") ? null : row.flag,
      row.name ?? row.email ?? row.user?.email ?? row.package?.name,
      row.code,
      field === "serverIds" ? row.location?.name : null,
      field === "subscriptionId" ? row.package?.name : null,
    ]
      .filter(Boolean)
      .join(" · ");
  const packageDisplay = (row: any) =>
    [
      row.name,
      row.slug,
      row.monthlyPrice != null
        ? `$${Number(row.monthlyPrice).toFixed(2)}/mo`
        : null,
    ]
      .filter(Boolean)
      .join(" · ");
  const selected = rows.find(
    (row) => (field === "roleName" ? row.name : row.id) === data[field],
  );
  const multiple = Array.isArray(data[field]);
  return (
    <div
      className="admin-field relationship-field"
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget)) setOpen(false);
      }}
      onKeyDown={(event) => {
        if (event.key === "Escape") setOpen(false);
      }}
    >
      <span>{label}</span>
      {field === "serverIds" && (
        <small>
          Selected servers move from their current location. Reassign existing
          servers from Proxy Servers.
        </small>
      )}
      {field === "packageIds" && (
        <small>Select the plans that can use this location.</small>
      )}
      <button
        type="button"
        className="secondary"
        aria-label={label}
        aria-expanded={open}
        onClick={() => {
          setOpen(!open);
          setQuery("");
        }}
      >
        {multiple
          ? `${data[field].length} selected`
          : selected
            ? display(selected)
            : data[field]
              ? `${label} selected`
              : `Choose ${label.toLowerCase()}`}
      </button>
      {open && (
        <div className="relationship-options">
          <input
            className="search"
            autoFocus
            aria-label={`Search ${label.toLowerCase()}`}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
          />
          {field === "packageId" && (
            <button
              type="button"
              onClick={() => {
                setData({ ...data, packageId: "" });
                setOpen(false);
              }}
            >
              No package
            </button>
          )}
          {rows
            .filter((row) =>
              (field === "packageIds" ? packageDisplay(row) : display(row))
                .toLowerCase()
                .includes(query.toLowerCase()),
            )
            .map((row) => (
              <button
                key={row.id}
                type="button"
                aria-pressed={
                  multiple ? data[field].includes(row.id) : undefined
                }
                onClick={() => {
                  if (multiple) {
                    const ids: string[] = data[field];
                    setData({
                      ...data,
                      [field]: ids.includes(row.id)
                        ? ids.filter((id) => id !== row.id)
                        : [...ids, row.id],
                    });
                    return;
                  }
                  const next = {
                    ...data,
                    [field]: field === "roleName" ? row.name : row.id,
                  };
                  if (field === "countryId") {
                    next.regionId = "";
                    if (!next.name) next.name = row.name;
                    next.selectedCountryCode = row.code;
                    if (!next.code && next.city)
                      next.code = locationCode(row.code, next.city);
                  }
                  setData(next);
                  setOpen(false);
                }}
              >
                {multiple && data[field].includes(row.id) ? "✓ " : ""}
                {field === "packageIds" ? packageDisplay(row) : display(row)}
              </button>
            ))}
          {!rows.some((row) =>
            (field === "packageIds" ? packageDisplay(row) : display(row))
              .toLowerCase()
              .includes(query.toLowerCase()),
          ) && <small>{status}</small>}
        </div>
      )}
    </div>
  );
}
function locationCode(countryCode: string, city: string) {
  const prefix = city
    .normalize("NFKD")
    .replace(/[^a-z0-9]/gi, "")
    .slice(0, 3)
    .toUpperCase();
  return prefix ? `${countryCode}-${prefix}` : "";
}
function administratorRole(record: {
  userRoles?: { role: { name: string } }[];
}) {
  const roles = record.userRoles?.map(({ role }) => role.name) ?? [];
  return roles.includes("SUPER_ADMIN")
    ? "SUPER_ADMIN"
    : roles.includes("ADMIN")
      ? "ADMIN"
      : "";
}

function Fields({
  data,
  setData,
  onError,
}: {
  data: any;
  setData: (v: any) => void;
  onError?: (message: string) => void;
}) {
  const labels: Record<string, string> = {
    applicationName: "Application name",
    extensionManifestName: "Manifest name",
    extensionManifestShortName: "Manifest short name",
    extensionManifestDescription: "Manifest description",
    shortName: "Short name",
    lightLogoUrl: "Light mode logo",
    darkLogoUrl: "Dark mode logo",
    monthlyPrice: "Monthly price",
    yearlyPrice: "Annual price",
    bandwidthBytes: "Data allowance (bytes)",
    unlimitedBandwidth: "Unlimited allowance",
    slug: "Package slug",
    currency: "Currency",
    deviceLimit: "Connection limit",
    displayOrder: "Display order",
    popular: "Recommended package",
    stripeProductId: "Stripe product ID",
    stripeMonthlyPriceId: "Stripe monthly price ID",
    stripeYearlyPriceId: "Stripe annual price ID",
    enabled: "Enabled",
    active: "Active status",
    roleName: "Administrator role",
    discountType: "Discount type",
    discountValue: "Discount value",
    maxRedemptions: "Maximum redemptions",
    maxPerCustomer: "Redemptions per customer",
    startsAt: "Start date and time",
    expiresAt: "Expiration date and time",
  };
  const options: Record<string, string[]> = {
    discountType: ["PERCENT", "FIXED"],
    duration: ["ONCE", "REPEATING", "FOREVER"],
    billingCycle: ["monthly", "yearly"],
    currency: ["USD", "EUR", "GBP", "CAD", "AUD"],
    status: ["ACTIVE", "INACTIVE", "ARCHIVED"],
    bannerClickAction: [
      "OPEN_POPUP_TEMPLATE",
      "OPEN_PLAN",
      "OPEN_STRIPE_CHECKOUT",
      "OPEN_EXTERNAL_URL",
      "NO_ACTION",
    ],
  };
  for (const [field, category] of [
    ["timezone", "timeZone"],
    ["defaultCurrency", "currency"],
  ] as const) {
    if (field in data) {
      const intl = Intl as typeof Intl & {
        supportedValuesOf?: (key: string) => string[];
      };
      options[field] = [
        ...new Set([
          "",
          data[field],
          ...(category === "timeZone" ? ["UTC"] : []),
          ...(intl.supportedValuesOf?.(category) ?? []),
        ]),
      ];
    }
  }
  if ("defaultLanguage" in data)
    options.defaultLanguage = [
      ...new Set([
        "",
        data.defaultLanguage,
        "en",
        "es",
        "fr",
        "de",
        "ar",
        "ur",
        "zh",
        "ja",
      ]),
    ];
  return (
    <div className="admin-form-grid">
      {Object.keys(data)
        .filter((key) => key !== "selectedCountryCode")
        .map((k) =>
          relationshipEndpoints[k] ? (
            <RelationshipField
              key={k}
              field={k}
              data={data}
              setData={setData}
            />
          ) : (
            <label className="admin-field" key={k}>
              <span>
                {labels[k] ?? k.replace(/([A-Z])/g, " $1")}{" "}
                {k === "email" || k === "name" || k === "slug" ? (
                  <i>*</i>
                ) : null}
              </span>
              {k === "bandwidthBytes" && (
                <small>
                  Enter bytes; the table displays a readable allowance.
                </small>
              )}
              {k === "stripeMonthlyPriceId" && (
                <small>
                  Leave blank until the matching Stripe price exists.
                </small>
              )}
              {typeof data[k] === "boolean" ? (
                <span className="admin-switch">
                  <input
                    type="checkbox"
                    checked={data[k]}
                    onChange={(e) =>
                      setData({ ...data, [k]: e.target.checked })
                    }
                  />
                  <b />
                </span>
              ) : options[k] ? (
                <select
                  className="search"
                  value={data[k] ?? options[k][0]}
                  onChange={(e) => setData({ ...data, [k]: e.target.value })}
                >
                  {options[k].map((option) => (
                    <option key={option} value={option}>
                      {option ? option.replaceAll("_", " ") : "Select…"}
                    </option>
                  ))}
                </select>
              ) : k === "imageUrl" || k === "icon" ? (
                <>
                  <input
                    type="file"
                    accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml"
                    onChange={(e) => {
                      const file = e.target.files?.[0];
                      if (!file) return;
                      if (file.size > 5 * 1024 * 1024) {
                        onError?.("Image must be 5 MB or smaller");
                        return;
                      }
                      const reader = new FileReader();
                      reader.onload = () =>
                        setData({ ...data, [k]: String(reader.result) });
                      reader.readAsDataURL(file);
                    }}
                  />
                  {data[k] && (
                    <img
                      className="admin-image-preview"
                      src={data[k]}
                      alt={`${k} preview`}
                    />
                  )}
                </>
              ) : /description|content|message|body/i.test(k) ? (
                <textarea
                  className="search"
                  rows={4}
                  value={data[k] ?? ""}
                  onChange={(e) => setData({ ...data, [k]: e.target.value })}
                />
              ) : (
                <input
                  className={`search ${/startsAt|endsAt|scheduledAt|expiresAt/i.test(k) ? "date-time-control" : ""}`}
                  type={
                    /color/i.test(k)
                      ? "color"
                      : /password|secret|key/i.test(k)
                        ? "password"
                        : /startsAt|endsAt|scheduledAt|expiresAt/i.test(k)
                          ? "datetime-local"
                          : /cooldownMinutes|priority|maxRedemptions|maxPerCustomer|discountValue|bandwidthBytes|deviceLimit|displayOrder/i.test(
                                k,
                              )
                            ? "number"
                            : "text"
                  }
                  min={
                    /cooldownMinutes|priority|maxRedemptions|maxPerCustomer|discountValue|bandwidthBytes|deviceLimit|displayOrder/i.test(
                      k,
                    )
                      ? "0"
                      : undefined
                  }
                  value={data[k] ?? ""}
                  placeholder={
                    k === "code" && data.selectedCountryCode
                      ? locationCode(data.selectedCountryCode, data.city ?? "")
                      : undefined
                  }
                  onChange={(e) => setData({ ...data, [k]: e.target.value })}
                />
              )}
            </label>
          ),
        )}
    </div>
  );
}
function downloadCsv(name: string, columns: string[], rows: any[]) {
  const escape = (value: unknown) =>
    `"${String(value ?? "").replaceAll('"', '""')}"`;
  const csv = [
    columns.map(escape).join(","),
    ...rows.map((row) =>
      columns.map((column) => escape(row[column])).join(","),
    ),
  ].join("\\n");
  const blob = new Blob([csv], { type: "text/csv;charset=utf-8" });
  const url = URL.createObjectURL(blob);
  const anchor = document.createElement("a");
  anchor.href = url;
  anchor.download = `${name.toLowerCase().replaceAll(/[^a-z0-9]+/g, "-")}.csv`;
  anchor.click();
  URL.revokeObjectURL(url);
}
function columnLabel(value: string) {
  const labels: Record<string, string> = {
    emailVerifiedAt: "Email verification",
    bandwidthBytes: "Data allowance",
    monthlyPrice: "Monthly price",
    yearlyPrice: "Annual price",
    displayOrder: "Display order",
    createdAt: "Created",
    updatedAt: "Updated",
    currentPeriodEnd: "Renewal date",
  };
  return (
    labels[value] ??
    value
      .replace(/([A-Z])/g, " $1")
      .replace(/^./, (letter) => letter.toUpperCase())
  );
}
function formatTableValue(column: string, value: unknown) {
  if (value === null || value === undefined || value === "") return "—";
  if (Array.isArray(value)) return value.length ? `${value.length} items` : "—";
  if (typeof value === "object") return "Configured";
  if (typeof value === "boolean")
    return (
      <span className={`table-status ${value ? "on" : "off"}`}>
        {value ? "Active" : "Inactive"}
      </span>
    );
  if (/^(status|state|accountStatus|subscriptionStatus)$/i.test(column)) {
    const normalized = String(value).toUpperCase();
    const positive = [
      "ACTIVE",
      "ENABLED",
      "SUCCEEDED",
      "PAID",
      "RESOLVED",
      "TRIALING",
    ].includes(normalized);
    const negative = [
      "INACTIVE",
      "DISABLED",
      "FAILED",
      "CANCELED",
      "CANCELLED",
      "OFFLINE",
      "SUSPENDED",
    ].includes(normalized);
    return (
      <span
        className={`table-status ${positive ? "on" : negative ? "off" : "neutral"}`}
      >
        {String(value).replaceAll("_", " ")}
      </span>
    );
  }
  if (
    /At$|Date$/.test(column) &&
    !Number.isNaN(new Date(String(value)).getTime())
  )
    return new Date(String(value)).toLocaleDateString();
  if (/bandwidthBytes/i.test(column)) {
    const bytes = Number(value);
    if (Number.isFinite(bytes) && bytes > 0) {
      const units = ["B", "KB", "MB", "GB", "TB"];
      const index = Math.min(
        units.length - 1,
        Math.floor(Math.log(bytes) / Math.log(1024)),
      );
      return `${(bytes / 1024 ** index).toFixed(index ? 1 : 0)} ${units[index]}`;
    }
  }
  if (
    /Price|Amount|Revenue/i.test(column) &&
    /^-?\d+(\.\d+)?$/.test(String(value))
  )
    return `$${Number(value).toFixed(2)}`;
  return String(value);
}
function Crud({
  kind,
  endpoint,
  title,
  description,
  fields,
  columns,
  duplicate = false,
  hideCampaignTabs = false,
  campaignInitialTab = "overview",
}: {
  kind: string;
  endpoint: string;
  title: string;
  description: string;
  fields: any;
  columns: string[];
  duplicate?: boolean;
  hideCampaignTabs?: boolean;
  campaignInitialTab?: "overview" | "banners" | "popups";
}) {
  const [rows, setRows] = useState<any[]>([]),
    [query, setQuery] = useState(""),
    [form, setForm] = useState(fields),
    [editing, setEditing] = useState<any>(),
    [saveError, setSaveError] = useState(""),
    [savingRecord, setSavingRecord] = useState(false),
    [view, setView] = useState<any>(),
    [deleting, setDeleting] = useState<any>(),
    [selectedIds, setSelectedIds] = useState<string[]>([]),
    [statusFilter, setStatusFilter] = useState("ALL"),
    [currentPage, setCurrentPage] = useState(1),
    [sortKey, setSortKey] = useState(columns[0] ?? ""),
    [sortAscending, setSortAscending] = useState(true),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [loading, setLoading] = useState(true),
    [campaignTab, setCampaignTab] = useState<"overview" | "banners" | "popups">(
      campaignInitialTab,
    ),
    [campaignAnalytics, setCampaignAnalytics] = useState({
      impressions: 0,
      clicks: 0,
      dismissals: 0,
      checkoutStarts: 0,
      successfulPurchases: 0,
      attributedRevenue: 0,
    });
  const load = useCallback(async () => {
    setLoading(true);
    try {
      const r = await adminFetch(
        `${API}/${endpoint}${endpoint === "packages" ? "?includeArchived=true" : ""}`,
        { headers: headers() },
      );
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Unable to load records");
      const nextRows = b.items ?? b;
      setRows(nextRows);
      if (kind === "campaign" && Array.isArray(nextRows)) {
        const analytics = await Promise.all(
          nextRows.slice(0, 50).map(async (row: any) => {
            const response = await fetch(
              `${API}/admin/campaigns/${row.id}/analytics`,
              { headers: headers() },
            );
            return response.ok ? response.json() : null;
          }),
        );
        setCampaignAnalytics(
          analytics.filter(Boolean).reduce(
            (sum: any, item: any) => ({
              impressions: sum.impressions + (item.impressions ?? 0),
              clicks: sum.clicks + (item.clicks ?? 0),
              dismissals: sum.dismissals + (item.dismissals ?? 0),
              checkoutStarts: sum.checkoutStarts + (item.checkoutStarts ?? 0),
              successfulPurchases:
                sum.successfulPurchases + (item.successfulPurchases ?? 0),
              attributedRevenue:
                sum.attributedRevenue + (item.attributedRevenue ?? 0),
            }),
            {
              impressions: 0,
              clicks: 0,
              dismissals: 0,
              checkoutStarts: 0,
              successfulPurchases: 0,
              attributedRevenue: 0,
            },
          ),
        );
      }
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to load records",
      });
    } finally {
      setLoading(false);
    }
  }, [endpoint, kind]);
  useEffect(() => {
    void load();
  }, [load]);
  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (savingRecord) return;
    setSavingRecord(true);
    setSaveError("");
    try {
      const { selectedCountryCode, ...body } = form;
      if (
        editing.id &&
        kind === "administrator" &&
        (!body.roleName || body.roleName === administratorRole(editing))
      ) {
        delete body.roleName;
      }
      if (kind === "location") {
        if (!body.countryId) throw Error("Country: choose a country");
        if (!body.regionId) throw Error("Region: choose a region");
        if (!body.name.trim())
          throw Error("Location name: enter a display name");
        if (!body.city.trim()) throw Error("City: enter a city");
        body.code =
          body.code.trim().toUpperCase() ||
          locationCode(
            selectedCountryCode ?? editing.country?.code ?? "",
            body.city,
          );
        if (!body.code) throw Error("Code: enter a location code");
      }
      for (const k of ["bandwidthBytes", "deviceLimit", "displayOrder"]) {
        if (!(k in body)) continue;
        body[k] = body[k] === "" ? null : Number(body[k]);
        if (body[k] !== null && (!Number.isSafeInteger(body[k]) || body[k] < 0))
          throw Error(`${columnLabel(k)} must be a non-negative whole number`);
        if (k === "displayOrder" && body[k] === null) delete body[k];
      }
      for (const k of ["monthlyPrice", "yearlyPrice", "port", "capacity"])
        if (k in body) (body as any)[k] = Number((body as any)[k]);
      if (kind === "campaign") {
        for (const k of ["cooldownMinutes", "priority"]) {
          if (!(k in body)) continue;
          body[k] = body[k] === "" ? 0 : Number(body[k]);
          if (!Number.isSafeInteger(body[k]) || body[k] < 0)
            throw Error(
              `${columnLabel(k)} must be a non-negative whole number`,
            );
        }
        for (const k of ["dismissible", "countdownEnabled", "active"])
          if (k in body) body[k] = String(body[k]) === "true";
        for (const k of [
          "imageUrl",
          "icon",
          "packageId",
          "couponCode",
          "subtitle",
          "endsAt",
        ])
          if (body[k] === "") body[k] = undefined;
      }
      for (const k of ["enabled", "internal"])
        if (k in body) (body as any)[k] = String((body as any)[k]) === "true";
      const r = await adminFetch(
          `${API}/${endpoint}${editing.id ? `/${editing.id}` : ""}`,
          {
            method: editing.id ? "PUT" : "POST",
            headers: { ...headers(), "Content-Type": "application/json" },
            body: JSON.stringify(body),
          },
        ),
        b = await r.json().catch(() => ({}));
      if (!r.ok)
        throw Error(
          Array.isArray(b.message)
            ? b.message.join(". ")
            : (b.message ?? "Save failed"),
        );
      setNotice({
        kind: "success",
        text: `${kind} ${editing.id ? "updated" : "created"} successfully`,
      });
      setEditing(null);
      await load();
    } catch (e) {
      const message = e instanceof Error ? e.message : "Save failed";
      setSaveError(message);
      setNotice({ kind: "error", text: message });
    } finally {
      setSavingRecord(false);
    }
  };
  const remove = async () => {
    try {
      const r = await adminFetch(`${API}/${endpoint}/${deleting.id}`, {
        method: "DELETE",
        headers: headers(),
      });
      if (!r.ok) {
        const body = await r.json().catch(() => ({}));
        throw Error(body.message ?? "Delete failed");
      }
      setDeleting(null);
      setNotice({ kind: "success", text: `${kind} deleted successfully` });
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Delete failed",
      });
    }
  };
  const removeSelected = async () => {
    const ids = [...selectedIds];
    if (!ids.length) return;
    if (!(await confirmWithDialog(`Delete ${ids.length} selected ${kind} record${ids.length === 1 ? "" : "s"}?`, "Delete selected records?")))
      return;
    let failed = 0;
    for (const id of ids) {
      const response = await adminFetch(`${API}/${endpoint}/${id}`, {
        method: "DELETE",
        headers: headers(),
      });
      if (!response.ok) failed += 1;
    }
    setSelectedIds([]);
    setNotice({
      kind: failed ? "error" : "success",
      text: failed
        ? `${ids.length - failed} deleted; ${failed} failed`
        : `${ids.length} records deleted successfully`,
    });
    await load();
  };
  const importCsv = async (file: File) => {
    try {
      if (file.size > 20 * 1024 * 1024)
        throw Error("CSV files must be 20 MB or smaller for browser import");
      const text = await file.text();
      const lines = text.split(/\\r?\\n/).filter(Boolean);
      if (lines.length < 2)
        throw Error("CSV must include a header and at least one record");
      const parse = (line: string) => {
        const values: string[] = [];
        let value = "",
          quoted = false;
        for (let index = 0; index < line.length; index += 1) {
          const char = line[index];
          if (char === '"' && line[index + 1] === '"' && quoted) {
            value += '"';
            index += 1;
            continue;
          }
          if (char === '"') {
            quoted = !quoted;
            continue;
          }
          if (char === "," && !quoted) {
            values.push(value.trim());
            value = "";
            continue;
          }
          value += char;
        }
        values.push(value.trim());
        return values;
      };
      const headersRow = parse(lines[0]);
      const allowed = new Set(Object.keys(fields));
      const mapped = headersRow
        .map((key) => key.trim())
        .filter((key) => allowed.has(key));
      if (!mapped.length) throw Error("No CSV columns match this module");
      const previewRows = lines.slice(1, 6).map(parse);
      const preview = previewRows
        .map((row) => row.slice(0, headersRow.length).join(" | "))
        .join("\n");
      if (!(await confirmWithDialog(`Import ${lines.length - 1} ${kind} record${lines.length === 2 ? "" : "s"}? Mapped columns: ${mapped.join(", ")}. Preview: ${preview}`, "Confirm import")))
        return;
      let success = 0;
      let failed = 0;
      const failures: string[][] = [];
      for (let index = 1; index < lines.length; index += 1) {
        if ((index - 1) % 25 === 0 && index > 1)
          await new Promise<void>((resolve) => window.setTimeout(resolve, 0));
        const values = parse(lines[index]);
        const body: any = {};
        headersRow.forEach((key, column) => {
          if (allowed.has(key)) body[key] = values[column] ?? "";
        });
        try {
          const response = await adminFetch(`${API}/${endpoint}`, {
            method: "POST",
            headers: { ...headers(), "Content-Type": "application/json" },
            body: JSON.stringify(body),
          });
          if (!response.ok) {
            failed += 1;
            failures.push([...values, `HTTP ${response.status}`]);
          } else success += 1;
        } catch {
          failed += 1;
          failures.push([...values, "Network error"]);
        }
      }
      setNotice({
        kind: failed ? "error" : "success",
        text: `Imported ${success} ${kind} record${success === 1 ? "" : "s"}${failed ? `; ${failed} failed` : ""}`,
      });
      if (failures.length)
        downloadCsv(
          `${title}-import-errors`,
          [...headersRow, "error"],
          failures.map((row) =>
            Object.fromEntries(
              [...headersRow, "error"].map((key, index) => [
                key,
                row[index] ?? "",
              ]),
            ),
          ),
        );
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "CSV import failed",
      });
    }
  };
  const edit = (r: any) => {
    setSaveError("");
    setEditing(r);
    setForm(
      Object.fromEntries(
        Object.keys(fields).map((key) => {
          if (key === "packageIds")
            return [
              key,
              (r.packages ?? []).map((entry: any) => entry.packageId),
            ];
          if (key === "serverIds") return [key, []];
          if (key === "roleName") return [key, administratorRole(r)];
          return [key, r[key] ?? ""];
        }),
      ),
    );
  };
  const statusField = rows.some((row) => "active" in row)
    ? "active"
    : rows.some((row) => "enabled" in row)
      ? "enabled"
      : rows.some((row) => "status" in row)
        ? "status"
        : null;
  const campaignRows =
    kind === "campaign" && campaignTab !== "overview"
      ? rows.filter((row) =>
          campaignTab === "banners"
            ? String(row.placement ?? "")
                .toUpperCase()
                .includes("BANNER")
            : String(row.placement ?? "")
                .toUpperCase()
                .includes("POPUP"),
        )
      : rows;
  const filtered = campaignRows.filter((r) => {
    const matchesQuery = JSON.stringify(r)
      .toLowerCase()
      .includes(query.toLowerCase());
    if (!statusField || statusFilter === "ALL") return matchesQuery;
    const value = String(r[statusField] ?? "").toUpperCase();
    return matchesQuery && value === statusFilter;
  });
  const sorted = [...filtered].sort((left, right) => {
    const a = String(left[sortKey] ?? "").toLowerCase();
    const b = String(right[sortKey] ?? "").toLowerCase();
    const result = a.localeCompare(b, undefined, { numeric: true });
    return sortAscending ? result : -result;
  });
  const pageSize = 25;
  const totalPages = Math.max(1, Math.ceil(sorted.length / pageSize));
  const visibleRows = sorted.slice(
    (currentPage - 1) * pageSize,
    currentPage * pageSize,
  );
  useEffect(() => {
    setCurrentPage(1);
    setSelectedIds([]);
  }, [query, endpoint]);
  return (
    <>
      <Notice n={notice} close={() => setNotice(null)} />
      <Confirm
        row={deleting}
        cancel={() => setDeleting(null)}
        confirm={() => void remove()}
      />
      <div className="toolbar">
        <div>
          <h2>{title}</h2>
          <p>{description}</p>
        </div>
        <button
          className="primary"
          onClick={() => {
            setForm(fields);
            setSaveError("");
            setEditing({});
          }}
        >
          <Plus size={16} /> Create {kind}
        </button>
      </div>
      {kind === "campaign" && !hideCampaignTabs && (
        <div
          className="campaign-tabs"
          role="tablist"
          aria-label="Campaign types"
        >
          {(["overview", "banners", "popups"] as const).map((tab) => (
            <button
              key={tab}
              type="button"
              className={campaignTab === tab ? "active" : ""}
              onClick={() => setCampaignTab(tab)}
              role="tab"
              aria-selected={campaignTab === tab}
            >
              {tab[0].toUpperCase() + tab.slice(1)}
            </button>
          ))}
        </div>
      )}
      {kind === "campaign" && (
        <div className="admin-grid dashboard-metrics campaign-analytics">
          {Object.entries(campaignAnalytics).map(([label, value]) => (
            <div className="stat" key={label}>
              <span>{label.replace(/([A-Z])/g, " $1")}</span>
              <strong>{String(value)}</strong>
            </div>
          ))}
        </div>
      )}
      <div className="admin-card table-card">
        <div className="table-toolbar">
          <input
            className="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={`Search ${title.toLowerCase()}…`}
          />
          {statusField && (
            <select
              className="search status-filter"
              value={statusFilter}
              onChange={(event) => {
                setStatusFilter(event.target.value);
                setSelectedIds([]);
                setCurrentPage(1);
              }}
              aria-label="Filter records by status"
            >
              <option value="ALL">All statuses</option>
              <option value="TRUE">Enabled / active</option>
              <option value="FALSE">Disabled / inactive</option>
              {statusField === "status" &&
                [
                  ...new Set(
                    rows.map((row) => String(row.status ?? "").toUpperCase()),
                  ),
                ]
                  .filter(
                    (value) => value && value !== "TRUE" && value !== "FALSE",
                  )
                  .map((value) => (
                    <option key={value} value={value}>
                      {value}
                    </option>
                  ))}
            </select>
          )}
          <button className="secondary" onClick={() => void load()}>
            Refresh
          </button>
          <button
            className="secondary"
            onClick={() => downloadCsv(title, columns, filtered)}
          >
            Export CSV
          </button>
          <label className="secondary csv-import">
            Import CSV
            <input
              type="file"
              accept=".csv,text/csv"
              hidden
              onChange={(e) => {
                const file = e.target.files?.[0];
                if (file) void importCsv(file);
                e.currentTarget.value = "";
              }}
            />
          </label>
          <span className="muted">{filtered.length} records</span>
          {selectedIds.length > 0 && (
            <button
              className="danger compact"
              onClick={() => void removeSelected()}
            >
              Delete selected ({selectedIds.length})
            </button>
          )}
        </div>
        {loading ? (
          <p>Loading records…</p>
        ) : (
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>
                    <input
                      type="checkbox"
                      aria-label="Select all visible records"
                      checked={
                        visibleRows.length > 0 &&
                        visibleRows.every((row) => selectedIds.includes(row.id))
                      }
                      onChange={(event) => {
                        const ids = visibleRows.map((row) => row.id);
                        setSelectedIds((current) =>
                          event.target.checked
                            ? [...new Set([...current, ...ids])]
                            : current.filter((id) => !ids.includes(id)),
                        );
                      }}
                    />
                  </th>
                  {columns.map((c) => (
                    <th key={c}>
                      <button
                        className="table-sort"
                        onClick={() => {
                          if (sortKey === c)
                            setSortAscending((value) => !value);
                          else {
                            setSortKey(c);
                            setSortAscending(true);
                          }
                          setCurrentPage(1);
                        }}
                      >
                        {columnLabel(c)}{" "}
                        {sortKey === c ? (sortAscending ? "↑" : "↓") : "↕"}
                      </button>
                    </th>
                  ))}
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {visibleRows.map((r) => (
                  <tr key={r.id}>
                    <td>
                      <input
                        type="checkbox"
                        aria-label={`Select ${kind}`}
                        checked={selectedIds.includes(r.id)}
                        onChange={(event) =>
                          setSelectedIds((current) =>
                            event.target.checked
                              ? [...current, r.id]
                              : current.filter((id) => id !== r.id),
                          )
                        }
                      />
                    </td>
                    {columns.map((c) => (
                      <td key={c}>{formatTableValue(c, r[c])}</td>
                    ))}
                    <td>
                      <Actions
                        view={() => setView(r)}
                        edit={() => edit(r)}
                        del={() => setDeleting(r)}
                        duplicate={
                          duplicate
                            ? async () => {
                                const q = await fetch(
                                  `${API}/packages/${r.id}/duplicate`,
                                  { method: "POST", headers: headers() },
                                );
                                if (q.ok) {
                                  setNotice({
                                    kind: "success",
                                    text: "Package duplicated successfully",
                                  });
                                  await load();
                                }
                              }
                            : undefined
                        }
                      />
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
            {!rows.length && (
              <div className="empty-state">
                No records found. Use Create record to add the first entry.
              </div>
            )}
            {filtered.length > 0 && (
              <div className="pagination-controls">
                <span className="muted">
                  Page {currentPage} of {totalPages} · {filtered.length} records
                </span>
                <div>
                  <button
                    className="secondary compact"
                    disabled={currentPage <= 1}
                    onClick={() =>
                      setCurrentPage((page) => Math.max(1, page - 1))
                    }
                  >
                    Previous
                  </button>
                  <button
                    className="secondary compact"
                    disabled={currentPage >= totalPages}
                    onClick={() =>
                      setCurrentPage((page) => Math.min(totalPages, page + 1))
                    }
                  >
                    Next
                  </button>
                </div>
              </div>
            )}
          </div>
        )}
      </div>
      {view && (
        <Drawer title={`${kind} details`} close={() => setView(null)}>
          {kind === "ticket" && (
            <TicketReply
              ticket={view}
              done={() => {
                setNotice({ kind: "success", text: "Reply sent successfully" });
                setView(null);
                void load();
              }}
            />
          )}
          <div className="detail-list">
            {Object.entries(view)
              .filter(
                ([k]) =>
                  !["passwordEncrypted", "metadata", "payload"].includes(k),
              )
              .map(([k, v]) => (
                <div className="detail-row" key={k}>
                  <span>{columnLabel(k)}</span>
                  <b>{formatTableValue(k, v)}</b>
                </div>
              ))}
          </div>
          {kind === "campaign" && (
            <div className="campaign-preview-grid">
              {["light", "dark"].map((theme) => {
                const dark = theme === "dark";
                const legacyLightPalette =
                  !dark &&
                  String(view.lightBackgroundColor ?? "").toLowerCase() ===
                    "#1b304d" &&
                  String(view.lightTextColor ?? "").toLowerCase() === "#14243a";
                return (
                  <div
                    className="campaign-preview"
                    key={theme}
                    style={{
                      background: dark
                        ? view.darkBackgroundColor || "#1b3557"
                        : legacyLightPalette
                          ? "#eaf2ff"
                          : view.lightBackgroundColor || "#eef4fb",
                      color: dark
                        ? view.darkTextColor || "#fff"
                        : view.lightTextColor || "#10233d",
                    }}
                  >
                    <small>{theme.toUpperCase()} PREVIEW</small>
                    {view.imageUrl || view.icon ? (
                      /^(data:image\/|https?:\/\/|\/)/i.test(
                        String(view.imageUrl || view.icon),
                      ) ? (
                        <img src={view.imageUrl || view.icon} alt="" />
                      ) : (
                        <span className="campaign-icon-text">{view.icon}</span>
                      )
                    ) : null}
                    <strong>{view.publicTitle || "Campaign title"}</strong>
                    <span>
                      {view.subtitle ||
                        view.description ||
                        "Campaign description"}
                    </span>
                    <button type="button">
                      {view.ctaLabel || "View offer"}
                    </button>
                  </div>
                );
              })}
            </div>
          )}
          {kind === "package" && (
            <div className="package-preview">
              <div className="package-preview-head">
                <span className="auth-kicker">CUSTOMER-FACING PREVIEW</span>
                {view.popular && (
                  <span className="status-badge success">Recommended</span>
                )}
              </div>
              <h3>{view.name || "Package name"}</h3>
              <p className="muted">
                {view.description || "Package description"}
              </p>
              <strong className="package-preview-price">
                {view.currency || "USD"} {view.monthlyPrice ?? "0.00"}
                <small>/ month</small>
              </strong>
              <div className="package-preview-meta">
                <span>
                  {view.unlimitedBandwidth
                    ? "Unlimited data"
                    : `${formatTableValue("bandwidthBytes", view.bandwidthBytes)} allowance`}
                </span>
                <span>
                  {view.deviceLimit
                    ? `${view.deviceLimit} connections`
                    : "Standard connections"}
                </span>
              </div>
            </div>
          )}
        </Drawer>
      )}
      {editing && (
        <Drawer
          title={editing.id ? `Edit ${kind}` : `Create ${kind}`}
          close={() => {
            if (!savingRecord) setEditing(null);
          }}
        >
          <form onSubmit={save} aria-busy={savingRecord}>
            <Fields data={form} setData={setForm} onError={setSaveError} />
            {saveError && (
              <p role="alert" className="danger-text">
                {saveError}
              </p>
            )}
            <button className="primary drawer-save" disabled={savingRecord}>
              {savingRecord
                ? "Saving…"
                : editing.id
                  ? "Save changes"
                  : "Create record"}
            </button>
          </form>
        </Drawer>
      )}
    </>
  );
}
function Settings({ title, keys }: { title: string; keys: string[] }) {
  const keySignature = keys.join("|");
  const [data, setData] = useState<any>({}),
    [original, setOriginal] = useState<any>({}),
    [ready, setReady] = useState(false),
    [saving, setSaving] = useState(false),
    [notice, setNotice] = useState<NoticeType | null>(null);
  useEffect(() => {
    fetch(`${API}/admin/settings`, { headers: headers() })
      .then(async (r) => {
        if (!r.ok)
          throw Error(`Settings could not be loaded (HTTP ${r.status}).`);
        return r.json();
      })
      .then((a) => {
        const next: any = Object.fromEntries(keys.map((key) => [key, ""]));
        for (const row of a.filter((x: any) =>
          keySignature.split("|").includes(x.key),
        ))
          next[row.key] = row.value === "••••••••" ? "" : row.value;
        for (const key of [
          "registrationEnabled",
          "guestAccessEnabled",
          "emailVerificationRequired",
          "passwordResetEnabled",
          "maintenanceMode",
        ]) {
          if (key in next)
            next[key] = next[key] === true || next[key] === "true";
        }
        setData(next);
        setOriginal(next);
        setReady(true);
      })
      .catch(() =>
        setNotice({ kind: "error", text: "Unable to load settings" }),
      );
  }, [keySignature]); // eslint-disable-line react-hooks/exhaustive-deps
  const save = async (e: FormEvent) => {
    e.preventDefault();
    if (!ready || saving) return;
    const settings = Object.entries(data)
      .filter(([key, value]) => value !== original[key])
      .map(([key, value]) => ({ key, value }));
    if (!settings.length) return;
    setSaving(true);
    try {
      const r = await fetch(`${API}/admin/settings/batch`, {
        method: "POST",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: JSON.stringify({ settings }),
      });
      const body = await r.json().catch(() => ({}));
      if (!r.ok)
        throw Error(
          Array.isArray(body.message)
            ? body.message.join(". ")
            : (body.message ?? `Settings request failed (HTTP ${r.status}).`),
        );
      setOriginal(data);
      setNotice({ kind: "success", text: "Settings saved successfully" });
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Settings could not be saved.",
      });
    } finally {
      setSaving(false);
    }
  };
  return (
    <>
      <Notice n={notice} close={() => setNotice(null)} />
      <form className="admin-card" onSubmit={save}>
        <div className="toolbar">
          <div>
            <h2>{title}</h2>
            <p>Persistent administrator-controlled settings.</p>
          </div>
          <button className="primary" disabled={!ready || saving}>
            {saving ? "Saving…" : "Save changes"}
          </button>
        </div>
        {"extensionManifestName" in data && (
          <div className="settings-group">Manifest details</div>
        )}
        <Fields data={data} setData={setData} />
      </form>
    </>
  );
}
function UsagePage() {
  const [data, setData] = useState<any>({ records: [], totals: {} });
  const [error, setError] = useState("");
  const [loading, setLoading] = useState(true);
  const load = useCallback(() => {
    setLoading(true);
    fetch(`${API}/admin/usage`, { headers: headers() })
      .then(async (r) => {
        const body = await r.json();
        if (!r.ok) throw Error(body.message ?? "Unable to load usage");
        return body;
      })
      .then(setData)
      .catch((e) =>
        setError(e instanceof Error ? e.message : "Unable to load usage"),
      )
      .finally(() => setLoading(false));
  }, []);
  useEffect(load, [load]);
  const bytes = (value: string | number | bigint | undefined) => {
    const n = Number(value ?? 0);
    if (!n) return "0 B";
    const units = ["B", "KB", "MB", "GB", "TB"];
    const index = Math.min(
      Math.floor(Math.log(n) / Math.log(1024)),
      units.length - 1,
    );
    return `${(n / 1024 ** index).toFixed(index ? 1 : 0)} ${units[index]}`;
  };
  const records = Array.isArray(data.records) ? data.records : [];
  return (
    <div className="resource-page">
      <div className="toolbar">
        <div>
          <h2>Usage &amp; Analytics</h2>
          <p>
            Recorded gateway telemetry from MySQL. No synthetic traffic is
            shown.
          </p>
        </div>
        <button className="secondary" onClick={load}>
          Refresh
        </button>
      </div>
      {loading ? (
        <div className="admin-card empty-state">Loading telemetry…</div>
      ) : error ? (
        <div className="admin-card empty-state error-state">{error}</div>
      ) : (
        <>
          <div className="stats-grid">
            <div className="stat-card">
              <span>Download</span>
              <strong>{bytes(data.totals?.downloadBytes)}</strong>
            </div>
            <div className="stat-card">
              <span>Upload</span>
              <strong>{bytes(data.totals?.uploadBytes)}</strong>
            </div>
            <div className="stat-card">
              <span>Recorded periods</span>
              <strong>{data.totals?.periods ?? 0}</strong>
            </div>
          </div>
          <div className="admin-card table-card">
            {records.length ? (
              <div className="admin-table-wrap">
                <table className="admin-table">
                  <thead>
                    <tr>
                      <th>Period</th>
                      <th>User</th>
                      <th>Download</th>
                      <th>Upload</th>
                    </tr>
                  </thead>
                  <tbody>
                    {records.map((row: any, i: number) => (
                      <tr key={row.id ?? i}>
                        <td>
                          {row.periodStart
                            ? new Date(row.periodStart).toLocaleString()
                            : "—"}
                        </td>
                        <td>{row.userId ?? "—"}</td>
                        <td>{bytes(row.downloadBytes)}</td>
                        <td>{bytes(row.uploadBytes)}</td>
                      </tr>
                    ))}
                  </tbody>
                </table>
              </div>
            ) : (
              <div className="empty-state">
                No gateway telemetry has been recorded yet.
              </div>
            )}
          </div>
        </>
      )}
    </div>
  );
}
async function runSmtpAction(
  path: string,
  values: Record<string, string>,
  setNotice: (notice: NoticeType) => void,
) {
  try {
    const response = await fetch(`${API}/admin/email/${path}`, {
      method: "POST",
      headers: { ...headers(), "Content-Type": "application/json" },
      body:
        path === "send-test"
          ? JSON.stringify({
              recipientEmail: values.testRecipientEmail,
              subject: values.testSubject,
              message: values.testMessage,
            })
          : undefined,
    });
    const body = await response.json();
    if (!response.ok) throw Error(body.message ?? "SMTP operation failed");
    setNotice({
      kind: "success",
      text:
        path === "send-test"
          ? "Test email sent successfully"
          : "SMTP connection verified",
    });
  } catch (e) {
    setNotice({
      kind: "error",
      text: e instanceof Error ? e.message : "SMTP operation failed",
    });
  }
}
function PaymentsPage() {
  const [values, setValues] = useState<Record<string, string>>({}),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [saving, setSaving] = useState(false),
    [testing, setTesting] = useState(false);
  const fields = [
    "stripeEnabled",
    "stripeMode",
    "testPublishableKey",
    "testSecretKey",
    "testWebhookSecret",
    "livePublishableKey",
    "liveSecretKey",
    "liveWebhookSecret",
    "defaultCurrency",
    "checkoutSuccessUrl",
    "checkoutCancelUrl",
    "billingPortalUrl",
    "webhookEndpoint",
  ];
  useEffect(() => {
    fetch(`${API}/admin/settings`, { headers: headers() })
      .then((r) => r.json())
      .then((rows) => {
        const next = Object.fromEntries(fields.map((key) => [key, ""]));
        for (const row of rows.filter((x: any) =>
          x.key.startsWith("Payments."),
        ))
          next[row.key.slice(9)] =
            row.value === "••••••••" ? "" : String(row.value ?? "");
        setValues(next);
      })
      .catch(() =>
        setNotice({ kind: "error", text: "Unable to load payment settings" }),
      );
  }, []); // eslint-disable-line react-hooks/exhaustive-deps
  const update = (key: string, value: string) =>
    setValues((current) => ({ ...current, [key]: value }));
  const save = async () => {
    setSaving(true);
    try {
      const response = await fetch(`${API}/admin/settings/batch`, {
        method: "POST",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: JSON.stringify({
          settings: Object.entries(values).map(([key, value]) => ({
            key: `Payments.${key}`,
            value,
          })),
        }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok)
        throw Error(
          Array.isArray(body.message)
            ? body.message.join(", ")
            : body.message || "Unable to save payment settings",
        );
      setNotice({ kind: "success", text: "Payment settings saved" });
    } catch (error) {
      setNotice({
        kind: "error",
        text:
          error instanceof Error
            ? error.message
            : "Unable to save payment settings",
      });
    } finally {
      setSaving(false);
    }
  };
  const input = (key: string, label: string, secret = false) => (
    <label className="payment-field">
      <span>{label}</span>
      <input
        className="search"
        type={
          secret
            ? "password"
            : key.toLowerCase().includes("url")
              ? "url"
              : "text"
        }
        value={values[key] ?? ""}
        placeholder={
          secret && !values[key] ? "Stored securely — enter to replace" : ""
        }
        onChange={(e) => update(key, e.target.value)}
      />
    </label>
  );
  const test = async () => {
    setTesting(true);
    try {
      const response = await fetch(`${API}/admin/settings/stripe/test`, {
        method: "POST",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: JSON.stringify({
          mode: values.stripeMode === "live" ? "live" : "test",
        }),
      });
      const body = await response.json().catch(() => ({}));
      if (!response.ok)
        throw Error(body.message || "Stripe connection test failed");
      setNotice({ kind: "success", text: `Stripe connected (${body.mode})` });
    } catch (error) {
      setNotice({
        kind: "error",
        text:
          error instanceof Error
            ? error.message
            : "Stripe connection test failed",
      });
    } finally {
      setTesting(false);
    }
  };
  return (
    <div className="resource-page payments-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar payments-toolbar">
        <div>
          <h2>Payments</h2>
          <p>
            Configure Stripe payment processing, checkout and subscriptions.
          </p>
        </div>
        <div className="toolbar-actions">
          <button
            className="secondary"
            type="button"
            onClick={() => void test()}
          >
            {testing ? "Testing…" : "Test Connection"}
          </button>
          <button className="primary" type="button" onClick={() => void save()}>
            {saving ? "Saving…" : "Save Settings"}
          </button>
        </div>
      </div>
      <section className="admin-card stripe-overview">
        <div className="stripe-heading">
          <div>
            <strong className="stripe-wordmark">stripe</strong>
            <div>
              <h3>Stripe Integration</h3>
              <p>Accept payments and manage subscriptions with Stripe.</p>
            </div>
          </div>
          <span
            className={`table-status ${values.stripeEnabled === "true" ? "on" : "neutral"}`}
          >
            {values.stripeEnabled === "true" ? "Configured" : "Not configured"}
          </span>
        </div>
        <div className="stripe-overview-grid">
          <label>
            <b>Enable Stripe</b>
            <span>Allow payments via Stripe</span>
            <span className="admin-switch">
              <input
                type="checkbox"
                checked={values.stripeEnabled === "true"}
                onChange={(e) =>
                  update("stripeEnabled", String(e.target.checked))
                }
              />
              <b />
            </span>
          </label>
          <label>
            <b>Mode</b>
            <span className="mode-switch">
              <button
                type="button"
                className={values.stripeMode !== "live" ? "active" : ""}
                onClick={() => update("stripeMode", "test")}
              >
                Test (Sandbox)
              </button>
              <button
                type="button"
                className={values.stripeMode === "live" ? "active" : ""}
                onClick={() => update("stripeMode", "live")}
              >
                Live (Production)
              </button>
            </span>
          </label>
          <label>
            <b>Connection status</b>
            <span className="connection-muted">Not tested</span>
          </label>
        </div>
      </section>
      <div className="payments-grid">
        <div>
          <section className="admin-card payment-card">
            <h3>
              ⚗ Test Environment <small>Sandbox credentials</small>
            </h3>
            {input("testPublishableKey", "Test Publishable Key")}
            {input("testSecretKey", "Test Secret Key", true)}
            {input("testWebhookSecret", "Test Webhook Signing Secret", true)}
          </section>
          <section className="admin-card payment-card">
            <h3>
              🚀 Live Environment <small>Production credentials</small>
            </h3>
            {input("livePublishableKey", "Live Publishable Key")}
            {input("liveSecretKey", "Live Secret Key", true)}
            {input("liveWebhookSecret", "Live Webhook Signing Secret", true)}
          </section>
        </div>
        <div>
          <section className="admin-card payment-card">
            <h3>🔗 Webhook Configuration</h3>
            {input("webhookEndpoint", "Webhook Endpoint")}
            <p className="payment-help">
              Required events: checkout.session.completed ·
              customer.subscription.updated · invoice.paid
            </p>
          </section>
          <section className="admin-card payment-card">
            <h3>▱ Currency & Checkout Settings</h3>
            <div className="payment-two-col">
              {input("defaultCurrency", "Default Currency")}
              {input("checkoutSuccessUrl", "Checkout Success URL")}
              {input("checkoutCancelUrl", "Checkout Cancellation URL")}
              {input("billingPortalUrl", "Billing Portal Return URL")}
            </div>
          </section>
        </div>
      </div>
      <div className="payment-note">
        Test mode uses Stripe’s sandbox and does not process real customer
        payments. Use Live mode to accept real payments.
      </div>
    </div>
  );
}
function ModulePage({
  title,
  description,
  fields = [],
  status = "Configuration is ready for persisted values.",
}: {
  title: string;
  description: string;
  fields?: string[];
  status?: string;
}) {
  const labels: Record<string, string> = {
    applicationName: "Application name",
    shortName: "Short name",
    tagline: "Tagline",
    lightLogoUrl: "Light mode logo",
    darkLogoUrl: "Dark mode logo",
    extensionIconUrl: "Extension icon",
    faviconUrl: "Favicon",
    primaryColor: "Primary color",
    secondaryColor: "Secondary color",
    accentColor: "Accent color",
    backgroundColor: "Background color",
    cardColor: "Card color",
    textColor: "Text color",
    borderColor: "Border color",
    successColor: "Success color",
    errorColor: "Error color",
    cardRadius: "Card radius",
    buttonRadius: "Button radius",
    inputRadius: "Input radius",
    fontFamily: "Font family",
    fontSize: "Font size",
    defaultTheme: "Default theme",
    animationsEnabled: "Animations enabled",
    splashEnabled: "Enable first-install splash screen",
    feedbackEnabled: "Enable extension feedback",
    feedbackShowDelaySeconds: "Feedback display delay (seconds)",
    feedbackChromeUrl: "Chrome feedback link",
    supportUrl: "Contact support URL",
    supportEmail: "Support email",
    stripeEnabled: "Enable Stripe",
    stripeMode: "Stripe mode",
    testPublishableKey: "Test publishable key",
    testSecretKey: "Test secret key",
    testWebhookSecret: "Test webhook signing secret",
    livePublishableKey: "Live publishable key",
    liveSecretKey: "Live secret key",
    liveWebhookSecret: "Live webhook signing secret",
    defaultCurrency: "Default currency",
    checkoutSuccessUrl: "Checkout success URL",
    checkoutCancelUrl: "Checkout cancellation URL",
    billingPortalUrl: "Billing portal URL",
    webhookEndpoint: "Webhook endpoint",
    enableSMTP: "Enable SMTP",
    smtpHost: "SMTP hostname",
    smtpPort: "SMTP port",
    smtpUsername: "SMTP username",
    smtpPassword: "SMTP password",
    smtpEncryption: "Encryption mode",
    smtpSenderName: "Sender name",
    smtpSenderEmail: "Sender email",
    replyToEmail: "Reply-to email",
    connectionTimeout: "Connection timeout",
    testRecipientEmail: "Test recipient email",
    testSubject: "Test subject",
    testMessage: "Test message",
  };
  const [values, setValues] = useState<Record<string, string>>({}),
    [notice, setNotice] = useState<NoticeType | null>(null);
  useEffect(() => {
    fetch(`${API}/admin/settings`, { headers: headers() })
      .then((r) => r.json())
      .then((rows) => {
        const prefix = `${title}.`;
        const next: any = Object.fromEntries(
          fields.map((field) => [field, ""]),
        );
        for (const row of rows.filter((x: any) => x.key.startsWith(prefix)))
          next[row.key.slice(prefix.length)] =
            row.value === "••••••••" ? "" : String(row.value ?? "");
        setValues(next);
      })
      .catch(() =>
        setNotice({ kind: "error", text: "Unable to load settings" }),
      );
  }, [title]); // eslint-disable-line react-hooks/exhaustive-deps
  const save = async (e: FormEvent) => {
    e.preventDefault();
    try {
      const r = await fetch(`${API}/admin/settings/batch`, {
        method: "POST",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: JSON.stringify({
          settings: Object.entries(values).map(([key, value]) => ({
            key: `${title}.${key}`,
            value,
          })),
        }),
      });
      const body = await r.json().catch(() => ({}));
      if (!r.ok) {
        if (r.status === 401 || r.status === 403)
          throw Error(
            "Your admin session has expired or lacks settings permission. Sign in again.",
          );
        throw Error(
          Array.isArray(body.message)
            ? body.message.join(", ")
            : body.message || "Unable to save settings",
        );
      }
      setNotice({ kind: "success", text: `${title} saved successfully` });
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Save failed",
      });
    }
  };
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>{title}</h2>
          <p>{description}</p>
        </div>
        <span className="pill">{status}</span>
      </div>
      <form className="admin-card module-form" onSubmit={save}>
        {fields.length ? (
          <>
            <div className="admin-form-grid">
              {fields.map((key) => (
                <label className="admin-field" key={key}>
                  <span>{labels[key] ?? key.replace(/([A-Z])/g, " $1")}</span>
                  {/(Enabled|enable|stripeEnabled|animationsEnabled)/i.test(
                    key,
                  ) ? (
                    <span className="admin-switch">
                      <input
                        type="checkbox"
                        checked={values[key] === "true"}
                        onChange={(e) =>
                          setValues({
                            ...values,
                            [key]: String(e.target.checked),
                          })
                        }
                      />
                      <b />
                    </span>
                  ) : /(LogoUrl|IconUrl|faviconUrl)/i.test(key) ? (
                    <>
                      <input
                        className="search"
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/svg+xml"
                        onChange={(e) => {
                          const file = e.target.files?.[0];
                          if (!file) return;
                          if (file.size > 2 * 1024 * 1024) {
                            setNotice({
                              kind: "error",
                              text: "Images must be 2 MB or smaller",
                            });
                            return;
                          }
                          const reader = new FileReader();
                          reader.onload = () =>
                            setValues((current) => ({
                              ...current,
                              [key]: String(reader.result),
                            }));
                          reader.readAsDataURL(file);
                        }}
                      />
                      {values[key] && (
                        <img
                          className="admin-image-preview"
                          src={values[key]}
                          alt={`${labels[key] ?? key} preview`}
                        />
                      )}
                    </>
                  ) : (
                    <input
                      className="search"
                      type={
                        /color/i.test(key)
                          ? "color"
                          : /password|secret|key/i.test(key)
                            ? "password"
                            : /email/i.test(key)
                              ? "email"
                              : /port|timeout|radius|fontSize|seconds/i.test(
                                    key,
                                  )
                                ? "number"
                                : /url/i.test(key)
                                  ? "url"
                                  : "text"
                      }
                      min={/seconds/i.test(key) ? "0" : undefined}
                      value={values[key] ?? ""}
                      onChange={(e) =>
                        setValues({ ...values, [key]: e.target.value })
                      }
                    />
                  )}
                </label>
              ))}
            </div>
            <button className="primary drawer-save">Save changes</button>
            {title === "Email & SMTP" && (
              <div className="plan-actions">
                <button
                  type="button"
                  className="secondary"
                  onClick={() =>
                    void runSmtpAction("test-connection", values, (value) =>
                      setNotice(value),
                    )
                  }
                >
                  Test SMTP connection
                </button>
                <button
                  type="button"
                  className="secondary"
                  onClick={() =>
                    void runSmtpAction("send-test", values, (value) =>
                      setNotice(value),
                    )
                  }
                >
                  Send test email
                </button>
              </div>
            )}
          </>
        ) : (
          <div className="empty-state">
            This module is ready for configuration. Enter the supported values
            above and save them to MySQL; sensitive credentials remain masked
            and server-side.
          </div>
        )}
      </form>
    </div>
  );
}
function DashboardPage() {
  const [data, setData] = useState<any>(),
    [error, setError] = useState(""),
    [range, setRange] = useState("30d"),
    [from, setFrom] = useState(""),
    [to, setTo] = useState("");
  useEffect(() => {
    const params = new URLSearchParams({ range });
    if (range === "custom" && from) params.set("from", from);
    if (range === "custom" && to) params.set("to", to);
    fetch(`${API}/admin/dashboard?${params}`, { headers: headers() })
      .then(async (r) => {
        const b = await r.json();
        if (!r.ok) throw Error(b.message ?? "Unable to load dashboard");
        return b;
      })
      .then(setData)
      .catch((e) => setError(e.message));
  }, [range, from, to]); // eslint-disable-line react-hooks/exhaustive-deps
  const metrics = [
    ["Total users", data?.users ?? 0],
    ["Registered users", data?.registeredUsers ?? 0],
    ["Guest users", data?.guestUsers ?? 0],
    ["Premium users", data?.premiumUsers ?? 0],
    ["Active subscriptions", data?.activeSubscriptions ?? 0],
    ["Online servers", data?.servers?.available ?? 0],
    ["Active connections", data?.activeSessions ?? 0],
    ["Total revenue", data?.revenue ? `${data.revenue} USD` : "0 USD"],
    ["Download bytes", data?.bandwidthBytes?.download ?? "0"],
    ["Open support tickets", data?.openTickets ?? 0],
  ];
  return (
    <div className="resource-page">
      <div className="toolbar">
        <div>
          <h2>Dashboard</h2>
          <p>Live operational summary from MySQL-backed services.</p>
        </div>
        <span className="pill">{error ? "Unavailable" : "Live data"}</span>
        <select
          className="search dashboard-range"
          value={range}
          onChange={(event) => setRange(event.target.value)}
          aria-label="Dashboard date range"
        >
          <option value="today">Today</option>
          <option value="7d">Last 7 days</option>
          <option value="30d">Last 30 days</option>
          <option value="year">This year</option>
          <option value="custom">Custom range</option>
        </select>
        {range === "custom" && (
          <>
            <input
              className="search dashboard-date date-time-control"
              type="date"
              value={from}
              onChange={(event) => setFrom(event.target.value)}
              aria-label="Dashboard start date"
            />
            <input
              className="search dashboard-date date-time-control"
              type="date"
              value={to}
              onChange={(event) => setTo(event.target.value)}
              aria-label="Dashboard end date"
            />
          </>
        )}
      </div>
      {error ? (
        <div className="admin-card error-state">{error}</div>
      ) : (
        <div className="admin-grid dashboard-metrics">
          {metrics.map(([label, value]) => (
            <div className="stat" key={String(label)}>
              <span>{label}</span>
              <strong>{String(value)}</strong>
            </div>
          ))}
        </div>
      )}
      <div className="admin-card">
        <h3>Operational status</h3>
        <p className="muted">
          Revenue, usage and connection values are shown only when recorded by
          the backend. Empty databases remain at zero.
        </p>
      </div>
    </div>
  );
}
function RolesPage() {
  const [roles, setRoles] = useState<any[]>([]),
    [permissions, setPermissions] = useState<any[]>([]),
    [selected, setSelected] = useState(""),
    [chosen, setChosen] = useState<string[]>([]),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [loading, setLoading] = useState(true),
    [saving, setSaving] = useState(false),
    [name, setName] = useState("");
  const load = useCallback(async () => {
    setLoading(true);
    try {
      const [rolesResponse, permissionsResponse] = await Promise.all([
        fetch(`${API}/admin/roles`, { headers: headers() }),
        fetch(`${API}/admin/permissions`, { headers: headers() }),
      ]);
      const roleRows = await rolesResponse.json(),
        permissionRows = await permissionsResponse.json();
      if (!rolesResponse.ok || !permissionsResponse.ok)
        throw Error("Unable to load roles and permissions");
      setRoles(roleRows);
      setPermissions(permissionRows);
      const first = roleRows[0];
      if (first) {
        setSelected(first.id);
        setName(first.name);
        setChosen(
          first.permissions?.map(
            (item: any) => item.permissionId ?? item.permission?.id,
          ) ?? [],
        );
      }
    } catch (e) {
      setNotice({
        kind: "error",
        text:
          e instanceof Error
            ? e.message
            : "Unable to load roles and permissions",
      });
    } finally {
      setLoading(false);
    }
  }, []); // eslint-disable-line react-hooks/exhaustive-deps
  useEffect(() => {
    void load();
  }, [load]);
  const choose = (id: string) => {
    const role = roles.find((item) => item.id === id);
    setSelected(id);
    setName(role?.name ?? "");
    setChosen(
      role?.permissions?.map(
        (item: any) => item.permissionId ?? item.permission?.id,
      ) ?? [],
    );
  };
  const operate = async (path: string, method: string, body?: unknown) => {
    setSaving(true);
    try {
      const response = await fetch(`${API}${path}`, {
        method,
        headers: { ...headers(), "Content-Type": "application/json" },
        body: body === undefined ? undefined : JSON.stringify(body),
      });
      const payload = await response.json();
      if (!response.ok) throw Error(payload.message ?? "Role operation failed");
      setNotice({ kind: "success", text: "Role operation completed" });
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Role operation failed",
      });
    } finally {
      setSaving(false);
    }
  };
  const save = async () => {
    if (!selected) return;
    setSaving(true);
    try {
      const r = await fetch(`${API}/admin/roles/${selected}/permissions`, {
        method: "PUT",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: JSON.stringify({ permissionIds: chosen }),
      });
      const body = await r.json();
      if (!r.ok) throw Error(body.message ?? "Unable to save permissions");
      setRoles((rows) => rows.map((row) => (row.id === selected ? body : row)));
      setNotice({ kind: "success", text: "Permissions saved successfully" });
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to save permissions",
      });
    } finally {
      setSaving(false);
    }
  };
  const role = roles.find((item) => item.id === selected);
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>Roles & Permissions</h2>
          <p>Assign the persisted permission matrix enforced by the API.</p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh
        </button>
      </div>
      {loading ? (
        <div className="admin-card empty-state">
          Loading roles and permissions…
        </div>
      ) : (
        <div className="admin-card">
          <div className="admin-form-grid role-actions">
            <label className="admin-field">
              <span>Role</span>
              <select
                className="search"
                value={selected}
                onChange={(e) => choose(e.target.value)}
              >
                {roles.map((item) => (
                  <option key={item.id} value={item.id}>
                    {item.name}
                    {item._count?.users ? ` · ${item._count.users} users` : ""}
                  </option>
                ))}
              </select>
            </label>
            <label className="admin-field">
              <span>Role name</span>
              <input
                className="search"
                value={name}
                disabled={role?.name?.toUpperCase() === "SUPER_ADMIN"}
                onChange={(e) => setName(e.target.value)}
              />
            </label>
            <button
              className="secondary"
              disabled={
                saving ||
                !name.trim() ||
                role?.name?.toUpperCase() === "SUPER_ADMIN"
              }
              onClick={() =>
                void operate(`/admin/roles/${selected}`, "PUT", { name })
              }
            >
              Save name
            </button>
            <button
              className="secondary"
              disabled={saving || !name.trim()}
              onClick={() => void operate("/admin/roles", "POST", { name })}
            >
              Create role
            </button>
            <button
              className="secondary"
              disabled={
                saving ||
                role?.name?.toUpperCase() === "SUPER_ADMIN" ||
                !name.trim()
              }
              onClick={() =>
                void operate("/admin/roles", "POST", { name: `${name} copy` })
              }
            >
              Duplicate
            </button>
            <button
              className="danger"
              disabled={saving || role?.name?.toUpperCase() === "SUPER_ADMIN"}
              onClick={async () => {
                if (await confirmWithDialog(`Delete role ${name}?`, "Delete role?"))
                  void operate(`/admin/roles/${selected}`, "DELETE");
              }}
            >
              Delete
            </button>
          </div>
          {role?.name?.toUpperCase() === "SUPER_ADMIN" ? (
            <p className="muted">
              Super Administrator has implicit full access and cannot be
              restricted.
            </p>
          ) : (
            <>
              <div className="permission-grid">
                {permissions.map((permission) => (
                  <label className="permission-item" key={permission.id}>
                    <input
                      type="checkbox"
                      checked={chosen.includes(permission.id)}
                      onChange={(e) =>
                        setChosen((value) =>
                          e.target.checked
                            ? [...value, permission.id]
                            : value.filter((id) => id !== permission.id),
                        )
                      }
                    />
                    <span>{permission.name}</span>
                  </label>
                ))}
              </div>
              <button
                className="primary drawer-save"
                onClick={() => void save()}
                disabled={saving}
              >
                {saving ? "Saving…" : "Save permissions"}
              </button>
            </>
          )}
        </div>
      )}
    </div>
  );
}
function SubscriptionsPage() {
  const [rows, setRows] = useState<any[]>([]),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [loading, setLoading] = useState(true);
  const load = async () => {
    setLoading(true);
    try {
      const response = await fetch(`${API}/admin/subscriptions`, {
        headers: headers(),
      });
      const body = await response.json();
      if (!response.ok)
        throw Error(body.message ?? "Unable to load subscriptions");
      setRows(body);
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to load subscriptions",
      });
    } finally {
      setLoading(false);
    }
  };
  // The filter controls intentionally trigger loading only through the Filter button.
  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => {
    void load();
  }, []); // eslint-disable-line react-hooks/exhaustive-deps
  const action = async (id: string, path: string, body?: unknown) => {
    try {
      const response = await fetch(`${API}/admin/subscriptions/${id}/${path}`, {
        method: "POST",
        headers: { ...headers(), "Content-Type": "application/json" },
        body: body === undefined ? undefined : JSON.stringify(body),
      });
      const payload = await response.json();
      if (!response.ok)
        throw Error(payload.message ?? "Subscription operation failed");
      setNotice({ kind: "success", text: "Subscription updated successfully" });
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Subscription operation failed",
      });
    }
  };
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>Subscriptions</h2>
          <p>Manage Stripe-synchronized customer subscriptions.</p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh
        </button>
      </div>
      <div className="admin-card table-card">
        {loading ? (
          <div className="empty-state">Loading subscriptions…</div>
        ) : rows.length ? (
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Customer</th>
                  <th>Package</th>
                  <th>Status</th>
                  <th>Renewal</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.id}>
                    <td>{row.user?.email ?? "—"}</td>
                    <td>{row.package?.name ?? "—"}</td>
                    <td>{row.status}</td>
                    <td>
                      {row.currentPeriodEnd
                        ? new Date(row.currentPeriodEnd).toLocaleDateString()
                        : "—"}
                    </td>
                    <td>
                      <div className="plan-actions">
                        {row.canceledAt ? (
                          <button
                            className="secondary compact"
                            onClick={() => void action(row.id, "resume")}
                          >
                            Resume
                          </button>
                        ) : (
                          <>
                            <button
                              className="secondary compact"
                              onClick={() =>
                                void action(row.id, "cancel", {
                                  immediately: false,
                                })
                              }
                            >
                              Cancel at period end
                            </button>
                            <button
                              className="danger compact"
                              onClick={async () => {
                                if (await confirmWithDialog("Cancel this subscription immediately?", "Cancel subscription?"))
                                  void action(row.id, "cancel", {
                                    immediately: true,
                                  });
                              }}
                            >
                              Cancel now
                            </button>
                          </>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="empty-state">No subscriptions configured yet.</div>
        )}
      </div>
    </div>
  );
}
function AuditLogsPage() {
  const [rows, setRows] = useState<any[]>([]),
    [query, setQuery] = useState(""),
    [action, setAction] = useState(""),
    [module, setModule] = useState(""),
    [loading, setLoading] = useState(true),
    [error, setError] = useState("");
  const load = async () => {
    setLoading(true);
    try {
      const params = new URLSearchParams();
      if (query) params.set("search", query);
      if (action) params.set("action", action);
      if (module) params.set("module", module);
      const response = await fetch(`${API}/admin/audit-logs?${params}`, {
        headers: headers(),
      });
      const body = await response.json();
      if (!response.ok)
        throw Error(body.message ?? "Unable to load audit logs");
      setRows(body);
      setError("");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Unable to load audit logs");
    } finally {
      setLoading(false);
    }
  };
  // Filtering is submitted explicitly with the Filter button.
  // eslint-disable-next-line react-hooks/exhaustive-deps
  useEffect(() => {
    void load();
  }, []); // eslint-disable-line react-hooks/exhaustive-deps
  return (
    <div className="resource-page">
      <div className="toolbar">
        <div>
          <h2>Audit Logs</h2>
          <p>Protected administrator activity and security events.</p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh
        </button>
      </div>
      <div className="admin-card table-card">
        <div className="table-toolbar">
          <input
            className="search"
            placeholder="Search action, module or record…"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
          <input
            className="search"
            placeholder="Action"
            value={action}
            onChange={(e) => setAction(e.target.value)}
          />
          <input
            className="search"
            placeholder="Module"
            value={module}
            onChange={(e) => setModule(e.target.value)}
          />
          <button className="secondary" onClick={() => void load()}>
            Filter
          </button>
          <button
            className="secondary"
            onClick={() =>
              downloadCsv(
                "audit-logs",
                ["action", "entity", "entityId", "createdAt"],
                rows,
              )
            }
          >
            Export CSV
          </button>
        </div>
        {loading ? (
          <div className="empty-state">Loading audit logs…</div>
        ) : error ? (
          <div className="empty-state error-state">{error}</div>
        ) : rows.length ? (
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Action</th>
                  <th>Module</th>
                  <th>Record</th>
                  <th>Timestamp</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((row) => (
                  <tr key={row.id}>
                    <td>{row.action}</td>
                    <td>{row.entity}</td>
                    <td>{row.entityId ?? "—"}</td>
                    <td>{new Date(row.createdAt).toLocaleString()}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="empty-state">
            No audit events match these filters.
          </div>
        )}
      </div>
    </div>
  );
}
function AccountPanel({
  mode,
  close,
  logout,
}: {
  mode: "profile" | "sessions" | "password";
  close: () => void;
  logout: () => void;
}) {
  const [data, setData] = useState<any>(null),
    [error, setError] = useState(""),
    [message, setMessage] = useState(""),
    [form, setForm] = useState({
      currentPassword: "",
      newPassword: "",
      confirm: "",
    });
  useEffect(() => {
    if (mode === "profile")
      void fetch(`${API}/auth/me`, { headers: headers() })
        .then((r) => r.json())
        .then(setData)
        .catch(() => setError("Unable to load profile"));
    if (mode === "sessions")
      void fetch(`${API}/auth/sessions`, { headers: headers() })
        .then((r) => r.json())
        .then(setData)
        .catch(() => setError("Unable to load sessions"));
  }, [mode]);
  const changePassword = async (event: FormEvent) => {
    event.preventDefault();
    setError("");
    if (form.newPassword !== form.confirm) {
      setError("New passwords do not match");
      return;
    }
    const response = await fetch(`${API}/auth/change-password`, {
      method: "POST",
      headers: { ...headers(), "Content-Type": "application/json" },
      body: JSON.stringify({
        currentPassword: form.currentPassword,
        newPassword: form.newPassword,
      }),
    });
    const body = await response.json();
    if (!response.ok) {
      setError(body.message ?? "Unable to change password");
      return;
    }
    setMessage("Password changed. Please sign in again.");
    setTimeout(logout, 900);
  };
  return (
    <div className="admin-overlay" onMouseDown={close}>
      <section
        className="admin-account-panel"
        onMouseDown={(e) => e.stopPropagation()}
      >
        <div className="drawer-head">
          <h2>
            {mode === "profile"
              ? "My Profile"
              : mode === "sessions"
                ? "Active Sessions"
                : "Change Password"}
          </h2>
          <button className="icon-btn" onClick={close} aria-label="Close">
            <X size={20} />
          </button>
        </div>
        {error && <p className="error-state">{error}</p>}
        {message && <p className="success-state">{message}</p>}
        {mode === "profile" && (
          <div className="account-detail">
            <strong>{data?.name ?? "Administrator"}</strong>
            <span>{data?.email ?? "—"}</span>
            <small>
              Created{" "}
              {data?.createdAt
                ? new Date(data.createdAt).toLocaleDateString()
                : "—"}
            </small>
          </div>
        )}
        {mode === "sessions" && (
          <div className="session-list">
            {Array.isArray(data) && data.length ? (
              data.map((session: any) => (
                <div className="session-row" key={session.id}>
                  <span>Authenticated session</span>
                  <small>
                    Created {new Date(session.createdAt).toLocaleString()} ·
                    Expires {new Date(session.expiresAt).toLocaleString()}
                  </small>
                  <button
                    className="danger compact"
                    onClick={async () => {
                      await fetch(`${API}/auth/sessions/${session.id}/revoke`, {
                        method: "POST",
                        headers: headers(),
                      });
                      setData(
                        data.filter((item: any) => item.id !== session.id),
                      );
                    }}
                  >
                    Revoke
                  </button>
                </div>
              ))
            ) : (
              <div className="empty-state">No active sessions found.</div>
            )}
          </div>
        )}
        {mode === "password" && (
          <form onSubmit={changePassword} className="account-form">
            <input
              className="search"
              type="password"
              placeholder="Current password"
              required
              value={form.currentPassword}
              onChange={(e) =>
                setForm({ ...form, currentPassword: e.target.value })
              }
            />
            <input
              className="search"
              type="password"
              placeholder="New password (12+ characters)"
              minLength={12}
              required
              value={form.newPassword}
              onChange={(e) =>
                setForm({ ...form, newPassword: e.target.value })
              }
            />
            <input
              className="search"
              type="password"
              placeholder="Confirm new password"
              minLength={12}
              required
              value={form.confirm}
              onChange={(e) => setForm({ ...form, confirm: e.target.value })}
            />
            <button className="primary" type="submit">
              Change password
            </button>
          </form>
        )}
      </section>
    </div>
  );
}
function FeedbackPage() {
  const [data, setData] = useState<any>({ items: [], summary: {} }),
    [loading, setLoading] = useState(true),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [query, setQuery] = useState("");
  const load = async () => {
    setLoading(true);
    try {
      const response = await fetch(`${API}/admin/feedback`, {
        headers: headers(),
      });
      const body = await response.json();
      if (!response.ok) throw Error(body.message ?? "Unable to load feedback");
      setData(body);
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to load feedback",
      });
    } finally {
      setLoading(false);
    }
  };
  useEffect(() => {
    void load();
  }, []);
  const update = async (id: string, changes: any) => {
    const response = await fetch(`${API}/admin/feedback/${id}`, {
      method: "PUT",
      headers: { ...headers(), "Content-Type": "application/json" },
      body: JSON.stringify(changes),
    });
    if (!response.ok) {
      setNotice({ kind: "error", text: "Unable to update feedback" });
      return;
    }
    setNotice({ kind: "success", text: "Feedback status updated" });
    await load();
  };
  const rows = (data.items ?? []).filter((item: any) =>
    `${item.sentiment} ${item.category ?? ""} ${item.message ?? ""}`
      .toLowerCase()
      .includes(query.toLowerCase()),
  );
  const categoryCounts = Object.entries(
    (data.items ?? []).reduce((counts: Record<string, number>, item: any) => {
      const category = item.category || "Uncategorized";
      counts[category] = (counts[category] ?? 0) + 1;
      return counts;
    }, {}),
  ).sort((a, b) => Number(b[1]) - Number(a[1]));
  const trend = Array.from({ length: 7 }, (_, index) => {
    const date = new Date();
    date.setHours(0, 0, 0, 0);
    date.setDate(date.getDate() - (6 - index));
    const key = date.toISOString().slice(0, 10);
    return {
      key,
      label: date.toLocaleDateString(undefined, { weekday: "short" }),
      count: (data.items ?? []).filter(
        (item: any) => String(item.createdAt ?? "").slice(0, 10) === key,
      ).length,
    };
  });
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>User Feedback</h2>
          <p>Review satisfaction and reported extension issues.</p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh
        </button>
      </div>
      <div className="admin-grid dashboard-metrics">
        {[
          ["Total responses", data.summary.total ?? 0],
          ["Positive", data.summary.positive ?? 0],
          ["Negative", data.summary.negative ?? 0],
          ["Satisfaction", `${data.summary.satisfaction ?? 0}%`],
        ].map(([label, value]) => (
          <div className="stat" key={String(label)}>
            <span>{label}</span>
            <strong>{value}</strong>
          </div>
        ))}
      </div>
      <div className="admin-card feedback-insights">
        <h3>Feedback trend</h3>
        <div
          className="feedback-trend"
          aria-label="Feedback submissions over the last seven days"
        >
          {trend.map((item) => (
            <div className="feedback-trend-day" key={item.key}>
              <b
                style={{ height: `${Math.max(8, item.count * 16)}px` }}
                title={`${item.count} responses`}
              />
              <small>{item.label}</small>
            </div>
          ))}
        </div>
        <h3>Common issue categories</h3>
        {categoryCounts.length ? (
          categoryCounts.slice(0, 6).map(([category, count]) => (
            <div className="feedback-bar" key={category}>
              <span>{category}</span>
              <b
                style={{
                  width: `${Math.max(8, (Number(count) * 100) / Math.max(1, data.summary.total ?? 1))}%`,
                }}
              />
              <small>{String(count)}</small>
            </div>
          ))
        ) : (
          <p className="muted">No categorized feedback yet.</p>
        )}
      </div>
      <div className="admin-card table-card">
        <div className="table-toolbar">
          <input
            className="search"
            placeholder="Search feedback…"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
          <button
            className="secondary"
            onClick={() =>
              downloadCsv(
                "feedback",
                [
                  "sentiment",
                  "category",
                  "message",
                  "reviewed",
                  "resolved",
                  "createdAt",
                ],
                rows,
              )
            }
          >
            Export CSV
          </button>
        </div>
        {loading ? (
          <div className="empty-state">Loading feedback…</div>
        ) : rows.length ? (
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Sentiment</th>
                  <th>Category</th>
                  <th>Message</th>
                  <th>Submitted</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {rows.map((item: any) => (
                  <tr key={item.id}>
                    <td>{item.sentiment}</td>
                    <td>{item.category ?? "—"}</td>
                    <td>{item.message ?? "—"}</td>
                    <td>{new Date(item.createdAt).toLocaleString()}</td>
                    <td>
                      {item.resolved
                        ? "Resolved"
                        : item.reviewed
                          ? "Reviewed"
                          : "New"}
                    </td>
                    <td>
                      <button
                        className="secondary compact"
                        onClick={() =>
                          void update(item.id, {
                            reviewed: true,
                            resolved: !item.resolved,
                          })
                        }
                      >
                        {item.resolved ? "Reopen" : "Resolve"}
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="empty-state">No feedback has been submitted.</div>
        )}
      </div>
    </div>
  );
}
function EmailTemplatesPage({
  setNotice,
}: {
  setNotice: (notice: NoticeType) => void;
}) {
  const [rows, setRows] = useState<any[]>([]);
  const [query, setQuery] = useState("");
  const [category, setCategory] = useState("all");
  const [selected, setSelected] = useState<any | null>(null);
  const [mode, setMode] = useState<"visual" | "html" | "text">("visual");
  const [preview, setPreview] = useState<"desktop" | "mobile">("desktop");
  const [testEmail, setTestEmail] = useState("");
  const [emailBranding, setEmailBranding] = useState({
    name: "VEEPRO",
    logo: "",
  });
  const variables = [
    ["first_name", "First name"],
    ["user_name", "User name"],
    ["user_email", "User email"],
    ["application_name", "Application name"],
    ["application_logo", "Application logo"],
    ["package_name", "Package name"],
    ["subscription_price", "Subscription price"],
    ["currency", "Currency"],
    ["payment_amount", "Payment amount"],
    ["renewal_date", "Renewal date"],
    ["expiry_date", "Expiry date"],
    ["verification_url", "Verification URL"],
    ["password_reset_url", "Password reset URL"],
    ["support_email", "Support email"],
    ["ticket_reference", "Ticket reference"],
    ["remaining_data_allowance", "Remaining allowance"],
    ["website_url", "Website URL"],
  ];
  const load = useCallback(async () => {
    const response = await adminFetch(`${API}/admin/email-templates`);
    if (!response.ok) throw new Error("Could not load email templates");
    setRows(await response.json());
  }, []);
  useEffect(() => {
    load().catch((error) => setNotice({ kind: "error", text: error.message }));
  }, [load, setNotice]);
  useEffect(() => {
    void fetch(`${API}/config/public`, { cache: "no-store" })
      .then((r) => (r.ok ? r.json() : null))
      .then((config) => {
        const appearance = config?.appearance ?? {};
        setEmailBranding({
          name:
            config?.applicationName || appearance.applicationName || "VEEPRO",
          logo: appearance.lightLogoUrl || appearance.extensionIconUrl || "",
        });
      })
      .catch(() => undefined);
  }, []);
  const filtered = rows.filter(
    (row) =>
      `${row.name} ${row.subject} ${row.category} ${row.trigger}`
        .toLowerCase()
        .includes(query.toLowerCase()) &&
      (category === "all" || row.category === category),
  );
  const open = (row: any) =>
    setSelected({
      ...row,
      htmlContent: row.htmlContent ?? "",
      textContent: row.textContent ?? "",
      variables: Array.isArray(row.variables) ? row.variables : [],
    });
  const insert = (name: string) => {
    if (!selected) return;
    const token = `{{${name}}}`;
    if (mode === "text")
      setSelected({
        ...selected,
        textContent: `${selected.textContent}${token}`,
      });
    else
      setSelected({
        ...selected,
        htmlContent: `${selected.htmlContent}${token}`,
      });
  };
  const save = async () => {
    if (!selected) return;
    const response = await adminFetch(
      `${API}/admin/email-templates${selected.id ? `/${selected.id}` : ""}`,
      {
        method: selected.id ? "PUT" : "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(selected),
      },
    );
    if (!response.ok)
      throw new Error(
        (await response.json().catch(() => null))?.message ??
          "Could not save template",
      );
    setNotice({ kind: "success", text: "Template saved" });
    setSelected(null);
    await load();
  };
  const action = async (path: string, body?: any) => {
    const response = await adminFetch(
      `${API}/admin/email-templates/${selected?.id}/${path}`,
      {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(body ?? {}),
      },
    );
    if (!response.ok)
      throw new Error(
        (await response.json().catch(() => null))?.message ??
          "Email action failed",
      );
    return response.json();
  };
  const restore = async () => {
    await action("restore");
    setNotice({ kind: "success", text: "Default restored" });
    setSelected(null);
    await load();
  };
  const sendTest = async () => {
    if (!testEmail) throw new Error("Enter a recipient email");
    const result = await action("send-test", { recipientEmail: testEmail });
    setNotice({
      kind: "success",
      text: `SMTP accepted the message${result.messageId ? ` · ${result.messageId}` : ""}`,
    });
  };
  const categories = [
    ...new Set(rows.map((row) => row.category).filter(Boolean)),
  ];
  return (
    <>
      <div className="admin-page-head">
        <div>
          <p className="eyebrow">SYSTEM / EMAIL</p>
          <h1>Email Templates</h1>
          <p className="muted">
            Manage branded transactional emails and their automatic triggers.
          </p>
        </div>
        <button
          className="primary"
          onClick={() =>
            open({
              id: "",
              name: "New template",
              subject: "",
              category: "account",
              trigger: "MANUAL",
              htmlContent: "",
              textContent: "",
              enabled: true,
              variables: [],
            })
          }
        >
          <Plus size={16} /> New template
        </button>
      </div>
      <div className="admin-card">
        <div className="table-toolbar">
          <input
            className="search"
            placeholder="Search templates…"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
          <select
            className="search"
            value={category}
            onChange={(e) => setCategory(e.target.value)}
          >
            <option value="all">All categories</option>
            {categories.map((item) => (
              <option key={item}>{item}</option>
            ))}
          </select>
          <span className="muted">{filtered.length} templates</span>
        </div>
        <div className="admin-table-wrap">
          <table className="admin-table">
            <thead>
              <tr>
                <th>Template name</th>
                <th>Subject</th>
                <th>Category</th>
                <th>Automatic trigger</th>
                <th>Status</th>
                <th>Last updated</th>
                <th />
              </tr>
            </thead>
            <tbody>
              {filtered.map((row) => (
                <tr key={row.id}>
                  <td>
                    <strong>{row.name}</strong>
                  </td>
                  <td>{row.subject}</td>
                  <td>
                    <span className="status-badge neutral">{row.category}</span>
                  </td>
                  <td>{row.trigger.replaceAll("_", " ")}</td>
                  <td>
                    <span
                      className={`status-badge ${row.enabled ? "success" : "neutral"}`}
                    >
                      {row.enabled ? "Enabled" : "Disabled"}
                    </span>
                  </td>
                  <td>
                    {row.updatedAt
                      ? new Date(row.updatedAt).toLocaleString()
                      : "—"}
                  </td>
                  <td>
                    <button
                      className="secondary compact"
                      onClick={() => open(row)}
                    >
                      Edit
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </div>
      <AnimatePresence>
        {selected && (
          <Drawer
            title={
              selected.id ? `Edit ${selected.name}` : "Create email template"
            }
            close={() => setSelected(null)}
          >
            <div className="email-editor">
              <div className="admin-form-grid">
                <label className="admin-field">
                  <span>Template name</span>
                  <input
                    className="search"
                    value={selected.name}
                    onChange={(e) =>
                      setSelected({ ...selected, name: e.target.value })
                    }
                  />
                </label>
                <label className="admin-field">
                  <span>Subject line</span>
                  <input
                    className="search"
                    value={selected.subject}
                    onChange={(e) =>
                      setSelected({ ...selected, subject: e.target.value })
                    }
                  />
                </label>
                <label className="admin-field">
                  <span>Category</span>
                  <select
                    className="search"
                    value={selected.category}
                    onChange={(e) =>
                      setSelected({ ...selected, category: e.target.value })
                    }
                  >
                    <option>account</option>
                    <option>security</option>
                    <option>billing</option>
                    <option>usage</option>
                    <option>support</option>
                  </select>
                </label>
                <label className="admin-field">
                  <span>Automatic trigger</span>
                  <input
                    className="search"
                    value={selected.trigger}
                    onChange={(e) =>
                      setSelected({
                        ...selected,
                        trigger: e.target.value
                          .toUpperCase()
                          .replaceAll(" ", "_"),
                      })
                    }
                  />
                </label>
              </div>
              <div className="email-editor-layout">
                <section>
                  <div className="segmented">
                    <button
                      className={mode === "visual" ? "active" : ""}
                      onClick={() => setMode("visual")}
                    >
                      Visual
                    </button>
                    <button
                      className={mode === "html" ? "active" : ""}
                      onClick={() => setMode("html")}
                    >
                      HTML source
                    </button>
                    <button
                      className={mode === "text" ? "active" : ""}
                      onClick={() => setMode("text")}
                    >
                      Plain text
                    </button>
                  </div>
                  {mode === "visual" ? (
                    <div
                      className="email-visual-editor"
                      contentEditable
                      suppressContentEditableWarning
                      dangerouslySetInnerHTML={{ __html: selected.htmlContent }}
                      onInput={(e) =>
                        setSelected({
                          ...selected,
                          htmlContent: e.currentTarget.innerHTML,
                        })
                      }
                    />
                  ) : (
                    <textarea
                      className="search email-source-editor"
                      value={
                        mode === "html"
                          ? selected.htmlContent
                          : selected.textContent
                      }
                      onChange={(e) =>
                        setSelected({
                          ...selected,
                          [mode === "html" ? "htmlContent" : "textContent"]:
                            e.target.value,
                        })
                      }
                    />
                  )}
                </section>
                <aside className="variable-panel">
                  <strong>Insert variable</strong>
                  <p className="muted tiny">
                    Click to insert into the active editor.
                  </p>
                  {variables.map(([key, label]) => (
                    <button
                      key={key}
                      className="variable-chip"
                      onClick={() => insert(key)}
                    >
                      {label}
                    </button>
                  ))}
                </aside>
              </div>
              <div className="preview-head">
                <strong>Preview</strong>
                <div className="segmented">
                  <button
                    className={preview === "desktop" ? "active" : ""}
                    onClick={() => setPreview("desktop")}
                  >
                    <Monitor size={14} /> Desktop
                  </button>
                  <button
                    className={preview === "mobile" ? "active" : ""}
                    onClick={() => setPreview("mobile")}
                  >
                    <Smartphone size={14} /> Mobile
                  </button>
                </div>
              </div>
              <div className={`email-preview ${preview}`}>
                <iframe
                  title="Email preview"
                  srcDoc={selected.htmlContent
                    .replaceAll("{{application_name}}", emailBranding.name)
                    .replaceAll("{{first_name}}", "Hamza")
                    .replaceAll("{{application_logo}}", emailBranding.logo)
                    .replaceAll(/\{\{[a-z0-9_]+\}\}/gi, "Example")}
                />
              </div>
              <div className="email-actions">
                <label className="admin-field">
                  <span>Test recipient</span>
                  <input
                    className="search"
                    type="email"
                    placeholder="recipient@example.com"
                    value={testEmail}
                    onChange={(e) => setTestEmail(e.target.value)}
                  />
                </label>
                <button
                  className="secondary"
                  onClick={() =>
                    sendTest().catch((e) =>
                      setNotice({ kind: "error", text: e.message }),
                    )
                  }
                >
                  <Send size={15} /> Send test email
                </button>
                <button
                  className="secondary"
                  onClick={() =>
                    restore().catch((e) =>
                      setNotice({ kind: "error", text: e.message }),
                    )
                  }
                >
                  <RotateCcw size={15} /> Restore default
                </button>
                <button
                  className="primary"
                  onClick={() =>
                    save().catch((e) =>
                      setNotice({ kind: "error", text: e.message }),
                    )
                  }
                >
                  <Save size={15} /> Save changes
                </button>
              </div>
            </div>
          </Drawer>
        )}
      </AnimatePresence>
    </>
  );
}

function Shell({ logout }: { logout: () => void }) {
  const [section, setSection] = useState<Section>("Dashboard"),
    [darkMode, setDarkMode] = useState(false),
    [branding, setBranding] = useState<{ name: string; logo?: string }>({
      name: "VEEPRO",
    }),
    [accountMenu, setAccountMenu] = useState(false),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [adminIdentity, setAdminIdentity] = useState<{
      name?: string;
      email?: string;
    } | null>(null),
    [accountPanel, setAccountPanel] = useState<
      "profile" | "sessions" | "password" | null
    >(null);
  useEffect(() => {
    setDarkMode(localStorage.getItem("veepro_admin_theme") === "dark");
  }, []);
  useEffect(() => {
    const load = () =>
      fetch(`${API}/config/public`, { cache: "no-store" })
        .then((r) => (r.ok ? r.json() : null))
        .then((config) => {
          if (!config) return;
          const appearance = config.appearance ?? {};
          setBranding({
            name:
              config.applicationName || appearance.applicationName || "VEEPRO",
            logo: appearance.lightLogoUrl || appearance.extensionIconUrl,
          });
        })
        .catch(() => undefined);
    load();
    const timer = window.setInterval(load, 10000);
    return () => window.clearInterval(timer);
  }, []);
  const toggleTheme = () =>
    setDarkMode((current) => {
      const next = !current;
      localStorage.setItem("veepro_admin_theme", next ? "dark" : "light");
      return next;
    });
  useEffect(() => {
    fetch(`${API}/auth/me`, { headers: headers() })
      .then(async (response) => {
        const body = await response.json();
        if (!response.ok || body.error)
          throw Error("Unable to load administrator profile");
        setAdminIdentity({ name: body.name, email: body.email });
      })
      .catch(() => setAdminIdentity(null));
  }, []);
  const page =
    section === "Packages" ? (
      <Crud
        kind="package"
        endpoint="packages"
        title="Packages"
        description="Manage subscription plans and pricing."
        fields={{
          name: "",
          slug: "",
          description: "",
          monthlyPrice: "0",
          yearlyPrice: "0",
          currency: "USD",
          bandwidthBytes: "0",
          unlimitedBandwidth: false,
          deviceLimit: "",
          popular: false,
          displayOrder: 0,
          stripeProductId: "",
          stripeMonthlyPriceId: "",
          stripeYearlyPriceId: "",
        }}
        columns={[
          "name",
          "slug",
          "monthlyPrice",
          "yearlyPrice",
          "bandwidthBytes",
          "popular",
          "active",
        ]}
        duplicate
      />
    ) : section === "Locations" ? (
      <Crud
        kind="location"
        endpoint="admin/locations"
        title="Locations"
        description="Manage available VPN locations."
        fields={{
          name: "",
          city: "",
          code: "",
          countryId: "",
          regionId: "",
          packageIds: [],
          serverIds: [],
          enabled: true,
          displayOrder: 0,
        }}
        columns={["name", "city", "code", "displayOrder", "availability"]}
      />
    ) : section === "Proxy Servers" ? (
      <Crud
        kind="server"
        endpoint="admin/proxy-servers"
        title="Proxy Servers"
        description="Manage VPN gateway servers."
        fields={{
          identifier: "",
          name: "",
          hostname: "",
          port: "",
          protocol: "HTTP",
          locationId: "",
        }}
        columns={[
          "identifier",
          "name",
          "hostname",
          "port",
          "enabled",
          "maintenance",
        ]}
      />
    ) : section === "Appearance" ? (
      <ModulePage
        title="Appearance"
        description="Manage branding, theme tokens and extension preview."
        fields={[
          "applicationName",
          "extensionManifestName",
          "extensionManifestShortName",
          "extensionManifestDescription",
          "shortName",
          "tagline",
          "lightLogoUrl",
          "darkLogoUrl",
          "extensionIconUrl",
          "faviconUrl",
          "primaryColor",
          "secondaryColor",
          "accentColor",
          "backgroundColor",
          "cardColor",
          "textColor",
          "borderColor",
          "successColor",
          "errorColor",
          "cardRadius",
          "buttonRadius",
          "inputRadius",
          "fontFamily",
          "fontSize",
          "defaultTheme",
          "animationsEnabled",
          "splashEnabled",
          "feedbackEnabled",
          "feedbackShowDelaySeconds",
          "feedbackChromeUrl",
          "supportUrl",
          "supportEmail",
        ]}
      />
    ) : section === "Payments" ? (
      <PaymentsPage />
    ) : section === "Email & SMTP" ? (
      <ModulePage
        title="Email & SMTP"
        description="Configure SMTP delivery and testable sender settings."
        fields={[
          "enableSMTP",
          "smtpHost",
          "smtpPort",
          "smtpUsername",
          "smtpPassword",
          "smtpEncryption",
          "smtpSenderName",
          "smtpSenderEmail",
          "replyToEmail",
          "connectionTimeout",
          "testRecipientEmail",
          "testSubject",
          "testMessage",
        ]}
      />
    ) : section === "VPN Settings" ? (
      <ModulePage
        title="VPN Settings"
        description="Control guest access, connection policy and provider configuration."
        fields={[
          "enableProxyService",
          "enableGuestAccess",
          "defaultFreePackage",
          "defaultLocation",
          "maintenanceMode",
          "minimumExtensionVersion",
          "automaticLocationSelection",
          "automaticReconnection",
          "connectionTimeout",
          "retryLimit",
          "sessionExpiry",
          "maximumConcurrentConnections",
          "freePackageBandwidthAllowance",
          "guestSessionDuration",
          "requireRegistrationForPremium",
          "packageRestrictions",
          "providerName",
          "providerApiEndpoint",
          "providerApiKey",
          "providerAuthMethod",
        ]}
      />
    ) : section === "Integrations" ? (
      <ModulePage
        title="Integrations"
        description="Configure supported provider connections. Credentials remain masked and server-side."
        fields={[
          "providerName",
          "providerApiEndpoint",
          "providerAuthMethod",
          "providerApiKey",
          "providerApiSecret",
          "integrationEnabled",
        ]}
      />
    ) : section === "General Settings" ? (
      <Settings
        title="General Settings"
        keys={[
          "applicationName",
          "companyName",
          "websiteUrl",
          "applicationUrl",
          "supportEmail",
          "contactEmail",
          "defaultLanguage",
          "timezone",
          "defaultCurrency",
          "registrationEnabled",
          "guestAccessEnabled",
          "emailVerificationRequired",
          "passwordResetEnabled",
          "defaultPackage",
          "privacyPolicyUrl",
          "termsOfServiceUrl",
          "refundPolicyUrl",
          "supportUrl",
          "maintenanceMode",
          "maintenanceMessage",
          "applicationVersion",
          "minimumSupportedVersion",
        ]}
      />
    ) : section === "Feature Manager" ? (
      <Crud
        kind="feature"
        endpoint="admin/features"
        title="Feature Manager"
        description="Manage entitlement features assigned to packages."
        fields={{ key: "", name: "", enabled: true }}
        columns={["key", "name", "enabled"]}
      />
    ) : section === "Notifications" ? (
      <Crud
        kind="notification"
        endpoint="admin/notifications"
        title="Notifications"
        description="Manage extension notifications and scheduled messages."
        fields={{
          title: "",
          body: "",
          campaignId: "",
          couponCode: "",
          ctaLabel: "",
          targetAudience: "EVERYONE",
          scheduledAt: "",
          expiresAt: "",
        }}
        columns={[
          "title",
          "body",
          "campaignId",
          "targetAudience",
          "scheduledAt",
          "expiresAt",
        ]}
      />
    ) : section === "Offers & Campaigns" ? (
      <CampaignsWorkspace />
    ) : section === "Coupon Codes" ? (
      <Crud
        kind="coupon"
        endpoint="admin/coupons"
        title="Coupon Codes"
        description="Manage validated discount codes and redemption windows."
        fields={{
          name: "",
          code: "",
          discountType: "PERCENTAGE",
          discountValue: 0,
          currency: "USD",
          startsAt: "",
          expiresAt: "",
          maxRedemptions: 1,
          maxPerCustomer: 1,
          firstTimeOnly: false,
          duration: "ONCE",
          active: true,
        }}
        columns={[
          "name",
          "code",
          "discountType",
          "discountValue",
          "active",
          "startsAt",
          "expiresAt",
        ]}
      />
    ) : section === "User Feedback" ? (
      <FeedbackPage />
    ) : section === "Roles & Permissions" ? (
      <RolesPage />
    ) : section === "Subscriptions" ? (
      <SubscriptionsPage />
    ) : section === "Usage & Analytics" ? (
      <UsagePage />
    ) : section === "Audit Logs" ? (
      <AuditLogsPage />
    ) : section === "Dashboard" ? (
      <DashboardPage />
    ) : section === "Users" ? (
      <Crud
        kind="user"
        endpoint="admin/users"
        title="Users"
        description="Manage registered customer accounts."
        fields={{ name: "", email: "", password: "" }}
        columns={["name", "email", "emailVerifiedAt", "createdAt"]}
      />
    ) : section === "Admin Users" ? (
      <Crud
        kind="administrator"
        endpoint="admin/admin-users"
        title="Admin Users"
        description="Manage authorized administrator accounts."
        fields={{ name: "", email: "", password: "", roleName: "ADMIN" }}
        columns={["name", "email", "createdAt"]}
      />
    ) : section === "Database & Infrastructure" ? (
      <InfrastructurePage />
    ) : section === "System Health" ? (
      <HealthPage />
    ) : section === "Backups & Restore" ? (
      <BackupsPage />
    ) : section === "Support Tickets" ? (
      <SupportTicketsPage />
    ) : section === "Email Templates" ? (
      <EmailTemplatesPage setNotice={setNotice} />
    ) : (
      <div className="admin-card empty-state error-state">
        This admin module is not available.
      </div>
    );
  return (
    <div className={`admin-shell${darkMode ? " dark-mode" : ""}`}>
      <aside className="admin-side">
        <div className="admin-brand">
          {branding.logo ? (
            <img
              className="admin-brand-logo"
              src={branding.logo}
              alt={branding.name}
            />
          ) : (
            <div className="shield">V</div>
          )}
          <div>
            <b>{branding.name}</b>
            <small>Admin Console</small>
          </div>
        </div>
        <nav className="admin-side-menu" aria-label="Admin navigation">
          {groups.map(([label, items]) => (
            <div key={label}>
              <div className="admin-label">{label}</div>
              {items.map(({ name, icon: Icon }) => (
                <button
                  className={"admin-nav " + (section === name ? "active" : "")}
                  onClick={() => setSection(name)}
                  key={name}
                >
                  <Icon size={18} />
                  {name}
                </button>
              ))}
            </div>
          ))}
        </nav>
        <div className="admin-user account-menu-wrap">
          <div className="avatar">A</div>
          <div>
            <b>
              {adminIdentity?.name || adminIdentity?.email || "Administrator"}
            </b>
            <small>{adminIdentity?.email || "Authenticated session"}</small>
          </div>
          <button
            className="icon-btn"
            onClick={() => setAccountMenu((value) => !value)}
            aria-label="Account menu"
          >
            <UserCog size={16} />
          </button>
          {accountMenu && (
            <div className="account-popover">
              <button
                onClick={() => {
                  setAccountPanel("profile");
                  setAccountMenu(false);
                }}
              >
                My Profile
              </button>
              <button
                onClick={() => {
                  setAccountPanel("sessions");
                  setAccountMenu(false);
                }}
              >
                Active Sessions
              </button>
              <button
                onClick={() => {
                  setAccountPanel("password");
                  setAccountMenu(false);
                }}
              >
                Change Password
              </button>
              <button className="danger-text" onClick={logout}>
                Sign out
              </button>
            </div>
          )}
        </div>
      </aside>
      <main className="admin-main" key={section}>
        <header className="admin-header">
          <div>
            <p className="eyebrow">{branding.name} / Admin</p>
            <h1>{section}</h1>
          </div>
          <div className="admin-header-actions">
            <button
              className="admin-theme-toggle"
              type="button"
              onClick={toggleTheme}
              aria-label={`Switch to ${darkMode ? "light" : "dark"} mode`}
              title={`Switch to ${darkMode ? "light" : "dark"} mode`}
            >
              {darkMode ? <Sun size={17} /> : <Moon size={17} />}
              <span>{darkMode ? "Light mode" : "Dark mode"}</span>
            </button>
            <span className="pill">
              <span
                style={{
                  width: 8,
                  height: 8,
                  background: "#22c55e",
                  borderRadius: 99,
                }}
              />{" "}
              Authenticated
            </span>
          </div>
        </header>
        <div className="admin-content">
          <AnimatePresence mode="wait">
            <motion.div
              key={section}
              initial={{ opacity: 0, y: 4 }}
              animate={{ opacity: 1, y: 0, transition: { duration: 0.12 } }}
            >
              {page}
            </motion.div>
          </AnimatePresence>
        </div>
      </main>
      {accountPanel && (
        <AccountPanel
          mode={accountPanel}
          close={() => setAccountPanel(null)}
          logout={logout}
        />
      )}
      <Notice n={notice} close={() => setNotice(null)} />
    </div>
  );
}
function Login({ login }: { login: (t: string) => void }) {
  const [email, setEmail] = useState(""),
    [password, setPassword] = useState(""),
    [error, setError] = useState(""),
    [loading, setLoading] = useState(false),
    [notice, setNotice] = useState<NoticeType | null>(null);
  const submit = async (e: FormEvent) => {
    e.preventDefault();
    if (loading) return;
    setLoading(true);
    setError("");
    setNotice(null);
    try {
      const r = await fetch(`${API}/auth/login`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ email: email.trim(), password }),
        }),
        b = await r.json().catch(() => ({}));
      if (!r.ok) {
        const message = Array.isArray(b.message)
          ? b.message.join(" ")
          : b.message ?? (r.status === 401 ? "Incorrect email or password." : `Sign-in failed (${r.status}).`);
        setError(message);
        setNotice({ kind: "error", text: message });
        return;
      }
      if (!b.accessToken) throw new Error("The server returned an incomplete sign-in response.");
      localStorage.setItem("zero_proxy_admin_token", b.accessToken);
      if (b.sessionToken) localStorage.setItem("zero_proxy_admin_session", b.sessionToken);
      setNotice({ kind: "success", text: "Signed in successfully." });
      login(b.accessToken);
    } catch (e) {
      const message = e instanceof TypeError
        ? "Unable to reach the API. Set NEXT_PUBLIC_API_URL to your deployed API address."
        : e instanceof Error ? e.message : "Unable to sign in. Please try again.";
      setError(message);
      setNotice({ kind: "error", text: message });
    } finally {
      setLoading(false);
    }
  };
  return (
    <main className="admin-login-shell">
      <form className="admin-card admin-login" onSubmit={submit}>
        <div className="admin-brand">
          <div className="shield">Z</div>
          <div>
            <b>VEEPRO</b>
            <small>Admin Console</small>
          </div>
        </div>
        <h1>Admin sign in</h1>
        <input
          className="search"
          type="email"
          placeholder="Email"
          required
          value={email}
          onChange={(e) => setEmail(e.target.value)}
        />
        <input
          className="search"
          type="password"
          placeholder="Password"
          required
          value={password}
          onChange={(e) => setPassword(e.target.value)}
        />
        <button className="primary" type="submit" disabled={loading}>
          {loading ? "Signing in…" : "Sign in"}
        </button>
        {error && <p className="admin-login-error" role="alert">{error}</p>}
      </form>
      <Notice n={notice} close={() => setNotice(null)} />
    </main>
  );
}
const popupStarterConfiguration = {
  exclusiveLabel: "Exclusive Offer",
  headline: "Upgrade for {{discount_percentage}}% OFF",
  highlightedHeadline: "{{discount_percentage}}% OFF",
  subtitle: "Unlock the full VEEPRO experience",
  description: "Premium access with an offer configured by your administrator.",
  icon: "🎁",
  imageUrl: "",
  benefits: [],
  showExclusiveLabel: true,
  showSubtitle: true,
  showImage: true,
  showBenefits: true,
  showPricing: true,
  showCoupon: true,
  showCountdown: true,
  showCloseButton: true,
  showMaybeLater: true,
  showPrimaryButton: true,
  showSecondaryButton: false,
  originalPrice: "{{currency}} {{original_price}}",
  discountedPrice: "{{currency}} {{discounted_price}}",
  primaryButtonText: "Claim offer",
  secondaryButtonText: "Learn more",
  maybeLaterText: "Maybe later",
  lightBackground: "#ffffff",
  darkBackground: "#10233d",
  lightText: "#14243a",
  darkText: "#ffffff",
  buttonBackground: "#2478ed",
  buttonText: "#ffffff",
  borderColor: "#3f6a9d",
  cornerRadius: 24,
  popupWidth: 420,
  maxHeight: 760,
  spacing: 20,
  lightFontSize: 20,
  darkFontSize: 20,
  imagePosition: "top",
  entranceAnimation: "slide-up",
  exitAnimation: "fade",
};
function PopupTemplatePreview({
  configuration,
  dark = true,
}: {
  configuration: any;
  dark?: boolean;
}) {
  const cfg = configuration ?? {};
  const bg = dark ? cfg.darkBackground : cfg.lightBackground;
  const color = dark ? cfg.darkText : cfg.lightText;
  return (
    <div
      className="popup-template-preview"
      style={{
        background: bg || "#10233d",
        color: color || "#fff",
        borderRadius: `${Number(cfg.cornerRadius ?? 24)}px`,
        maxHeight: `${Number(cfg.maxHeight ?? 760)}px`,
      }}
    >
      {cfg.showCloseButton !== false && (
        <span className="popup-preview-close">×</span>
      )}
      {cfg.showExclusiveLabel !== false && (
        <span className="popup-preview-kicker">
          {cfg.exclusiveLabel || "Exclusive Offer"}
        </span>
      )}
      {cfg.showImage !== false &&
        (cfg.imageUrl || cfg.icon) &&
        (/^(data:image\/|https?:\/\/|\/)/i.test(String(cfg.imageUrl || "")) ? (
          <img src={cfg.imageUrl} alt="" />
        ) : (
          <span className="popup-preview-icon">{cfg.icon || "🎁"}</span>
        ))}
      <h2>{cfg.headline || "Your offer headline"}</h2>
      {cfg.highlightedHeadline && (
        <strong className="template-highlight">
          {cfg.highlightedHeadline}
        </strong>
      )}
      {cfg.showSubtitle !== false && (
        <p className="template-subtitle">{cfg.subtitle || "Offer subtitle"}</p>
      )}
      <p>{cfg.description || "Offer description"}</p>
      {cfg.showBenefits !== false &&
        Array.isArray(cfg.benefits) &&
        cfg.benefits.length > 0 && (
          <ul className="template-benefits">
            {cfg.benefits.map((item: string) => (
              <li key={item}>
                <Check size={15} /> {item}
              </li>
            ))}
          </ul>
        )}
      {cfg.showPricing && (
        <div className="template-pricing">
          <del>{cfg.originalPrice || "Original price"}</del>
          <strong>{cfg.discountedPrice || "Discounted price"}</strong>
        </div>
      )}
      {cfg.showCoupon && (
        <div className="preview-coupon">
          COUPON CODE <b>{cfg.couponCode || "COUPON"}</b>
          <button type="button">Copy</button>
        </div>
      )}
      {cfg.showPrimaryButton !== false && (
        <button type="button" className="preview-primary">
          {cfg.primaryButtonText || "Claim offer"} →
        </button>
      )}
      {cfg.showSecondaryButton && (
        <button type="button" className="preview-secondary">
          {cfg.secondaryButtonText || "Learn more"}
        </button>
      )}
      {cfg.showMaybeLater !== false && (
        <span className="preview-later">
          {cfg.maybeLaterText || "Maybe later"}
        </span>
      )}
    </div>
  );
}
function PopupTemplatesPage() {
  const [rows, setRows] = useState<any[]>([]),
    [selected, setSelected] = useState<any | null>(null),
    [configuration, setConfiguration] = useState<any>(
      popupStarterConfiguration,
    ),
    [query, setQuery] = useState(""),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [saving, setSaving] = useState(false);
  const load = useCallback(async () => {
    const response = await adminFetch(`${API}/admin/popup-templates`);
    if (!response.ok) throw Error("Unable to load popup templates");
    setRows(await response.json());
  }, []);
  useEffect(() => {
    void load().catch((error) =>
      setNotice({ kind: "error", text: error.message }),
    );
  }, [load]);
  const edit = (row?: any) => {
    setSelected(row ?? {});
    setConfiguration({
      ...popupStarterConfiguration,
      ...(row?.configuration ?? {}),
    });
  };
  const setValue = (key: string, value: any) =>
    setConfiguration((current: any) => ({ ...current, [key]: value }));
  const save = async () => {
    if (!selected) return;
    setSaving(true);
    try {
      const response = await adminFetch(
        `${API}/admin/popup-templates${selected.id ? `/${selected.id}` : ""}`,
        {
          method: selected.id ? "PUT" : "POST",
          headers: { ...headers(), "Content-Type": "application/json" },
          body: JSON.stringify({
            name: selected.name?.trim(),
            configuration,
            active: selected.active !== false,
            starterKey: selected.starterKey || undefined,
          }),
        },
      );
      const body = await response.json().catch(() => ({}));
      if (!response.ok)
        throw Error(
          Array.isArray(body.message)
            ? body.message.join(". ")
            : (body.message ?? "Unable to save template"),
        );
      setNotice({ kind: "success", text: "Popup template saved" });
      setSelected(null);
      await load();
    } catch (error) {
      setNotice({
        kind: "error",
        text:
          error instanceof Error ? error.message : "Unable to save template",
      });
    } finally {
      setSaving(false);
    }
  };
  const action = async (id: string, path: string) => {
    const response = await adminFetch(
      `${API}/admin/popup-templates/${id}/${path}`,
      { method: "POST", headers: headers() },
    );
    if (!response.ok) throw Error("Template action failed");
    await load();
  };
  const remove = async (id: string) => {
    if (!(await confirmWithDialog("Delete this popup template? Linked campaigns will keep working without the template.", "Delete popup template?")))
      return;
    const response = await adminFetch(`${API}/admin/popup-templates/${id}`, {
      method: "DELETE",
      headers: headers(),
    });
    if (!response.ok) throw Error("Template cannot be deleted");
    await load();
  };
  const uploadImage = async (file: File) => {
    if (file.size > 5 * 1024 * 1024) {
      setNotice({ kind: "error", text: "Images must be 5 MB or smaller" });
      return;
    }
    const reader = new FileReader();
    reader.onload = () => setValue("imageUrl", String(reader.result ?? ""));
    reader.readAsDataURL(file);
  };
  const benefits = Array.isArray(configuration.benefits)
    ? configuration.benefits
    : [];
  const setBenefit = (index: number, value: string) =>
    setValue(
      "benefits",
      benefits.map((item: string, itemIndex: number) =>
        itemIndex === index ? value : item,
      ),
    );
  return (
    <div className="popup-templates-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>Popup Templates</h2>
          <p>Reusable, database-backed popup designs for campaign offers.</p>
        </div>
        <button className="primary" onClick={() => edit()}>
          <Plus size={16} /> Create template
        </button>
      </div>
      {selected ? (
        <div className="popup-builder admin-card">
          <div className="popup-builder-head">
            <div>
              <h3>Visual Popup Template Builder</h3>
              <p>
                Structured settings render in the extension without executable
                HTML or JavaScript.
              </p>
            </div>
            <div className="popup-builder-actions">
              <button className="secondary" onClick={() => setSelected(null)}>
                Cancel
              </button>
              <button
                className="primary"
                disabled={saving || !selected.name?.trim()}
                onClick={() => void save()}
              >
                <Save size={16} /> {saving ? "Saving…" : "Save template"}
              </button>
            </div>
          </div>
          <div className="popup-builder-grid">
            <div className="popup-builder-controls">
              <label className="admin-field">
                <span>Template name</span>
                <input
                  value={selected.name ?? ""}
                  onChange={(event) =>
                    setSelected({ ...selected, name: event.target.value })
                  }
                  required
                />
              </label>
              <div className="admin-form-grid">
                {[
                  ["exclusiveLabel", "Exclusive offer label"],
                  ["headline", "Headline"],
                  ["highlightedHeadline", "Highlighted headline"],
                  ["subtitle", "Subtitle"],
                  ["description", "Description"],
                  ["primaryButtonText", "Primary CTA"],
                  ["secondaryButtonText", "Secondary button"],
                  ["maybeLaterText", "Maybe later text"],
                  ["originalPrice", "Original price"],
                  ["discountedPrice", "Discounted price"],
                ].map(([key, label]) => (
                  <label className="admin-field" key={key}>
                    <span>{label}</span>
                    {key === "description" ? (
                      <textarea
                        value={configuration[key] ?? ""}
                        onChange={(event) => setValue(key, event.target.value)}
                        rows={3}
                      />
                    ) : (
                      <input
                        value={configuration[key] ?? ""}
                        onChange={(event) => setValue(key, event.target.value)}
                      />
                    )}
                  </label>
                ))}
              </div>
              <label className="admin-field">
                <span>Image upload</span>
                <input
                  type="file"
                  accept="image/*"
                  onChange={(event) => {
                    const file = event.target.files?.[0];
                    if (file) void uploadImage(file);
                  }}
                />
              </label>
              <div className="template-icon-row">
                <label className="admin-field">
                  <span>Icon</span>
                  <select
                    value={configuration.icon ?? "🎁"}
                    onChange={(event) => setValue("icon", event.target.value)}
                  >
                    {["🎁", "⭐", "⚡", "👋", "🔄", "📶", "🚀", "💎"].map(
                      (icon) => (
                        <option key={icon}>{icon}</option>
                      ),
                    )}
                  </select>
                </label>
                <label className="admin-field">
                  <span>Image position</span>
                  <select
                    value={configuration.imagePosition ?? "top"}
                    onChange={(event) =>
                      setValue("imagePosition", event.target.value)
                    }
                  >
                    <option>top</option>
                    <option>center</option>
                    <option>bottom</option>
                  </select>
                </label>
              </div>
              <div className="builder-section">
                <strong>Benefits</strong>
                {benefits.map((item: string, index: number) => (
                  <div className="benefit-editor" key={`${index}-${item}`}>
                    <input
                      value={item}
                      onChange={(event) =>
                        setBenefit(index, event.target.value)
                      }
                      placeholder="Benefit text"
                    />
                    <button
                      type="button"
                      className="secondary compact"
                      onClick={() =>
                        setValue(
                          "benefits",
                          benefits.filter(
                            (_: string, itemIndex: number) =>
                              itemIndex !== index,
                          ),
                        )
                      }
                    >
                      Remove
                    </button>
                    <button
                      type="button"
                      className="secondary compact"
                      disabled={index === 0}
                      onClick={() => {
                        const next = [...benefits];
                        [next[index - 1], next[index]] = [
                          next[index],
                          next[index - 1],
                        ];
                        setValue("benefits", next);
                      }}
                    >
                      ↑
                    </button>
                    <button
                      type="button"
                      className="secondary compact"
                      disabled={index === benefits.length - 1}
                      onClick={() => {
                        const next = [...benefits];
                        [next[index + 1], next[index]] = [
                          next[index],
                          next[index + 1],
                        ];
                        setValue("benefits", next);
                      }}
                    >
                      ↓
                    </button>
                  </div>
                ))}
                <button
                  type="button"
                  className="secondary compact"
                  onClick={() =>
                    setValue("benefits", [...benefits, "New benefit"])
                  }
                >
                  <Plus size={14} /> Add benefit
                </button>
              </div>
              <div className="builder-section">
                <strong>Optional components</strong>
                <div className="builder-toggle-grid">
                  {[
                    ["showExclusiveLabel", "Exclusive label"],
                    ["showSubtitle", "Subtitle"],
                    ["showImage", "Image"],
                    ["showBenefits", "Benefits"],
                    ["showPricing", "Pricing"],
                    ["showCoupon", "Coupon code"],
                    ["showCountdown", "Countdown"],
                    ["showCloseButton", "Close button"],
                    ["showMaybeLater", "Maybe later"],
                    ["showPrimaryButton", "Primary button"],
                    ["showSecondaryButton", "Secondary button"],
                  ].map(([key, label]) => (
                    <label key={key}>
                      <input
                        type="checkbox"
                        checked={configuration[key] !== false}
                        onChange={(event) =>
                          setValue(key, event.target.checked)
                        }
                      />{" "}
                      {label}
                    </label>
                  ))}
                </div>
              </div>
              <div className="builder-section">
                <strong>Visual styling</strong>
                <div className="color-grid">
                  {[
                    ["lightBackground", "Light background"],
                    ["darkBackground", "Dark background"],
                    ["lightText", "Light text"],
                    ["darkText", "Dark text"],
                    ["buttonBackground", "Button background"],
                    ["buttonText", "Button text"],
                    ["borderColor", "Border color"],
                  ].map(([key, label]) => (
                    <label key={key}>
                      <span>{label}</span>
                      <input
                        type="color"
                        value={
                          /^#[0-9a-f]{6}$/i.test(configuration[key] ?? "")
                            ? configuration[key]
                            : "#10233d"
                        }
                        onChange={(event) => setValue(key, event.target.value)}
                      />
                    </label>
                  ))}
                </div>
                <div className="range-grid">
                  {[
                    ["cornerRadius", "Corner radius", 8, 40],
                    ["popupWidth", "Popup width", 320, 600],
                    ["maxHeight", "Maximum height", 420, 900],
                    ["spacing", "Spacing", 8, 36],
                    ["lightFontSize", "Light font size", 14, 32],
                    ["darkFontSize", "Dark font size", 14, 32],
                  ].map(([key, label, min, max]) => (
                    <label key={key}>
                      <span>
                        {label}: {configuration[String(key)] ?? min}px
                      </span>
                      <input
                        type="range"
                        min={min as number}
                        max={max as number}
                        value={configuration[String(key)] ?? min}
                        onChange={(event) =>
                          setValue(String(key), Number(event.target.value))
                        }
                      />
                    </label>
                  ))}
                </div>
              </div>
              <div className="template-animation-row">
                <label className="admin-field">
                  <span>Entrance animation</span>
                  <select
                    value={configuration.entranceAnimation ?? "slide-up"}
                    onChange={(event) =>
                      setValue("entranceAnimation", event.target.value)
                    }
                  >
                    <option>fade</option>
                    <option>slide-up</option>
                    <option>scale</option>
                  </select>
                </label>
                <label className="admin-field">
                  <span>Exit animation</span>
                  <select
                    value={configuration.exitAnimation ?? "fade"}
                    onChange={(event) =>
                      setValue("exitAnimation", event.target.value)
                    }
                  >
                    <option>fade</option>
                    <option>slide-down</option>
                    <option>scale</option>
                  </select>
                </label>
              </div>
            </div>
            <div className="popup-builder-preview">
              <span className="muted">Live extension preview</span>
              <PopupTemplatePreview configuration={configuration} />
              <div className="preview-mode-note">
                Preview uses the same structured configuration renderer as the
                extension.
              </div>
            </div>
          </div>
        </div>
      ) : (
        <div className="admin-card table-card">
          <div className="table-toolbar">
            <input
              className="search"
              placeholder="Search popup templates…"
              value={query}
              onChange={(event) => setQuery(event.target.value)}
            />
            <button className="secondary" onClick={() => void load()}>
              Refresh
            </button>
            <span className="muted">
              {
                rows.filter((row) =>
                  row.name.toLowerCase().includes(query.toLowerCase()),
                ).length
              }{" "}
              templates
            </span>
          </div>
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Status</th>
                  <th>Linked campaigns</th>
                  <th>Updated</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {rows
                  .filter((row) =>
                    row.name.toLowerCase().includes(query.toLowerCase()),
                  )
                  .map((row) => (
                    <tr key={row.id}>
                      <td>
                        <strong>{row.name}</strong>
                        {row.starterKey && (
                          <small className="muted">Starter template</small>
                        )}
                      </td>
                      <td>
                        <span
                          className={`table-status ${row.active ? "on" : "off"}`}
                        >
                          {row.active ? "Active" : "Inactive"}
                        </span>
                      </td>
                      <td>{row._count?.campaigns ?? 0}</td>
                      <td>{new Date(row.updatedAt).toLocaleString()}</td>
                      <td className="popup-template-actions">
                        <button
                          className="secondary compact"
                          onClick={() => edit(row)}
                        >
                          Edit
                        </button>
                        <button
                          className="secondary compact"
                          onClick={() => void action(row.id, "duplicate")}
                        >
                          Duplicate
                        </button>
                        <button
                          className="secondary compact"
                          onClick={() =>
                            void action(
                              row.id,
                              row.active ? "deactivate" : "activate",
                            )
                          }
                        >
                          {row.active ? "Deactivate" : "Activate"}
                        </button>
                        <button
                          className="danger compact"
                          onClick={() => void remove(row.id)}
                        >
                          Delete
                        </button>
                      </td>
                    </tr>
                  ))}
              </tbody>
            </table>
          </div>
        </div>
      )}
    </div>
  );
}
function CampaignsWorkspace() {
  const [tab, setTab] = useState<
    "overview" | "campaigns" | "banners" | "popups" | "templates"
  >("overview");
  const fields = {
    internalName: "",
    publicTitle: "",
    subtitle: "",
    description: "",
    imageUrl: "",
    icon: "",
    lightBackgroundColor: "#eaf2ff",
    darkBackgroundColor: "#1b3557",
    lightTextColor: "#14243a",
    darkTextColor: "#ffffff",
    ctaLabel: "View offer",
    packageId: "",
    couponCode: "",
    placement: "BANNER_AND_POPUP",
    trigger: "LAUNCH",
    audience: "EVERYONE",
    startsAt: "",
    endsAt: "",
    timezone: "UTC",
    frequency: "ONCE_PER_CAMPAIGN",
    cooldownMinutes: 0,
    dismissible: true,
    countdownEnabled: false,
    priority: 0,
    active: true,
    popupTemplateId: "",
    bannerEnabled: true,
    autoPopupEnabled: true,
    bannerClickAction: "OPEN_POPUP_TEMPLATE",
    bannerExternalUrl: "",
  };
  return (
    <div className="campaign-workspace">
      <div className="campaign-workspace-tabs" role="tablist">
        {[
          ["overview", "Overview"],
          ["campaigns", "Campaigns"],
          ["banners", "Banners"],
          ["popups", "Popups"],
          ["templates", "Popup Templates"],
        ].map(([value, label]) => (
          <button
            type="button"
            key={value}
            className={tab === value ? "active" : ""}
            onClick={() => setTab(value as typeof tab)}
          >
            {label}
          </button>
        ))}
      </div>
      {tab === "templates" ? (
        <PopupTemplatesPage />
      ) : (
        <Crud
          key={tab}
          kind="campaign"
          endpoint="admin/campaigns"
          title={
            tab === "overview"
              ? "Offers & Campaigns"
              : tab[0].toUpperCase() + tab.slice(1)
          }
          description="Create database-driven banners, popups and promotional campaigns."
          fields={fields}
          columns={[
            "internalName",
            "publicTitle",
            "placement",
            "audience",
            "active",
            "startsAt",
            "endsAt",
          ]}
          duplicate
          hideCampaignTabs
          campaignInitialTab={
            tab === "banners"
              ? "banners"
              : tab === "popups"
                ? "popups"
                : "overview"
          }
        />
      )}
    </div>
  );
}
export default function Admin() {
  const [token, setToken] = useState("");
  useEffect(() => {
    const saved =
      localStorage.getItem("zero_proxy_admin_token") ??
      sessionStorage.getItem("zero_proxy_admin_token") ??
      "";
    const session =
      localStorage.getItem("zero_proxy_admin_session") ??
      sessionStorage.getItem("zero_proxy_admin_session") ??
      "";
    if (!saved) {
      setToken("");
      return;
    }
    const validate = (accessToken: string) =>
      fetch(`${API}/admin/dashboard`, {
        headers: {
          Accept: "application/json",
          Authorization: `Bearer ${saved}`,
        },
      });
    validate(saved)
      .then(async (r) => {
        if (r.ok) {
          setToken(saved);
          return;
        }
        if (!session) {
          setToken("");
          return;
        }
        const refreshed = await fetch(`${API}/auth/refresh`, {
          method: "POST",
          headers: { "Content-Type": "application/json" },
          body: JSON.stringify({ sessionToken: session }),
        }).catch(() => null);
        if (!refreshed?.ok) {
          setToken("");
          return;
        }
        const body = await refreshed.json();
        localStorage.setItem("zero_proxy_admin_token", body.accessToken);
        localStorage.setItem(
          "zero_proxy_admin_session",
          body.sessionToken || session,
        );
        setToken(body.accessToken);
      })
      .catch(() => setToken(""));
  }, []);
  return token ? (
    <Shell
      logout={() => {
        localStorage.removeItem("zero_proxy_admin_token");
        localStorage.removeItem("zero_proxy_admin_session");
        sessionStorage.removeItem("zero_proxy_admin_token");
        sessionStorage.removeItem("zero_proxy_admin_session");
        setToken("");
      }}
    />
  ) : (
    <Login login={setToken} />
  );
}
function HealthPage() {
  const [rows, setRows] = useState<any[]>([]),
    [loading, setLoading] = useState(true),
    [error, setError] = useState("");
  const load = async () => {
    setLoading(true);
    try {
      const response = await fetch(`${API}/admin/health`, {
        headers: headers(),
      });
      const body = await response.json();
      if (!response.ok) throw Error(body.message ?? "Health check failed");
      setRows(body.services ?? []);
      setError("");
    } catch (e) {
      setError(e instanceof Error ? e.message : "Health check failed");
    }
    setLoading(false);
  };
  useEffect(() => {
    void load();
  }, []);
  return (
    <div className="resource-page">
      <div className="toolbar">
        <div>
          <h2>System Health</h2>
          <p>Only verified service responses are shown as healthy.</p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          {loading ? "Checking…" : "Run all health checks"}
        </button>
      </div>
      {error && <div className="admin-card error-state">{error}</div>}
      <div className="health-grid">
        {rows.map((row) => (
          <div className="admin-card health-card" key={row.service}>
            <h3>{row.service}</h3>
            <span className={"health-status " + row.status.toLowerCase()}>
              {row.status}
            </span>
            <p>{row.detail}</p>
          </div>
        ))}
      </div>
    </div>
  );
}
function InfrastructurePage() {
  const [data, setData] = useState<any>(),
    [error, setError] = useState("");
  const load = async () => {
    try {
      const r = await fetch(`${API}/admin/infrastructure`, {
        headers: headers(),
      });
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Unable to load infrastructure");
      setData(b);
      setError("");
    } catch (e) {
      setError(
        e instanceof Error ? e.message : "Unable to load infrastructure",
      );
    }
  };
  useEffect(() => {
    void load();
  }, []);
  return (
    <div className="resource-page">
      <div className="toolbar">
        <div>
          <h2>Database & Infrastructure</h2>
          <p>
            Server diagnostics with protected credentials and verified MySQL
            status.
          </p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh status
        </button>
      </div>
      {error ? (
        <div className="admin-card error-state">{error}</div>
      ) : (
        <div className="health-grid">
          {[
            [
              "Database",
              data?.database?.status ?? "Checking…",
              data?.database?.detail ?? "",
            ],
            [
              "Environment",
              data?.environment ?? "Checking…",
              `API ${data?.apiVersion ?? ""}`,
            ],
            [
              "Runtime",
              data?.nodeVersion ?? "Checking…",
              `Uptime ${data?.uptimeSeconds ?? 0}s`,
            ],
            ["Credentials", "Protected", data?.credentials ?? ""],
          ].map(([title, status, detail]) => (
            <div className="admin-card health-card" key={String(title)}>
              <h3>{title}</h3>
              <span className={"health-status " + String(status).toLowerCase()}>
                {String(status)}
              </span>
              <p>{String(detail)}</p>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
function BackupsPage() {
  const [data, setData] = useState<any>({ items: [] }),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [loading, setLoading] = useState(true);
  const load = async () => {
    setLoading(true);
    try {
      const r = await fetch(`${API}/admin/backups`, { headers: headers() });
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Unable to load backups");
      setData(b);
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to load backups",
      });
    } finally {
      setLoading(false);
    }
  };
  useEffect(() => {
    void load();
  }, []);
  const create = async () => {
    try {
      const r = await fetch(`${API}/admin/backups`, {
        method: "POST",
        headers: headers(),
      });
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Backup failed");
      setNotice({ kind: "success", text: `Backup ${b.name} created` });
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Backup failed",
      });
    }
  };
  const remove = async (name: string) => {
    if (!(await confirmWithDialog(`Delete backup ${name}? This cannot be undone.`, "Delete backup?")))
      return;
    try {
      const r = await fetch(
        `${API}/admin/backups/${encodeURIComponent(name)}`,
        { method: "DELETE", headers: headers() },
      );
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Unable to delete backup");
      setNotice({ kind: "success", text: "Backup deleted" });
      await load();
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to delete backup",
      });
    }
  };
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>Backups & Restore</h2>
          <p>
            Protected MySQL backups stored outside the public web directory.
          </p>
        </div>
        <button
          className="primary"
          onClick={() => void create()}
          disabled={!data.configured || loading}
        >
          Create backup
        </button>
      </div>
      <div className="admin-card">
        <h3>
          {data.configured
            ? "Backup storage configured"
            : "Backup storage not configured"}
        </h3>
        <p className="muted">
          {data.message ?? "Backups are created by the server using mysqldump."}
        </p>
      </div>
      <div className="admin-card table-card">
        <div className="table-toolbar">
          <strong>Available backups</strong>
          <button className="secondary" onClick={() => void load()}>
            Refresh
          </button>
        </div>
        {data.items?.length ? (
          <table className="admin-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Size</th>
                <th>Created</th>
                <th>Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              {data.items.map((item: any) => (
                <tr key={item.name}>
                  <td>{item.name}</td>
                  <td>{item.sizeBytes} bytes</td>
                  <td>{new Date(item.createdAt).toLocaleString()}</td>
                  <td>{item.status}</td>
                  <td>
                    <button
                      className="danger compact"
                      onClick={() => void remove(item.name)}
                    >
                      Delete
                    </button>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        ) : (
          <div className="empty-state">
            {loading ? "Loading backups…" : "No backups available."}
          </div>
        )}
      </div>
    </div>
  );
}
function TicketReply({ ticket, done }: { ticket: any; done: () => void }) {
  const [body, setBody] = useState(""),
    [error, setError] = useState(""),
    [internal, setInternal] = useState(false),
    [saving, setSaving] = useState(false);
  const submit = async (e: FormEvent) => {
    e.preventDefault();
    if (!body.trim()) return;
    setSaving(true);
    try {
      const r = await fetch(
        `${API}/admin/support-tickets/${ticket.id}/messages`,
        {
          method: "POST",
          headers: { ...headers(), "Content-Type": "application/json" },
          body: JSON.stringify({
            authorEmail: "admin@veepro.local",
            body: body.trim(),
            internal,
          }),
        },
      );
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Reply failed");
      setBody("");
      setInternal(false);
      done();
    } catch (e) {
      setError(e instanceof Error ? e.message : "Reply failed");
    } finally {
      setSaving(false);
    }
  };
  return (
    <form className="ticket-reply" onSubmit={submit}>
      <h4>Reply to customer</h4>
      <textarea
        className="search"
        rows={4}
        value={body}
        onChange={(e) => setBody(e.target.value)}
        placeholder="Write a reply…"
        required
      />
      <button className="primary" disabled={saving}>
        {saving ? "Saving…" : internal ? "Add internal note" : "Send reply"}
      </button>
      <label className="permission-item">
        <input
          type="checkbox"
          checked={internal}
          onChange={(e) => setInternal(e.target.checked)}
        />{" "}
        Internal note (not visible to customer)
      </label>
      {error && <p className="error-state">{error}</p>}
    </form>
  );
}
function SupportTicketsPage() {
  const [tickets, setTickets] = useState<any[]>([]),
    [admins, setAdmins] = useState<any[]>([]),
    [selected, setSelected] = useState<any>(null),
    [query, setQuery] = useState(""),
    [notice, setNotice] = useState<NoticeType | null>(null),
    [loading, setLoading] = useState(true);
  const load = async () => {
    setLoading(true);
    try {
      const r = await fetch(`${API}/admin/support-tickets`, {
        headers: headers(),
      });
      const b = await r.json();
      if (!r.ok) throw Error(b.message ?? "Unable to load tickets");
      setTickets(b);
      if (selected)
        setSelected(b.find((item: any) => item.id === selected.id) ?? null);
    } catch (e) {
      setNotice({
        kind: "error",
        text: e instanceof Error ? e.message : "Unable to load tickets",
      });
    } finally {
      setLoading(false);
    }
  };
  useEffect(() => {
    void load();
    void fetch(`${API}/admin/admin-users`, { headers: headers() })
      .then((r) => r.json())
      .then(setAdmins)
      .catch(() => undefined);
  }, []); // eslint-disable-line react-hooks/exhaustive-deps
  const updateStatus = async (
    status: string,
    assignedAdminId = selected?.assignedAdminId ?? null,
  ) => {
    if (!selected) return;
    const r = await fetch(`${API}/admin/support-tickets/${selected.id}`, {
      method: "PUT",
      headers: { ...headers(), "Content-Type": "application/json" },
      body: JSON.stringify({
        customerEmail: selected.customerEmail,
        subject: selected.subject,
        category: selected.category,
        priority: selected.priority,
        status,
        assignedAdminId,
      }),
    });
    const b = await r.json();
    if (!r.ok) {
      setNotice({
        kind: "error",
        text: b.message ?? "Unable to update ticket",
      });
      return;
    }
    setNotice({ kind: "success", text: "Ticket status updated" });
    await load();
  };
  const visible = tickets.filter((item) =>
    `${item.ticketNumber} ${item.customerEmail} ${item.subject}`
      .toLowerCase()
      .includes(query.toLowerCase()),
  );
  return (
    <div className="resource-page">
      <Notice n={notice} close={() => setNotice(null)} />
      <div className="toolbar">
        <div>
          <h2>Support Tickets</h2>
          <p>
            Manage customer conversations, internal notes, assignment and
            status.
          </p>
        </div>
        <button className="secondary" onClick={() => void load()}>
          Refresh
        </button>
      </div>
      <div className="admin-card table-card">
        <div className="table-toolbar">
          <input
            className="search"
            placeholder="Search tickets…"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
          />
        </div>
        {loading ? (
          <div className="empty-state">Loading tickets…</div>
        ) : visible.length ? (
          <div className="admin-table-wrap">
            <table className="admin-table">
              <thead>
                <tr>
                  <th>Ticket</th>
                  <th>Customer</th>
                  <th>Subject</th>
                  <th>Priority</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                {visible.map((item) => (
                  <tr key={item.id}>
                    <td>{item.ticketNumber}</td>
                    <td>{item.customerEmail}</td>
                    <td>{item.subject}</td>
                    <td>{item.priority}</td>
                    <td>{item.status}</td>
                    <td>
                      <button
                        className="secondary compact"
                        onClick={() => setSelected(item)}
                      >
                        Open
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        ) : (
          <div className="empty-state">No support tickets found.</div>
        )}
      </div>
      {selected && (
        <Drawer
          title={`${selected.ticketNumber}: ${selected.subject}`}
          close={() => setSelected(null)}
        >
          <div className="ticket-detail">
            <p>
              <strong>{selected.customerEmail}</strong> · {selected.category} ·{" "}
              {selected.priority}
            </p>
            <label className="admin-field">
              <span>Status</span>
              <select
                className="search"
                value={selected.status}
                onChange={(e) => {
                  setSelected({ ...selected, status: e.target.value });
                  void updateStatus(e.target.value);
                }}
              >
                <option>OPEN</option>
                <option>IN_PROGRESS</option>
                <option>RESOLVED</option>
                <option>CLOSED</option>
                <option>ARCHIVED</option>
              </select>
            </label>
            <label className="admin-field">
              <span>Assigned administrator</span>
              <select
                className="search"
                value={selected.assignedAdminId ?? ""}
                onChange={(e) => {
                  const assignedAdminId = e.target.value || null;
                  setSelected({ ...selected, assignedAdminId });
                  void updateStatus(selected.status, assignedAdminId);
                }}
              >
                <option value="">Unassigned</option>
                {admins.map((admin) => (
                  <option key={admin.id} value={admin.id}>
                    {admin.name ?? admin.email}
                  </option>
                ))}
              </select>
            </label>
            <div className="ticket-thread">
              {selected.messages?.length ? (
                selected.messages.map((message: any) => (
                  <div
                    className={
                      message.internal
                        ? "ticket-message internal"
                        : "ticket-message"
                    }
                    key={message.id}
                  >
                    <b>
                      {message.internal ? "Internal note" : message.authorEmail}
                    </b>
                    <small>
                      {new Date(message.createdAt).toLocaleString()}
                    </small>
                    <p>{message.body}</p>
                  </div>
                ))
              ) : (
                <div className="empty-state">No messages yet.</div>
              )}
            </div>
            <TicketReply
              ticket={selected}
              done={async () => {
                await load();
              }}
            />
          </div>
        </Drawer>
      )}
    </div>
  );
}

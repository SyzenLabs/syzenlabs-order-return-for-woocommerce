import { useState } from "react";
import { Link, useParams, useSearchParams } from "react-router-dom";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import {
  ArrowLeft,
  ArrowUpRight,
  Check,
  ChevronRight,
  Clock3,
  LockKeyhole,
  Mail,
  MessageSquare,
  Package,
  ShieldCheck,
  UserRound,
} from "lucide-react";
import { api, post } from "@/lib/api";
import { __, initials, money } from "@/lib/utils";
import {
  Badge,
  ErrorState,
  PageHeader,
  Panel,
  Skeleton,
  Spinner,
  statusLabels,
} from "@/components/common";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/input";
import { NativePanel } from "@/components/native-panel";
import { ActionDialog, actionLabels } from "./detail/action-dialog";
import { Photos } from "./detail/photos";

function Timeline({ view }) {
  const [note, setNote] = useState("");
  const queryClient = useQueryClient();
  const mutation = useMutation({
    mutationFn: () =>
      post(`returns/${view.id}/actions`, { target: "note", note }),
    onSuccess: () => {
      setNote("");
      toast.success(__("Private note saved."));
      queryClient.invalidateQueries({ queryKey: ["return", String(view.id)] });
    },
  });
  return (
    <Panel
      title={__("Activity & notes")}
      description={__("The full story of this return, in one place.")}
      action={<Clock3 size={17} className="muted" aria-hidden="true" />}
    >
      <form
        className="note-form"
        onSubmit={(event) => {
          event.preventDefault();
          mutation.mutate();
        }}
      >
        <label htmlFor="staff-note">
          <LockKeyhole size={13} aria-hidden="true" />
          {__("Private staff note")}
        </label>
        <Textarea
          id="staff-note"
          disabled={mutation.isPending}
          rows={3}
          maxLength={5000}
          required
          value={note}
          onChange={(event) => setNote(event.target.value)}
          placeholder={__("Leave a little context for your team…")}
        />
        <div>
          <span>{__("Only visible to your team.")}</span>
          <Button
            type="submit"
            variant="outline"
            size="sm"
            disabled={mutation.isPending || !note.trim()}
          >
            {mutation.isPending ? <Spinner /> : <MessageSquare />}
            {__("Add note")}
          </Button>
        </div>
        {mutation.error && (
          <p role="alert" className="field-error">
            {mutation.error.message}
          </p>
        )}
      </form>
      <ol className="activity-timeline">
        {[...view.events].reverse().map((event) => (
          <li key={event.id}>
            <span
              className={`event-icon ${event.visibility === "internal" ? "event-private" : ""}`}
            >
              {event.visibility === "internal" ? (
                <LockKeyhole size={13} aria-hidden="true" />
              ) : (
                <Check size={13} aria-hidden="true" />
              )}
            </span>
            <div>
              <div className="event-header">
                <strong>
                  {event.to_status
                    ? statusLabels[event.to_status]
                    : __("Staff note")}
                </strong>
                <time>{event.date_label}</time>
              </div>
              <small>
                {event.visibility === "internal"
                  ? __("Private · Staff")
                  : __("Customer visible")}{" "}
                {event.actor_type === "staff" ? `#${event.actor_id}` : ""}
              </small>
              {event.note && <p>{event.note}</p>}
            </div>
          </li>
        ))}
      </ol>
    </Panel>
  );
}

export function DetailPage() {
  const { id } = useParams();
  const [params] = useSearchParams();
  const [target, setTarget] = useState(null);
  const preview = params.get("preview");
  const {
    data: view,
    isPending,
    error,
    refetch,
  } = useQuery({
    queryKey: ["return", id, preview || ""],
    queryFn: ({ signal }) =>
      api(
        `returns/${encodeURIComponent(id)}${preview ? `?preview=${encodeURIComponent(preview)}` : ""}`,
        { signal },
      ),
    staleTime: 0,
    refetchOnWindowFocus: false,
  });
  if (isPending) return <Skeleton detail />;
  if (error)
    return (
      <>
        <Link className="back-link" to="/returns">
          <ArrowLeft size={15} />
          {__("All returns")}
        </Link>
        <ErrorState error={error} retry={refetch} />
      </>
    );
  const total = view.items.reduce(
    (sum, item) =>
      sum +
      Number(item.quoted_total) +
      Object.values(item.taxes).reduce((a, b) => a + Number(b), 0),
    0,
  );
  const stages = ["pending", "approved", "received", "refunded", "completed"];
  const stage = stages.indexOf(view.status);
  return (
    <>
      <Link className="back-link" to="/returns">
        <ArrowLeft size={15} aria-hidden="true" />
        {__("All returns")}
      </Link>
      <PageHeader
        eyebrow={__("RETURN REQUEST")}
        title={view.display_id}
        description={`${__("Submitted")} ${view.created_label}`}
      >
        <Badge status={view.status} />
        <Button asChild variant="outline">
          <a
            href={view.order_url || "#"}
            aria-disabled={!view.order_url}
            onClick={(event) => !view.order_url && event.preventDefault()}
          >
            {__("View order")} #{view.order_number}
            <ArrowUpRight />
          </a>
        </Button>
      </PageHeader>
      {view.status !== "rejected" && (
        <ol className="workflow-progress" aria-label={__("Return progress")}>
          {stages.map((status, i) => (
            <li
              key={status}
              className={i <= stage ? "done" : ""}
              aria-current={i === stage ? "step" : undefined}
            >
              <span>
                {i < stage ? <Check size={13} aria-hidden="true" /> : i + 1}
              </span>
              {statusLabels[status]}
              {i < stages.length - 1 && (
                <ChevronRight
                  size={14}
                  className="stage-chevron"
                  aria-hidden="true"
                />
              )}
            </li>
          ))}
        </ol>
      )}
      {view.operation && (
        <div className="operation-notice" role="alert">
          <ShieldCheck size={21} aria-hidden="true" />
          <div>
            <strong>{__("This order needs a closer look")}</strong>
            <p>
              {view.operation.kind} · {view.operation.state}.{" "}
              {__(
                "Review the unresolved operation before taking another action. Do not issue another payment.",
              )}
            </p>
          </div>
        </div>
      )}
      <div className="detail-layout">
        <div className="detail-main">
          <Panel
            title={__("Requested products")}
            action={<span className="count-pill">{view.items.length}</span>}
          >
            <div className="requested-items">
              {view.items.map((item) => (
                <div className="requested-item" key={item.order_item_id}>
                  <span className="product-placeholder">
                    <Package size={23} strokeWidth={1.4} aria-hidden="true" />
                  </span>
                  <div>
                    <strong>{item.name}</strong>
                    <span>
                      {item.sku ? `${__("SKU")}: ${item.sku} · ` : ""}
                      {__("Quantity")}: {Number(item.quantity)}
                    </span>
                  </div>
                  <strong>
                    {money(
                      Number(item.quoted_total) +
                        Object.values(item.taxes).reduce(
                          (a, b) => a + Number(b),
                          0,
                        ),
                      view.currency,
                    )}
                  </strong>
                </div>
              ))}
            </div>
            <div className="return-total">
              <span>
                {__("Requested product value")}
                <small>
                  {__("Includes recorded tax · shipping and fees excluded")}
                </small>
              </span>
              <strong>{money(total, view.currency)}</strong>
            </div>
            <div className="customer-reason">
              <span className="eyebrow">{__("WHY THEY’RE RETURNING")}</span>
              <h3>{view.reason}</h3>
              {view.notes && <p>{view.notes}</p>}
            </div>
            <Photos photos={view.photos} />
          </Panel>
          {(view.rejection_reason || view.resolution || view.refund_id) && (
            <Panel title={__("Resolution")}>
              <p className="preserve-lines">
                {view.rejection_reason || view.resolution}
              </p>
              {!!view.refund_id && (
                <div className="resolution-refund">
                  <Check size={17} aria-hidden="true" />
                  <span>
                    {__("WooCommerce refund")} #{view.refund_id} ·{" "}
                    {view.refund_mode === "manual"
                      ? __("Externally paid")
                      : __("Gateway confirmed")}
                  </span>
                </div>
              )}
            </Panel>
          )}
          <NativePanel html={view.refund_html} />
          <Timeline view={view} />
          <NativePanel html={view.communications_html} />
        </div>
        <aside className="detail-aside">
          <Panel title={__("Next step")} className="next-step-panel">
            <span className="next-step-icon">
              <CornerIcon status={view.status} />
            </span>
            <h3>
              {view.status === "pending"
                ? __("Let’s make a decision.")
                : view.status === "approved"
                  ? __("Ready when it arrives.")
                  : view.status === "received"
                    ? __("Time to make it right.")
                    : view.status === "refunded"
                      ? __("One last step.")
                      : __("All taken care of.")}
            </h3>
            <p>
              {view.status === "pending"
                ? __(
                    "Review the request and let your customer know what comes next.",
                  )
                : view.status === "approved"
                  ? __(
                      "Your customer has the return instructions. Mark the products received once they arrive.",
                    )
                  : view.status === "received"
                    ? __(
                        "Review the refund below the products, or close this return with an explanation.",
                      )
                    : view.status === "refunded"
                      ? __(
                          "The refund is recorded. Complete the return to wrap things up.",
                        )
                      : __(
                          "This return is resolved. You can still leave a private note for your team.",
                        )}
            </p>
            <div className="next-actions">
              {view.actions.map((action) => (
                <Button
                  key={action}
                  variant={
                    action === "rejected" ||
                    (action === "completed" && view.status === "received")
                      ? "outline"
                      : "default"
                  }
                  disabled={!!view.operation}
                  onClick={() => setTarget(action)}
                >
                  {action === "completed" && view.status === "received"
                    ? __("Close without refund")
                    : actionLabels[action]}
                </Button>
              ))}
            </div>
          </Panel>
          <Panel title={__("Customer & order")}>
            <div className="customer-summary">
              <span className="avatar avatar-large">
                {initials(view.customer_name)}
              </span>
              <strong>{view.customer_name}</strong>
              <a href={`mailto:${view.customer_email}`}>
                {view.customer_email}
              </a>
            </div>
            <dl className="summary-list">
              <dt>{__("Order")}</dt>
              <dd>
                {view.order_url ? (
                  <a href={view.order_url}>
                    #{view.order_number}
                    <ArrowUpRight size={12} aria-hidden="true" />
                  </a>
                ) : (
                  __("Unavailable")
                )}
              </dd>
              <dt>{__("Customer ID")}</dt>
              <dd>#{view.customer_id}</dd>
              <dt>{__("Requested value")}</dt>
              <dd>{money(total, view.currency)}</dd>
            </dl>
          </Panel>
          {(view.address || view.instructions) && (
            <Panel title={__("Return instructions")}>
              {view.address && <p className="return-address">{view.address}</p>}
              {view.instructions && (
                <div
                  className="instructions-copy"
                  dangerouslySetInnerHTML={{ __html: view.instructions }}
                />
              )}
            </Panel>
          )}
          <div className="private-data-note">
            <LockKeyhole size={14} aria-hidden="true" />
            <p>
              {__(
                "Customer details and evidence stay in your store. Only authorized staff can view this workspace.",
              )}
            </p>
          </div>
        </aside>
      </div>
      <ActionDialog
        key={`${id}-${target || "closed"}`}
        target={target}
        view={view}
        onClose={() => setTarget(null)}
      />
    </>
  );
}

function CornerIcon({ status }) {
  const Icon = ["completed", "rejected"].includes(status)
    ? Check
    : status === "pending"
      ? UserRound
      : Package;
  return <Icon size={24} strokeWidth={1.5} aria-hidden="true" />;
}

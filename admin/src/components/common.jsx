import {
  AlertCircle,
  ArrowUpRight,
  Inbox,
  LoaderCircle,
  RotateCw,
} from "lucide-react";
import { Button } from "./ui/button";
import { cn, __ } from "@/lib/utils";

export const statusLabels = {
  pending: __("Pending"),
  approved: __("Approved"),
  received: __("Received"),
  refunded: __("Refunded"),
  completed: __("Completed"),
  rejected: __("Rejected"),
};

export function Badge({ status }) {
  return (
    <span className={cn("status-badge", `status-${status}`)}>
      <span aria-hidden="true" />
      {statusLabels[status] || status}
    </span>
  );
}
export function Spinner() {
  return <LoaderCircle className="animate-spin" size={16} aria-hidden="true" />;
}
export function ErrorState({ error, retry }) {
  return (
    <div className="error-state" role="alert">
      <AlertCircle size={22} aria-hidden="true" />
      <div>
        <h3>{__("Something needs your attention")}</h3>
        <p>{error?.message || __("Unable to load this workspace.")}</p>
      </div>
      {retry && (
        <Button variant="outline" onClick={retry}>
          <RotateCw />
          {__("Try again")}
        </Button>
      )}
    </div>
  );
}
export function EmptyState({ filtered = false, clear }) {
  return (
    <div className="empty-state">
      <div className="empty-icon">
        <Inbox size={28} strokeWidth={1.5} aria-hidden="true" />
      </div>
      <h3>
        {filtered
          ? __("No matching returns")
          : __("A clean slate. A good start.")}
      </h3>
      <p>
        {filtered
          ? __("Try another search or adjust your filters.")
          : __(
              "New customer return requests will appear here, ready for your review.",
            )}
      </p>
      {clear && (
        <Button variant="outline" onClick={clear}>
          {__("Clear filters")}
        </Button>
      )}
    </div>
  );
}
export function PageHeader({ eyebrow, title, description, children }) {
  return (
    <header className="page-heading">
      <div>
        <p className="eyebrow">{eyebrow}</p>
        <h1 tabIndex={-1}>{title}</h1>
        {description && <p className="page-description">{description}</p>}
      </div>
      {children && <div className="heading-actions">{children}</div>}
    </header>
  );
}
export function Panel({ title, description, children, className, action }) {
  return (
    <section className={cn("panel", className)}>
      {title && (
        <header className="panel-heading">
          <div>
            <h2>{title}</h2>
            {description && <p>{description}</p>}
          </div>
          {action}
        </header>
      )}
      <div className="panel-body">{children}</div>
    </section>
  );
}
export function ExternalLink({ href, children }) {
  return (
    <a className="text-link" href={href}>
      {children}
      <ArrowUpRight size={14} aria-hidden="true" />
    </a>
  );
}
export function Skeleton({ detail = false }) {
  return (
    <div
      className="loading-state"
      role="status"
      aria-label={__("Loading workspace")}
    >
      <div className="skeleton skeleton-title" />
      <div className="skeleton skeleton-subtitle" />
      {!detail && (
        <div className="metrics-grid">
          {[0, 1, 2, 3].map((i) => (
            <div key={i} className="skeleton skeleton-metric" />
          ))}
        </div>
      )}
      <div className="skeleton skeleton-content" />
    </div>
  );
}

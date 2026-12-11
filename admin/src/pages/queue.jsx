import { useEffect, useState } from "react";
import { Link, useSearchParams } from "react-router-dom";
import {
  keepPreviousData,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import {
  ArrowDown,
  ArrowRight,
  Check,
  ChevronLeft,
  ChevronRight,
  Clock3,
  CornerUpLeft,
  Inbox,
  PackageCheck,
  RefreshCw,
  Search,
  SlidersHorizontal,
  Truck,
  X,
} from "lucide-react";
import { api } from "@/lib/api";
import { __, cn, initials } from "@/lib/utils";
import {
  Badge,
  EmptyState,
  ErrorState,
  PageHeader,
  Skeleton,
  statusLabels,
} from "@/components/common";
import { Button } from "@/components/ui/button";
import { Input, Select } from "@/components/ui/input";
import {
  Dialog,
  DialogContent,
  DialogTitle,
  DialogDescription,
} from "@/components/ui/dialog";
import { BulkDialog } from "./queue/bulk-dialog";

function Metric({ icon: Icon, label, value, description, tone, onClick }) {
  return (
    <button className={cn("metric", tone)} onClick={onClick}>
      <div className="metric-top">
        <span>{label}</span>
        <span className="metric-icon">
          <Icon size={17} strokeWidth={1.7} aria-hidden="true" />
        </span>
      </div>
      <strong className="metric-value">{value.toLocaleString()}</strong>
      <span className="metric-description">
        {description}
        <ArrowRight size={13} aria-hidden="true" />
      </span>
    </button>
  );
}

export function QueuePage({ bootstrap }) {
  const [params, setParams] = useSearchParams();
  const [search, setSearch] = useState(params.get("search") || "");
  const [selected, setSelected] = useState([]);
  const [bulk, setBulk] = useState(null);
  const [filtersOpen, setFiltersOpen] = useState(false);
  const queryClient = useQueryClient();
  const page = Math.max(1, Number(params.get("page")) || 1);
  const perPage = [10, 20, 50].includes(Number(params.get("per_page")))
    ? Number(params.get("per_page"))
    : 20;
  const status = params.get("status") || "";
  const filters = Object.fromEntries(
    [...params].filter(
      ([key, value]) =>
        ["status", "search", "order_id", "customer_id", "order"].includes(
          key,
        ) && value,
    ),
  );
  const queryString = new URLSearchParams({
    ...filters,
    page,
    per_page: perPage,
  }).toString();
  const { data, error, isPending, isFetching, isPlaceholderData, refetch } =
    useQuery({
      queryKey: ["returns", queryString],
      queryFn: ({ signal }) => api(`returns?${queryString}`, { signal }),
      placeholderData: keepPreviousData,
      staleTime: 15_000,
    });
  const update = (values) =>
    setParams((previous) => {
      const next = new URLSearchParams(previous);
      Object.entries({ page: null, ...values }).forEach(([key, value]) =>
        value ? next.set(key, value) : next.delete(key),
      );
      return next;
    });
  useEffect(() => {
    setSelected([]);
  }, [queryString, data]);
  const searchFromUrl = params.get("search") || "";
  useEffect(() => {
    setSearch(searchFromUrl);
  }, [searchFromUrl]);
  useEffect(() => {
    if (search === searchFromUrl) return;
    const timeout = setTimeout(() => {
      update({ search: search || null });
    }, 350);
    return () => clearTimeout(timeout);
  }, [search, searchFromUrl]);
  const counts = bootstrap.counts;
  const total = Object.values(counts).reduce((a, b) => a + b, 0);
  const clear = () => {
    setSearch("");
    setParams({});
  };
  const selectable =
    data?.items.filter((item) => item.status === "pending") || [];
  const hasFilters = Object.keys(filters).some((key) => key !== "order");
  const refresh = () => {
    refetch();
    queryClient.invalidateQueries({ queryKey: ["bootstrap"] });
  };
  const totalPages = Math.max(1, Math.ceil((data?.total || 0) / perPage));
  return (
    <>
      <PageHeader
        eyebrow={__("A LITTLE CARE GOES A LONG WAY")}
        title={__("Returns")}
        description={__(
          "Every return is a chance to leave a good impression. Make it count.",
        )}
      >
        <Button
          variant="outline"
          size="icon"
          onClick={refresh}
          disabled={isFetching}
          aria-label={__("Refresh returns")}
        >
          <RefreshCw className={isFetching ? "animate-spin" : ""} />
        </Button>
      </PageHeader>
      <div className="metrics-grid">
        <Metric
          icon={Clock3}
          label={__("Awaiting review")}
          value={counts.pending}
          description={__("Ready for your decision")}
          tone="metric-pending"
          onClick={() => update({ status: "pending" })}
        />
        <Metric
          icon={Truck}
          label={__("On their way back")}
          value={counts.approved}
          description={__("Approved and awaiting arrival")}
          tone="metric-approved"
          onClick={() => update({ status: "approved" })}
        />
        <Metric
          icon={PackageCheck}
          label={__("Ready to resolve")}
          value={counts.received}
          description={__("Received and ready for review")}
          tone="metric-received"
          onClick={() => update({ status: "received" })}
        />
        <Metric
          icon={Check}
          label={__("Completed")}
          value={counts.completed}
          description={__("Wrapped up with care")}
          tone="metric-completed"
          onClick={() => update({ status: "completed" })}
        />
      </div>
      <section className="queue-panel" aria-label={__("Return requests")}>
        <div className="queue-heading">
          <div>
            <span className="section-icon">
              <CornerUpLeft size={17} aria-hidden="true" />
            </span>
            <h2>{__("Return requests")}</h2>
            <span className="count-pill">{total}</span>
          </div>
          <span className="queue-heading-note">
            {__("A clear view of every next step.")}
          </span>
        </div>
        <nav className="status-tabs" aria-label={__("Filter by return status")}>
          {[["", __("All returns")], ...Object.entries(statusLabels)].map(
            ([key, label]) => (
              <button
                key={key}
                onClick={() => update({ status: key })}
                className={status === key ? "active" : ""}
                aria-current={status === key ? "page" : undefined}
              >
                {label}
                <span>{key ? counts[key] : total}</span>
              </button>
            ),
          )}
        </nav>
        <div className="queue-toolbar">
          <div className="search-control">
            <Search size={17} aria-hidden="true" />
            <Input
              aria-label={__("Search RMA or customer")}
              placeholder={__("Search RMA or customer…")}
              value={search}
              onChange={(event) => setSearch(event.target.value)}
              type="search"
            />
            {search && (
              <button
                aria-label={__("Clear search")}
                onClick={() => {
                  setSearch("");
                  update({ search: null });
                }}
              >
                <X size={14} />
              </button>
            )}
          </div>
          <div className="toolbar-controls">
            <Button variant="outline" onClick={() => setFiltersOpen(true)}>
              <SlidersHorizontal />
              {__("Filters")}
              {(params.has("order_id") || params.has("customer_id")) && (
                <span className="filter-dot" />
              )}
            </Button>
            <label className="sort-control">
              <ArrowDown size={14} aria-hidden="true" />
              <Select
                aria-label={__("Sort returns")}
                value={params.get("order") || "DESC"}
                onChange={(event) => update({ order: event.target.value })}
              >
                <option value="DESC">{__("Newest first")}</option>
                <option value="ASC">{__("Oldest first")}</option>
              </Select>
            </label>
          </div>
        </div>
        {hasFilters && (
          <div className="active-filters">
            <span>{__("Filtered view")}</span>
            {params.get("order_id") && (
              <span>
                {__("Order")} #{params.get("order_id")}
              </span>
            )}
            {params.get("customer_id") && (
              <span>
                {__("Customer")} #{params.get("customer_id")}
              </span>
            )}
            <button onClick={clear}>
              {__("Clear all")}
              <X size={12} aria-hidden="true" />
            </button>
          </div>
        )}
        {selected.length > 0 && (
          <div className="bulk-toolbar" role="status">
            <strong>
              {selected.length} {__("selected")}
            </strong>
            <span>{__("Choose a decision for these pending requests.")}</span>
            <Button
              size="sm"
              variant="outline"
              onClick={() => setBulk("rejected")}
            >
              <X />
              {__("Reject")}
            </Button>
            <Button size="sm" onClick={() => setBulk("approved")}>
              <Check />
              {__("Approve")}
            </Button>
            <Button
              size="icon"
              variant="ghost"
              onClick={() => setSelected([])}
              aria-label={__("Clear selection")}
            >
              <X />
            </Button>
          </div>
        )}
        <div aria-live="polite" className="sr-only">
          {!isFetching && data
            ? `${data.total} ${__("returns found")}`
            : __("Loading returns")}
        </div>
        {error ? (
          <ErrorState error={error} retry={refetch} />
        ) : isPending ? (
          <Skeleton detail />
        ) : !data.items.length ? (
          <EmptyState
            filtered={hasFilters || page > 1}
            clear={hasFilters || page > 1 ? clear : undefined}
          />
        ) : (
          <div
            className={cn(
              "returns-table-wrap",
              isPlaceholderData && "table-updating",
            )}
            aria-busy={isFetching}
          >
            <table className="returns-table">
              <thead>
                <tr>
                  <th className="check-cell">
                    <input
                      type="checkbox"
                      aria-label={__("Select all pending returns on this page")}
                      checked={
                        selectable.length > 0 &&
                        selected.length === selectable.length
                      }
                      ref={(element) => {
                        if (element)
                          element.indeterminate =
                            selected.length > 0 &&
                            selected.length < selectable.length;
                      }}
                      onChange={(event) =>
                        setSelected(
                          event.target.checked
                            ? selectable.map((item) => item.id)
                            : [],
                        )
                      }
                      disabled={!selectable.length || isPlaceholderData}
                    />
                  </th>
                  <th>{__("Return / order")}</th>
                  <th>{__("Customer")}</th>
                  <th>{__("Requested products")}</th>
                  <th>{__("Status")}</th>
                  <th>{__("Submitted")}</th>
                  <th>
                    <span className="sr-only">{__("View return")}</span>
                  </th>
                </tr>
              </thead>
              <tbody>
                {data.items.map((item) => (
                  <tr
                    key={item.id}
                    className={selected.includes(item.id) ? "is-selected" : ""}
                  >
                    <td className="check-cell">
                      <input
                        type="checkbox"
                        aria-label={`${__("Select")} ${item.display_id}`}
                        checked={selected.includes(item.id)}
                        disabled={
                          item.status !== "pending" || isPlaceholderData
                        }
                        onChange={(event) =>
                          setSelected((previous) =>
                            event.target.checked
                              ? [...previous, item.id]
                              : previous.filter((id) => id !== item.id),
                          )
                        }
                      />
                    </td>
                    <td data-label={__("Return / order")}>
                      <Link className="return-link" to={`/returns/${item.id}`}>
                        {item.display_id}
                      </Link>
                      <span className="cell-secondary">
                        {__("Order")} #{item.order_id}
                      </span>
                    </td>
                    <td data-label={__("Customer")}>
                      <div className="customer-cell">
                        <span
                          className={`avatar avatar-${item.customer_id % 4}`}
                        >
                          {initials(item.customer_name)}
                        </span>
                        <div>
                          <strong>{item.customer_name}</strong>
                          <span className="cell-secondary customer-email">
                            {item.customer_email}
                          </span>
                        </div>
                      </div>
                    </td>
                    <td data-label={__("Requested products")}>
                      <strong className="product-name">
                        {item.items[0]?.name || __("Product unavailable")}
                      </strong>
                      <span className="cell-secondary">
                        {item.items.reduce(
                          (sum, line) => sum + Number(line.quantity),
                          0,
                        )}{" "}
                        {__("items")}
                        <span className="middle-dot">·</span>
                        {item.reason}
                      </span>
                    </td>
                    <td data-label={__("Status")}>
                      <Badge status={item.status} />
                    </td>
                    <td data-label={__("Submitted")}>
                      <time>{item.created_label}</time>
                    </td>
                    <td className="row-action">
                      <Button variant="ghost" size="icon" asChild>
                        <Link
                          to={`/returns/${item.id}`}
                          aria-label={`${__("View")} ${item.display_id}`}
                        >
                          <ArrowRight />
                        </Link>
                      </Button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
        {data && (
          <footer className="table-footer">
            <span>
              {data.total
                ? `${(page - 1) * perPage + 1}–${Math.min(page * perPage, data.total)}`
                : "0"}{" "}
              {__("of")} <strong>{data.total}</strong> {__("returns")}
            </span>
            <div>
              <label className="rows-per-page">
                {__("Rows per page")}
                <Select
                  aria-label={__("Rows per page")}
                  value={perPage}
                  onChange={(event) => update({ per_page: event.target.value })}
                >
                  {[10, 20, 50].map((value) => (
                    <option key={value} value={value}>
                      {value}
                    </option>
                  ))}
                </Select>
              </label>
              <span className="page-number">
                {page} / {totalPages}
              </span>
              <Button
                variant="outline"
                size="sm"
                aria-label={__("Previous page")}
                disabled={page <= 1 || isFetching}
                onClick={() => update({ page: String(page - 1) })}
              >
                <ChevronLeft />
              </Button>
              <Button
                variant="outline"
                size="sm"
                aria-label={__("Next page")}
                disabled={page >= totalPages || isFetching}
                onClick={() => update({ page: String(page + 1) })}
              >
                <ChevronRight />
              </Button>
            </div>
          </footer>
        )}
      </section>
      <p className="queue-footnote">
        <Inbox size={14} aria-hidden="true" />
        {__("Good service comes full circle. You’ve got this.")}
      </p>
      <Dialog open={filtersOpen} onOpenChange={setFiltersOpen}>
        <DialogContent>
          <DialogTitle>{__("Find the right returns")}</DialogTitle>
          <DialogDescription>
            {__("Narrow the queue by WooCommerce order or customer ID.")}
          </DialogDescription>
          <form
            onSubmit={(event) => {
              event.preventDefault();
              const values = new FormData(event.currentTarget);
              update({
                order_id: values.get("order_id"),
                customer_id: values.get("customer_id"),
              });
              setFiltersOpen(false);
            }}
          >
            <div className="field">
              <label htmlFor="filter-order">{__("Order ID")}</label>
              <Input
                id="filter-order"
                type="number"
                min="1"
                name="order_id"
                placeholder="10482"
                defaultValue={params.get("order_id") || ""}
              />
            </div>
            <div className="field">
              <label htmlFor="filter-customer">{__("Customer ID")}</label>
              <Input
                id="filter-customer"
                type="number"
                min="1"
                name="customer_id"
                defaultValue={params.get("customer_id") || ""}
              />
            </div>
            <div className="dialog-actions">
              <Button variant="outline" onClick={() => setFiltersOpen(false)}>
                {__("Cancel")}
              </Button>
              <Button type="submit">{__("Apply filters")}</Button>
            </div>
          </form>
        </DialogContent>
      </Dialog>
      <BulkDialog
        target={bulk}
        items={data?.items.filter((item) => selected.includes(item.id)) || []}
        onClose={() => setBulk(null)}
        onSuccess={() => {
          setSelected([]);
          setBulk(null);
        }}
      />
    </>
  );
}

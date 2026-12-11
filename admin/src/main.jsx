import React, { Component, Suspense, lazy, useEffect, useRef } from "react";
import { createRoot } from "react-dom/client";
import {
  createHashRouter,
  RouterProvider,
  NavLink,
  Navigate,
  Route,
  Routes,
  useLocation,
} from "react-router-dom";
import {
  QueryClient,
  QueryClientProvider,
  useQuery,
} from "@tanstack/react-query";
import {
  AnimatePresence,
  LazyMotion,
  domAnimation,
  m,
  MotionConfig,
} from "motion/react";
import { Toaster } from "sonner";
import {
  ArrowUpRight,
  ChevronRight,
  CircleHelp,
  CornerUpLeft,
  Settings2,
  ShoppingBag,
} from "lucide-react";
import { bootstrapQuery } from "./lib/api";
import { __ } from "./lib/utils";
import { Button } from "./components/ui/button";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
  DialogTrigger,
} from "./components/ui/dialog";
import { ErrorState, Skeleton } from "./components/common";
import { QueuePage } from "./pages/queue";
import { DetailPage } from "./pages/detail";
const SettingsPage = lazy(() =>
  import("./pages/settings").then((module) => ({
    default: module.SettingsPage,
  })),
);
import "./styles.css";

const queryClient = new QueryClient({
  defaultOptions: {
    queries: { retry: 1, refetchOnWindowFocus: true },
    mutations: { retry: false },
  },
});

function initialRoute() {
  const query = new URLSearchParams(window.location.search);
  if (window.location.hash.startsWith("#/")) return;
  const section = window.location.hash.replace("#syzerma-", "");
  const route =
    query.get("page") === "syzerma-settings"
      ? `/settings/${["general", "reasons", "instructions", "photos", "notifications", "policy", "privacy"].includes(section) ? section : "general"}`
      : query.get("return")
        ? `/returns/${encodeURIComponent(query.get("return"))}${query.get("preview") ? `?preview=${encodeURIComponent(query.get("preview"))}` : ""}`
        : `/returns${["status", "search", "order_id", "customer_id"].some((key) => query.has(key)) ? `?${new URLSearchParams([...query].filter(([key]) => ["status", "search", "order_id", "customer_id"].includes(key)))}` : ""}`;
  window.history.replaceState(
    null,
    "",
    `${window.location.pathname}${window.location.search}#${route}`,
  );
}

class ErrorBoundary extends Component {
  state = { error: null };
  static getDerivedStateFromError(error) {
    return { error };
  }
  render() {
    return this.state.error ? (
      <ErrorState
        error={this.state.error}
        retry={() => window.location.reload()}
      />
    ) : (
      this.props.children
    );
  }
}

function Workspace() {
  const { data, error, isPending, refetch } = useQuery(bootstrapQuery);
  const location = useLocation();
  const previousPath = useRef(location.pathname);
  useEffect(() => {
    const isSettings = location.pathname.startsWith("/settings");
    const title = isSettings ? __("Return settings") : __("Returns");
    document.title = `${title} ‹ ${data?.store || "WooCommerce"}`;
    if (previousPath.current !== location.pathname) {
      requestAnimationFrame(() =>
        document.getElementById("syzerma-main")?.focus({ preventScroll: true }),
      );
      previousPath.current = location.pathname;
    }
  }, [location.pathname, data?.store]);
  return (
    <div className="workspace">
      <a
        className="skip-link"
        href="#syzerma-main"
        onClick={(event) => {
          event.preventDefault();
          const main = document.getElementById("syzerma-main");
          main?.focus();
          main?.scrollIntoView({ block: "start" });
        }}
      >
        {__("Skip to returns content")}
      </a>
      <header className="workspace-header">
        <NavLink
          to="/returns"
          className="brand"
          aria-label={__("Order returns")}
        >
          <span className="brand-symbol">
            <CornerUpLeft size={23} strokeWidth={2.4} aria-hidden="true" />
          </span>
          <span>
            <strong>{__("Order returns")}</strong>
            <small>SYZENLABS</small>
          </span>
        </NavLink>
        <nav className="workspace-nav" aria-label={__("Returns workspace")}>
          <NavLink
            to="/returns"
            className={({ isActive }) => (isActive ? "active" : "")}
          >
            <ShoppingBag size={16} aria-hidden="true" />
            {__("Returns")}
          </NavLink>
          <NavLink
            to="/settings"
            className={({ isActive }) => (isActive ? "active" : "")}
          >
            <Settings2 size={16} aria-hidden="true" />
            {__("Settings")}
          </NavLink>
        </nav>
        <div className="header-right">
          <Dialog>
            <DialogTrigger asChild>
              <Button
                variant="ghost"
                size="icon"
                aria-label={__("Workspace help")}
              >
                <CircleHelp />
              </Button>
            </DialogTrigger>
            <DialogContent>
              <DialogTitle>
                {__("A better return, from start to finish.")}
              </DialogTitle>
              <DialogDescription>
                {__(
                  "Your workspace for reviewing requests, communicating with customers and resolving returns.",
                )}
              </DialogDescription>
              <ol className="help-steps">
                <li>
                  <strong>{__("Review the request")}</strong>
                  <p>
                    {__(
                      "Check the products, reason and any customer photos. Approve it to send your return instructions, or reject it with an explanation.",
                    )}
                  </p>
                </li>
                <li>
                  <strong>{__("Receive the products")}</strong>
                  <p>
                    {__(
                      "When the package arrives, mark it as received. Approval alone does not move money.",
                    )}
                  </p>
                </li>
                <li>
                  <strong>{__("Resolve with confidence")}</strong>
                  <p>
                    {__(
                      "Preview a refund, record a payment already made outside the gateway, or close with an explanation. Complete the return when finished.",
                    )}
                  </p>
                </li>
              </ol>
              <Button asChild variant="outline">
                <a href={data?.urls.orders}>
                  {__("Open WooCommerce orders")}
                  <ArrowUpRight />
                </a>
              </Button>
            </DialogContent>
          </Dialog>
        </div>
      </header>
      <main id="syzerma-main" className="workspace-main" tabIndex={-1}>
        {isPending ? (
          <Skeleton />
        ) : error ? (
          <ErrorState error={error} retry={refetch} />
        ) : (
          <AnimatePresence mode="wait" initial={false}>
            <m.div
              key={
                location.pathname.startsWith("/settings")
                  ? "settings"
                  : location.pathname
              }
              initial={{ opacity: 0, y: 7 }}
              animate={{ opacity: 1, y: 0 }}
              exit={{ opacity: 0, y: -3 }}
              transition={{ duration: 0.16, ease: [0.2, 0.8, 0.2, 1] }}
            >
              <Suspense fallback={<Skeleton detail />}>
                <Routes location={location}>
                  <Route
                    path="/returns"
                    element={<QueuePage bootstrap={data} />}
                  />
                  <Route
                    path="/returns/:id"
                    element={<DetailPage bootstrap={data} />}
                  />
                  <Route
                    path="/settings"
                    element={<Navigate to="/settings/general" replace />}
                  />
                  <Route
                    path="/settings/:section"
                    element={<SettingsPage bootstrap={data} />}
                  />
                  <Route
                    path="*"
                    element={<Navigate to="/returns" replace />}
                  />
                </Routes>
              </Suspense>
            </m.div>
          </AnimatePresence>
        )}
      </main>
      <footer className="workspace-footer">
        <span>
          <span className="footer-mark">↶</span>{" "}
          {__("Thoughtful returns. Happier customers.")}
        </span>
        <span>
          Syzenlabs <ChevronRight size={12} aria-hidden="true" /> v
          {window.syzermaAdmin.version}
        </span>
      </footer>
      <Toaster
        position="bottom-right"
        richColors
        closeButton
        theme="light"
        style={{
          "--success-text": "#176535",
          "--error-text": "#a3322b",
          "--info-text": "#225c88",
          "--warning-text": "#795800",
        }}
      />
    </div>
  );
}

initialRoute();
const router = createHashRouter([{ path: "*", element: <Workspace /> }]);
createRoot(document.getElementById("syzerma-admin")).render(
  <React.StrictMode>
    <ErrorBoundary>
      <QueryClientProvider client={queryClient}>
        <MotionConfig reducedMotion="user">
          <LazyMotion features={domAnimation}>
            <RouterProvider router={router} />
          </LazyMotion>
        </MotionConfig>
      </QueryClientProvider>
    </ErrorBoundary>
  </React.StrictMode>,
);

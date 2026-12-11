import { useState } from "react";
import { useMutation, useQueryClient } from "@tanstack/react-query";
import { toast } from "sonner";
import { post } from "@/lib/api";
import { __ } from "@/lib/utils";
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogTitle,
} from "@/components/ui/dialog";
import { Button } from "@/components/ui/button";
import { Textarea } from "@/components/ui/input";
import { Spinner } from "@/components/common";

export function BulkDialog({ target, items, onClose, onSuccess }) {
  const [reason, setReason] = useState("");
  const [confirmed, setConfirmed] = useState(false);
  const queryClient = useQueryClient();
  const mutation = useMutation({
    mutationFn: () =>
      post("bulk", {
        bulk_action: target,
        returns: items.map((item) => item.id),
        versions: Object.fromEntries(
          items.map((item) => [item.id, item.version]),
        ),
        reason,
        confirmed: confirmed ? "1" : "0",
      }),
    onSuccess: (results) => {
      const failures = Object.values(results).filter(
        (result) => !result.success,
      );
      if (failures.length)
        toast.error(failures.map((result) => result.message).join(" "));
      else toast.success(__("Selected returns updated."));
      queryClient.invalidateQueries({ queryKey: ["returns"] });
      queryClient.invalidateQueries({ queryKey: ["bootstrap"] });
      setReason("");
      setConfirmed(false);
      onSuccess();
    },
  });
  const close = () => {
    if (!mutation.isPending) {
      onClose();
      setReason("");
      setConfirmed(false);
      mutation.reset();
    }
  };
  return (
    <Dialog open={!!target} onOpenChange={(open) => !open && close()}>
      <DialogContent busy={mutation.isPending}>
        <DialogTitle>
          {target === "approved"
            ? __("Approve selected returns")
            : __("Reject selected returns")}
        </DialogTitle>
        <DialogDescription>
          {items.length}{" "}
          {__(
            "requests will receive this decision. Review the selection before continuing.",
          )}
        </DialogDescription>
        <form
          onSubmit={(event) => {
            event.preventDefault();
            mutation.mutate();
          }}
        >
          <div className="selection-summary">
            {items.map((item) => (
              <span key={item.id}>{item.display_id}</span>
            ))}
          </div>
          {target === "rejected" && (
            <div className="field">
              <label htmlFor="bulk-reason">
                {__("Reason shared with customers")}
              </label>
              <Textarea
                id="bulk-reason"
                required
                maxLength={5000}
                value={reason}
                onChange={(event) => setReason(event.target.value)}
              />
            </div>
          )}
          <label className="checkbox-choice">
            <input
              type="checkbox"
              required
              checked={confirmed}
              onChange={(event) => setConfirmed(event.target.checked)}
            />
            {__("I reviewed these requests and confirm this decision.")}
          </label>
          {mutation.error && (
            <p className="field-error" role="alert">
              {mutation.error.message}
            </p>
          )}
          <div className="dialog-actions">
            <Button
              variant="outline"
              disabled={mutation.isPending}
              onClick={close}
            >
              {__("Cancel")}
            </Button>
            <Button
              type="submit"
              variant={target === "rejected" ? "destructive" : "default"}
              disabled={mutation.isPending || !confirmed || !items.length}
            >
              {mutation.isPending && <Spinner />}
              {__("Confirm decision")}
            </Button>
          </div>
        </form>
      </DialogContent>
    </Dialog>
  );
}

import { ArrowDown, ArrowUp, Plus, Trash2 } from "lucide-react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import { __ } from "@/lib/utils";

export function Reasons({ value, onChange }) {
  const rows = value.split("\n");
  const update = (index, label) =>
    onChange(rows.map((row, i) => (i === index ? label : row)).join("\n"));
  const move = (index, to) => {
    const next = [...rows];
    [next[index], next[to]] = [next[to], next[index]];
    onChange(next.join("\n"));
  };
  return (
    <>
      <div className="reason-list">
        {rows.map((reason, index) => (
          <div className="reason-row" key={index}>
            <span className="reason-number">
              {String(index + 1).padStart(2, "0")}
            </span>
            <Input
              aria-label={`${__("Return reason")} ${index + 1}`}
              value={reason}
              maxLength={200}
              required
              onChange={(event) => update(index, event.target.value)}
            />
            <Button
              variant="ghost"
              size="icon"
              disabled={index === 0}
              aria-label={`${__("Move reason up")} ${index + 1}`}
              onClick={() => move(index, index - 1)}
            >
              <ArrowUp />
            </Button>
            <Button
              variant="ghost"
              size="icon"
              disabled={index === rows.length - 1}
              aria-label={`${__("Move reason down")} ${index + 1}`}
              onClick={() => move(index, index + 1)}
            >
              <ArrowDown />
            </Button>
            <Button
              variant="ghost"
              size="icon"
              disabled={rows.length === 1}
              aria-label={`${__("Delete reason")} ${index + 1}`}
              onClick={() =>
                onChange(rows.filter((_, i) => i !== index).join("\n"))
              }
            >
              <Trash2 />
            </Button>
          </div>
        ))}
      </div>
      <Button
        variant="outline"
        className="add-reason"
        disabled={rows.length >= 30}
        onClick={() => onChange(`${value}\n`)}
      >
        <Plus />
        {__("Add a reason")}
      </Button>
      <p className="field-hint">
        {__("Up to 30 reasons. Existing requests keep their original reason.")}
      </p>
    </>
  );
}
